<?php

ini_set('memory_limit', '-1');

header("Access-Control-Allow-Origin: *");

error_reporting(E_ALL);

// ini_set('display_errors', '1');

error_reporting(E_ERROR | E_PARSE);

require '../pdfcrowd.php';

require_once ('../tcpdf/tcpdf.php');

require '../api2pdf.php';

include "../common.php";

include "mail_templates.php";

// include "ct_mail_templates.php";

include "updated_ct_mail_templates.php";

include "../tp_mail_templates.php";

require_once ("../db.php");

include "../FCM.php";

require_once ("../Rest.inc.php");

// require_once ('../phpMailer/class.phpmailer.php');

define("TAXIVAXI_NUMBER", "9560073077, 8882888775, 9560073077"); //Vinod Singh, Ankit Gupta, Ankit Gupta

define("TAXIVAXI_RADIO_NUMBER", "9654649395, 8788490327"); //Nitin Virat, Jana Shinde

define("TAXIVAXI_LOC_OT_NUMBER", "9560073077, 8882888775, 9560073077");

define("TAXIVAXI_BUS_TRN_NUMBER", "8788490327, 9649874123");  //Jana, Rekha

define("TAXIVAXI_EMAIL", "corporate@taxivaxi.com");

define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.in,sashikanta.dey@taxivaxi.com");

define("TAXIVAXI_BUS_TRAIN_EMAILS", "jana.shinde@taxivaxi.in");

define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");

// define("BASE_IMG_PATH","C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\");

// define("BASE_URL_IMG","https://business.tv/images/");

// define("BASE_URL","https://business.tv/");

define("BASE_IMG_PATH", "/home3/taxivaxi/public_html/corporate/public_html/images/");

define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");

define("BASE_URL", "https://corporate.taxivaxi.com/");

class TAXIS extends REST

{

    public $data = "";

    private $db = NULL;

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

        //mysqli_set_charset('utf8');

        if ($this->db)

            mysqli_select_db($this->db, DB);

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

    public function processApi()

    {

        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));

        if ((int) method_exists($this, $func) > 0)

            $this->$func();

        else

            $this->response('', 404); // If the method not exist with in this class, response would be "Page not found".

    }

    /*

     * function taxivaxi_date_format(string strdate)

     * {

     * return date('d-m-Y H:i', strtotime(strdate));

     * }

     */

    function createCancellationInvoice($rlt)
    {

        try {

            $cancellation_charge = $rlt['cancellation_charge'];
            $auth_id= $rlt['auth_id'];
            $cancelled_by = $rlt['cancelled_by'];

            $cancel_reason = $rlt['cancel_reason'];

            $total_ex_tax = $cancellation_charge;

            $booking_id = $rlt['booking_id'];

            $tour_type = $rlt['tour_type'];

            $package_name = $rlt['package_name'];

            $rate_id = $rlt['rate_id'];

            $base_rate = $rlt['base_rate'];

            $km_rate = $rlt['km_rate'];

            $hour_rate = $rlt['hour_rate'];
            
            $operator_package = $rlt['operator_package'];
            $city = $rlt['city'];

            $pickup_date = date('Y-m-d', strtotime($rlt['pickup_datetime']));

        	$pickup_time = date('H:i', strtotime($rlt['pickup_datetime']));

            $status = '6';

            $igst_rate = 12;

            $cgst_rate = 6;

            $sgst_rate = 6;

            $igst = 0;

            $cgst = 0;

            $sgst = 0;

            $mgmt_fee_igst_rate = 0;

            $mgmt_fee_cgst_rate = 0;

            $mgmt_fee_sgst_rate = 0;

            $mgmt_fee_igst = 0;

            $mgmt_fee_cgst = 0;

            $mgmt_fee_sgst = 0;

            $taxivaxi_tax_rate = 0;

            $taxivaxi_tax_charge = 0;

            $taxivaxi_rate = 0; // Management Fee Rate

            $taxivaxi_charge = 0; // Management Fee

            $gst_id = '';

            $gst_code = '';

            if (! $rlt['entity_gst_id'])

                $gst_id = $rlt['gst_id'];

            else

                $gst_id = $rlt['entity_gst_id'];

            if ($gst_id != '')

                $gst_code = substr($gst_id, 0, 2);

            if ($gst_code != '07') {

                $cgst_rate = 0;

                $sgst_rate = 0;

                $tax_rate = $igst_rate;

                $igst = ($total_ex_tax * $igst_rate) / 100;

                $tax = $igst;

            } else {

                $igst_rate = 0;

                $tax_rate = $cgst_rate + $sgst_rate;

                $cgst = ($total_ex_tax * $cgst_rate) / 100;

                $sgst = ($total_ex_tax * $sgst_rate) / 100;

                $tax = $cgst + $sgst;

            }

            if ($rlt['admin_id'] == '1') {

                $taxivaxi_rate = 100; // Management Fee Rate

                $taxivaxi_charge = 100; // Management Fee

                $mgmt_fee_igst_rate = 18;

                $taxivaxi_tax_rate = $mgmt_fee_igst_rate;

                $mgmt_fee_igst = ($taxivaxi_charge * $mgmt_fee_igst_rate) / 100;

                $taxivaxi_tax_charge = $mgmt_fee_igst;

                $status = '1';

            }

            $total = $total_ex_tax + $tax;

            $sub_total = $total + $taxivaxi_charge + $taxivaxi_tax_charge;

            $rlt['sub_total'] = $sub_total;

            $rlt['igst'] = $igst;

            $rlt['cgst'] = $cgst;

            $rlt['sgst'] = $sgst;

            $rlt['igst_rate'] = $igst_rate;

            $rlt['cgst_rate'] = $cgst_rate;

            $rlt['sgst_rate'] = $sgst_rate;

            $rlt['mgmt_fee_igst_rate'] = $mgmt_fee_igst_rate;

            $rlt['mgmt_fee_cgst_rate'] = $mgmt_fee_cgst_rate;

            $rlt['mgmt_fee_sgst_rate'] = $mgmt_fee_sgst_rate;

            $rlt['mgmt_fee_igst'] = $mgmt_fee_igst;

            $rlt['mgmt_fee_cgst'] = $mgmt_fee_cgst;

            $rlt['mgmt_fee_sgst'] = $mgmt_fee_sgst;
            
            $operator_cancellation_charge = isset($rlt['operator_cancellation_charge']) ? floatval($rlt['operator_cancellation_charge']) : 0;
            $operator_base_rate= isset($rlt['operator_base_rate']) ? floatval($rlt['operator_base_rate']) : 0;
            
            $query = "INSERT INTO invoice (booking_id,tour_type,rate_id,rate_name,pickup_date,pickup_time,drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,driver,extras,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,sub_total, igst_rate, cgst_rate, sgst_rate, igst, cgst, sgst, mgmt_fee_igst_rate, mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, mgmt_fee_sgst, status, remarks, is_cancelled, cancelled_date, cancellation_charge, cancelled_by,operator_cancellation_charge) VALUES ('$booking_id','$tour_type','$rate_id','$package_name','$pickup_date','$pickup_time','NA','NA','0','0','0','$hour_rate','0','0','0','0','$allowed_km','0','$km_rate','0','0','0','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge','$sub_total', '$igst_rate', '$cgst_rate', '$sgst_rate', '$igst', '$cgst', '$sgst', '$mgmt_fee_igst_rate', '$mgmt_fee_cgst_rate', '$mgmt_fee_sgst_rate', '$mgmt_fee_igst', '$mgmt_fee_cgst', '$mgmt_fee_sgst', '$status','$cancel_reason', 1, now(), '$cancellation_charge', '$cancelled_by','$operator_cancellation_charge')";

            // return $query;

            mysqli_query($this->db, $query);

            $invoice_id = mysqli_insert_id($this->db);

            $admin_id = $rlt['admin_id'];

            $sql1 = mysqli_query($this->db, "select ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

            from admins `a`

            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

			where a.id = '$admin_id'");

			$rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);

			$sms_sender_id = $rlt1['sms_sender_id'];

            $is_whatsapp_sent = $rlt1['is_whatsapp_sent'];

            $is_sms_sent = $rlt1['is_sms_sent'];

            if ($sms_sender_id == 'COTRAV'){

                $html = $this->createCotravCancellationDutySlipHTML($rlt);

            }else{

                $html = $this->createCancellationDutySlipHTML($rlt);

            }

            // return $html;

            $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');

            $api_response = $a2p_client->wkhtmltopdf_from_html($html, $inline = true, $filename = $rlt['reference_no'] . ".pdf");

            $api_response = json_decode(json_encode($api_response), TRUE);

            $pdf_url = $api_response['pdf'];

            downloadFile($pdf_url, BASE_IMG_PATH . "duty_slips/", $rlt['reference_no'] . ".pdf");

            $duty_slip_url = BASE_URL_IMG . "duty_slips/" . $rlt['reference_no'] . ".pdf";

            mysqli_query($this->db, "UPDATE bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Cancellation Invoice Created', duty_slip = '$duty_slip_url' where id = '$booking_id'");

            // if ($operator_cancellation_charge > 0) {
                $op_inv_check = mysqli_query($this->db, "SELECT id FROM operator_invoices WHERE booking_id = '$booking_id' LIMIT 1");
                if ($op_inv_check && mysqli_num_rows($op_inv_check) == 0) {
                    $op_rate_id = isset($rlt['operator_rate_id']) ? intval($rlt['operator_rate_id']) : 0;
                    $op_package_name = isset($rlt['operator_package']) ? mysqli_escape_string($this->db, $rlt['operator_package']) : '';
                    $op_tour_type = isset($rlt['tour_type']) ? intval($rlt['tour_type']) : 0;
                    $op_pickup_date = date('Y-m-d', strtotime($rlt['pickup_datetime']));
                    $op_pickup_time = date('H:i', strtotime($rlt['pickup_datetime']));

                    mysqli_query($this->db, "INSERT INTO operator_invoices (booking_id,tour_type,rate_id,pickup_date,pickup_time,drop_date,drop_time,total_ex_tax,payable_amount,sub_total,base_rate,package_name,status,previous_status,created,modified,cancellation_charge,is_cancelled,modified_by)
                    VALUES ('$booking_id','$op_tour_type','$op_rate_id','$op_pickup_date','$op_pickup_time','$op_pickup_date','$op_pickup_time','$operator_cancellation_charge','$operator_cancellation_charge','$operator_cancellation_charge','$operator_cancellation_charge','$op_package_name',1,0,NOW(),NOW(),'$operator_cancellation_charge',1,'$auth_id')");
                    
                    mysqli_query($this->db,"INSERT INTO operator_self_invoices
        					(booking_id, city, pickup_date, pickup_time, drop_date, drop_time, start_km, end_km, bill_amount, bill_number, package_name,
        						igst, cgst, sgst, tds, amount_payable_level_2,recorded_base_package, recorded_extra_kms_charge, recorded_extra_hours_charge, recorded_driver_allowance, recorded_fuel_charge,
        						system_operator_amount_base, system_operator_amount_extra_kms, system_operator_amount_extra_hours,system_operator_amount_driver_allowance, system_operator_amount_fuel_allowance, system_operator_amount_extras,
        						system_operator_amount_ex_tax, system_operator_amount_tax, system_operator_amount_tds, system_operator_amount, is_bill_id_available,invoice_approval_status)
        					VALUES ('$booking_id','$city', '$op_pickup_date', '$op_pickup_time', '$op_pickup_date', '$op_pickup_time', '0', '0', '0','0','$operator_package',
        						'0','0','0','0','0','0','0','0','0','0','0', '0', '0','0', '0', '0','0', '0', '0', '0', '0',1)"); 
                    // }
            }
            
        } catch (Exception $e) {

            return $e->getMessage();

        }

    }

    function createCotravCancellationDutySlipHTML($rlt)

    {

        $booking_ref_no = $rlt['reference_no'];

        $cancellation_reason = $rlt['cancel_reason'];

        $start_km = "NA";

        $company_name = $rlt['corporate_name'];

        $passenger_name = $rlt['Passengers'][0]['people_name'];

        $passenger_contact = $rlt['Passengers'][0]['people_contact'];

        $driver_name = $rlt['driver_name'];

        $driver_contact = $rlt['driver_contact'];

        $taxi_type = $rlt['taxi_type_name'];

        $taxi_reg_no = $rlt['taxi_reg_no'];

        $admin_id = $rlt['admin_id'];
        
        $billing_entity = $rlt['billing_entity'];

        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

        // $driver_name = ($rlt['driver_name'] != '' ? $rlt['driver_name'] : "NA");

        // $driver_contact = ($rlt['driver_contact'] != '' ? $rlt['driver_contact'] : "NA");

        // $taxi_reg_no = ($rlt['taxi_reg_no'] != '' ? $rlt['taxi_reg_no'] : "NA");

        $start_date = date('d-m-Y', strtotime($rlt['pickup_datetime']));

        $start_time = date('H:i', strtotime($rlt['pickup_datetime']));

        $end_date = "NA";

        $end_time = "NA";

        $end_km = "NA";

        $pickup_location = $rlt['pickup_location'];

        $drop_location = $rlt['drop_location'];

        $toll_tax = 0;

        $state_tax = 0;

        $parking = 0;

        $html = '

		<!DOCTYPE html>

	<html>

	<head>

		<title>Duty Slip</title>

		</head>

	<body>

		<div style="font-size:9px;">

				<table border="1" width="100%" cellspacing="0" cellpadding="3">

					<tbody>

						<tr align="center">

							<td colspan="4">

							    <img src="'.$email_content_details['icon'].'" width="200">

								<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Duty Voucher</p>

							</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Booking Id : </th>

							<td width="50%;">' . $booking_ref_no . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the Company: </th>

							<td width="50%;">' . $company_name . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the User | Contact number : </th>

							<td width="50%;">' . $passenger_name . ' | ' . $passenger_contact . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the Driver | Contact number : </th>

							<td width="50%;">' . $driver_name . ' | ' . $driver_contact . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Car Type | Car Registration number : </th>

							<td width="50%;">' . $taxi_type . ' | ' . $taxi_reg_no . '</td>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Date</th>

											<td width="50%" style="padding-left: 5px;">' . $start_date . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End Date</th>

											<td width="50%" style="padding-left: 5px;">' . $end_date . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Time</th>

											<td width="50%" style="padding-left: 5px;">' . $start_time . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End Time</th>

											<td width="50%" style="padding-left: 5px;">' . $end_time . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start KM</th>

											<td width="50%" style="padding-left: 5px;">' . $start_km . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End KM</th>

											<td width="50%" style="padding-left: 5px;">' . $end_km . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Pickup Location : </th>

							<td width="50%;">' . $pickup_location . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Drop Location : </th>

							<td width="50%;">' . $drop_location . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Usage : </th>

							<td width="50%;">' . $rlt['package'] . '</td>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:100%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Cancellation Charge</th>

											<td width="50%" style="padding-left: 5px;">' . number_format($rlt['cancellation_charge'], 2) . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="8" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:20%;" align="left">Comments : </th>

							<td width="80%;">' . $cancellation_reason . '</td>

						</tr>

					</tbody>

				</table>

		</div>

	</body>

	</html>';

        return $html;

    }

    function createCancellationDutySlipHTML($rlt)

    {

        $booking_ref_no = $rlt['reference_no'];

        $cancellation_reason = $rlt['cancel_reason'];

        $start_km = "NA";

        $company_name = $rlt['corporate_name'];

        $passenger_name = $rlt['Passengers'][0]['people_name'];

        $passenger_contact = $rlt['Passengers'][0]['people_contact'];

        $driver_name = $rlt['driver_name'];

        $driver_contact = $rlt['driver_contact'];

        $taxi_type = $rlt['taxi_type_name'];

        $taxi_reg_no = $rlt['taxi_reg_no'];

        // $driver_name = ($rlt['driver_name'] != '' ? $rlt['driver_name'] : "NA");

        // $driver_contact = ($rlt['driver_contact'] != '' ? $rlt['driver_contact'] : "NA");

        // $taxi_reg_no = ($rlt['taxi_reg_no'] != '' ? $rlt['taxi_reg_no'] : "NA");

        $start_date = date('d-m-Y', strtotime($rlt['pickup_datetime']));

        $start_time = date('H:i', strtotime($rlt['pickup_datetime']));

        $end_date = "NA";

        $end_time = "NA";

        $end_km = "NA";

        $pickup_location = $rlt['pickup_location'];

        $drop_location = $rlt['drop_location'];

        $toll_tax = 0;

        $state_tax = 0;

        $parking = 0;

        $html = '

		<!DOCTYPE html>

	<html>

	<head>

		<title>Duty Slip</title>

		</head>

	<body>

		<div style="font-size:9px;">

			<div class="head-img">

				<img src="https://corporate.taxivaxi.com/taxi-head-format.png">

			</div>

				<table border="1" width="100%" cellspacing="0" cellpadding="3">

					<tbody>

						<tr align="center">

							<td colspan="4">

								<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;">Duty Voucher</p>

							</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Booking Id : </th>

							<td width="50%;">' . $booking_ref_no . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the Company: </th>

							<td width="50%;">' . $company_name . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the User | Contact number : </th>

							<td width="50%;">' . $passenger_name . ' | ' . $passenger_contact . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Name of the Driver | Contact number : </th>

							<td width="50%;">' . $driver_name . ' | ' . $driver_contact . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Car Type | Car Registration number : </th>

							<td width="50%;">' . $taxi_type . ' | ' . $taxi_reg_no . '</td>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Date</th>

											<td width="50%" style="padding-left: 5px;">' . $start_date . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End Date</th>

											<td width="50%" style="padding-left: 5px;">' . $end_date . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start Time</th>

											<td width="50%" style="padding-left: 5px;">' . $start_time . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End Time</th>

											<td width="50%" style="padding-left: 5px;">' . $end_time . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Start KM</th>

											<td width="50%" style="padding-left: 5px;">' . $start_km . '</td>

										</tr>

									</tbody>

								</table>

							</th>

							<th style="width:50%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">End KM</th>

											<td width="50%" style="padding-left: 5px;">' . $end_km . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Pickup Location : </th>

							<td width="50%;">' . $pickup_location . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Drop Location : </th>

							<td width="50%;">' . $drop_location . '</td>

						</tr>

						<tr>

							<th style="width:50%;" align="left">Usage : </th>

							<td width="50%;">' . $rlt['package'] . '</td>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="3" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:100%;" align="left">

								<table border="0" width="100%" cellspacing="0" cellpadding="1">

									<tbody>

										<tr>

											<th style="width: 50%;border-right: 1px solid #444;" align="left">Cancellation Charge</th>

											<td width="50%" style="padding-left: 5px;">' . number_format($rlt['cancellation_charge'], 2) . '</td>

										</tr>

									</tbody>

								</table>

							</th>

						</tr>

					</tbody>

				</table>

				<table border="1" width="100%" cellspacing="0" cellpadding="8" style="margin-top: 15px;">

					<tbody>

						<tr>

							<th style="width:20%;" align="left">Comments : </th>

							<td width="80%;">' . $cancellation_reason . '</td>

						</tr>

					</tbody>

				</table>

		</div>

	</body>

	</html>';

        return $html;

    }

    function createBillHTML($rlt) //Taxi Bill Format

    {

        $admin_id = $rlt['admin_id'];

        $html = '

		<!DOCTYPE html>

		<html>

		<head>

		<title>' . $rlt['reference_no'] . '</title>

		</head>

		<body style="font-family: Arial;">

		<div style="font-size:9px;border-left: 2px solid #444;border-right: 2px solid #444;">

		<div>';

        if($admin_id == '12')

		    $html .= '<img src="http://corporate.taxivaxi.com/images/tp-head-format.png" width="100%">';

        else

            $html .= '<img src="http://corporate.taxivaxi.com/images/taxi-head-format.png" width="100%">';

        $html .= '</div>

		<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">

		<tbody>

		<tr align="center">

		<td colspan="4">

		<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">VOUCHER</p>

		</td>

		</tr>

		<tr>

		<td width="50%" style="border-right: 1px solid #444;">

		<table width="100%" style="">

		<tbody>

		<tr>

		<th align="left" width="40%;">BILLED BY : </th>';

        if($admin_id != '12') //Not BPTP

            $html .= '<td width="60%;">BAI Infosolutions Private Limited<br>

            1/1075/1/2 GF 4, Mehrauli<br>

            New Delhi 110030<br>

            India

            </td>';

        else

            $html .= '<td width="60%;">Parotravel Infosolutions Private Limited<br>

            908, Tower B, Global Business Park<br>

            Sector 26, Gurugram<br>

            Haryana, 122002

            </td>';

		$html .= '</tr>

		<tr>

		<th align="left" width="40%;">VOUCHER DATE : </th>

		<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>

		</tr>

		<tr>

		<th align="left" width="40%;">VOUCHER NUMBER : </th>

		<td width="60%;">' . $rlt['reference_no'] . '</td>

		</tr>

		<tr>

		<th align="left" width="40%;">GSTIN : </th>

		<td width="60%;">07AAGCB3556P1Z7</td>

		</tr>

		<tr>

		<th align="left" width="40%;">PAN Number : </th>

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

		' . $rlt['billing_address'] . '<br>

		' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '

		</td>

		</tr>

		<tr>

		<th align="left" width="40%;">GSTIN : </th>

		<td width="60%;">' . $rlt['gst_id'] . '</td>

		</tr>' . $rlt['client_booking_reference_no'];

        if ($rlt['billing_city'])

            $html .= '<tr><th align="left" width="40%;">Billing City : </th><td width="60%;">' . $rlt['billing_city'] . '</td></tr>';

        $html .= $rlt['client_po_details'] . $rlt['sac_code'] . '

		<tr><td colspan="2">&nbsp;</td></tr>

		<tr>

		<th align="left" width="40%;">Booked By : </th>

		<td width="60%;">' . $rlt['user_name'] . '</td>

		</tr>

		</tbody>

		</table>

		</td>

		</tr>

		<tr align="center">

		<td colspan="3">

		<p style="margin: 3px 0;">USAGE TYPE: <b>' . $rlt['usage_type'] . '</b></p>

		</td>

		</tr>

		<tr align="center">

		<td colspan="3">

		<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b>';

        if ($rlt['is_cancelled'] == '1') {

            $html .= '<b style="color: red"> (Cancelled) </b>';

        }

        $html .= '</p>

		</td>

		</tr>

		</tbody>

		</table>

		<div>

		<table border="0" width="50%" style="float: left;">

		<tr>

		<th align="left">Booking Date | Time</th>

		<td>' . date('d-m-Y | H:i', strtotime($rlt['booking_date'])) . '</td>

		</tr>

		<tr>

		<th align="left">Pickup Date | Time</th>

		<td>' . date('d-m-Y', strtotime($rlt['pickup_date'])) . ' | ' . $rlt['pickup_time'] . '</td>

		</tr>

		<tr>

		<th align="left">Pick-Up City | Address</th>

		<td>' . $rlt['city_name'] . ' | ' . $rlt['pickup_location'] . '</td>

		</tr>' . $rlt['travel_to'] . '

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left">Vehicle Type</th>

		<td>' . $rlt['taxi_type'] . '</td>

		</tr>

		<tr>

		<th align="left">Package</th>

		<td>' . $rlt['package_name'] . '</td>

		</tr>

		<tr>

		<th align="left">Vehicle No.</th>

		<td>' . $rlt['taxi_reg_no'] . '</td>

		</tr>

		<tr>

		<th align="left">Passenger Name</th>

		<td>' . $rlt['people_name'] . '</td>

		</tr>';

        if ($rlt['admin_id'] == '43')

            $html .= '<tr>

			<th align="left">Passenger Employee ID</th>

			<td>' . $rlt['ass_code'] . '</td>

			</tr>';

        else

            $html .= '<tr>

			<th align="left">Passenger Contact</th>

			<td>' . $rlt['people_contact'] . '</td>

			</tr>';

        $html .= '</table>

		</div>

		<div style="margin: 1% 0;">

		<table border="0" width="50%" style="float: left;">

		<tr>

		<th align="left" width="49%">' . $rlt['base_package_heading'] . '</th>

		<td>' . $rlt['base_package'] . '</td>

		</tr>

		<tr>

		<th align="left">' . $rlt['base_package_charge_heading'] . '</th>

		<td>' . $rlt['base_package_charge'] . '</td>

		</tr>

		<tr>

		<th align="left">' . $rlt['driver_allowance_heading'] . '</th>

		<td>' . $rlt['night_rate'] . '</td>

		</tr>

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left" width="70%">Extra Km Charge: [In INR per Kms]</th>

		<td>' . $rlt['km_rate'] . '</td>

		</tr>' . $rlt['extra_day_html'] . '

		</table>

		<p style="font-size: 7px;padding-left: 4px;">**Fare Terms and Conditions Apply As Applicbale</p>

		</div>

		<div style="margin: 1% 0;">

		<table border="0" width="50%" style="float: left;">

		' . $rlt['total_hrs_usage_html'] . '

		<tr>

		<th align="left">Allowed KMs</th>

		<td>' . $rlt['allowed_kms'] . '</td>

		</tr>

		<tr>

		<th align="left">Total Kms Usage [In Kms]</th>

		<td>' . $rlt['kms_done'] . '</td>

		</tr>

		<tr>

		<th align="left">Extra Kms [In Kms]</th>

		<td>' . $rlt['extra_kms'] . '</td>

		</tr>

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left" width="70%">Base Package Charge [In INR]</th>

		<td>' . $rlt['base_rate'] . '</td>

		</tr>' . $rlt['cancellation_html'] . '

		<tr>

		<th align="left">Total Extra KMs Charge [In INR]</th>

		<td>' . $rlt['extra_kms_charge'] . '</td>

		</tr>' . $rlt['extra_hour_charge_html'] . '

		<tr>

		<th align="left">Total Driver Allowance [In INR]</th>

		<td>' . $rlt['driver'] . '</td>

		</tr>

		</table>

		</div>

		<div>

		<table border="0" width="50%" style="float: right;">

		<tr>

		<th align="left" width="70%">Others: Toll, Parking, MCD Etc. [In INR]</th>

		<td>' . $rlt['extras'] . '</td>

		</tr>' . $rlt['refreshment'] . '

		<tr></tr>

		<tr>

		<th align="left">Total Taxable [In INR]</th>

		<td>' . $rlt['total_ex_tax'] . '</td>

		</tr>

		<tr>

		<th align="left">Total Non Taxable [In INR]</th>

		<td>' . $rlt['non_taxable'] . '</td>

		</tr>' . $rlt['gst_html'] . '

		<tr>

		<th align="left" style="font-size: 11px;"><b>Advance Paid</b></th>

		<td style="font-size: 11px;"><b>INR ' . $rlt['advance_paid'] . '</b></td>

		</tr>'.$rlt['mgmt_fee'].'

		<tr>

		<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>

		<td style="font-size: 11px;"><b>INR ' . $rlt['sub_total'] . '</b></td>

		</tr>

		</table>

		</div>

		<div style="padding-top: 20px;clear: both;">

		<table border="0" cellpadding="2" cellspacing="0" width="100%">

		<tr>';

        if($admin_id == '12')

		    $html .= '<td style="border-top: 2px solid #444;border-bottom: 2px solid #444;">For Parotravel Infosolutions Private Ltd</td>';

        else

            $html .= '<td style="border-top: 2px solid #444;border-bottom: 2px solid #444;">For BAI Infosolutions Private Ltd</td>';

		$html .= '</tr>

		<tr>

		<td style="height: 40px;"></td>

		</tr>

		<tr>

		<td style="border-bottom: 2px solid #444;">Authorized Signatory</td>

		</tr>

		</table>

		</div>

		</div>

		</body>

		</html>';

        return $html;

    }

    function createCotravBillHTML($rlt) //Taxi Bill Format

    {

        $admin_id = $rlt['admin_id'];

        $html = '

		<!DOCTYPE html>

		<html>

		<head>

		<title>' . $rlt['reference_no'] . '</title>

		</head>

		<body style="font-family: Arial;">

		<div style="font-size:9px;border-left: 2px solid #444;border-right: 2px solid #444;">

		<div>';

        if($admin_id == '12')

		    $html .= '<img src="http://corporate.taxivaxi.com/images/tp-head-format.png" width="100%">';

        else

            $html .= '<img src="https://corporate.taxivaxi.com/image/cotrav_main_header.png" width="100%">';

        $html .= '</div>

		<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">

		<tbody>

		<tr align="center">

		<td colspan="4">

		<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">VOUCHER</p>

		</td>

		</tr>

		<tr>

		<td width="50%" style="border-right: 1px solid #444;">

		<table width="100%" style="">

		<tbody>

		<tr>

		<th align="left" width="40%;">BILLED BY : </th>';

        if($admin_id != '12') //Not BPTP

            $html .= '<td width="60%;">BAI Infosolutions Private Limited<br>

            1/1075/1/2 GF 4, Mehrauli<br>

            New Delhi 110030<br>

            India

            </td>';

        else

            $html .= '<td width="60%;">Parotravel Infosolutions Private Limited<br>

            908, Tower B, Global Business Park<br>

            Sector 26, Gurugram<br>

            Haryana, 122002

            </td>';

		$html .= '</tr>

		<tr>

		<th align="left" width="40%;">VOUCHER DATE : </th>

		<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>

		</tr>

		<tr>

		<th align="left" width="40%;">VOUCHER NUMBER : </th>

		<td width="60%;">' . $rlt['reference_no'] . '</td>

		</tr>

		<tr>

		<th align="left" width="40%;">GSTIN : </th>

		<td width="60%;">07AAGCB3556P1Z7</td>

		</tr>

		<tr>

		<th align="left" width="40%;">PAN Number : </th>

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

		' . $rlt['billing_address'] . '<br>

		' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '

		</td>

		</tr>

		<tr>

		<th align="left" width="40%;">GSTIN : </th>

		<td width="60%;">' . $rlt['gst_id'] . '</td>

		</tr>' . $rlt['client_booking_reference_no'];

        if ($rlt['billing_city'])

            $html .= '<tr><th align="left" width="40%;">Billing City : </th><td width="60%;">' . $rlt['billing_city'] . '</td></tr>';

        $html .= $rlt['client_po_details'] . $rlt['sac_code'] . '

		<tr><td colspan="2">&nbsp;</td></tr>

		<tr>

		<th align="left" width="40%;">Booked By : </th>

		<td width="60%;">' . $rlt['user_name'] . '</td>

		</tr>

		</tbody>

		</table>

		</td>

		</tr>

		<tr align="center">

		<td colspan="3">

		<p style="margin: 3px 0;">USAGE TYPE: <b>' . $rlt['usage_type'] . '</b></p>

		</td>

		</tr>

		<tr align="center">

		<td colspan="3">

		<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b>';

        if ($rlt['is_cancelled'] == '1') {

            $html .= '<b style="color: red"> (Cancelled) </b>';

        }

        $html .= '</p>

		</td>

		</tr>

		</tbody>

		</table>

		<div>

		<table border="0" width="50%" style="float: left;">

		<tr>

		<th align="left">Booking Date | Time</th>

		<td>' . date('d-m-Y | H:i', strtotime($rlt['booking_date'])) . '</td>

		</tr>

		<tr>

		<th align="left">Pickup Date | Time</th>

		<td>' . date('d-m-Y', strtotime($rlt['pickup_date'])) . ' | ' . $rlt['pickup_time'] . '</td>

		</tr>

		<tr>

		<th align="left">Pick-Up City | Address</th>

		<td>' . $rlt['city_name'] . ' | ' . $rlt['pickup_location'] . '</td>

		</tr>' . $rlt['travel_to'] . '

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left">Vehicle Type</th>

		<td>' . $rlt['taxi_type'] . '</td>

		</tr>

		<tr>

		<th align="left">Package</th>

		<td>' . $rlt['package_name'] . '</td>

		</tr>

		<tr>

		<th align="left">Vehicle No.</th>

		<td>' . $rlt['taxi_reg_no'] . '</td>

		</tr>

		<tr>

		<th align="left">Passenger Name</th>

		<td>' . $rlt['people_name'] . '</td>

		</tr>';

        if ($rlt['admin_id'] == '43')

            $html .= '<tr>

			<th align="left">Passenger Employee ID</th>

			<td>' . $rlt['ass_code'] . '</td>

			</tr>';

        else

            $html .= '<tr>

			<th align="left">Passenger Contact</th>

			<td>' . $rlt['people_contact'] . '</td>

			</tr>';

        $html .= '</table>

		</div>

		<div style="margin: 1% 0;">

		<table border="0" width="50%" style="float: left;">

		<tr>

		<th align="left" width="49%">' . $rlt['base_package_heading'] . '</th>

		<td>' . $rlt['base_package'] . '</td>

		</tr>

		<tr>

		<th align="left">' . $rlt['base_package_charge_heading'] . '</th>

		<td>' . $rlt['base_package_charge'] . '</td>

		</tr>

		<tr>

		<th align="left">' . $rlt['driver_allowance_heading'] . '</th>

		<td>' . $rlt['night_rate'] . '</td>

		</tr>

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left" width="70%">Extra Km Charge: [In INR per Kms]</th>

		<td>' . $rlt['km_rate'] . '</td>

		</tr>' . $rlt['extra_day_html'] . '

		</table>

		<p style="font-size: 7px;padding-left: 4px;">**Fare Terms and Conditions Apply As Applicbale</p>

		</div>

		<div style="margin: 1% 0;">

		<table border="0" width="50%" style="float: left;">

		' . $rlt['total_hrs_usage_html'] . '

		<tr>

		<th align="left">Allowed KMs</th>

		<td>' . $rlt['allowed_kms'] . '</td>

		</tr>

		<tr>

		<th align="left">Total Kms Usage [In Kms]</th>

		<td>' . $rlt['kms_done'] . '</td>

		</tr>

		<tr>

		<th align="left">Extra Kms [In Kms]</th>

		<td>' . $rlt['extra_kms'] . '</td>

		</tr>

		</table>

		<table border="0" width="50%">

		<tr>

		<th align="left" width="70%">Base Package Charge [In INR]</th>

		<td>' . $rlt['base_rate'] . '</td>

		</tr>' . $rlt['cancellation_html'] . '

		<tr>

		<th align="left">Total Extra KMs Charge [In INR]</th>

		<td>' . $rlt['extra_kms_charge'] . '</td>

		</tr>' . $rlt['extra_hour_charge_html'] . '

		<tr>

		<th align="left">Total Driver Allowance [In INR]</th>

		<td>' . $rlt['driver'] . '</td>

		</tr>

		</table>

		</div>

		<div>

		<table border="0" width="50%" style="float: right;">

		<tr>

		<th align="left" width="70%">Others: Toll, Parking, MCD Etc. [In INR]</th>

		<td>' . $rlt['extras'] . '</td>

		</tr>' . $rlt['refreshment'] . '

		<tr></tr>

		<tr>

		<th align="left">Total Taxable [In INR]</th>

		<td>' . $rlt['total_ex_tax'] . '</td>

		</tr>

		<tr>

		<th align="left">Total Non Taxable [In INR]</th>

		<td>' . $rlt['non_taxable'] . '</td>

		</tr>' . $rlt['gst_html'] . '

		<tr>

		<th align="left" style="font-size: 11px;"><b>Advance Paid</b></th>

		<td style="font-size: 11px;"><b>INR ' . $rlt['advance_paid'] . '</b></td>

		</tr>'.$rlt['mgmt_fee'].'

		<tr>

		<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>

		<td style="font-size: 11px;"><b>INR ' . $rlt['sub_total'] . '</b></td>

		</tr>

		</table>

		</div>

		<div style="padding-top: 20px;clear: both;">

		<table border="0" cellpadding="2" cellspacing="0" width="100%">

		<tr>';

        if($admin_id == '12')

		    $html .= '<td style="border-top: 2px solid #444;border-bottom: 2px solid #444;">For Parotravel Infosolutions Private Ltd</td>';

        else

            $html .= '<td style="border-top: 2px solid #444;border-bottom: 2px solid #444;">For BAI Infosolutions Private Ltd</td>';

		$html .= '</tr>

		<tr>

		<td style="height: 40px;"></td>

		</tr>

		<tr>

		<td style="border-bottom: 2px solid #444;">Authorized Signatory</td>

		</tr>

		</table>

		</div>

		</div>

		</body>

		</html>';

        return $html;

    }

    public function createPDF($rlt, $html)

    {

        // $reference_no = $rlt['reference_no'];

        $reference_no = time();

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information

        $pdf->SetCreator(PDF_CREATOR);

        $pdf->SetAuthor($rlt['TaxiVaxi']);

        $pdf->SetTitle($reference_no);

        $pdf->SetSubject($reference_no);

        $pdf->SetKeywords('');

        // remove default header / footer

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

        // set some language - dependent strings (optional)

        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {

            require_once (dirname(__FILE__) . '/lang/eng.php');

            $pdf->setLanguageArray($l);

        }

        // echo dirname(__FILE__); die;

        // ---------------------------------------------------------

        // set default font subsetting mode

        $pdf->setFontSubsetting(true);

        // Set font

        // dejavusans is a UTF - 8 Unicode font, if you only need to

        // print standard ASCII chars, you can use core fonts like

        // helvetica or times to reduce file size.

        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page

        // This method has several options, check the source code documentation for more information.

        $pdf->AddPage();

        // set text shadow effect

        // $pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));

        // Set some content to print

        // Print text using writeHTMLCell()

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

        $output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/bills/";

        // $output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\sxlsx\\bills\\";

        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        // ============================================================+

        // END OF FILE

        // ============================================================+

        $pdf_url = BASE_URL_IMG . "bills/" . $reference_no . '.pdf';

        return $pdf_url;

    }

    public function createDutyPDF($rlt, $html)

    {

        $reference_no = $rlt['reference_no'];

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // set document information

        $pdf->SetCreator(PDF_CREATOR);

        $pdf->SetAuthor($rlt['TaxiVaxi']);

        $pdf->SetTitle($reference_no);

        $pdf->SetSubject($reference_no);

        $pdf->SetKeywords('');

        // remove default header / footer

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

        // set some language - dependent strings (optional)

        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {

            require_once (dirname(__FILE__) . '/lang/eng.php');

            $pdf->setLanguageArray($l);

        }

        // echo dirname(__FILE__); die;

        // ---------------------------------------------------------

        // set default font subsetting mode

        $pdf->setFontSubsetting(true);

        // Set font

        // dejavusans is a UTF - 8 Unicode font, if you only need to

        // print standard ASCII chars, you can use core fonts like

        // helvetica or times to reduce file size.

        $pdf->SetFont('dejavusans', '', 10, '', true);

        // Add a page

        // This method has several options, check the source code documentation for more information.

        $pdf->AddPage();

        $pdf->writeHTML($html, true, false, true, false, '');

        // ---------------------------------------------------------

        // Close and output PDF document

        // This method has several options, check the source code documentation for more information.

        $output_path = getcwd();

        $pos = strrpos($output_path, "/images");

        $output_path = substr($output_path, 0, $pos + 1);

        $output_path = BASE_IMG_PATH . "/duty_slips/";

        // $output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\sxlsx\\bills\\";

        $pdf->Output($output_path . $reference_no . '.pdf', 'F');

        // ============================================================+

        // END OF FILE

        // ============================================================+

        $pdf_url = BASE_URL_IMG . "duty_slips/" . $reference_no . '.pdf';

        return $pdf_url;

    }

    private function saveBillPDF()

    {

        $token_id = $this->_request['access_token'];

        // $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $bill_id = $this->_request['bill_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no,b.ass_code,b.tour_type,c.name `city_name`,r.package_name, r.base_rate `base_package_charge`, r.kms `base_kms`, r.night_rate, tt.name `taxi_type`,b.pickup_location,b.drop_location,b.drop_city_name,b.booking_date,b.pickup_datetime, b.driver_name, b.driver_contact, b.taxi_reg_no, u.user_name, u.user_contact, p.people_name, p.people_contact, p.people_cid,

				i.pickup_date, i.pickup_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.total_ex_tax,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.tax_rate,i.sub_total, i.igst_rate, i.cgst_rate, i.sgst_rate, i.igst, i.cgst, i.sgst,i.refreshment, i.is_cancelled, i.cancelled_date, i.cancellation_rate, i.cancellation_charge,

				bills.po_number, bills.po_date,

				bills.bill_reference_no, bills.created_at `bill_date`, bills.advance_paid, bills.bill_amount, bills.bill_type, bills.billing_entity,

				be.entity_name, be.gst_id `entity_gst_id`, be.address_1, be.address_2, be.address_3, be.contact_name, be.contact_no, be.billing_company_name,be.billing_city,

				a.billing_name, a.billing_address_line1,a.billing_address_line2, a.billing_address_line3,a.contact_name, a.contact_no, a.billing_state_id, a.gst_id, b.admin_id,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from user_bookings `ub`

				left join bookings `b` on ub.booking_id = b.id

				left join users `u` on ub.user_id = u.id

				left join people_bookings `pb` on pb.booking_id = b.id

				left join people `p` on pb.people_id = p.id

				left join cities `c` on b.city_id = c.id

				left join rates `r` on b.rate_id = r.id

				left join taxi_types `tt` on tt.id = b.taxi_type_id

				left join admins `a` on a.id = b.admin_id

				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				left join invoice `i` on i.booking_id = b.id

				left join bills on i.bill_id = bills.id

				left join billing_entities `be` on be.admin_id = a.id and bills.billing_entity = be.entity_name

				where b.is_invoice = 1 and i.bill_id = '$bill_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $sms_sender_id = $rlt['sms_sender_id'];

                $is_whatsapp_sent = $rlt['is_whatsapp_sent'];

                $is_sms_sent = $rlt['is_sms_sent'];

                if ($rlt['bill_type'] == '1') {

                    $rlt['usage_type'] = 'Local Taxi';

                    $rlt['base_package_heading'] = 'Base Package';

                    $rlt['base_package'] = $rlt['allowed_hrs'] . 'hrs | ' . $rlt['allowed_kms'] . 'kms';

                    $rlt['base_package_charge_heading'] = 'Base Package Charge (INR)';

                    $rlt['travel_to'] = '';

                    $rlt['driver_allowance_heading'] = 'Driver Allowance (INR)';

                    $rlt['extra_day_html'] = '<tr><th align="left">Extra Hours Charge: [In INR per Hour]</th><td>' . $rlt['hour_rate'] . '</td></tr>';

                    $rlt['total_hrs_usage_html'] = '<tr><th align="left" width="49%">Total Hours Usage [In No. of Hours]</th><td>' . $rlt['hours_done'] . '</td></tr>

					<tr><th align="left" width="49%">Allowed Hours</th><td>' . $rlt['allowed_hrs'] . '</td></tr>';

                    $rlt['extra_hour_charge_html'] = '<tr><th align="left">Total Extra Hours Charge [In INR]</th><td>' . $rlt['extra_hours_charge'] . '</td></tr>';

                } elseif ($rlt['bill_type'] == '2') {

                    $rlt['usage_type'] = 'Outstation Taxi';

                    $rlt['package_name'] = $rlt['package_name'] . ' | ' . $rlt['hours_done'] . ' days';

                    $rlt['base_package_heading'] = 'Base Package (Per Day)';

                    $rlt['base_package'] = '1 day | ' . $rlt['base_kms'] . 'kms';

                    $rlt['base_package_charge_heading'] = 'Base Package Charge (INR Per day)';

                    $rlt['travel_to'] = '<tr><th align="left">Travel To</th><td>' . $rlt['drop_city_name'] . '</td></tr>';

                    $rlt['driver_allowance_heading'] = 'Driver Allowance (In INR per Day)';

                    $rlt['extra_day_html'] = '<tr><th align="left">Extra Day Charge: [In INR per Day]</th><td>' . $rlt['base_package_charge'] . '</td></tr>

					<tr><th align="left">(Every Extra Day include min ' . $rlt['base_kms'] . ' Kms)</th><td>&nbsp;</td></tr>';

                    $rlt['total_hrs_usage_html'] = '<tr><th align="left" width="49%">Total Days Usage [In No. of Days]</th><td>' . $rlt['hours_done'] . '</td></tr>';

                    $rlt['extra_hour_charge_html'] = '';

                }

                $gst_id = '';

                if (! $rlt['entity_gst_id'])

                    $gst_id = $rlt['gst_id'];

                else

                    $gst_id = $rlt['entity_gst_id'];

                if ($gst_id == '') {

                    $response = array(

                        'success' => "0",

                        'error' => 'GST ID Not available for the selected entity'

                    );

                    $this->response($this->json($response), 200);

                }

                $gst_code = substr($gst_id, 0, 2);

                $rlt['gst_id'] = $gst_id;

                if ($gst_code == '07' || $gst_code == 'NA') // Delhi

                {

                    $tax = $rlt['tax'];

                    $tax_rate = $rlt['tax_rate'];

                    $cgst = $tax / 2;

                    $sgst = $tax / 2;

                    if ($tax_rate == 0) {

                        $cgst = $cgst . ' (Exempted)';

                        $sgst = $sgst . ' (Exempted)';

                    }

                    $cgst_rate = number_format($tax_rate / 2, 2);

                    $sgst_rate = number_format($tax_rate / 2, 2);

                    $rlt['gst_html'] = '<tr><th align="left">CGST [' . $cgst_rate . '%]</th><td>' . $cgst . '</td></tr><tr><th align="left">SGST [' . $sgst_rate . '%]</th><td>' . $sgst . '</td></tr><tr>

					<th align="left">IGST</th><td>NA</td></tr>';

                } else {

                    $tax = $rlt['tax'];

                    $tax_rate = $rlt['tax_rate'];

                    $igst = $tax;

                    if ($tax_rate == 0) {

                        $igst = $igst . ' (Exempted)';

                    }

                    $igst_rate = number_format($tax_rate, 2);

                    $rlt['gst_html'] = '<tr><th align="left">CGST</th><td>NA</td></tr><tr><th align="left">SGST</th><td>NA</td></tr><tr>

					<th align="left">IGST [' . $igst_rate . '%]</th><td>' . $igst . '</td></tr>';

                }

                // Billing Address

                $billing_address = '';

                if ($rlt['address_1']) {

                    $billing_address = $rlt['address_1'] . "<br>" . $rlt['address_2'] . "<br>" . $rlt['address_3'];

                } else {

                    $billing_address = $rlt['billing_address_line1'] . "<br>" . $rlt['billing_address_line2'] . "<br>" . $rlt['billing_address_line3'];

                }

                if ($billing_address == '') {

                    $response = array(

                        'success' => "0",

                        'error' => 'Please add billing address for Entity'

                    );

                    $this->response($this->json($response), 200);

                }

                $rlt['billing_address'] = $billing_address;

                $ref_no = $rlt['reference_no'];

                $rlt['billing_entity'] = $rlt['billing_company_name'];

                if (! $rlt['billing_entity'])

                    $rlt['billing_entity'] = $rlt['billing_name'];

                $rlt['client_booking_reference_no'] = '';

                if ($rlt['admin_id'] == '18' || $rlt['admin_id'] == '41') // If Godrej & Fractal, add Booking Ref No.

                {

                    $rlt['client_booking_reference_no'] = '<tr>

					<th align="left" width="20%;">Booking Ref # : </th>

					<td width="60%;">' . $rlt['ass_code'] . '</td>

					</tr>';

                }

                $rlt['client_po_details'] = '';

                if ($rlt['po_number']) // If PO number

                {

                    $rlt['client_po_details'] = '<tr>

					<th align="left" width="20%;">PO # : </th>

					<td width="60%;">' . $rlt['po_number'] . '</td>

					</tr>

					<tr>

					<th align="left" width="20%;">PO Date : </th>

					<td width="60%;">' . date('d-M-Y', strtotime($rlt['po_date'])) . '</td>

					</tr>';

                }

                $rlt['sac_code'] = '';

                if ($rlt['admin_id'] == '24' || $rlt['admin_id'] == '6') // If HCL OR NIKON, add SAC Code

                {

                    $rlt['sac_code'] = '<tr>

					<th align="left" width="20%;">SAC Code : </th>

					<td width="60%;">996412</td>

					</tr>';

                }

                if($rlt['admin_id'] == '56' || $rlt['admin_id'] == '12') //If Kama and BPTP

                {

                    $rlt['non_taxable'] = 0;

                    $rlt['total_ex_tax'] = $rlt['total_ex_tax'] + $rlt['extras'];

                }

                else

                {

                    $rlt['non_taxable'] = floatval($rlt['extras']) + floatval($rlt['refreshment']);

                }

                $rlt['mgmt_fee'] = '';

                if($rlt['taxivaxi_charge'] > 0)

                {

                    $rlt['mgmt_fee'] = '<tr><th align="left" width="70%">Management Fee [In INR]</th>'

                            . '<td>' . $rlt['taxivaxi_charge'] . '</td></tr>'

                            . '<tr><th align="left" width="70%">Tax On Management Fee [In INR]</th>'

                            . '<td>' . $rlt['taxivaxi_tax_charge'] . '</td></tr>';

                }

                else

                     $rlt['mgmt_fee'] = '';

                if ($rlt['refreshment'] != 0) {

                    $rlt['refreshment'] = '<tr>

					<th align="left" width="70%">Refreshment: Snacks, Water, Etc. [In INR]</th>

					<td>' . $rlt['refreshment'] . '</td>

					</tr>';

                } else

                    $rlt['refreshment'] = '';

                $rlt['cancellation_html'] = '';

                if ($rlt['is_cancelled'] == '1') {

                    $rlt['cancellation_html'] .= '<tr><th align="left">Cancellation Rate</th><td>' . $rlt['cancellation_rate'] . '%</td></tr>';

                    $rlt['cancellation_html'] .= '<tr><th align="left">Cancellation Charge [In INR]</th><td>' . $rlt['cancellation_charge'] . '</td></tr>';

                }

                if ($sms_sender_id == 'COTRAV'){

                    $bill_html = $this->createCotravBillHTML($rlt);

                }else{

                    $bill_html = $this->createBillHTML($rlt);

                }

                $filename = BASE_IMG_PATH . "bills/" . $ref_no . ".pdf";

                $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');

	            $api_response = $a2p_client->wkhtmltopdf_from_html($bill_html, $inline = true, $filename);

	            $api_response = json_decode(json_encode($api_response), TRUE);

	            $pdf_url = $api_response['pdf'];

	            downloadFile($pdf_url, BASE_IMG_PATH . "bills/", $ref_no . ".pdf");

	            $pdf_url = BASE_URL_IMG . "bills/" . $ref_no . ".pdf";

                //$filename = $this->createPDF($rlt,$bill_html);

                sleep(2); // Wait for 2 seconds to save the file.

                $result = array(

                    'access_token' => $token_id,

                    'bill_file' => $filename,

                    'bill_reference_no' => $ref_no

                );

                $success = array(

                    'success' => "1",

                    'message' => "",

                    'error' => "",

                    "response" => $result

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'Problem in Generating PDF'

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

    private function addDutySlip()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        // Request Parameters

        $booking_id = $this->_request['booking_id'];

        /*

         * $img_string = $this->_request['img_string'];

         * $img_ext = $this->_request['img_ext'];

         */

        $image_url = $this->_request['image_url'];

        try {

            /*

             * $img_name = $this->save_image($img_string,$img_ext,'duty_slips',$booking_id);

             * $image_url = BASE_URL_IMG."images/duty_slips/".$img_name;

             */

            $query = "update bookings set duty_slip = '$image_url' where id = '$booking_id'";

            mysqli_query($this->db, $query);

            $result = array(

                'booking_id' => $booking_id,

                'image' => $image_url

            );

            $result = array(

                'access_token' => $token_id,

                'booking' => $result

            );

            $success = array(

                'success' => "1",

                'message' => "Duty Slip added successfully",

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

    private function olaBook()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "select * from bookings where is_deleted = 0 and id='$booking_id'");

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

						where b.is_deleted = 0 and b.id = '$booking_id' ");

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

                    for ($i = 1; $i <= 1; $i ++) {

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

                    for ($i = 1; $i <= 1; $i ++) {

                        $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned",$mail_body,"",'cab@cotrav.co',"","","");
                    }

                    // Communicate to all employees

                    $sqlt = mysqli_query($this->db, "SELECT

						p.people_cid, p.people_name, p.people_email, p.people_contact

						from people_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);
                        $this->sendAsyncEmail("sendEmail",$resultt['people_email'], $booking_details['reference_no'] . " - " . $company_name . " Booking Assigned",$mail_body,"",'cab@cotrav.co',"","","");

                    }

                    // SMS to spoc

                    $m = "Dear " . $booking_details['name'] . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_number . ")\nTaxi: " . $car_model . " (" . $cab_number . ")\nCRN: " . $crn . "\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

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

                        $m = "Dear " . $n . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_number . ")\nTaxi: " . $car_model . " (" . $cab_number . ")\nCRN: " . $crn . "\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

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

    private function olaCancelbook()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "select * from bookings where  is_deleted = 0 and id='$booking_id'");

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

    public function getRadioEstimates()

    {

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

    private function assignRadioBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $reference_no = $this->_request['reference_no'];

        $operator_id = $this->_request['operator_id'];

        $sqlo = mysqli_query($this->db, "SELECT *

			from operators

			where id = '$operator_id'");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $operator_name = $resulto['operator_name'];

        $operator_contact = $resulto['operator_contact'];

        $operator_email = $resulto['operator_email'];

        $driver_name = $this->_request['driver_name'];

        $driver_contact = $this->_request['driver_contact'];

        $taxi_type_name = $this->_request['taxi_type_name'];

        $taxi_reg_no = $this->_request['taxi_reg_no'];

        $taxi_model_name = $this->_request['taxi_model_name'];

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];

        $sms_nodes = array();

        try {

            mysqli_query($this->db, "UPDATE bookings SET

				external_reference_no='$reference_no', operator_id='$operator_id',

				operator_name='$operator_name', operator_email='$operator_email', operator_contact='$operator_contact',

				driver_name='$driver_name',

				driver_contact='$driver_contact', taxi_type_name='$taxi_type_name',

				taxi_reg_no = '$taxi_reg_no', taxi_model_name='$taxi_model_name', is_assign = 1,

				status_auth_taxivaxi = 3,

				status = 'Assigned', assign_date=now() where id='$booking_id'");

            $sqlb = mysqli_query($this->db, "SELECT

				b.*,

				r.package_name,

				a.contact_name `tcs_name`, a.contact_no `tcs_no`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from bookings `b`

				left join rates `r` on b.rate_id = r.id

				left join admins `a` on b.admin_id = a.id

                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where  b.is_deleted = 0 and b.id = '$booking_id' ");

            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            // For sms to tcs

            $booking_details['tcs_name'] = $resultb['tcs_name'];

            $booking_details['tcs_no'] = $resultb['tcs_no'];

            // Generete common varialble for email

            // $pickup_datetime = date();

            $booking_details['id'] = $resultb['id'];

            $booking_details['reference_no'] = $resultb['reference_no'];

            $sms_sender_id = $resultb['sms_sender_id'];

            $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

            $is_sms_sent = $resultb['is_sms_sent'];

            $booking_details['booking_id'] = $resultb['reference_no'];

            $booking_details['pickup_location'] = $resultb['pickup_location'];

            $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
            
            $billing_entity = $resultb['billing_entity'];

            $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

            $tour_type = $resultb['tour_type'];

            if ($tour_type == '0') {

                $booking_details['trip'] = 'Radio Taxi';

            } elseif ($tour_type == '1') {

                $booking_details['trip'] = 'Local Package';

            } else {

                $booking_details['trip'] = 'Outstation';

            }

            if ($tour_type == '0') {

                $booking_details['package'] = 'Pick-Drop';

            } elseif ($tour_type == '1') {

                $booking_details['package'] = $resultb['package_name'];

            } else {

                $booking_details['package'] = $resultb['days'] . " Days";

            }

            if ($tour_type == '0') {

                $booking_details['taxi_model_name'] = 'Sedan';

            }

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

            for ($i = 1; $i <= 1; $i ++) {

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

            $oes = array();

            $i = 0;

            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                $e_id = $resultt['people_cid'];

                $n = $resultt['people_name'];

                $c = $resultt['people_contact'];

                $e = $resultt['people_email'];

                $oes[] = $resultt;

                if ($i == 0)

                    $oe_names .= $resultt['people_name'];

                else

                    $oe_names .= ', ' . $resultt['people_name'];

                $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                $i ++;

            }

            // Communicate to all spocs

            if ($send_email == '1') {

                for ($i = 1; $i <= 1; $i ++) {

                    if ($sms_sender_id == 'TXIVXI'){

                        // $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);

                        $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');

                         $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | " . "Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        // $mail_body = assignMailToSpoc($booking_details, $i, $user_details, $employee_details);

                        $mail_body = cttaxiBookingAssignedSpoc($booking_details, $user_details, $employee_details, $oes, 'spoc',$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | " . "Taxi Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

            }

            // Communicate to all employees

            if ($send_email == '1') {

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    if ($sms_sender_id == 'TXIVXI'){

                        // $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);

                        $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $resultt['people_name']);

                        $this->sendAsyncEmail("sendEmail",$resultt['people_email'], $booking_details['reference_no'] . " | " . "Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        // $mail_body = assignMailToEmployee($booking_details, $i, $user_details, $employee_details);

                        $mail_body = cttaxiBookingAssignedEmployee($booking_details, $user_details, $employee_details, $oes, 'oe', $resultt['people_name'],$email_content_details);

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'], $booking_details['reference_no'] . " | " . "Taxi Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

            }

            if ($send_sms == '1') {

                // SMS to SPOC

                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Assign Details | Radio"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                        'driver_name' => $driver_name,

                        'driver_no' => $driver_contact,

                        'taxi_name' => $taxi_model_name,

                        'taxi_no' => $taxi_reg_no,

                        'number' => TAXIVAXI_RADIO_NUMBER

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // $m = "Dear " . $booking_details['name'] . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_contact . ")\nTaxi: " . $taxi_model_name . " (" . $taxi_reg_no . ")\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                // sendESMS($booking_details['user_contact'], $m);

                // SMS to all Employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $n = $resultt['people_name'];

                    if ($sms_sender_id == 'TXIVXI'){

                        $template_name = "Assign Details | Radio"; 

                        $placeholders = [

                            'name' => $n,

                            'reference_no' => $booking_details['reference_no'],

                            'driver_name' => $driver_name,

                            'driver_no' => $driver_contact,

                            'taxi_name' => $taxi_model_name,

                            'taxi_no' => $taxi_reg_no,

                            'number' => TAXIVAXI_RADIO_NUMBER

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $resultt['people_contact'],

                            'placeholders' => $placeholders

                        ];

                    }

                    // $m = "Dear " . $n . ",\n\nFor your booking with id " . $booking_details['reference_no'] . ".\nDriver: " . $driver_name . " (" . $driver_contact . ")\nTaxi: " . $taxi_model_name . " (" . $taxi_reg_no . ")\n\nPlease call at " . TAXIVAXI_RADIO_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                    // sendSMS($resultt['people_contact'], $m);

                }

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to driver

                    $sqlt = mysqli_query($this->db, "SELECT

                        p.people_cid, p.people_name, p.people_email, p.people_contact

                        from people_bookings `pb`

                        left join people `p` on pb.people_id = p.id

                        where pb.booking_id = '$booking_id' LIMIT 1");

                    $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

                    $m = "Booking from TaxiVaxi.\nBooking Id: " . $booking_details['reference_no'] . "\nCar Type: " . $booking_details['taxi_type_name'] . "\nPackage: " . $booking_details['trip'] . "\nUse: " . $booking_details['package'] . "\nFrom: " . $booking_details['pickup_location'] . "\nTime: " . date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])) . "\nGuest: " . $resulttmp['people_name'] . "-" . $resulttmp['people_contact'] . "\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

                    // sendESMS($driver_contact, $m);

                }

            }

            // Insert Assign Log

            mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_name, driver_contact, taxi_reg_no, operator_id, external_ref_no) VALUES ('$booking_id','$admin_id','$driver_name','$driver_contact','$taxi_reg_no','$operator_id','$reference_no')");

            if($is_sms_sent){

                newsmstemplatefunction($sms_nodes,$sms_sender_id);

            }

            $success = array(

                'success' => "1",

                "error" => "",

                "response" => 'Booked Successfully with Ref No:CRN' . $reference_no . '!!'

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

    // ----------------------------------Bookings - Company Admin------------------------------//

    private function getAllAdminTaxiBookings()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $pending_invoices = array();

        try {

            $query = "CALL `AllAdminTaxiBookings`($admin_id)";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    // $rlt_id = $rlt['id'];

                    // $queryrate = "Select r.package_name as rate_name from rates `r` left join bookings `b` on b.rate_id = r.id where b.id = '$rlt_id' ";

                    // $sqlrate = mysqli_query($this->db, $queryrate);

                    // $rltrate = mysqli_fetch_array($sqlrate, MYSQLI_ASSOC);

                    // $rlt['rate_name'] = $rltrate['rate_name'];

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_user'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';
                    $rlt['is_cancel_request_raised'] = '0';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':

                            {

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':

                            {

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':

                            {

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':

                            {

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                    }

                    $pickup_datetime = $rlt['pickup_datetime'];

                    if (($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;
                            case '9':

                                $rlt['booking_type'] = 'pending_billing_approval';

                                break;

                        }

                    }elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;
                            case '9':

                                $rlt['booking_type'] = 'pending_billing_approval';

                                break;

                        }

                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['tour_type'] == '0')

                        $rlt['tour_type'] = 'Radio';

                    elseif ($rlt['tour_type'] == '1')

                        $rlt['tour_type'] = 'Local';

                    else

                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    
                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }

                    array_push($result, $rlt);

                }

                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    $extra_result = mysqli_store_result($this->db);
                    if ($extra_result) {
                        mysqli_free_result($extra_result);
                    }
                }

                $booking_ids = array();
                foreach ($result as $booking_row) {
                    if (isset($booking_row['id']) && intval($booking_row['id']) > 0) {
                        $booking_ids[intval($booking_row['id'])] = intval($booking_row['id']);
                    }
                }
                
                // set defaults first
                foreach ($result as $result_key => $booking_row) {
                    $result[$result_key]['is_cancel_request_raised'] = '0';
                    $result[$result_key]['cancel_request_raised_by_name'] = '';
                    $result[$result_key]['cancel_request_raised_at'] = '';
                    $result[$result_key]['cancel_request_reason'] = '';
                }
                
                if (count($booking_ids) > 0) {
                    $booking_ids_csv = implode(',', $booking_ids);
                    $sql_cancel_requests = mysqli_query($this->db, "SELECT fcr.booking_id, fcr.reason, fcr.created_at,
                            CASE
                                WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                ELSE ''
                            END `requested_by_name`
                        from taxi_cancel_requests `fcr`
                        where fcr.booking_id IN ($booking_ids_csv) AND fcr.request_status IN ('REQUESTED','PROCESSING')
                        ORDER BY fcr.created_at DESC");
                
                    $cancel_request_details = array();
                    if ($sql_cancel_requests && mysqli_num_rows($sql_cancel_requests) > 0) {
                        while ($cancel_request = mysqli_fetch_array($sql_cancel_requests, MYSQLI_ASSOC)) {
                            $cr_booking_id = intval($cancel_request['booking_id']);
                            // ORDER BY created_at DESC above, so the first row seen per booking_id is the latest request
                            if (!isset($cancel_request_details[$cr_booking_id])) {
                                $cancel_request_details[$cr_booking_id] = array(
                                    'raised_by_name' => isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '',
                                    'raised_at'      => isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '',
                                    'reason'         => isset($cancel_request['reason']) ? $cancel_request['reason'] : '',
                                );
                            }
                        }
                    }
                
                    foreach ($result as $result_key => $booking_row) {
                        $row_booking_id = isset($booking_row['id']) ? intval($booking_row['id']) : 0;
                        if (isset($cancel_request_details[$row_booking_id])) {
                            $result[$result_key]['is_cancel_request_raised'] = '1';
                            $result[$result_key]['cancel_request_raised_by_name'] = $cancel_request_details[$row_booking_id]['raised_by_name'];
                            $result[$result_key]['cancel_request_raised_at'] = $cancel_request_details[$row_booking_id]['raised_at'];
                            $result[$result_key]['cancel_request_reason'] = $cancel_request_details[$row_booking_id]['reason'];
                        }
                    }
                }

                $result = array(

                    'access_token' => $token_id,

                    'Bookings' => $result,

                    'PendingInvoices' => $pending_invoices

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

    private function getAdminTaxiBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $is_invoice = $this->_request['is_invoice'];

        $invoice_status = $this->_request['invoice_status'];

        if (! $invoice_status)

            $invoice_status = '1';

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $spoc_id = $this->_request['spoc_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        if ($to_date)

            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        $people_id = $this->_request['people_id'];

        $ass_code = $this->_request['ass_code'];

        try 

        {

            $query = "SELECT b.assessment_city, b.id, b.booking_type, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, b.passenger_details, 

			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.employee_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,

			g.group_name,sg.subgroup_name,u.user_name,u.user_cid, i.status, b.extra_driver_allowance, 

			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`, i.tentative_bill_id, pba.passenger_names

			from user_bookings `ub`

			left join bookings `b` on ub.booking_id = b.id

			left join cities `c` on b.city_id = c.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

			left join rates `r` on b.rate_id = r.id

			INNER join users `u` on u.id = ub.user_id

			INNER join subgroups `sg` on b.subgroup_id = sg.id

			INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

			INNER join `groups` `g` on b.group_id = g.id

			INNER join group_authenticater `ga` on g.authenticater_id = ga.id

			left join (
				SELECT pbp.booking_id, GROUP_CONCAT(CONCAT(IFNULL(p.people_name, ''), ' (', IFNULL(p.people_cid, ''), ')') ORDER BY pbp.id SEPARATOR ', ') `passenger_names`
				from people_bookings `pbp`
				left join people `p` on pbp.people_id = p.id
				group by pbp.booking_id
			) `pba` on pba.booking_id = b.id";

			

			$query .= " left join invoice `i` on i.booking_id = b.id

			left join bills `bill` on i.bill_id = bill.id

			where ub.admin_id = '$admin_id'";
			
			if($spoc_id)

			{

				$query .= " and ub.user_id = '$spoc_id'";

			}


			if($people_id)

			{

				$query .= " and pb.people_id = '$people_id'";

			}

			if($ass_code)

			{

				$query .= " and b.ass_code = '$ass_code'";

			}

			$query .= " and b.ass_code != 'Fixed TCS Female Exam'";

            if ($from_date && $to_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and '$to_date'";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and '$to_date'";

            } elseif ($from_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and now()";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and now()";

            }

			//$query .= " and b.is_invoice = 1 OR b.status_auth_taxivaxi = 3";

            if ($is_invoice) // For invoice report

            {

            	if($invoice_status == '3' || $invoice_status == '7')

            		$query .= " AND b.is_invoice = 1 and i.status IN (3,7)";

            	else

                	$query .= " AND b.is_invoice = 1 and i.status = '$invoice_status'";

            }

            $query .= " order by b.id asc";

            //echo $query; die;

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                	$inv_status = $rlt['status'];

                	if($inv_status == '8')

                		continue;

                	$pickup_datetime = $rlt['pickup_datetime'];

                	$hourdiff = floor((time() - strtotime($pickup_datetime))/3600);

                    $driver_charge_per_day = $rlt['rate_night_rate'];

                    $extra_driver_charge = 0; 

                    $regular_driver_charge = 0;

                    $regular_driver_charge = $driver_charge_per_day * $rlt['hours_done'];

                    if($rlt['extra_driver_allowance'] > 0)

                    {

                        $extra_driver_charge_per_day = $rlt['extra_driver_allowance'] - $driver_charge_per_day;

                        $extra_driver_charge = $extra_driver_charge_per_day * $rlt['hours_done'];

                    }

                    else

                    {

                        $regular_driver_charge = $rlt['driver'];

                        $extra_driver_charge = '0';

                    }

                    $rlt2 = array();

                    if($admin_id == '1'){
                        $rlt2['Booking ID'] = '';

                        // $rlt2['Booking Type'] = $rlt['booking_type'];
    
                        $rlt2['Duty Slip'] = $rlt['duty_slip'];
    
                        $rlt2['City'] = '';
    
                        $rlt2['Assessment Code'] = '';
    
                        $rlt2['Assessment City'] = '';
    
                        $rlt2['Reason for Booking'] = $rlt['reason_booking'];
    
                        $rlt2['Zone'] = '';
    
                        $rlt2['Group Name'] = '';
    
                        $rlt2['Subgroup Name'] = '';
    
                        $rlt2['SPOC Name'] = '';
    
                        $rlt2['Passengers'] = '';
    
                        $rlt2['Booking Date'] = '';
    
                        $rlt2['Booking Time'] = '';
    
                        //$rlt2['SPOC Status'] = '';
    
                        $rlt2['Approver Name'] = '';
    
                        $rlt2['Approved Date'] = '';

                        $rlt2['Approved Time'] = '';
    
                        //$rlt2['Approver Status'] = '';
    
                        $rlt2['Pickup Location'] = '';
    
                        $rlt2['Drop Location'] = '';
    
                        $rlt2['Pickup Date'] = '';
    
                        $rlt2['Pickup Time'] = '';
    
                        $rlt2['Drop Date'] = '';
    
                        $rlt2['Drop Time'] = '';
    
                        $rlt2['Package Name'] = '';
    
                        $rlt2['Tour Type'] = '';
    
                        $rlt2['Vehicle Type'] = '';
    
                        $rlt2['Driver Name'] = $rlt['driver_name'];
    
                        $rlt2['Driver Contact'] = $rlt['driver_contact'];
    
                        $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
    
                        // $rlt2['Operator Name'] = $rlt['operator_name'];
    
                        $rlt2['No. Of Seats'] = '';
    
                        //$rlt2['TaxiVaxi Status'] = '';
    
                        $rlt2['Assign Date'] = '';
    
                        $rlt2['Assign Time'] = '';
    
                        $rlt2['Rejected By'] = '';
    
                        $rlt2['Reject Reason'] = '';
    
                        $rlt2['Reject Date'] = '';
    
                        $rlt2['Reject Time'] = '';
    
                        $rlt2['Current Booking Status'] = '';
    
                        $rlt2['Hours/Days Done'] = '';
    
                        $rlt2['Allowed Hours'] = '';
    
                        $rlt2['Extra Hours'] = '';
    
                        $rlt2['Rate per Hour'] = '';
    
                        $rlt2['Extra Hour Charge'] = '';
    
                        $rlt2['Kms Done'] = '';
    
                        $rlt2['Allowed Kms'] = '';
    
                        $rlt2['Extra Kms'] = '';
    
                        $rlt2['Rate Per Km'] = '';
    
                        $rlt2['Extra Km Charge'] = '';
    
                        $rlt2['Regular Driver Charge'] = $regular_driver_charge;
    
                        $rlt2['Extra Driver Allowance'] = $extra_driver_charge;
    
                        $rlt2['Base Price'] = '';

                        $rlt2['Reimbursement Tax'] = '';
    
                        $rlt2['Extras'] = '';
    
                        $rlt2['Usage Charge'] = '';
    
                        $rlt2['Management Fee'] = '';
    
                        $rlt2['Base AMT'] = '';
    
                        $rlt2['GST'] = '';
    
                        $rlt2['Sub Total'] = '';
    
                        $rlt2['Estimated Amount'] = '';
    
                        $rlt2['Is Auto Approved'] = '';
    
                        //$rlt2['Bill ID'] = '';
    
                        //$rlt2['Bill Date'] = '';
    
                        $rlt2['Billing Entity'] = $rlt['billing_entity'];
    
                        $rlt2['Invoice Created'] = $rlt['invoice_created'];
    
                        $rlt2['SPOC Cleared Date'] = $rlt['spoc_accept_time'];
    
                        $booking_id = $rlt['id'];

                        if($hourdiff >= 48) //If booking is older than 1 day, then show the booking as cancelled if it is not assigned'
    
                    	{
    
    						if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
    
                    			$rlt2['Current Booking Status'] = 'Cancelled';
    
                    		if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
    
                    			$rlt2['Current Booking Status'] = 'Cancelled';
    
    					}
    
                        $rlt2['Passengers'] = $rlt['passenger_names'];
    
                        //$rlt2['Passengers'] = $rlt['passenger_details'];
    
                        $booking_datetime = $rlt['booking_date'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['pickup_datetime'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];
    
                        $user_cancel_datetime = $rlt['user_cancel_date'];
    
                        $employee_cancel_datetime = $rlt['employee_cancel_date'];
    
                        $approved_datetime = $rlt['approved_date'];
    
                        $rejected_datetime = $rlt['rejected_date'];
    
                        $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
    
                        $assign_datetime = $rlt['assign_date'];
    
                        $rlt2['Booking ID'] = $rlt['booking_id'];
    
                        $rlt2['City'] = $rlt['city'];
    
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
    
                        $rlt2['Assessment City'] = $rlt['assessment_city'];

                        switch ($rlt['tour_type']) {
    
                            case '0':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Radio';
    
                                    break;
    
                                }
    
                            case '1':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Local';
    
                                    break;
    
                                }
    
                            case '2':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Outstation';
    
                                    break;
    
                                }
    
                        }

                        $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
    
                        $rlt2['Vehicle Type'] = $rlt['taxi_type'];
    
                        $rlt2['Package Name'] = $rlt['package_name'];
    
                        $rlt2['Pickup Location'] = $rlt['pickup_location'];
    
                        $rlt2['Drop Location'] = $rlt['drop_location'];
    
                        $rlt2['Booking Date'] = $booking_date;
    
                        $rlt2['Booking Time'] = $booking_time;
    
                        $rlt2['Pickup Date'] = $pickup_date;
    
                        $rlt2['Pickup Time'] = $pickup_time;

                        /*switch ($rlt['status_user']) {
    
                            case '1':
    
                                {
    
                                    $rlt2['SPOC Status'] = 'Active';
    
                                    break;
    
                                }
    
                            case '2':
    
                                {
    
                                    $rlt2['SPOC Status'] = 'Cancelled';
    
                                    break;
    
                                }
    
                        }*/

                        if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
    
                            $rlt2['Pickup Date'] = $rlt['pickup_date'];
    
                            $rlt2['Pickup Time'] = $rlt['pickup_time'];
    
                            $rlt2['Drop Date'] = $rlt['drop_date'];
    
                            $rlt2['Drop Time'] = $rlt['drop_time'];
    
                        }
    
                        /*
    
                         * $rlt2['SPOC Cancel Date'] = "";
    
                         * $rlt2['SPOC Cancel Time'] = "";
    
                         * if($user_cancel_datetime)
    
                         * {
    
                         * $rlt2['SPOC Cancel Date'] = explode(' ',$user_cancel_datetime)[0];
    
                         * $rlt2['SPOC Cancel Time'] = explode(' ',$user_cancel_datetime)[1];
    
                         * }
    
                         */
    
                        /*if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
    
                            $rlt2['Approver Status'] = 'No Action';
    
                        }*/

                        if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
    
                            $rlt['Approver Status'] = 'Approved';
    
                            if ($rlt['status_auth1'] == '1')
    
                                $rlt2['Approver Name'] = $rlt['approver1_name'];
    
                            else
    
                                $rlt2['Approver Name'] = $rlt['approver2_name'];
    
                        }

                        /*if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
    
                            $rlt2['Approver Status'] = 'Cancelled';
    
                        }*/
    
                        if ($approved_datetime) {
    
                            $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];
    
                            $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];
    
                        }
    
                        if ($rejected_datetime) {
    
                            $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];
    
                            $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];
    
                        }
    
                        if($rlt['Approver Status'] != 'Approved')
    
                        {
    
    						$rlt2['Approved Date'] = '';
    
                            $rlt2['Approved Time'] = '';
    
    					}

                        /*switch ($rlt['status_auth_taxivaxi']) {
    
                            case '0':
    
                                {
    
                                    $rlt2['TaxiVaxi Status'] = 'No Action';
    
                                    break;
    
                                }
    
                            case '1':
    
                                {
    
                                    $rlt2['TaxiVaxi Status'] = 'Accepted';
    
                                    break;
    
                                }
    
                            case '2':
    
                                {
    
                                    $rlt2['TaxiVaxi Status'] = 'Cancelled';
    
                                    break;
    
                                }
    
                            case '3':
    
                                {
    
                                    $rlt2['TaxiVaxi Status'] = 'Assigned';
    
                                    break;
    
                                }
    
                        }*/

                        if ($assign_datetime) {
    
                            $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];
    
                            $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];
    
                        }
    
                        if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
    
                            if ($rlt['status_auth1'] == '2')
    
                                $rlt2['Rejected By'] = $rlt['approver1_name'];
    
                            else
    
                                $rlt2['Rejected By'] = $rlt['approver2_name'];
    
                            $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
    
                        } elseif ($rlt['status_auth_taxivaxi'] == '2') {
    
                            $rlt2['Rejected By'] = "TaxiVaxi";
    
                            $rlt2['Reject Date'] = explode(' ', $rlt['tv_accept_reject_date'])[0];
    
                            $rlt2['Reject Time'] = explode(' ', $rlt['tv_accept_reject_date'])[1];
    
                            $rlt2['Reject Reason'] = $rlt['cancel_reason'];
    
                        }

    					if($rlt['is_billed'] == '1')
    
    					{
    
    						$rlt2['Current Booking Status'] = 'Billed';
    
    					}
    
                        elseif($rlt['status'] == '10') //Proforma Invoice Generated
    
                        {
    
                            $rlt2['Current Booking Status'] = 'Billed';
    
                        }
    
    					elseif($rlt['status'] == '9')
    
    					{
    
    						$rlt2['Current Booking Status'] = 'Shared for Finance Validation';
    
    					}

    					elseif($rlt['is_invoice'] == '1')
    
    					{
    
                            switch($rlt['status'])
    
                            {
    
                                case '1':
    
                                    $rlt2['Current Booking Status'] = 'Pending for SPOC Approval';
    
                                    break;
    
                                case '2':
    
                                    $rlt2['Current Booking Status'] = 'Pending for Admin Approval';
    
                                    break;
    
                                case '3':
    
                                    $rlt2['Current Booking Status'] = 'Under Correction Raised By SPOC';
    
                                    break;
    
                                case '7':
    
                                    $rlt2['Current Booking Status'] = 'Under Correction Raised By Admin';
    
                                    break;
    
                                case '6':
    
                                    $rlt2['Current Booking Status'] = 'Cleared for Billing';
    
                                    break;
    
                                case '4':
    
                                    $rlt2['Current Booking Status'] = 'Billed';
    
                                    break;
    
                                case '5':
    
                                    $rlt2['Current Booking Status'] = 'Billed';
    
                                    break;
    
                                case '8':
    
                                    $rlt2['Current Booking Status'] = 'Not to be Billed';
    
                                    break;
    
                            }
    
    					}

                        elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
    
                            $rlt2['Current Booking Status'] = 'Cancelled';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '1')
    
                            $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '3')
    
                            $rlt2['Current Booking Status'] = 'Assigned';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '0') {
    
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
    
                                $rlt2['Current Booking Status'] = 'Pending | Approver';
    
                            else
    
                                $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
    
                        }
    
                        $rlt2['Zone'] = $rlt['zone_name'];

                        $rlt2['Group Name'] = $rlt['group_name'];
    
                        $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
    
                        $rlt2['SPOC Name'] = $rlt['user_name'];
    
                        $rlt2['Hours/Days Done'] = "";
    
                        $rlt2['Allowed Hours'] = "";
    
                        $rlt2['Extra Hours'] = "";
    
                        $rlt2['Rate per Hour'] = "";
    
                        $rlt2['Extra Hour Charge'] = "";
    
                        $rlt2['Kms Done'] = "";
    
                        $rlt2['Allowed Kms'] = "";
    
                        $rlt2['Extra Kms'] = "";
    
                        $rlt2['Rate Per Km'] = "";
    
                        $rlt2['Extra Km Charge'] = "";
    
                        //$rlt2['Driver/Night Charge'] = "";
    
                        $rlt2['Base Price'] = "";
    
                        $rlt2['Reimbursement Tax'] = "";
    
                        $rlt2['Extras'] = "";

                        if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
    
                            $rlt2['Hours/Days Done'] = $rlt['hours_done'];
    
                            $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
    
                            $rlt2['Extra Hours'] = $rlt['extra_hours'];
    
                            $rlt2['Rate per Hour'] = $rlt['hour_rate'];
    
                            $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
    
                            $rlt2['Kms Done'] = $rlt['kms_done'];
    
                            $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
    
                            $rlt2['Extra Kms'] = $rlt['extra_kms'];
    
                            $rlt2['Rate Per Km'] = $rlt['km_rate'];
    
                            $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
    
                            //$rlt2['Driver/Night Charge'] = $rlt['driver'];
    
                            $rlt2['Base Price'] = $rlt['base_rate'];
    
                            $rlt2['Reimbursement Tax'] = $rlt['tax'];
    
                            $rlt2['Extras'] = $rlt['extras'];
    
                        }
    
                        $rlt2['Usage Charge'] = $rlt['total'];
    
                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
    
                        $rlt2['Base AMT'] = $rlt['sub_total'] - $rlt['taxivaxi_tax_charge'];
    
                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];

                        $rlt2['Sub Total'] = $rlt['sub_total'];
    
                        $rlt2['Estimated Amount'] = '';
    
                        if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')
    
                            $rlt2['Estimated Amount'] = '';
    
                        else
    
                            $rlt2['Estimated Amount'] = $rlt['rate_base_rate'] + $rlt['rate_night_rate'] + (0.05 * ($rlt['rate_base_rate'] + $rlt['rate_night_rate'])) + 118;
    
                        $rlt2['Is Auto Approved'] = 'NA';
    
                        if ($rlt['is_auto_cleared_by_spoc'] == '1')
    
                            $rlt2['Is Auto Approved'] = 'Yes';
    
                        elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
    
                            $rlt2['Is Auto Approved'] = 'No';
    
                        //$rlt2['Bill ID'] = $rlt['bill_reference_no'];
    
                        //$rlt2['Bill Date'] = $rlt['bill_date'];
    
                        array_push($result, $rlt2);
                    }else{
                        $rlt2['Booking ID'] = '';
                        
                        // $rlt2['Booking Type'] = $rlt['booking_type'];
    
                        $rlt2['Duty Slip'] = $rlt['duty_slip'];
    
                        $rlt2['City'] = '';
    
                        $rlt2['Assessment Code'] = '';
    
                        $rlt2['Assessment City'] = '';
    
                        $rlt2['Reason for Booking'] = $rlt['reason_booking'];
    
                        
                        $rlt2['SPOC Name'] = '';
    
                        $rlt2['Passengers'] = '';
    
                        $rlt2['Booking Date'] = '';
    
                        $rlt2['Booking Time'] = '';
    
                        //$rlt2['SPOC Status'] = '';
    
                        
    
                        $rlt2['Pickup Location'] = '';
    
                        $rlt2['Drop Location'] = '';
    
                        $rlt2['Pickup Date'] = '';
    
                        $rlt2['Pickup Time'] = '';
    
                        $rlt2['Drop Date'] = '';
    
                        $rlt2['Drop Time'] = '';
    
                        $rlt2['Package Name'] = '';
    
                        $rlt2['Tour Type'] = '';
    
                        $rlt2['Vehicle Type'] = '';
    
                        $rlt2['Driver Name'] = $rlt['driver_name'];
    
                        $rlt2['Driver Contact'] = $rlt['driver_contact'];
    
                        $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
    
                        // $rlt2['Operator Name'] = $rlt['operator_name'];
    
                        $rlt2['No. Of Seats'] = '';
    
                        $rlt2['Hours/Days Done'] = '';
    
                        $rlt2['Allowed Hours'] = '';
    
                        $rlt2['Extra Hours'] = '';
    
                        $rlt2['Rate per Hour'] = '';
    
                        $rlt2['Extra Hour Charge'] = '';
    
                        $rlt2['Kms Done'] = '';
    
                        $rlt2['Allowed Kms'] = '';
    
                        $rlt2['Extra Kms'] = '';
    
                        $rlt2['Rate Per Km'] = '';
    
                        $rlt2['Extra Km Charge'] = '';
    
                        $rlt2['Regular Driver Charge'] = $regular_driver_charge;
    
                        $rlt2['Extra Driver Allowance'] = $extra_driver_charge;
    
                        $rlt2['Base Price'] = '';

                        $rlt2['Reimbursement Tax'] = '';
    
                        $rlt2['Extras'] = '';
    
                        $rlt2['Usage Charge'] = '';
    
                        $rlt2['Management Fee'] = '';
    
                        $rlt2['Base AMT'] = '';
    
                        $rlt2['GST'] = '';
    
                        $rlt2['Sub Total'] = '';
    
                        $rlt2['Estimated Amount'] = '';
    
                        $rlt2['Is Auto Approved'] = '';
    
                        //$rlt2['Bill ID'] = '';
    
                        //$rlt2['Bill Date'] = '';
    
                        $rlt2['Billing Entity'] = $rlt['billing_entity'];
    
                        $rlt2['Invoice Created'] = $rlt['invoice_created'];
    
                        $rlt2['SPOC Cleared Date'] = $rlt['spoc_accept_time'];
    
                        $booking_id = $rlt['id'];

                        if($hourdiff >= 48) //If booking is older than 1 day, then show the booking as cancelled if it is not assigned'
    
                    	{
    
    						if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
    
                    			$rlt2['Booking Status'] = 'Cancelled By Vendor';
    
                    		if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
    
                    			$rlt2['Booking Status'] = 'Cancelled By Client';
    
    					}
    
                        $rlt2['Passengers'] = $rlt['passenger_names'];
    
                        //$rlt2['Passengers'] = $rlt['passenger_details'];
    
                        $booking_datetime = $rlt['booking_date'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['pickup_datetime'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];
    
                        $user_cancel_datetime = $rlt['user_cancel_date'];
    
                        $employee_cancel_datetime = $rlt['employee_cancel_date'];
    
                        $approved_datetime = $rlt['approved_date'];
    
                        $rejected_datetime = $rlt['rejected_date'];
    
                        $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
    
                        $assign_datetime = $rlt['assign_date'];
    
                        $rlt2['Booking ID'] = $rlt['booking_id'];
    
                        $rlt2['City'] = $rlt['city'];
    
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
    
                        $rlt2['Assessment City'] = $rlt['assessment_city'];

                        switch ($rlt['tour_type']) {
    
                            case '0':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Radio';
    
                                    break;
    
                                }
    
                            case '1':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Local';
    
                                    break;
    
                                }
    
                            case '2':
    
                                {
    
                                    $rlt2['Tour Type'] = 'Outstation';
    
                                    break;
    
                                }
    
                        }

                        $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
    
                        $rlt2['Vehicle Type'] = $rlt['taxi_type'];
    
                        $rlt2['Package Name'] = $rlt['package_name'];
    
                        $rlt2['Pickup Location'] = $rlt['pickup_location'];
    
                        $rlt2['Drop Location'] = $rlt['drop_location'];
    
                        $rlt2['Booking Date'] = $booking_date;
    
                        $rlt2['Booking Time'] = $booking_time;
    
                        $rlt2['Pickup Date'] = $pickup_date;
    
                        $rlt2['Pickup Time'] = $pickup_time;

                        if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
    
                            $rlt2['Pickup Date'] = $rlt['pickup_date'];
    
                            $rlt2['Pickup Time'] = $rlt['pickup_time'];
    
                            $rlt2['Drop Date'] = $rlt['drop_date'];
    
                            $rlt2['Drop Time'] = $rlt['drop_time'];
    
                        }
    
                        
                        if($rlt['is_billed'] == '1')
    
    					{
    
    						$rlt2['Booking Status'] = 'Assigned';
    
    					}
    
                        elseif($rlt[''] == '10') 
    
                        {
    
                            $rlt2['Booking Status'] = 'Assigned';
    
                        }
    
    					elseif($rlt['status'] == '9')
    
    					{
    
    						$rlt2['Booking Status'] = 'Assigned';
    
    					}

    					elseif($rlt['is_invoice'] == '1')
    
    					{
    
                            $rlt2['Booking Status'] = 'Assigned';
    
    					}

                        elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2')
    
                            $rlt2['Booking Status'] = 'Cancelled By Client';
                            
                        elseif ($rlt['status_auth_taxivaxi'] == '2')
                        
                            $rlt2['Booking Status'] = 'Cancelled By Vendor';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '1')
    
                            $rlt2['Booking Status'] = 'Accepted By Vendor';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '3')
    
                            $rlt2['Booking Status'] = 'Assigned';
    
                        elseif ($rlt['status_auth_taxivaxi'] == '0') {
    
                            if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
    
                                $rlt2['Booking Status'] = 'Pending from Client';
    
                            else
    
                                $rlt2['Booking Status'] = 'Pending from Vendor';
    
                        }
                        
    
                        $rlt2['SPOC Name'] = $rlt['user_name'];
    
                        $rlt2['Hours/Days Done'] = "";
    
                        $rlt2['Allowed Hours'] = "";
    
                        $rlt2['Extra Hours'] = "";
    
                        $rlt2['Rate per Hour'] = "";
    
                        $rlt2['Extra Hour Charge'] = "";
    
                        $rlt2['Kms Done'] = "";
    
                        $rlt2['Allowed Kms'] = "";
    
                        $rlt2['Extra Kms'] = "";
    
                        $rlt2['Rate Per Km'] = "";
    
                        $rlt2['Extra Km Charge'] = "";
    
                        //$rlt2['Driver/Night Charge'] = "";
    
                        $rlt2['Base Price'] = "";
    
                        $rlt2['Reimbursement Tax'] = "";
    
                        $rlt2['Extras'] = "";

                        if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
    
                            $rlt2['Hours/Days Done'] = $rlt['hours_done'];
    
                            $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
    
                            $rlt2['Extra Hours'] = $rlt['extra_hours'];
    
                            $rlt2['Rate per Hour'] = $rlt['hour_rate'];
    
                            $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
    
                            $rlt2['Kms Done'] = $rlt['kms_done'];
    
                            $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
    
                            $rlt2['Extra Kms'] = $rlt['extra_kms'];
    
                            $rlt2['Rate Per Km'] = $rlt['km_rate'];
    
                            $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
    
                            //$rlt2['Driver/Night Charge'] = $rlt['driver'];
    
                            $rlt2['Base Price'] = $rlt['base_rate'];
    
                            $rlt2['Reimbursement Tax'] = $rlt['tax'];
    
                            $rlt2['Extras'] = $rlt['extras'];
    
                        }
    
                        $rlt2['Usage Charge'] = $rlt['total'];
    
                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
    
                        $rlt2['Base AMT'] = $rlt['sub_total'] - $rlt['taxivaxi_tax_charge'];
    
                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];

                        $rlt2['Sub Total'] = $rlt['sub_total'];
    
                        $rlt2['Estimated Amount'] = '';
    
                        if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')
    
                            $rlt2['Estimated Amount'] = '';
    
                        else
    
                            $rlt2['Estimated Amount'] = $rlt['rate_base_rate'] + $rlt['rate_night_rate'] + (0.05 * ($rlt['rate_base_rate'] + $rlt['rate_night_rate'])) + 118;
    
                        $rlt2['Is Auto Approved'] = 'NA';
    
                        if ($rlt['is_auto_cleared_by_spoc'] == '1')
    
                            $rlt2['Is Auto Approved'] = 'Yes';
    
                        elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
    
                            $rlt2['Is Auto Approved'] = 'No';
    
                        //$rlt2['Bill ID'] = $rlt['bill_reference_no'];
    
                        $rlt2['Remark'] = '';
    
                        array_push($result, $rlt2);
                    }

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

    private function getSpocBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $spoc_id = $this->checkEmployee($token_id);

        $is_invoice = $this->_request['is_invoice'];

        $invoice_status = $this->_request['invoice_status'];

        if (! $invoice_status)

            $invoice_status = '1';

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        if ($to_date)

            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {

            $query = "SELECT b.id, b.assessment_city, b.reason_booking, b.duty_slip,

			b.reference_no as booking_id,b.ass_code,b.tour_type,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.employee_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,

			g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc

			from user_bookings `ub`

			left join bookings `b` on ub.booking_id = b.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

			left join rates `r` on b.rate_id = r.id

			INNER join users `u` on u.id = ub.user_id

			INNER join subgroups `sg` on b.subgroup_id = sg.id

			INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

			INNER join `groups` `g` on b.group_id = g.id

			INNER join group_authenticater `ga` on g.authenticater_id = ga.id

			left join invoice `i` on i.booking_id = b.id

			where ub.user_id = '$spoc_id'";

            if ($from_date && $to_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and '$to_date'";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and '$to_date'";

            }

            elseif ($from_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and now()";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and now()";

            }

            if ($is_invoice) // For invoice report

            {

                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";

            }

            $query .= " order by b.id asc";

            //echo $query; die;

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_datetime = $rlt['booking_date'];

                    $booking_date = explode(' ', $booking_datetime)[0];

                    $booking_time = explode(' ', $booking_datetime)[1];

                    $pickup_datetime = $rlt['pickup_datetime'];

                    $pickup_date = explode(' ', $pickup_datetime)[0];

                    $pickup_time = explode(' ', $pickup_datetime)[1];

                    $user_cancel_datetime = $rlt['user_cancel_date'];

                    $employee_cancel_datetime = $rlt['employee_cancel_date'];

                    $approved_datetime = $rlt['approved_date'];

                    $rejected_datetime = $rlt['rejected_date'];

                    $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];

                    $assign_datetime = $rlt['assign_date'];

                    $rlt2 = array();

                    $rlt2['Booking ID'] = $rlt['booking_id'];

                    $rlt2['Duty Slip'] = $rlt['duty_slip'];

                    $rlt2['Assessment Code'] = $rlt['ass_code'];

                    $rlt2['Booking Remarks'] = $rlt['reason_booking'];

                    $rlt2['Assessment City'] = $rlt['assessment_city'];

                    switch ($rlt['tour_type']) {

                        case '0':

                            {

                                $rlt2['Tour Type'] = 'Radio';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Tour Type'] = 'Local';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Tour Type'] = 'Outstation';

                                break;

                            }

                    }

                    $rlt2['Vehicle Type'] = $rlt['taxi_type'];

                    $rlt2['Package Name'] = $rlt['package_name'];

                    $rlt2['Pickup Location'] = $rlt['pickup_location'];

                    $rlt2['Drop Location'] = $rlt['drop_location'];

                    $rlt2['Booking Date'] = $booking_date;

                    $rlt2['Booking Time'] = $booking_time;

                    $rlt2['Pickup Date'] = $pickup_date;

                    $rlt2['Pickup Time'] = $pickup_time;

                    switch ($rlt['status_user']) {

                        case '1':

                            {

                                $rlt2['SPOC Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['SPOC Status'] = 'Cancelled';

                                break;

                            }

                    }

                    switch ($rlt['status_employee']) {

                        case '1':

                            {

                                $rlt2['Employee Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Employee Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['SPOC Cancel Date'] = "";

                    $rlt2['SPOC Cancel Time'] = "";

                    if ($user_cancel_datetime) {

                        $rlt2['SPOC Cancel Date'] = explode(' ', $user_cancel_datetime)[0];

                        $rlt2['SPOC Cancel Time'] = explode(' ', $user_cancel_datetime)[1];

                    }

                    $rlt2['Employee Cancel Date'] = "";

                    $rlt2['Employee Cancel Time'] = "";

                    if ($employee_cancel_datetime) {

                        $rlt2['Employee Cancel Date'] = explode(' ', $employee_cancel_datetime)[0];

                        $rlt2['Employee Cancel Time'] = explode(' ', $employee_cancel_datetime)[1];

                    }

                    switch ($rlt['status_auth1']) {

                        case '0':

                            {

                                $rlt2['Approver1 Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Approver1 Status'] = 'Approved';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Approver1 Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    switch ($rlt['status_auth2']) {

                        case '0':

                            {

                                $rlt2['Approver2 Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Approver2 Status'] = 'Approved';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Approver2 Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    $rlt2['Approved Date'] = "";

                    $rlt2['Approved Time'] = "";

                    $rlt2['Reject Date'] = "";

                    $rlt2['Reject Time'] = "";

                    if ($approved_datetime) {

                        $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];

                        $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];

                    }

                    if ($rejected_datetime) {

                        $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];

                        $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];

                    }

                    if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')

                    {

						$rlt2['Approved Date'] = '';

                        $rlt2['Approved Time'] = '';

					}

                    switch ($rlt['status_auth_taxivaxi']) {

                        case '0':

                            {

                                $rlt2['TaxiVaxi Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Accepted';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Cancelled';

                                break;

                            }

                        case '3':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Assigned';

                                break;

                            }

                    }

                    $rlt2['Assign Date'] = "";

                    $rlt2['Assign Time'] = "";

                    if ($assign_datetime) {

                        $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];

                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];

                    }

                    $rlt2['Group Name'] = $rlt['group_name'];

                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];

                    $rlt2['SPOC Name'] = $rlt['user_name'];

                    $booking_id = $rlt['id'];

                    $passenger_names = '';

                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";

                    }

                    $passenger_names = rtrim($passenger_names, ", ");

                    $rlt2['Passengers'] = $passenger_names;

                    $rlt2['Hours Done'] = "";

                    $rlt2['Allowed Hours'] = "";

                    $rlt2['Extra Hours'] = "";

                    $rlt2['Kms Done'] = "";

                    $rlt2['Allowed Kms'] = "";

                    $rlt2['Extra Kms'] = "";

                    $rlt2['Extras'] = "";

                    if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {

                        $rlt2['Hours Done'] = $rlt['hours_done'];

                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];

                        $rlt2['Extra Hours'] = $rlt['extra_hours'];

                        $rlt2['Kms Done'] = $rlt['kms_done'];

                        $rlt2['Allowed Kms'] = $rlt['allowed_kms'];

                        $rlt2['Extra Kms'] = $rlt['extra_kms'];

                        $rlt2['Extras'] = $rlt['extras'];

                    }

                    if ($rlt['is_auto_cleared_by_spoc'] == '1')

                        $rlt2['Is Auto Approved'] = 'Yes';

                    else

                        $rlt2['Is Auto Approved'] = 'No';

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

	private function getApproverBookingReport()

    {

        $token_id = $this->_request['access_token'];

        $approver_type = $this->_request['user_type'];

        $auth_id = '';

        if($approver_type == 'approver1')

        {

			$auth_id = $this->checkAuthone($token_id);

		}

		else

		{

			$auth_id = $this->checkAuthtwo($token_id);

		}

        $is_invoice = $this->_request['is_invoice'];

        $invoice_status = $this->_request['invoice_status'];

        if (! $invoice_status)

            $invoice_status = '1';

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        if ($to_date)

            $to_date = $to_date . " 23:59:59";

        $date_type = $this->_request['date_type'];

        try {

            $query = "SELECT b.id, b.assessment_city, b.reason_booking,

			b.reference_no as booking_id,b.ass_code,b.tour_type,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.employee_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,

			g.group_name,sg.subgroup_name,u.user_name,u.user_cid,i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc

			from user_bookings `ub`

			left join bookings `b` on ub.booking_id = b.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

			left join rates `r` on b.rate_id = r.id

			INNER join users `u` on u.id = ub.user_id

			INNER join subgroups `sg` on b.subgroup_id = sg.id

			INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

			INNER join `groups` `g` on b.group_id = g.id

			INNER join group_authenticater `ga` on g.authenticater_id = ga.id

			left join invoice `i` on i.booking_id = b.id

			where 1";

			if($approver_type == 'approver1')

			{

				$query .= " AND sga.id = '$auth_id'";

			}

			else

			{

				$query .= " AND ga.id = '$auth_id'";

			}

            if ($from_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and now()";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and now()";

            }

            if ($from_date && $to_date) {

                if ($date_type == "booking_date")

                    $query .= " and b.booking_date between '$from_date' and '$to_date'";

                else

                    $query .= " and b.pickup_datetime between '$from_date' and '$to_date'";

            }

            if ($is_invoice) // For invoice report

            {

                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";

            }

            $query .= " order by b.id asc";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_datetime = $rlt['booking_date'];

                    $booking_date = explode(' ', $booking_datetime)[0];

                    $booking_time = explode(' ', $booking_datetime)[1];

                    $pickup_datetime = $rlt['pickup_datetime'];

                    $pickup_date = explode(' ', $pickup_datetime)[0];

                    $pickup_time = explode(' ', $pickup_datetime)[1];

                    $user_cancel_datetime = $rlt['user_cancel_date'];

                    $employee_cancel_datetime = $rlt['employee_cancel_date'];

                    $approved_datetime = $rlt['approved_date'];

                    $rejected_datetime = $rlt['rejected_date'];

                    $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];

                    $assign_datetime = $rlt['assign_date'];

                    $rlt2 = array();

                    $rlt2['Booking ID'] = $rlt['booking_id'];

                    $rlt2['Assessment Code'] = $rlt['ass_code'];

                    $rlt2['Booking Remarks'] = $rlt['reason_booking'];

                    $rlt2['Assessment City'] = $rlt['assessment_city'];

                    switch ($rlt['tour_type']) {

                        case '0':

                            {

                                $rlt2['Tour Type'] = 'Radio';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Tour Type'] = 'Local';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Tour Type'] = 'Outstation';

                                break;

                            }

                    }

                    $rlt2['Vehicle Type'] = $rlt['taxi_type'];

                    $rlt2['Package Name'] = $rlt['package_name'];

                    $rlt2['Pickup Location'] = $rlt['pickup_location'];

                    $rlt2['Drop Location'] = $rlt['drop_location'];

                    $rlt2['Booking Date'] = $booking_date;

                    $rlt2['Booking Time'] = $booking_time;

                    $rlt2['Pickup Date'] = $pickup_date;

                    $rlt2['Pickup Time'] = $pickup_time;

                    switch ($rlt['status_user']) {

                        case '1':

                            {

                                $rlt2['SPOC Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['SPOC Status'] = 'Cancelled';

                                break;

                            }

                    }

                    switch ($rlt['status_employee']) {

                        case '1':

                            {

                                $rlt2['Employee Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Employee Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['SPOC Cancel Date'] = "";

                    $rlt2['SPOC Cancel Time'] = "";

                    if ($user_cancel_datetime) {

                        $rlt2['SPOC Cancel Date'] = explode(' ', $user_cancel_datetime)[0];

                        $rlt2['SPOC Cancel Time'] = explode(' ', $user_cancel_datetime)[1];

                    }

                    $rlt2['Employee Cancel Date'] = "";

                    $rlt2['Employee Cancel Time'] = "";

                    if ($employee_cancel_datetime) {

                        $rlt2['Employee Cancel Date'] = explode(' ', $employee_cancel_datetime)[0];

                        $rlt2['Employee Cancel Time'] = explode(' ', $employee_cancel_datetime)[1];

                    }

                    switch ($rlt['status_auth1']) {

                        case '0':

                            {

                                $rlt2['Approver1 Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Approver1 Status'] = 'Approved';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Approver1 Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];

                    switch ($rlt['status_auth2']) {

                        case '0':

                            {

                                $rlt2['Approver2 Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Approver2 Status'] = 'Approved';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Approver2 Status'] = 'Cancelled';

                                break;

                            }

                    }

                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];

                    $rlt2['Approved Date'] = "";

                    $rlt2['Approved Time'] = "";

                    $rlt2['Reject Date'] = "";

                    $rlt2['Reject Time'] = "";

                    if ($approved_datetime) {

                        $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];

                        $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];

                    }

                    if ($rejected_datetime) {

                        $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];

                        $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];

                    }

                    if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')

                    {

						$rlt2['Approved Date'] = '';

                        $rlt2['Approved Time'] = '';

					}

                    switch ($rlt['status_auth_taxivaxi']) {

                        case '0':

                            {

                                $rlt2['TaxiVaxi Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Accepted';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Cancelled';

                                break;

                            }

                        case '3':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Assigned';

                                break;

                            }

                    }

                    $rlt2['Assign Date'] = "";

                    $rlt2['Assign Time'] = "";

                    if ($assign_datetime) {

                        $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];

                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];

                    }

                    $rlt2['Group Name'] = $rlt['group_name'];

                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];

                    $rlt2['SPOC Name'] = $rlt['user_name'];

                    $booking_id = $rlt['id'];

                    $passenger_names = '';

                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";

                    }

                    $passenger_names = rtrim($passenger_names, ", ");

                    $rlt2['Passengers'] = $passenger_names;

                    $rlt2['Hours Done'] = "";

                    $rlt2['Allowed Hours'] = "";

                    $rlt2['Extra Hours'] = "";

                    $rlt2['Kms Done'] = "";

                    $rlt2['Allowed Kms'] = "";

                    $rlt2['Extra Kms'] = "";

                    $rlt2['Extras'] = "";

                    if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {

                        $rlt2['Hours Done'] = $rlt['hours_done'];

                        $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];

                        $rlt2['Extra Hours'] = $rlt['extra_hours'];

                        $rlt2['Kms Done'] = $rlt['kms_done'];

                        $rlt2['Allowed Kms'] = $rlt['allowed_kms'];

                        $rlt2['Extra Kms'] = $rlt['extra_kms'];

                        $rlt2['Extras'] = $rlt['extras'];

                    }

                    if ($rlt['is_auto_cleared_by_spoc'] == '1')

                        $rlt2['Is Auto Approved'] = 'Yes';

                    else

                        $rlt2['Is Auto Approved'] = 'No';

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

    private function getAllAdminInvoices()

    {

        $token_id = $this->_request['access_token'];

        $type = intval($this->_request['type']);

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        try {

            $query = "CALL `getAllAdminTaxiInvoices`('$admin_id', '$type')";

            $sql = mysqli_query($this->db, $query);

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

    private function getAllAuthoneInvoices()

    {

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

				where  b.is_deleted = 0 and b.is_invoice = 1  and sa.id = '$auth_id'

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

    private function getAllAuthtwoInvoices()

    {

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

				where  b.is_deleted = 0 and b.is_invoice = 1  and ga.id = '$auth_id'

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

    private function getAllSpocInvoices()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $employee_id = $this->checkEmployee($token_id);

        try {

            if ($type != 3) {

                $sql = mysqli_query($this->db, "SELECT

					b.*,

					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,

					u.user_cid, u.user_name,

					a.corporate_code

					from bookings `b`

					left join user_bookings `ub` on ub.booking_id = b.id

					left join invoice `i` on b.invoice_id = i.id

					left join users `u` on ub.user_id = u.id

					left join admins `a` on b.admin_id=a.id

					where  b.is_deleted = 0 and b.is_invoice = 1  and ub.user_id = '$employee_id' and i.status = '$type'

					order by b.id desc");

            } else {

                $sql = mysqli_query($this->db, "SELECT

					b.*,

					i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,

					u.user_cid, u.user_name,

					a.corporate_code

					from bookings `b`

					left join user_bookings `ub` on ub.booking_id = b.id

					left join invoice `i` on b.invoice_id = i.id

					left join users `u` on ub.user_id = u.id

					left join admins `a` on b.admin_id=a.id

					where  b.is_deleted = 0 and b.is_invoice = 1  and ub.user_id = '$employee_id' and ((i.status = '3') or (i.status = '1' and i.previous_status = '3') or (i.status = '1' and i.previous_status = '7') or (i.status=7))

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

    private function getAllTaxivaxiadminInvoices()

    {

        $token_id = $this->_request['access_token'];

        $type = intval($this->_request['type']);

        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $filter_by = $this->_request['filter_by'];
        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $booking_company_id = $this->_request['booking_company_id'];

        try {
            
            if($type == '100')

            {

                $query ="SELECT

                    b.*,

                    c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,

                    i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.spoc_accept_time,i.admin_accept_time, i.created `invoice_created`,i.is_auto_cleared_by_spoc, bill.bill_reference_no,

                    i.approval_comment, i.proof_of_approval, u.user_cid, u.user_name,

                    a.corporate_code, a.corporate_name, ta.username `invoice_approved_by`

                    from bookings `b`

                    INNER JOIN user_bookings `ub` on ub.booking_id = b.id

                    INNER JOIN invoice `i` on b.invoice_id = i.id

                    INNER JOIN users `u` on ub.user_id = u.id

                    INNER JOIN admins `a` on b.admin_id=a.id

                    left join cities `c` on b.city_id = c.id

                    left join taxi_types `tt` on b.taxi_type_id = tt.id

                    left join taxi_models `tm` on b.taxi_model_id = tm.id

                    left join bills `bill` on i.bill_id = bill.id

                    left join taxivaxi_admins `ta` ON ta.id = i.invoice_approved_by

                    where  b.is_deleted = 0 and b.is_invoice = 1 and i.status IN (1,2,3,6,7) ";
                    
                    
                         if ($filter_by == '0') {

                            if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
            
                                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
            
                        } elseif ($filter_by == '1') {
            
                            if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
            
                                $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";
            
                        } else {
            
                            $query .= " AND b.booking_date > '2023-04-01'";
            
                        }
            
                       
                    
                    
                    if (! empty($booking_company_id)) {
            
                        $query .= " AND b.admin_id = '$booking_company_id'";
            
                    }
                    
                    $query .= " order by b.id desc ";
                $sql = mysqli_query($this->db, $query);

            }

            elseif ($type != 3) // This can be 3 or 7

            {
                $query ="SELECT

                        b.*,

                        c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,

                        i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.spoc_accept_time,i.admin_accept_time, i.created `invoice_created`,i.is_auto_cleared_by_spoc, bill.bill_reference_no,

                        i.approval_comment, i.proof_of_approval, u.user_cid, u.user_name,

                        a.corporate_code, a.corporate_name, ta.username `invoice_approved_by`,osi.invoice_approval_status

                        from bookings `b`

                        left join user_bookings `ub` on ub.booking_id = b.id

                        left join invoice `i` on b.invoice_id = i.id

                        left join users `u` on ub.user_id = u.id

                        left join admins `a` on b.admin_id=a.id

                        left join cities `c` on b.city_id = c.id

                        left join taxi_types `tt` on b.taxi_type_id = tt.id

                        left join taxi_models `tm` on b.taxi_model_id = tm.id

                        left join bills `bill` on i.bill_id = bill.id

                        left join taxivaxi_admins `ta` ON ta.id = i.invoice_approved_by
                        
                        left join operator_self_invoices `osi` ON osi.booking_id = b.id

                        where  b.is_deleted = 0 and b.is_invoice = 1 and i.status = $type";
                        
                        
                             if ($filter_by == '0') {
    
                                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                                    $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
                
                            } elseif ($filter_by == '1') {
                
                                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                                    $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";
                
                            } 
                
                           
                        
                        
                        if (! empty($booking_company_id)) {
                
                            $query .= " AND b.admin_id = '$booking_company_id'";
                
                        }
                        
                        $query .= "  AND ( osi.booking_id IS NULL OR osi.invoice_approval_status = 1 ) order by b.id desc ";

                   

                $sql = mysqli_query($this->db, $query);

            } else {

                $query = "SELECT b.*,c.name `city_name`, tt.name `taxi_type_name`, tm.name `taxi_model_name`,

                        i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.bill_id, i.accepted_by, i.rejected_by,i.created `invoice_created`,bill.bill_reference_no, i.spoc_reject_time, i.admin_reject_time,

                        i.approval_comment, i.proof_of_approval, u.user_cid, u.user_name,

                        a.corporate_code, a.corporate_name, ta.username `invoice_approved_by`

                        from bookings `b`

                        left join user_bookings `ub` on ub.booking_id = b.id

                        left join invoice `i` on b.invoice_id = i.id

                        left join users `u` on ub.user_id = u.id

                        left join admins `a` on b.admin_id=a.id

                        left join cities `c` on b.city_id = c.id

                        left join taxi_types `tt` on b.taxi_type_id = tt.id

                        left join taxi_models `tm` on b.taxi_model_id = tm.id

                        left join bills `bill` on i.bill_id = bill.id

                        left join taxivaxi_admins `ta` ON ta.id = i.invoice_approved_by
                        
                        where  b.is_deleted = 0 and b.is_invoice = 1 and (i.status =3 or i.status=7)";
                        
                        
                        
                             if ($filter_by == '0') {
    
                                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                                    $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
                
                            } elseif ($filter_by == '1') {
                
                                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                                    $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";
                
                            } 
                
                           
                       
                        
                        if (! empty($booking_company_id)) {
                
                            $query .= " AND b.admin_id = '$booking_company_id'";
                
                        }
                        
                        $query .= " order by b.id desc ";
                      
                        
                    $sql = mysqli_query($this->db, $query);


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

    // Get All SPOC's Bookings with Details

    private function getAllSPOCTaxiBookings()

    {

        $token_id = $this->_request['access_token'];

        $spoc_id = $this->checkEmployee($token_id);

        try {

            $query = "CALL `AllSPOCTaxiBookings`($spoc_id)";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_user'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';
                    $rlt['is_cancel_request_raised'] = '0';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    } elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':

                            {

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':

                            {

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':

                            {

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':

                            {

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                    }

                    $pickup_datetime = $rlt['pickup_datetime'];

                    if (($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    }elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['tour_type'] == '0')

                        $rlt['tour_type'] = 'Radio';

                    elseif ($rlt['tour_type'] == '1')

                        $rlt['tour_type'] = 'Local';

                    else

                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    
                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }

                    array_push($result, $rlt);

                }

                while (mysqli_more_results($this->db) && mysqli_next_result($this->db)) {
                    $extra_result = mysqli_store_result($this->db);
                    if ($extra_result) {
                        mysqli_free_result($extra_result);
                    }
                }

                $booking_ids = array();
                foreach ($result as $booking_row) {
                    if (isset($booking_row['id']) && intval($booking_row['id']) > 0) {
                        $booking_ids[intval($booking_row['id'])] = intval($booking_row['id']);
                    }
                }
                
                // set defaults first
                foreach ($result as $result_key => $booking_row) {
                    $result[$result_key]['is_cancel_request_raised'] = '0';
                    $result[$result_key]['cancel_request_raised_by_name'] = '';
                    $result[$result_key]['cancel_request_raised_at'] = '';
                    $result[$result_key]['cancel_request_reason'] = '';
                }
                
                if (count($booking_ids) > 0) {
                    $booking_ids_csv = implode(',', $booking_ids);
                    $sql_cancel_requests = mysqli_query($this->db, "SELECT fcr.booking_id, fcr.reason, fcr.created_at,
                            CASE
                                WHEN fcr.requested_by_role = 'employee' THEN (SELECT p.people_name from people `p` where p.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'spoc' THEN (SELECT u.user_name from users `u` where u.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'admin' THEN (SELECT al.name from admin_logins `al` where al.id = fcr.requested_by LIMIT 1)
                                WHEN fcr.requested_by_role = 'taxivaxi' THEN (SELECT ta.username from taxivaxi_admins `ta` where ta.id = fcr.requested_by LIMIT 1)
                                ELSE ''
                            END `requested_by_name`
                        from taxi_cancel_requests `fcr`
                        where fcr.booking_id IN ($booking_ids_csv) AND fcr.request_status IN ('REQUESTED','PROCESSING')
                        ORDER BY fcr.created_at DESC");
                
                    $cancel_request_details = array();
                    if ($sql_cancel_requests && mysqli_num_rows($sql_cancel_requests) > 0) {
                        while ($cancel_request = mysqli_fetch_array($sql_cancel_requests, MYSQLI_ASSOC)) {
                            $cr_booking_id = intval($cancel_request['booking_id']);
                            // ORDER BY created_at DESC above, so the first row seen per booking_id is the latest request
                            if (!isset($cancel_request_details[$cr_booking_id])) {
                                $cancel_request_details[$cr_booking_id] = array(
                                    'raised_by_name' => isset($cancel_request['requested_by_name']) ? $cancel_request['requested_by_name'] : '',
                                    'raised_at'      => isset($cancel_request['created_at']) ? $cancel_request['created_at'] : '',
                                    'reason'         => isset($cancel_request['reason']) ? $cancel_request['reason'] : '',
                                );
                            }
                        }
                    }
                
                    foreach ($result as $result_key => $booking_row) {
                        $row_booking_id = isset($booking_row['id']) ? intval($booking_row['id']) : 0;
                        if (isset($cancel_request_details[$row_booking_id])) {
                            $result[$result_key]['is_cancel_request_raised'] = '1';
                            $result[$result_key]['cancel_request_raised_by_name'] = $cancel_request_details[$row_booking_id]['raised_by_name'];
                            $result[$result_key]['cancel_request_raised_at'] = $cancel_request_details[$row_booking_id]['raised_at'];
                            $result[$result_key]['cancel_request_reason'] = $cancel_request_details[$row_booking_id]['reason'];
                        }
                    }
                }

                $result = array(

                    'access_token' => $token_id,

                    'Bookings' => $result,

                    'PendingInvoices' => $pending_invoices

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

                    'spoc_id' => $spoc_id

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

    // Add Booking

public function addBooking()
    {

        $token_id = $this->_request['access_token'];

        $user_type = $this->_request['user'];
        $userType=$this->_request['user_type'];
        $admin_id = $this->_request['admin_id'];
        
        $spoc_id = $this->_request['spoc_id'];

        

        $taxivaxi_admin_id = 0;

        // if ($user_type == 'Taxivaxi') {

        //     $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        //     $spoc_id = $this->_request['spoc_id'];

        // } else

        //     $spoc_id = $this->checkEmployee($token_id);
            
        if ($this->_request['user'] == 'Taxivaxi'){
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        }elseif ($this->_request['user'] == 'Admin (online)' || $this->_request['user'] == 'Admin'){
            $admin = $this->checkAdmin($token_id);
            $admin_id = $admin['admin_id'];
        }else{
            $spoc_id = $this->checkEmployee($token_id);
        }

        

        $group_id = $this->_request['group_id'];

        $subgroup_id = $this->_request['subgroup_id'];

        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $billing_entity = $this->_request['billing_entity'];
        
        $billing_entity_id = $this->_request['billing_entity_id'];

        $tour_type = intval($this->_request['tour_type']);

        $ass_code = $this->_request['ass_code'];

        $booking_datetime = $this->_request['booking_datetime'];

        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];

        $pickup_datetime = $this->_request['pickup_datetime'];

        $assessment_city = $this->_request['assessment_city'];

        $has_single_employee = $this->_request['has_single_employee'];

        $no_of_bookings = $this->_request['no_of_bookings'];
        
        $is_extra_driver_needed = $this->_request['is_extra_driver_needed'];
        $event_id = $this->_request['event_id'];
        $is_personal_booking= $this->_request['is_personal_booking'];
        /*

         * if(strtotime($pickup_datetime) < time())

         * {

         * $response = array('success' => "0", 'error' => 'Please select future pickup date and time!!!');

         * $this->response($this->json($response),200);

         * }

         */

		if($this->_request['city_id'])

        	$city_id = $this->_request['city_id'];

		else

			$city_id = 0;

        $pickup_location = mysqli_escape_string($this->db, $this->_request['pickup_location']);

        if($this->_request['rate_id'])

        	$rate_id = $this->_request['rate_id'];

        else

        	$rate_id = 0;

        if($this->_request['taxi_type_id'])

        	$taxi_type_id = $this->_request['taxi_type_id'];

        else

        	$taxi_type_id = 1;

        $days = $this->_request['days'];

        $drop_city_name = mysqli_escape_string($this->db, $this->_request['drop_location']);

        $drop_location = mysqli_escape_string($this->db, $this->_request['drop_location']);

        $no_of_seats = intval($this->_request['no_of_seats']);

        if($this->_request['suggested_package'])

        	$suggested_package = $this->_request['suggested_package'];

        else

        	$suggested_package = '';

        $expected_hrs = 0;

        $expected_kms = 0;

        if($this->_request['expected_hrs'])

        	$expected_hrs = $this->_request['expected_hrs'];

        if($this->_request['expected_kms'])

        	$expected_kms = $this->_request['expected_kms'];

        if($this->_request['booking_type'])

        	$booking_type = $this->_request['booking_type'];

        else

        	$booking_type = '';

        $route = mysqli_escape_string($this->db, $this->_request['route']);

        $booking_email = $this->_request['booking_email'];

        $assistant_id = $this->_request['assistant_id'];

        $timestamp = strtotime($pickup_datetime);

        $current_timestamp = time();

        $nice_pdate = date('D, d M Y h:i A', $timestamp);

        //        if ($tour_type != '0' && ($rate_id == '0' || $rate_id == '')) {

        //            $response = array(

        //                'success' => "0",

        //                'error' => 'No Package for the Selected City and Taxi Type found. Please select another Taxi Type or City.'

        //            );

        //            $this->response($this->json($response), 200);

        //        }

        // Get Zone

        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");

        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);

        $zone_name = $rlt_zone['zone_name'];

        // Assessment Date Validation for TCS for local and outstation

        if ($tour_type != '0' && $admin_id == '1' && $user_type != 'Taxivaxi') {

            $sql_ass = mysqli_query($this->db, "SELECT id from assessment_code_service_dates where is_deleted=0 AND assessment_id IN (SELECT id from assessment_codes WHERE assessment_code = '$ass_code') and DATE('$pickup_datetime') between valid_from and valid_till");

            if (! mysqli_num_rows($sql_ass)) {

                $response = array(

                    'success' => "0",

                    'error' => "Booking Not Allowed for $ass_code on $nice_pdate. Please contact your Central Admin"

                );

                $this->response($this->json($response), 200);

            }

        }

        $a_id = array();

        $a_contact = array();

        $a_id_new = array();

        $a_id_old = array();

        $a_name = array();

        $a_email = array();

        $assessment_center_ids = array();

        $i = 1;

        $main_emp_name_contact_no = '';

        if ($has_single_employee == '1') {

            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");

            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

            array_push($a_id, $rltp['id']);

            array_push($a_name, $rltp['people_name']);

            array_push($a_contact, $rltp['people_contact']);

            array_push($a_email, $rltp['people_email']);

            $no_of_seats = 1;

        } 

        else 

        {

            for ($i; $i <= (int) $no_of_seats; $i ++) {

                array_push($a_id, $this->_request['employee_id_' . $i]);

                array_push($a_id_new, $this->_request['new_employee_id_' . $i]);

                array_push($a_id_old, $this->_request['old_employee_id_' . $i]);

                array_push($a_name, $this->_request['employee_name_' . $i]);

                array_push($a_contact, $this->_request['employee_contact_' . $i]);

                array_push($a_email, $this->_request['employee_email_' . $i]);

                array_push($assessment_center_ids, $this->_request['assessment_center_id_' . $i]);

            }

        }

        //$emp_name_contact_no = rtrim($emp_name_contact_no,"<br>");

        if (! $admin_id || ! $subgroup_id || ! $group_id || ! $spoc_id) {

            $response = array(  'success' => "0", 'error' => 'Unexpected Error Occured!!! If problem persists, please contact TaxiVaxi Admin.' );

            $this->response($this->json($response), 200);

        }

        // Employee Validation for TCS for local and outstation

        if ($tour_type != '0' && $admin_id == '1' && $user_type != 'Taxivaxi') 

        {

        	$employee_id = $a_id[0];

        	$employee_name = $a_name[0];

        	$query = "SELECT tset.* from tcs_spoc_employee_tagging `tset` INNER JOIN tcs_taxi_employees `tte` ON tset.employee_id = tte.id INNER JOIN people `p` ON p.people_cid = tte.people_cid where tset.is_expired=0 AND p.id = '$employee_id' and DATE('$pickup_datetime') between tset.tagging_start_date and tset.tagging_end_date";

            $sql_ass = mysqli_query($this->db, $query);

            if (!mysqli_num_rows($sql_ass)) {

                $response = array(

                    'success' => "0",

                    'error' => "Booking Not Allowed for selected employee on $nice_pdate. Please contact your Central Admin"

                );

                $this->response($this->json($response), 200);

            }

        }

        /*

         * $response = array('success' => "0", 'a_id' => $a_id,'a_name' => $a_name, 'a_contact' => $a_contact);

         * $this->response($this->json($response),200);

         */

        if (! $reason_booking) {

            $response = array(

                'success' => "0",

                'error' => 'Please enter reason of booking'

            );

            $this->response($this->json($response), 200);

        }

        /* $no_of_seats = 1; */

        if (! $booking_datetime)

            $booking_datetime = date('Y-m-d H:i');

        if (! $pickup_location) {

            $response = array(

                'success' => "0",

                'error' => 'Please enter pickup location'

            );

            $this->response($this->json($response), 200);

        }

        $booking_id = 0;

        $sms_nodes = array();

        $ssms_nodes = array();

        if ($user_type != 'Taxivaxi') {

            if ($current_timestamp > $timestamp) {

                $response = array(

                    'success' => "0",

                    'error' => 'Please check pickup date'

                );

                $this->response($this->json($response), 200);

            }

        }

        try {

            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level FROM admins WHERE id='$admin_id'");

            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

            $has_auth_level = $rlt_auth_check['has_auth_level'];
            
            $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
            $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
            $is_self_approver = $rlt_approval_check['is_self_approver'];
    
            if($is_self_approver == '1') //If Approver for himself, then no approval required
                $has_auth_level = '0';

            $booking_details['has_auth_level'] = $has_auth_level;
            
            

            if ($user_type == 'Taxivaxi' || $user_type == 'Admin' || $user_type == 'Admin (online)') {

                $auth_1_status = '1';

                $auth_2_status = '0';

                $auth_accept_timing = date('Y-m-d H:i', time());
                
                $has_auth_level = '0';

            } else {

                if ($has_auth_level == '1') {

                    $auth_1_status = '0';

                    $auth_2_status = '0';

                    $auth_accept_timing = null;

                } else {

                    $auth_1_status = '1';

                    $auth_2_status = '0';

                    $auth_accept_timing = date('Y-m-d H:i', time());

                }

            }

            // Add Booking

            $query = "INSERT into bookings (tour_type,city_id,pickup_location, drop_location,

			booking_date,pickup_datetime,rate_id,taxi_type_id, days,drop_city_name,created, modified,

			admin_id,group_id, subgroup_id,ass_code, reason_booking, no_of_seats,

			status_auth1, status_auth2, assessment_city, billing_entity,billing_entity_id, taxivaxi_user_id, booking_email, 

            zone_name, booking_type, passenger_details,approved_date,route,is_extra_driver_charge_applied,event_id,is_personal_booking) values

			('$tour_type','$city_id','$pickup_location','$drop_location',

			'$booking_datetime','$pickup_datetime','$rate_id','$taxi_type_id','$days','$drop_city_name',now(),now(),

			'$admin_id','$group_id', '$subgroup_id','$ass_code', '$reason_booking', '$no_of_seats',

			'$auth_1_status', '$auth_2_status', '$assessment_city','$billing_entity','$billing_entity_id',

            '$taxivaxi_admin_id','$booking_email','$zone_name','$booking_type','$main_emp_name_contact_no','$auth_accept_timing','$route','$is_extra_driver_needed','$event_id','$is_personal_booking')";

            if (! mysqli_query($this->db, $query)) {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db)

                );

                $this->response($this->json($response), 200);

            }

            /* mysqli_query($this->db, $query); */

            $main_booking_id = mysqli_insert_id($this->db);

            if($user_type == 'Taxivaxi'){

                $query = "UPDATE bookings set

    	           created_by = '$taxivaxi_admin_id',created_type ='Cotrav',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'

    	           where id = '$main_booking_id'";

            }elseif($user_type == 'Admin' || $user_type == 'Admin (online)'){

                $query = "UPDATE bookings set

    	           created_by = '$admin_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'

    	           where id = '$main_booking_id'";

            }else{

                $query = "UPDATE bookings set

    	           created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'

    	           where id = '$main_booking_id'";

            }

            mysqli_query($this->db, $query);

            // Add Spocs Booking Table

            /*

             * for($i=0; $i<(int)$no_of_seats; $i++)

             * {

             */

            $query = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$main_booking_id','$spoc_id')";

            mysqli_query($this->db, $query);

            /* } */

            $successfulBookings = [];

            $failedBookings = [];

            $singleBookingSuccess = false;

            $singleBookingError = "";

            if($no_of_bookings > 0){

            for ($j = 1; $j <= $no_of_bookings; $j++) { 

                $pickup_datetime = $this->_request['pickup_datetime_' . $j];

                 $emp_name_contact_no = '';

                    $query3 = "INSERT into bookings (tour_type,city_id,pickup_location, drop_location,

        			booking_date,pickup_datetime,rate_id,taxi_type_id, days,drop_city_name,created, modified,

        			admin_id,group_id, subgroup_id,ass_code, reason_booking, no_of_seats,

        			status_auth1, status_auth2, assessment_city, billing_entity,billing_entity_id, taxivaxi_user_id, booking_email, 

                    zone_name, booking_type, passenger_details,approved_date,event_id,is_personal_booking) values

        			('$tour_type','$city_id','$pickup_location','$drop_location',

        			'$booking_datetime','$pickup_datetime','$rate_id','$taxi_type_id','$days','$drop_city_name',now(),now(),

        			'$admin_id','$group_id', '$subgroup_id','$ass_code', '$reason_booking', '$no_of_seats',

        			'$auth_1_status', '$auth_2_status', '$assessment_city','$billing_entity','$billing_entity_id',

                    '$taxivaxi_admin_id','$booking_email','$zone_name','$booking_type','$emp_name_contact_no','$auth_accept_timing','$event_id','$is_personal_booking')";

                    mysqli_query($this->db, $query3);

                    $booking_id = mysqli_insert_id($this->db);

                    if (mysqli_error($this->db)) {

                        $response = array(

                            'success' => "0",

                            'error' => "Booking not recorded for pickupdate ".$pickup_datetime

                        );

                        $this->response($this->json($response), 200);

                    }

                    if($user_type == 'Taxivaxi'){

                        $query = "UPDATE bookings set created_by = '$taxivaxi_admin_id',created_type ='Cotrav',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi' where id = '$booking_id'";

                    }elseif($user_type == 'Admin' || $user_type == 'Admin (online)'){

                        $query = "UPDATE bookings set created_by = '$admin_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi' where id = '$booking_id'";

                    }else{

                        $query = "UPDATE bookings set created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi' where id = '$booking_id'";

                    }

                    mysqli_query($this->db, $query);

                    $query1 = "INSERT into user_bookings (admin_id,group_id,subgroup_id,booking_id,user_id) values ('$admin_id','$group_id','$subgroup_id','$booking_id','$spoc_id')";

                    mysqli_query($this->db, $query1);

                    if ($booking_id) {

                    $cq = mysqli_query($this->db, "SELECT corporate_code,notification_to_passengers FROM admins WHERE id='$admin_id'");

                    $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);

                    $corporate_code = $cqr['corporate_code'];

                    $reference_no = "TV" . $corporate_code . $booking_id;

                    $notification_to_passengers = $cqr['notification_to_passengers'];

                        $query = "UPDATE bookings set reference_no = '$reference_no' where id = '$booking_id'";

                        mysqli_query($this->db, $query);

                        if ($user_type != 'Taxivaxi') {

                            for ($i = 0; $i < $no_of_seats; $i ++) {

                                $eid = $a_id[$i];

                                $assessment_center_id=$assessment_center_ids[$i];

                                $q = "INSERT into people_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid'.'$assessment_center_id')";

                                mysqli_query($this->db, $q);

                            }

                            // Update contact numbers

                            for ($i = 0; $i < $no_of_seats; $i ++) {

                                $eid = $a_id[$i];

                                $eid = $a_id[$i];

                                $econtact = $a_contact[$i];

                                $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                                if($userType != 'spoc') {
                                mysqli_query($this->db, $q);
                                }
                            }

                            } else {

                            for ($i = 0; $i < $no_of_seats; $i ++) {

                                $eid = $a_id[$i];

                                $econtact = $a_contact[$i];

                                $ename = $a_name[$i];

                                $eemail = $a_email[$i];                 

                                $assessment_center_id=$assessment_center_ids[$i];

                                $has_dummy_email = 0;

                                if ($a_id_new[$i] != '')

                                    $ecid = $a_id_new[$i];

                                elseif ($a_id_old[$i] != '')

                                    $ecid = $a_id_old[$i];

                                else

                                    $ecid = time() + $i;

                                if (! $eemail) {

                                    $eemail = "a" . time() . $i . "@cotrav.co"; // dummy email id

                                    $has_dummy_email = 1;

                                }

                                if ($a_id[$i]) {

                                    $q = "UPDATE people set people_contact = '$econtact', people_email = '$eemail', people_cid = '$ecid', people_name = '$ename' where id = '$eid'";
                                    if($userType != 'spoc') {
                                    mysqli_query($this->db, $q);
                                    }

                                    $emp_id = $a_id[$i];

                                    $q = "INSERT into people_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                                } else {

                                    $emp_id = 0;

                                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                                    if (mysqli_num_rows($sqlp) > 0) {

                                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                                        $emp_id = $rltp['id'];

                                    } else {

                                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");

                                        $emp_id = mysqli_insert_id($this->db);

                                    }

                                    $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";

                                }

                                mysqli_query($this->db, $q);

                                $eid = NULL;

                            }

                        }

                        if ($assistant_id != '') {

                            $no_of_seats = $no_of_seats + 1;

                            mysqli_query($this->db, "INSERT INTO people_bookings (people_id, booking_id) VALUES ('$assistant_id', '$booking_id')");

                            mysqli_query($this->db, "UPDATE bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");

                        }

                    // Get package name

                    $sqll = mysqli_query($this->db, "SELECT r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` on b.rate_id = r.id left join taxi_types `tt` on b.taxi_type_id = tt.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                    $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                    // Generete common varialble for email

                    $booking_details['reference_no'] = $reference_no;

                    $booking_details['pickup_location'] = $pickup_location;

                    $booking_details['pickup_datetime'] = $pickup_datetime;

                    $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                    if ($tour_type == '0') {

                        $booking_details['trip'] = 'Radio Taxi';

                        $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                    } elseif ($tour_type == '1') {

                        $booking_details['trip'] = 'Local';

                    } else {

                        $booking_details['trip'] = 'Outstation';

                    }

                    if ($tour_type == '0') {

                        $booking_details['package'] = 'Radio';

                        $booking_details['drop_location'] = $drop_location;

                    } elseif ($tour_type == '1') {

                        $booking_details['package'] = $resultl['package_name'];

                        $booking_details['drop_location'] = $drop_location;

                    } else {

                        $booking_details['package'] = $days . " Days";

                        $booking_details['drop_location'] = $drop_city_name;

                    }

                    if ($tour_type == '0') {

                        $booking_details['taxi_type_name'] = 'Sedan';

                    } else {

                        $booking_details['taxi_type_name'] = $resultl['taxi_type_name'];

                    }

                    // Get taxi details from taxi_model_id

                    $sqll = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                    $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                    if ($tour_type == '0') {

                        $booking_details['car_type'] = 'Radio Taxi';

                    } else {

                        $booking_details['car_type'] = $resultl['name'];

                    }

                    // Generate spoc details for email

                    $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, a.corporate_name from user_bookings `b`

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

                    for ($i = 1; $i <= 1; $i ++) {

                        $e_id = $booking_details['user_cid'];

                        $n = $booking_details['name'];

                        $c = $booking_details['corporate_name'];

                        $company_name = $c;

                        $e = $booking_details['email'];

                        $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                    }

                    // Generate employee details for email

                    $sqlt = mysqli_query($this->db, "SELECT p.people_cid, p.people_name, p.people_email, p.people_contact, p.is_cxo, p.assistant_id, p.home_city from people_bookings `pb`

    					left join people `p` on pb.people_id = p.id

    					where pb.booking_id = '$booking_id'");

                    $employee_details = '';

                    $oes = array();

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $e_id = $resultt['people_cid'];

                        $n = $resultt['people_name'];

                        $c = $resultt['people_contact'];

                        $e = $resultt['people_email'];

                        $oes[] = $resultt;

                        $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                    }

                    $emp_name_contact_no .= $oes[0]['people_name']." (".$oes[0]['people_contact'].")";

                    mysqli_query($this->db, "UPDATE bookings set passenger_details = '$emp_name_contact_no' where id = '$booking_id'");

                    // Approver Details

                        	$sqla = mysqli_query($this->db, "SELECT sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`,ga.contact_no `contact_approver_2`,
            				ga.name `approver_2`, ga.email `email_approver_2`, b.id `bk_id`,ssi.sender_id `sms_sender_id`, a.is_sms_sent, a.is_whatsapp_sent, b.ass_code ,b.billing_entity
            				from bookings `b` INNER JOIN subgroups `s` ON b.subgroup_id = s.id INNER JOIN subgroup_authenticater `sa` ON s.authenticater_id = sa.id 
            				INNER JOIN `groups` `g` ON b.group_id = g.id INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id INNER JOIN admins `a` on b.admin_id = a.id INNER JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where  b.is_deleted = 0 and b.id = '$booking_id' group by b.id;");


                                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                                $booking_details['approver_1'] = $resulta['approver_1'];

                                $booking_details['approver_2'] = $resulta['approver_2'];
                                
                                $booking_details['approver1_email'] = $resulta['email_approver_1'];

                                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                                $booking_details['ass_code'] = $resulta['ass_code'];

                                $booking_details['billing_entity'] = $resulta['billing_entity'];

                                $booking_details['reason_booking'] = $resulta['reason_booking'];

                                $sms_sender_id = $resulta['sms_sender_id'];

                                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                                $is_sms_sent = $resulta['is_sms_sent'];
                                
                                $approver1contact = $resulta['contact_approver_1'];

                                $approver2contact = $resulta['contact_approver_2'];

                    $i = 1;

                    // Communicate to all passengers

                    $sqlt = mysqli_query($this->db, "SELECT p.people_cid, p.people_name, p.people_email, p.people_contact,p.cc_emails from people_bookings `pb`

    					left join people `p` on pb.people_id = p.id

    					where pb.booking_id = '$booking_id'");

                    $booking_details['booking_id'] = $reference_no;

                    $reference_no = $booking_details['booking_id'];
                    
                    if($booking_details['ass_code'] =='' || $booking_details['ass_code'] ==NULL)
                    $assessment_code='NA';
                    else
                    $assessment_code=$booking_details['ass_code'];
                    
                    if($booking_details['billing_entity'])
    					$billing_entity= $booking_details['billing_entity'];
    				else
    					$billing_entity= 'NA';
    					
    				if($booking_details['reason_booking'])
    					$reason_of_booking= $booking_details['reason_booking'];
    					else
    					$reason_of_booking= 'NA';
    					
    				if($booking_details['drop_location'])
    					$drop_location= $booking_details['drop_location'];
    				else
    					$drop_location= 'NA';
    					
    				$service_refno='Taxi|'.$reference_no."|".$subgroup_id."|".$group_id;

                    if($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                    
                    $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,$has_auth_level,'cab@cotrav.co','Add-Booking',$billing_entity);
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                    $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                    
                    if ($has_auth_level == '1') {

                        if ($send_email == '1') {

                            if ($sms_sender_id == 'TXIVXI'){

                                 // Communication to Approver

                                $mail_body = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);

                                $this->sendAsyncEmail("sendEmail",$to, "$reference_no | Taxi Booking Need Approval ",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                                if($is_whatsapp_sent){
                                    $dynamicInteractiveData2 = [$booking_details['approver_2'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_location'],$drop_location,$booking_details['pickup_datetime'],$booking_details['trip'],$booking_details['package'],$booking_details['car_type']];
                                    // sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($approver2contact,'taxi_booking_approval_request', $dynamicInteractiveData2,$service_refno);
                                    // if($approver2contact != $approver1contact){
                                    //   $dynamicInteractiveData1 = [$booking_details['approver_1'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_location'],$drop_location,$booking_details['pickup_datetime'],$booking_details['trip'],$booking_details['package'],$booking_details['car_type']];
                                    //     sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($approver1contact,'taxi_booking_approval_request', $dynamicInteractiveData1,$service_refno);
                                    // }
                                }

                            }else if ($sms_sender_id == 'COTRAV'){
                                

                                $mail_body = ctbookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | Taxi Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            }

                            // Send Notification

                            $notification_data = array(

                                "booking_id" => $booking_id,

                                "reference_no" => $booking_details['reference_no'],

                                "spoc_name" => $booking_details['name'],

                                "pickup_time" => date('d M Y H:i', strtotime($pickup_datetime)),

                                "pickup_from" => $pickup_location,

                                "drop_to" => $drop_location,

                                "type" => "taxi"

                            );

                            $fcm = new FCM();

                            $fcm->send_notification($resulta['approver1_regid'], $notification_data);

                            $fcm->send_notification($resulta['approver2_regid'], $notification_data);

                        }

                        // sms to approver 2

                        if ($send_sms == '1') 

                        {

                            if ($sms_sender_id == 'TXIVXI'){

                                $template_name = "Taxi Booking to Approve"; 

                                $placeholders = [

                                    'name' => $booking_details['approver_2'],

                                    'reference_no' => $booking_details['booking_id'],

                                    'from' => $booking_details['name'],

                                    'pickup_location' => $booking_details['pickup_location'],

                                    'time' => $booking_details['pickup_datetime'],

                                    'trip_type' => $booking_details['package'],

                                    'taxi_type' => $booking_details['taxi_type_name'],

                                    'number' => $booking_details['taxivaxi_number']

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_2'],

                                    'placeholders' => $placeholders

                                ];

                                $placeholders = [

                                    'name' => $booking_details['approver_1'],

                                    'reference_no' => $booking_details['booking_id'],

                                    'from' => $booking_details['name'],

                                    'pickup_location' => $booking_details['pickup_location'],

                                    'time' => $booking_details['pickup_datetime'],

                                    'trip_type' => $booking_details['package'],

                                    'taxi_type' => $booking_details['taxi_type_name'],

                                    'number' => $booking_details['taxivaxi_number']

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_1'],

                                    'placeholders' => $placeholders

                                ];

                            }elseif ($sms_sender_id == 'COTRAV'){

                                $template_name = "booking_to_be_approved"; 

                                $placeholders = [

                                    'name' => $booking_details['approver_1'],

                                    'reference_no' => $booking_details['booking_id'],

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_1'],

                                    'placeholders' => $placeholders

                                ];

                                $placeholders = [

                                    'name' => $booking_details['approver_2'],

                                    'reference_no' => $booking_details['booking_id'],

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $resulta['contact_approver_2'],

                                    'placeholders' => $placeholders

                                ];

                            }

                            $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                            $regards = $email_content_details['regards'];

                            //Send WhatsApp Message

                            $approver1 = $booking_details['approver_1'];

                            $spoc_name = $booking_details['name'];

                            $pickup_time = date('d M Y H:i', strtotime($pickup_datetime));

                            $package = $booking_details['package'];

                            $taxi_type = $booking_details['taxi_type_name'];

                            $taxivaxi_support_no = $booking_details['support_no'];

                            $dynamicData = [$approver1, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                            if ($sms_sender_id == 'TXIVXI'){

                                sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_1']);

                            }else if ($sms_sender_id == 'COTRAV'){

                                // $dynamicData = [$approver1,$reference_no,'Cab'];

                                $dynamicData = [$approver1,$reference_no,'Cab',$regards];

                                if($is_whatsapp_sent){

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_1'],'pending_booking_to_approver', $dynamicData);

                                }

                            }

                            $approver2 = $booking_details['approver_2'];

                            $dynamicData = [$approver2, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                            if ($sms_sender_id == 'TXIVXI'){

                                sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_2']);

                            }else if($sms_sender_id == 'COTRAV'){

                                if($resulta['contact_approver_1'] != $resulta['contact_approver_2']){

                                    // $dynamicData = [$approver2,$reference_no,'Cab'];

                                    $dynamicData = [$approver2,$reference_no,'Cab',$regards];

                                    if($is_whatsapp_sent){

                                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_2'],'pending_booking_to_approver', $dynamicData);

                                    }

                                }

                            }

                        }

                    }else{

                         // Communication to Spoc

                        if ($send_email == '1') {

                            if (!in_array($user_type, ['Employee', 'Employee (online)'])) {
                                if ($sms_sender_id == 'TXIVXI'){

                                $mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);

                                $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking ",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");

                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = ctbookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);

                                  $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                            }
                            }
                            
                            

                        }

                        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                            if ($has_auth_level == '0' && $send_email == '1' && $notification_to_passengers == '1' && (in_array($user_type, ['Employee', 'Employee (online)']))) {

                                if ($sms_sender_id == 'TXIVXI'){
                                    $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name']);
                                    $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking ",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");

                                }else if ($sms_sender_id == 'COTRAV'){
                                    $mail_body = ctbookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name'],$email_content_details);
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                }

                            }

                            if ($has_auth_level == '0') // Send SMS to employees if booking is not to be approved by approver

                            {

                                if ($send_sms == '1' && $notification_to_passengers == '1') {

                                    if ($sms_sender_id == 'TXIVXI'){

                                        $m = "Dear " . $resultt['people_name'] . ",\n\nBooking successfully registered with id " . $reference_no . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                                        // sendESMS($resultt['people_contact'], $m);

                                        $data['msg'] = $m;

                                        $data['contact_no'] = $resultt['people_contact'];

                                        $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                                    }

                                }

                            }

                        }

                    }

                    // sms to spoc

                    if ($send_sms == '1') {

                        if($sms_sender_id == 'TXIVXI'){

                                $m = "Dear " . $booking_details['name'] . ",\n\nBooking successfully registered with id " . $booking_details['booking_id'] . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                        }

                    }

                    // sms / email to taxivaxi in case there is no approver

                    if ($has_auth_level == '0') {

                        if ($send_sms == '1') {

                            if ($sms_sender_id == 'TXIVXI'){

                                $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";

                                $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS, $booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking",$m,"",'cab@cotrav.co',"","","");
                            }else if ($sms_sender_id == 'COTRAV'){

                                $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>Cotrav";

                                $this->sendAsyncEmail("sendCotravEmail",TAXIVAXI_TAXI_EMAILS, $booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking ",$m,"",'cab@cotrav.co',"","","");

                            }

                        }

                    }

                    // Send SMS

                    sendMultipleRequestCurl($ssms_nodes);

                    if($is_sms_sent){

                        newsmstemplatefunction($sms_nodes,$sms_sender_id);

                    }

                    // Send Response

                        $successfulBookings[] = [

                            'booking_id' => $booking_id,

                            'pickup_datetime' => $pickup_datetime

                        ];

                    } else {

                        $failedBookings[] = [

                            'pickup_datetime' => $pickup_datetime,

                            'error' => mysqli_error($this->db)

                        ];

                    }

                }

            }

            if ($main_booking_id) {

                $booking_id=$main_booking_id;

                $cq = mysqli_query($this->db, "SELECT corporate_code,notification_to_passengers FROM admins WHERE id='$admin_id'");

                $cqr = mysqli_fetch_array($cq, MYSQLI_ASSOC);

                $corporate_code = $cqr['corporate_code'];

                $reference_no = "TV" . $corporate_code . $booking_id;

                $notification_to_passengers = $cqr['notification_to_passengers'];

                // Add Reference No

                try {

                    $query = "UPDATE bookings set reference_no = '$reference_no' where id = '$booking_id'";

                    mysqli_query($this->db, $query);

                    if ($user_type != 'Taxivaxi') {

                        for ($i = 0; $i < $no_of_seats; $i ++) {

                            $eid = $a_id[$i];

                            $assessment_center_id=$assessment_center_ids[$i];

                            $q = "INSERT into people_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid','$assessment_center_id')";

                            mysqli_query($this->db, $q);

                        }

                        // Update contact numbers

                        for ($i = 0; $i < $no_of_seats; $i ++) {

                            $eid = $a_id[$i];

                            $eid = $a_id[$i];

                            $econtact = $a_contact[$i];

                            $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";
                            if($userType != 'spoc') {
                            mysqli_query($this->db, $q);
                            }
                        }

                    } else {

                        for ($i = 0; $i < $no_of_seats; $i ++) {

                            $eid = $a_id[$i];

                            $econtact = $a_contact[$i];

                            $ename = $a_name[$i];

                            $eemail = $a_email[$i];

                            $has_dummy_email = 0;

                            if ($a_id_new[$i] != '')

                                $ecid = $a_id_new[$i];

                            elseif ($a_id_old[$i] != '')

                                $ecid = $a_id_old[$i];

                            else

                                $ecid = time() + $i;

                            if (! $eemail) {

                                $eemail = "a" . time() . $i . "@cotrav.co"; // dummy email id

                                $has_dummy_email = 1;

                            }

                            if ($a_id[$i]) {

                                $q = "UPDATE people set people_contact = '$econtact', people_email = '$eemail', people_cid = '$ecid', people_name = '$ename' where id = '$eid'";
                                if($userType != 'spoc') {
                                mysqli_query($this->db, $q);
                                }
                                $emp_id = $a_id[$i];

                                $assessment_center_id=$assessment_center_ids[$i];

                                $q = "INSERT into people_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                            } else {

                                $emp_id = 0;

                                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                                if (mysqli_num_rows($sqlp) > 0) {

                                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                                    $emp_id = $rltp['id'];

                                } else {

                                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");

                                    $emp_id = mysqli_insert_id($this->db);

                                }

                                $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";

                            }

                            mysqli_query($this->db, $q);

                            $eid = NULL;

                        }

                    }

                    if ($assistant_id != '') {

                        $no_of_seats = $no_of_seats + 1;

                        mysqli_query($this->db, "INSERT INTO people_bookings (people_id, booking_id) VALUES ('$assistant_id', '$booking_id')");

                        mysqli_query($this->db, "UPDATE bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");

                    }

                } catch (Exception $e) {

                    $response = array(

                        'success' => "0",

                        'error' => $e->getMessage()

                    );

                    $this->response($this->json($response), 200);

                }

                // }

                // ///////////////////////////communication

                // Get package name

                $sqll = mysqli_query($this->db, "SELECT r.package_name, tt.name `taxi_type_name` from bookings `b` left join rates `r` on b.rate_id = r.id left join taxi_types `tt` on b.taxi_type_id = tt.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                // Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['reference_no'] = $reference_no;

                $booking_details['pickup_location'] = $pickup_location;

                $booking_details['pickup_datetime'] = $pickup_datetime;

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($tour_type == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($tour_type == '1') {

                    $booking_details['trip'] = 'Local';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($tour_type == '0') {

                    $booking_details['package'] = 'Radio';

                    $booking_details['drop_location'] = $drop_location;

                } elseif ($tour_type == '1') {

                    $booking_details['package'] = $resultl['package_name'];

                    $booking_details['drop_location'] = $drop_location;

                } else {

                    $booking_details['package'] = $days . " Days";

                    $booking_details['drop_location'] = $drop_city_name;

                }

                if ($tour_type == '0') {

                    $booking_details['taxi_type_name'] = 'Sedan';

                } else {

                    $booking_details['taxi_type_name'] = $resultl['taxi_type_name'];

                }

                // Get taxi details from taxi_model_id

                $sqll = mysqli_query($this->db, "SELECT tt.name  from bookings `b` left join taxi_types `tt` on b.taxi_type_id = tt.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

                if ($tour_type == '0') {

                    $booking_details['car_type'] = 'Radio Taxi';

                } else {

                    $booking_details['car_type'] = $resultl['name'];

                }

                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, a.corporate_name from user_bookings `b`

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $company_name = $c;

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT p.people_cid, p.people_name, p.people_email, p.people_contact, p.is_cxo, p.assistant_id, p.home_city,p.cc_emails from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                $main_emp_name_contact_no .= $oes[0]['people_name']." (".$oes[0]['people_contact'].")";

                mysqli_query($this->db, "UPDATE bookings set passenger_details = '$main_emp_name_contact_no' where id = '$booking_id'");

                // Approver Details

                $sqla = mysqli_query($this->db, "SELECT sa.name `approver_1`, sa.email `email_approver_1`, sa.contact_no `contact_approver_1`, sa.fcm_regid `approver1_regid`,

                            ga.name `approver_2`, ga.email `email_approver_2`, ga.contact_no `contact_approver_2`, ga.fcm_regid `approver2_regid`,

                            b.id `bk_id`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,b.billing_entity,b.ass_code,b.reason_booking

					        from bookings `b`

					        left join subgroups `s` on b.subgroup_id = s.id

					INNER join subgroup_authenticater `sa` on s.authenticater_id = sa.id

					INNER join `groups` `g` on b.group_id = g.id

					INNER join group_authenticater `ga` on g.authenticater_id = ga.id

                    INNER join admins `a` on b.admin_id = a.id

					INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['approver_1'] = $resulta['approver_1'];

                $booking_details['approver_2'] = $resulta['approver_2'];
                
                $booking_details['approver1_email'] = $resulta['email_approver_1'];

                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                $sms_sender_id = $resulta['sms_sender_id'];

                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];
                
                $approver1contact= $resulta['contact_approver_1'];
                
                $approver2contact= $resulta['contact_approver_2'];

                $i = 1;

                // Communicate to all passengers

                $sqlt = mysqli_query($this->db, "SELECT p.people_cid, p.people_name, p.people_email, p.people_contact,p.cc_emails from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                    if($resulta['ass_code'] =='' || $resulta['ass_code'] ==NULL)
                    $assessment_code='NA';
                    else
                    $assessment_code=$resulta['ass_code'];
                    
                    if($resulta['billing_entity'])
    					$billing_entity= $resulta['billing_entity'];
    				else
    					$billing_entity= 'NA';
    					
    				if($resulta['reason_booking'])
    					$reason_of_booking= $resulta['reason_booking'];
    					else
    					$reason_of_booking= 'NA';
    					
    				if($booking_details['drop_location'])
    					$drop_location= $booking_details['drop_location'];
    				else
    					$drop_location= 'NA';
    					
    				$service_refno='Taxi|'.$reference_no."|".$subgroup_id."|".$group_id;
    				
                    if($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                    
                    $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,$has_auth_level,'cab@cotrav.co','Add-Booking',$billing_entity);
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                    $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                    
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    if ($send_email == '1' && $notification_to_passengers == '1') {
                    
                  
                        // if ($sms_sender_id == 'TXIVXI'){      
                      
                        //     $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name']);

                        //         $this->sendAsyncEmail("sendEmail",$resultt['people_email'],"$reference_no | New Taxi Booking",$mail_body,'',"cab@cotrav.co",'',"","");
                               
                        // }else if ($sms_sender_id == 'COTRAV'){

                
                        //     $email_content_details = $this->getEmailContentData($admin_id,'Taxi');

                        //     $mail_body = ctbookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $resultt['people_name'],$email_content_details);
                        //     if(empty($email_content_details['cc_emails'])){
                                          
                        //         if($resultt['people_email'] != $booking_details['email']){
                                    
                        //              $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'],"$reference_no | New Taxi Booking",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$resultt['cc_emails'],"","");
                                
                        //         }
                        //     }else{
                        //         $cc=$email_content_details['cc_emails'];
                        //         if(!empty($resultt['cc_emails']))
                        //         $cc .= ',' . $resultt['cc_emails'];
                          
                        //          $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultt['people_email'],"$reference_no | New Taxi Booking",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc,"","");
                               
                        //     }

                        // }

                    }

                    if ($has_auth_level == '0') // Send SMS to employees if booking is not to be approved by approver
                    {

                        if ($send_sms == '1' && $notification_to_passengers == '1') {

                            if ($sms_sender_id == 'TXIVXI'){

                                $m = "Dear " . $resultt['people_name'] . ",\n\nBooking successfully registered with id " . $reference_no . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                                // sendESMS($resultt['people_contact'], $m);

                                $data['msg'] = $m;

                                $data['contact_no'] = $resultt['people_contact'];

                                $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                            }

                            // else if($sms_sender_id == 'COTRAV'){

                            //     $template_name = "booking_received"; 

                            //     $placeholders = [

                            //         'name' => $resultt['people_name'],

                            //         'reference_no' => $reference_no,

                            //     ];

                            //     $sms_nodes[] = [

                            //         'template_name' => $template_name,

                            //         'contact_no' => $resultt['people_contact'],

                            //         'placeholders' => $placeholders

                            //     ];

                            // }

                        }

                    }

                    // else{

                    //     if ($send_sms == '1' && $notification_to_passengers == '1') {

                    //         if($sms_sender_id == 'COTRAV'){

                    //             $template_name = "booking_pending_for_approval"; 

                    //             $placeholders = [

                    //                 'name' => $resultt['people_name'],

                    //                 'reference_no' => $reference_no,

                    //             ];

                    //             $sms_nodes[] = [

                    //                 'template_name' => $template_name,

                    //                 'contact_no' => $resultt['people_contact'],

                    //                 'placeholders' => $placeholders

                    //             ];

                    //         }

                    //     }

                    // }

                }

                $booking_details['booking_id'] = $reference_no;

                $reference_no = $booking_details['booking_id'];
                // $sms_sender_id = 'TXIVXI';
                if ($has_auth_level == '1') {

                    if ($send_email == '1') {

                        if ($sms_sender_id == 'TXIVXI'){
                             // Communication to Approver 
                            $mail_body = bookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$to,"$reference_no | Taxi Booking Need Approval",$mail_body,'',"cab@cotrav.co",$cc_addresses,"","");
                            
                            if($is_whatsapp_sent){
                                    $dynamicInteractiveData2 = [$booking_details['approver_2'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_location'],$drop_location,$booking_details['pickup_datetime'],$booking_details['trip'],$booking_details['package'],$booking_details['car_type']];
                                    // sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader('8999463315','taxi_booking_approval_request', $dynamicInteractiveData2,$service_refno);
                                    // if($approver2contact != $approver1contact){
                                    //   $dynamicInteractiveData1 = [$booking_details['approver_1'],$reference_no,$assessment_code,$billing_entity,$reason_of_booking,$booking_details['pickup_location'],$drop_location,$booking_details['pickup_datetime'],$booking_details['trip'],$booking_details['package'],$booking_details['car_type']];
                                    //     sendCheerioInteractiveWhatsTXIVXIappMessageWithoutHeader($approver1contact,'taxi_booking_approval_request', $dynamicInteractiveData1,$service_refno);
                                    // }
                                }
                              
                        }else if ($sms_sender_id == 'COTRAV'){
                             // Communication to Approver 
                            $mail_body = ctbookingDetailsToAuthone_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);
                             $this->sendAsyncEmail("sendCotravCustomizeEmail",$to,"$reference_no | Taxi Booking Need Approval",$mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }

                        // Send Notification

                        $notification_data = array(

                            "booking_id" => $booking_id,

                            "reference_no" => $booking_details['reference_no'],

                            "spoc_name" => $booking_details['name'],

                            "pickup_time" => date('d M Y H:i', strtotime($pickup_datetime)),

                            "pickup_from" => $pickup_location,

                            "drop_to" => $drop_location,

                            "type" => "taxi"

                        );

                        $fcm = new FCM();

                        $fcm->send_notification($resulta['approver1_regid'], $notification_data);

                        $fcm->send_notification($resulta['approver2_regid'], $notification_data);

                    }

                    // sms to approver 2

                    if ($send_sms == '1') 

                    {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Taxi Booking to Approve"; 

                            $placeholders = [

                                'name' => $booking_details['approver_2'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => $booking_details['pickup_location'],

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['taxi_type_name'],

                                'number' => $booking_details['taxivaxi_number']

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resulta['contact_approver_2'],

                                'placeholders' => $placeholders

                            ];

                            // $m = "Dear " . $booking_details['approver_2'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . ".\nWe request you to take appropriate action on the same.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi";

                            // sendESMS($resulta['contact_approver_2'], $m);

                            // $data['msg'] = $m;

                            // $data['contact_no'] = $resulta['contact_approver_2'];

                            // $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                            $placeholders = [

                                'name' => $booking_details['approver_1'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => $booking_details['pickup_location'],

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['taxi_type_name'],

                                'number' => $booking_details['taxivaxi_number']

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resulta['contact_approver_1'],

                                'placeholders' => $placeholders

                            ];

                            // $m = "Dear " . $booking_details['approver_1'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . ".\nWe request you to take appropriate action on the same.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi";

                            // $data['msg'] = $m;

                            // $data['contact_no'] = $resulta['contact_approver_1'];

                            // $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                        }elseif ($sms_sender_id == 'COTRAV'){

                            $template_name = "booking_to_be_approved"; 

                            $placeholders = [

                                'name' => $booking_details['approver_1'],

                                'reference_no' => $booking_details['booking_id'],

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resulta['contact_approver_1'],

                                'placeholders' => $placeholders

                            ];

                            $placeholders = [

                                'name' => $booking_details['approver_2'],

                                'reference_no' => $booking_details['booking_id'],

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resulta['contact_approver_2'],

                                'placeholders' => $placeholders

                            ];

                        }

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $regards = $email_content_details['regards'];

                        //Send WhatsApp Message

                        $approver1 = $booking_details['approver_1'];

                        $spoc_name = $booking_details['name'];

                        $pickup_time = date('d M Y H:i', strtotime($pickup_datetime));

                        $package = $booking_details['package'];

                        $taxi_type = $booking_details['taxi_type_name'];

                        $taxivaxi_support_no = $booking_details['support_no'];

                        $dynamicData = [$approver1, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                        if ($sms_sender_id == 'TXIVXI'){

                            sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_1']);

                        }else if ($sms_sender_id == 'COTRAV'){

                            // $dynamicData = [$approver1,$reference_no,'Cab'];

                            $dynamicData = [$approver1,$reference_no,'Cab',$regards];

                            if($is_whatsapp_sent){

                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_1'],'pending_booking_to_approver', $dynamicData);

                            }

                        }

                        $approver2 = $booking_details['approver_2'];

                        $dynamicData = [$approver2, $reference_no, $spoc_name, $pickup_location, $pickup_time, $package,$taxi_type , $taxivaxi_support_no];

                        if ($sms_sender_id == 'TXIVXI'){

                            sendWhatsappMessage('taxi_booking_to_approve', $dynamicData, '', '91'.$resulta['contact_approver_2']);

                        }else if($sms_sender_id == 'COTRAV'){

                            // $dynamicData = [$approver2,$reference_no,'Cab'];

                            $dynamicData = [$approver2,$reference_no,'Cab',$regards];

                            if($is_whatsapp_sent){

                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($resulta['contact_approver_2'],'pending_booking_to_approver', $dynamicData);

                            }

                        }

                    }

                    // if ($sms_sender_id == 'COTRAV'){

                    //     $template_name = "booking_pending_for_approval"; 

                    //     $placeholders = [

                    //         'name' => $booking_details['name'],

                    //         'reference_no' => $booking_details['booking_id'],

                    //     ];

                    //     $sms_nodes[] = [

                    //         'template_name' => $template_name,

                    //         'contact_no' => $booking_details['user_contact'],

                    //         'placeholders' => $placeholders

                    //     ];

                    // }

                }else{
                    if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                        if ($send_email == '1' && $notification_to_passengers == '1') 
                        {
                        if ($sms_sender_id == 'TXIVXI')
                        {
                            $mail_body = bookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $people_name);
                            $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking | " . $corporate_name, $mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                        }
                        else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbookingDetailsToUser_New($booking_details, $i, $user_details, $employee_details, $oes, $people_name,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking " , $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                    }
                    }else{
                        if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = bookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$to, "$reference_no | New Taxi Booking | " . $corporate_name, $mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = ctbookingDetailsToSpoc_New($booking_details, $i, $user_details, $employee_details, $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$reference_no | New Taxi Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                        }
                        
                    }
                    }
                }
                // sms to spoc

                if ($send_sms == '1') {

                    if($sms_sender_id == 'TXIVXI'){

                            $m = "Dear " . $booking_details['name'] . ",\n\nBooking successfully registered with id " . $booking_details['booking_id'] . ".\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nDrop: " . $booking_details['drop_location'] . "\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['taxi_type_name'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                            // Commented - SMS to SPOC

                            /*

                            * $data['msg'] = $m;

                            * $data['contact_no'] = $booking_details['user_contact'];

                            * $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                            */

                    }

                    // else if ($sms_sender_id == 'COTRAV'){

                    //     if($has_auth_level == '0'){

                    //         $template_name = "booking_received"; 

                    //         $placeholders = [

                    //             'name' => $booking_details['name'],

                    //             'reference_no' => $booking_details['booking_id'],

                    //         ];

                    //         $sms_nodes[] = [

                    //             'template_name' => $template_name,

                    //             'contact_no' => $booking_details['user_contact'],

                    //             'placeholders' => $placeholders

                    //         ];

                    //     }

                    // }

                }

                // sms / email to taxivaxi in case there is no approver

                if ($has_auth_level == '0') {

                    if ($sms_sender_id == 'COTRAV'){

                        if($admin_id != '1' && $admin_id != '76')

                        {

                            $ref_no = $booking_details['booking_id'];

                            $dynamicData = ['cab',$ref_no];

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        }

                    }

                    if ($send_sms == '1') {

                        // $m = "New Booking - ".$booking_details['booking_id'].".\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['taxi_type_name'].".\nTaxiVaxi";

                        if ($sms_sender_id == 'TXIVXI'){

                            $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>TaxiVaxi";
                            $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking",$m,'',"cab@cotrav.co",'',"","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $m = "New Taxi Booking - " . $booking_details['booking_id'] . ".<br><br>Pickup from: " . $booking_details['pickup_location'] . "<br>Pickup Time: " . date('d M Y H:i', strtotime($booking_details['pickup_datetime'])) . ".<br>Trip Type: " . $booking_details['package'] . ".<br>Taxi Type: " . $booking_details['taxi_type_name'] . ".<br><br>Regards,<br>Cotrav";
                            $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['booking_id'] . " | New " . $booking_details['trip'] . " Booking",$m,'',"cab@cotrav.co",'',"","");
                        }

                    }

                }

                // Send SMS

                sendMultipleRequestCurl($ssms_nodes);

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                // Send Response

                 $singleBookingSuccess = true;

                $responseMessage = "Bookings processed.";

                if (!empty($successfulBookings) && empty($failedBookings) && $singleBookingSuccess) {

                    $responseMessage = "All bookings added successfully.";

                } elseif (!empty($successfulBookings) && $singleBookingSuccess) {

                    $responseMessage = "Multiple bookings added successfully, but some failed.";

                } elseif (!empty($failedBookings) || !$singleBookingSuccess) {

                    $responseMessage = "Partial success: Some bookings failed.";

                } elseif ((empty($successfulBookings) && empty($failedBookings)) || $singleBookingSuccess) {

                    $responseMessage = "Booking $reference_no Added Successfully.";

                } else {

                    $responseMessage = "All bookings failed.";

                }

                $result = array(

                    'access_token' => $token_id,

                    'Message' => $responseMessage,

                    'BookingDetails' => $result,

                    'BookingId' => $reference_no,

                    'notification_data' => $data

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result

                );

                $this->response($this->json($success), 200);

            } else {

                $singleBookingError = mysqli_error($this->db);

                $responseMessage = "Bookings processed.";

                if (!empty($successfulBookings) && empty($failedBookings) && $singleBookingSuccess) {

                    $responseMessage = "All bookings added successfully.";

                } elseif (!empty($successfulBookings) && $singleBookingSuccess) {

                    $responseMessage = "Multiple bookings added successfully, but some failed.";

                } elseif (!empty($failedBookings) || !$singleBookingSuccess) {

                    $responseMessage = "Partial success: Some bookings failed.";

                }elseif ((empty($successfulBookings) && empty($failedBookings)) || $singleBookingSuccess) {

                    $responseMessage = "Booking $reference_no Added Successfully.";

                }  else {

                    $responseMessage = "All bookings failed.";

                }

                $response = array(

                    'success' => "0",

                    'error' => $responseMessage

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


    // private function editTaxiBooking()

    // {

    //     $token_id = $this->_request['access_token'];

    //     $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

    //     $booking_id = $this->_request['booking_id'];

    //     $tour_type = $this->_request['tour_type'];

    //     $city_id = $this->_request['city_id'];

    //     $taxi_type_id = $this->_request['taxi_type_id'];

    //     $pickup_location = mysqli_escape_string($this->db, $this->_request['pickup_location']);

    //     $drop_location = mysqli_escape_string($this->db, $this->_request['drop_location']);

    //     $pickup_datetime = $this->_request['pickup_datetime'];

    //     $rate_id = $this->_request['rate_id'];

    //     $days = $this->_request['days'];

    //     $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);

    //     $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

    //     $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

    //     $booking_email = $this->_request['booking_email'];

    //     $cancelled_email = $this->_request['cancelled_email'];

    //     $duty_slip = $this->_request['duty_slip'];

    //     $client_fixed_cost = $this->_request['client_fixed_cost'];

    //     $client_labour_charges = $this->_request['client_labour_charges'];

    //     $operator_fixed_cost = $this->_request['operator_fixed_cost'];

    //     $operator_labour_charges = $this->_request['operator_labour_charges'];

    //     $pickup_timestamp = strtotime($pickup_datetime);

    //     $pickup_date = date('Y-m-d', $pickup_timestamp);

    //     $pickup_time = date('H:i:s', $pickup_timestamp);

    //     mysqli_query($this->db, "UPDATE bookings set tour_type = '$tour_type',city_id = '$city_id',taxi_type_id = '$taxi_type_id',pickup_location = '$pickup_location',drop_location = '$drop_location',drop_city_name = '$drop_location', pickup_datetime = '$pickup_datetime', rate_id = '$rate_id', days='$days', billing_entity = '$billing_entity', ass_code = '$ass_code', booking_email = '$booking_email',cancelled_email ='$cancelled_email', duty_slip = '$duty_slip', client_fixed_cost='$client_fixed_cost',client_labour_charges='$client_labour_charges',operator_fixed_cost='$operator_fixed_cost',operator_labour_charges='$operator_labour_charges' where id = '$booking_id'");

    //     $sql=mysqli_query($this->db,"SELECT is_invoice from bookings where id='$booking_id'");

    //     $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

    //     if($rlt['is_invoice'] == 1){

    //     mysqli_query($this->db, "UPDATE invoice set tour_type = '$tour_type',pickup_date='$pickup_date',pickup_time='$pickup_time', rate_id = '$rate_id' where booking_id = '$booking_id'");

    //     }

    //     if (! mysqli_error($this->db)) {

    //         mysqli_query($this->db, "INSERT INTO taxi_booking_edit_log(booking_id, taxivaxi_user_id, tour_type, city_id, taxi_type_id, pickup_location, drop_location, pickup_datetime, rate_id, days, billing_entity, assessment_code, booking_email,cancelled_email, tr_no, duty_slip) VALUES ('$booking_id','$taxivaxi_admin_id','$tour_type','$city_id','$taxi_type_id', '$pickup_location', '$drop_location', '$pickup_datetime', '$rate_id', '$days', '$billing_entity', '$ass_code', '$booking_email','$cancelled_email', '$tr_no', '$duty_slip')");

    //         $result = array(

    //             'access_token' => $token_id,

    //             'message' => 'Booking Edited Successfully'

    //         );

    //         $success = array(

    //             'success' => "1",

    //             "error" => "",

    //             "response" => $result

    //         );

    //         $this->response($this->json($success), 200);

    //     } else {

    //         $response = array(

    //             'success' => "0",

    //             'error' => mysqli_error($this->db)

    //         );

    //         $this->response($this->json($response), 200);

    //     }

    // }

    private function editTaxiBooking()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $tour_type = $this->_request['tour_type'];

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $pickup_location = mysqli_escape_string($this->db, $this->_request['pickup_location']);

        $drop_location = mysqli_escape_string($this->db, $this->_request['drop_location']);

        $pickup_datetime = $this->_request['pickup_datetime'];

        $rate_id = $this->_request['rate_id'];

        $days = $this->_request['days'];

        // $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);

        // $company_id = $this->_request['company_id'];

        // $user_id = $this->_request['user_id'];

        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);

        // $booking_email = $this->_request['booking_email'];

        $cancelled_email = $this->_request['cancelled_email'];

        $duty_slip = $this->_request['duty_slip'];

        $client_fixed_cost = $this->_request['client_fixed_cost'];

        $client_labour_charges = $this->_request['client_labour_charges'];

        $client_driver_charges = $this->_request['client_driver_charges'];

        $operator_fixed_cost = $this->_request['operator_fixed_cost'];

        $operator_labour_charges = $this->_request['operator_labour_charges'];

        $operator_driver_charges = $this->_request['operator_driver_charges'];

        $pickup_timestamp = strtotime($pickup_datetime);

        $pickup_date = date('Y-m-d', $pickup_timestamp);

        $pickup_time = date('H:i:s', $pickup_timestamp);

        $final_route = $this->_request['final_route'];
        
        $is_extra_driver_charge_applied = $this->_request['is_extra_driver_charge_applied'];
        
        if($is_extra_driver_charge_applied == '0'){
            $extra_driver_allowance = 0;
            $vendor_extra_driver_allowance = 0;
        }else{
            $extra_driver_allowance = $this->_request['extra_driver_allowance'];
            $vendor_extra_driver_allowance = $this->_request['vendor_extra_driver_allowance'];
        }

        mysqli_query($this->db, "UPDATE bookings set tr_no='$tr_no',tour_type = '$tour_type',city_id = '$city_id',taxi_type_id = '$taxi_type_id',pickup_location = '$pickup_location',drop_location = '$drop_location',drop_city_name = '$drop_location', pickup_datetime = '$pickup_datetime', rate_id = '$rate_id', days='$days', ass_code = '$ass_code', cancelled_email ='$cancelled_email', duty_slip = '$duty_slip',client_fixed_cost='$client_fixed_cost',client_labour_charges='$client_labour_charges',operator_fixed_cost='$operator_fixed_cost',operator_labour_charges='$operator_labour_charges',client_driver_charges='$client_driver_charges', operator_driver_charges='$operator_driver_charges',route='$final_route',is_extra_driver_charge_applied='$is_extra_driver_charge_applied',extra_driver_allowance='$extra_driver_allowance',
				
				vendor_extra_driver_allowance='$vendor_extra_driver_allowance' where id = '$booking_id'");

        // mysqli_query($this->db, "UPDATE bookings set tour_type = '$tour_type',city_id = '$city_id',taxi_type_id = '$taxi_type_id',pickup_location = '$pickup_location',drop_location = '$drop_location',drop_city_name = '$drop_location', pickup_datetime = '$pickup_datetime', rate_id = '$rate_id', days='$days', billing_entity = '$billing_entity', ass_code = '$ass_code', booking_email = '$booking_email',cancelled_email ='$cancelled_email', duty_slip = '$duty_slip', client_fixed_cost='$client_fixed_cost',client_labour_charges='$client_labour_charges',operator_fixed_cost='$operator_fixed_cost',operator_labour_charges='$operator_labour_charges' where id = '$booking_id'");

        // mysqli_query($this->db, " UPDATE user_bookings set admin_id = '$company_id',user_id = '$user_id' where booking_id ='$booking_id' ");

        $sql=mysqli_query($this->db,"SELECT is_invoice from bookings where  is_deleted = 0 and id='$booking_id'");

        $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

        if($rlt['is_invoice'] == 1){

            $sql1=mysqli_query($this->db,"SELECT r.*,tm.name `model_name`,tm.id `taxi_model_id` from rates `r` INNER JOIN taxi_models `tm` where r.id='$rate_id' LIMIT 1");

            $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);

            $sql2=mysqli_query($this->db,"SELECT i.*, b.extra_driver_allowance from invoice `i` INNER JOIN bookings `b` ON i.booking_id = b.id where i.booking_id='$booking_id' LIMIT 1");

            $rlt2=mysqli_fetch_array($sql2,MYSQLI_ASSOC);
            
            $pickup_date_in = $rlt2['pickup_date'];

            $pickup_time_in = $rlt2['pickup_time'];
    
            $drop_date=$rlt2['drop_date'];

            $drop_time=$rlt2['drop_time'];
            
            $pickup_datetime = $pickup_date_in. " " .$pickup_time_in; 

            $drop_datetime = $drop_date. " " .$drop_time; 

            $allowed_kms=$rlt1['kms'];

            $km_rate=$rlt1['km_rate'];

            $hour_rate=$rlt1['hour_rate'];

            $night_rate=$rlt1['night_rate'];

            $tax_rate=$rlt2['tax_rate'];

            $rate_name=$rlt1['package_name'];
            
            $extra_driver_allowance= $rlt2['extra_driver_allowance'];

            if($tour_type == '1')
            {

                $hours_done = $this->calculateHoursDone($pickup_datetime,$drop_datetime);

                $extra_hours=$this->calculate_extra_hour($hours_done,$rlt1['hours']);

                $extra_hours_charge=$extra_hours* $hour_rate;

                $extra_kms=$this->calculate_extra_kms($rlt2['kms_done'],$allowed_kms);

                $extra_kms_charge = $km_rate*$extra_kms;

                $driver =$this->calculate_driver_allowance($pickup_time,$drop_time,$rlt['night_start_time'],$rlt['night_end_time'],$night_rate);

                $total_ex_tax=$rlt1['base_rate']+$extra_hours_charge+$extra_kms_charge+$driver;

                $tax=($total_ex_tax*$tax_rate)/100;
                

                $total=$total_ex_tax + $tax + $rlt2['extras'];

                $sub_total=$total+$rlt1['taxivaxi_charge']+$rlt1['taxivaxi_tax_charge'];
                
                
                    mysqli_query($this->db, "UPDATE invoice set tour_type = 'Local',rate_name='$rate_name',pickup_date='$pickup_date_in',pickup_time='$pickup_time_in', rate_id = '$rate_id',
    
                    taxi_model_id ='".$rlt1['taxi_model_id']."',taxi_model_name='".$rlt1['model_name']."',hours_done='$hours_done',allowed_hrs='".$rlt1['hours']."',
    
                    extra_hours='$extra_hours',hour_rate='".$rlt1['hour_rate']."',extra_hours_charge='$extra_hours_charge',kms_done='".$rlt2['kms_done']."',allowed_kms='$allowed_kms',extra_kms='$extra_kms',
    
                    km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',driver ='$driver',base_rate='".$rlt1['base_rate']."',total_ex_tax='$total_ex_tax',tax='$tax',total='$total',sub_total='$sub_total' where booking_id = '$booking_id'"); 
                

            }
            else if($tour_type == '2')
            {

                

                $diff = abs(strtotime($drop_date) - strtotime($pickup_date)); 

                $days_done=floor($diff / 86400) + 1;  


                $allowed_kms=$days_done*$allowed_kms;

                $extra_kms=$this->calculate_extra_kms($rlt2['kms_done'],$allowed_kms);

                $extra_kms_charge = $km_rate*$extra_kms;

                $driver = $days_done*$night_rate;
                
                if($extra_driver_allowance != 0)
                {
                    $driver = $days_done * $extra_driver_allowance;
                }

                $base_rate=$days_done*$rlt1['base_rate'];

                $total_ex_tax=$base_rate+$extra_kms_charge+$driver;

                $tax=($total_ex_tax*$tax_rate)/100;

                $total=$total_ex_tax + $tax + $rlt2['extras'];

                $sub_total=$total+$rlt1['taxivaxi_charge']+$rlt1['taxivaxi_tax_charge'];
                
                
                    mysqli_query($this->db, "UPDATE invoice set tour_type = 'Outstation',rate_name='$rate_name',pickup_date='$pickup_date_in',pickup_time='$pickup_time_in', rate_id = '$rate_id',
    
                    taxi_model_id ='".$rlt1['taxi_model_id']."',taxi_model_name='".$rlt1['model_name']."',hours_done='$days_done',allowed_hrs='',
    
                    extra_hours='',hour_rate='',extra_hours_charge='',allowed_kms='$allowed_kms',extra_kms='$extra_kms',
    
                    km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',driver ='$driver',base_rate=$base_rate,total_ex_tax='$total_ex_tax',tax='$tax',total='$total',sub_total='$sub_total' where booking_id = '$booking_id'");
                

            }

        }

        if (! mysqli_error($this->db)) {

            mysqli_query($this->db, "INSERT INTO taxi_booking_edit_log(booking_id, taxivaxi_user_id, tour_type, city_id, taxi_type_id, pickup_location, drop_location, pickup_datetime, rate_id, days, billing_entity, assessment_code, cancelled_email, tr_no, duty_slip) VALUES ('$booking_id','$taxivaxi_admin_id','$tour_type','$city_id','$taxi_type_id', '$pickup_location', '$drop_location', '$pickup_datetime', '$rate_id', '$days', '$billing_entity', '$ass_code', '$cancelled_email', '$tr_no', '$duty_slip')");

            $result = array(

                'access_token' => $token_id,

                'message' => 'Booking Edited Successfully'

            );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db)

            );

            $this->response($this->json($response), 200);

        }

    }
    
    

    private function editTaxiPassengerBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $no_of_seats = $this->_request['no_of_seats'];

        $admin_id = intval($this->_request['admin_id']);

        $group_id = intval($this->_request['group_id']);

        $subgroup_id = intval($this->_request['subgroup_id']);

        $spoc_id = intval($this->_request['spoc_id']);

        $user_type = $this->_request['user'];

        $a_id = array();

        $a_id_new = array();

        $a_id_old = array();

        $a_contact = array();

        $a_email = array();

        $a_name = array();

        $a_age = array();

        $a_gender = array();

        $a_id_proof_type = array();

        $a_id_proof_no = array();

        $i = 1;

        for ($i; $i <= (int) $no_of_seats; $i ++) {

            array_push($a_id, $this->_request['employee_id_' . $i]);

            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);

            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);

            array_push($a_contact, $this->_request['employee_contact_' . $i]);

            array_push($a_name, $this->_request['employee_name_' . $i]);

            array_push($a_email, $this->_request['employee_email_' . $i]);

        }

        mysqli_query($this->db, "DELETE from people_bookings where booking_id='$booking_id'");

        mysqli_query($this->db, "UPDATE bookings set no_of_seats = '$no_of_seats' where id = '$booking_id'");

        for ($i = 0; $i < (int) $no_of_seats; $i++) {

            if ($a_id[$i]) {

                //$response = array('success'=> "0",'error'  => $a_id);

                //$this->response($this->json($response),200);

                $eid = $a_id[$i];

                $ecid = $a_id_old[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $q = "UPDATE people set people_cid ='$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";

                mysqli_query($this->db, $q);

                $eid = $a_id[$i];

                $q1 = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";

                mysqli_query($this->db, $q1);

            } 

            else {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $has_dummy_email = 0;

                if ($a_id_new[$i] != '')

                    $ecid = $a_id_new[$i];

                elseif ($a_id_old[$i] != '')

                    $ecid = $a_id_old[$i];

                else

                    $ecid = time() + $i;

                if (!$eemail) {

                    $eemail = 'a' . time() . $i . "@taxivaxi.com";

                    $has_dummy_email = 1;

                }

                $emp_id = 0;

                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                if (mysqli_num_rows($sqlp) > 0) {

                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                    $emp_id = $rltp['id'];

                } else {

                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail','$has_dummy_email')");

                    $emp_id = mysqli_insert_id($this->db);

                }

                $q = "INSERT into people_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";

                mysqli_query($this->db, $q);

            }

        }

    }

    function getData($query)

    {

        $result = mysqli_query($this->db, $query);

        $data = array();

        foreach ($result as $row) {

            $data[] = $row;

        }

        return $data;

    }

    // Get All Authone's Bookings with Details

    private function getAllAuthoneTaxiBookings()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        try {

            $query = "CALL `AllAuthoneTaxiBookings`($auth_id)";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_user'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    } elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':

                            {

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':

                            {

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':

                            {

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':

                            {

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                    }

                    $pickup_datetime = $rlt['pickup_datetime'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['tour_type'] == '0')

                        $rlt['tour_type'] = 'Radio';

                    elseif ($rlt['tour_type'] == '1')

                        $rlt['tour_type'] = 'Local';

                    else

                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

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

                    'spoc_id' => $spoc_id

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

    private function acceptAuthoneBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_nodes = array();

        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bookings where  is_deleted = 0 and id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where  is_deleted = 0 and id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $pickup_datetime = $rlt['pickup_datetime'];

                if (strtotime($pickup_datetime) <= time()) {

                    $response = array(

                        'success' => "0",

                        'error' => 'Cannot Accept the Booking'

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'Not authorized to accept the booking'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '1', approved_date=now() where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` 

                    left join rates `r` on b.rate_id = r.id 

                    left join taxi_types `tt`on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                // Generete common varialble for email

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['billing_entity'] = $resultb['billing_entity'];

                $booking_details['reason_booking'] = $resultb['reason_booking'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $company_name = $c;

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact,p.cc_emails

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Approver Details

                $sqla = mysqli_query($this->db, "SELECT b.billing_entity,sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`, ga.name `approver_2`, ga.email `email_approver_2`, b.id `bk_id`,ssi.sender_id `sms_sender_id`, a.is_sms_sent, a.is_whatsapp_sent, b.ass_code from bookings `b` INNER JOIN subgroups `s` ON b.subgroup_id = s.id INNER JOIN subgroup_authenticater `sa` ON s.authenticater_id = sa.id INNER JOIN `groups` `g` ON b.group_id = g.id INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id INNER JOIN admins `a` on b.admin_id = a.id INNER JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['approver_1'] = $resulta['approver_1'];

                $booking_details['email_approve_1'] = $resulta['email_approve_1'];

                $booking_details['approver_2'] = $resulta['approver_2'];
                
                $booking_details['approver1_email'] = $resulta['email_approve_1'];
                
                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resulta['sms_sender_id'];

                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];

                $booking_details['ass_code'] = $resulta['ass_code'];
                
                $billing_entity = $resulta['billing_entity'];

                // Communicate to all Authtwo

                /*

                 * $mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resulta['email_approve_2'],"New Booking TCS",$mail_body);

                 */

                // Communicate to Taxivaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['reference_no'] . " | New Taxi Booking ",$mail_body,"",'cab@cotrav.co',"","","");
                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail('cab@cotrav.co', $booking_details['reference_no'] . " | New Taxi Booking ", $mail_body);

                // }
                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,'1','cab@cotrav.co','Approved',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                 $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;

                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                     if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to,$booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
    
                        $mail_body = cttaxiBookingApprovedSpoc($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
    
                    }
                
                }else{
                   foreach($oes as $oe){
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes,'oe', $oe['people_name']);
                         $this->sendAsyncEmail("sendEmail",$to,$booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes,'oe', $oe['people_name'],$email_content_details);
                        $cc_addresses .= ",parmod.yadav@cotrav.co";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }

                } 
                }
                    
                

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to Taxivaxi

                    //$m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS('9881102875', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }


                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI') {

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => substr($booking_details["pickup_location"],0,29),

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // else if($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['name'],

                //         'reference_no' => $booking_details['booking_id'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                // foreach($oes as $oe){

                //     if ($sms_sender_id == 'COTRAV'){

                //         $template_name = "booking_approved"; 

                //         $placeholders = [

                //             'name' => $oe['people_name'],

                //             'reference_no' => $booking_details['booking_id'],

                //         ];

                //         $sms_nodes[] = [

                //             'template_name' => $template_name,

                //             'contact_no' => $oe['people_contact'],

                //             'placeholders' => $placeholders

                //         ];

                //     }

                // }

                if ($sms_sender_id == 'TXIVXI'){

                    // $m = "Dear ".$booking_details['name'].",\n\nTaxi Booking ID ".$booking_details['booking_id']." has been approved.\n\nPickup from ".substr($booking_details["pickup_location"],0,29)." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi";

                    // sendSMS($booking_details['user_contact'], $m);

                    // SMS to Approver 1

                    $m = "Dear " . $booking_details['approver_1'] . ",\n\nBooking with id " . $booking_details['booking_id'] . " has been accepted.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_approver_1'], $m);

                }

                //  else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['approver_1'],

                //         'reference_no' => $booking_details['booking_id'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $resulta['contact_approver_1'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                if ($resultb['tour_type'] == '0') {

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Taxi Booking From SPOC"; 

                            $placeholders = [

                                'name' => $resultt['people_name'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => substr($booking_details["pickup_location"],0,29),

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['car_type'],

                                'number' => 'SPOC number'

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resultt['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        // $m = "Dear " . $resultt['people_name'] . ",\n\nWe have got a booking with id " . $booking_details['booking_id'] . " from " . $booking_details['name'] . " for your travel.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at your SPOC number for any query.\n\nRgrds,\nTaxiVaxi.";

                        // sendESMS($resultt['people_contact'], $m);

                    }

                }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Accepted Successfully'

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

                    'error' => 'Could not Accept!!'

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

    private function acceptAuthAdminBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_login_id'];

        $booking_id = $this->_request['booking_id'];

        $admin_approver_reason = $this->_request['admin_approver_reason'];

        $sms_nodes = array();

        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bookings where  is_deleted = 0 and id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where  is_deleted = 0 and id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $pickup_datetime = $rlt['pickup_datetime'];

                if (strtotime($pickup_datetime) <= time()) {

                    $response = array(

                        'success' => "0",

                        'error' => 'Cannot Accept the Booking'

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'Not authorized to accept the booking'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '1', approved_date=now(),admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` 

                    left join rates `r` on b.rate_id = r.id 

                    left join taxi_types `tt`on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    $raised_by = $resultb['created_type'];

                    $raised_id = $resultb['created_by'];

                    if($raised_by === 'Employee' || $raised_by === 'employee'){

                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 

                        left join subgroups `sg` on p.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where p.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }else{

                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`

                        left join subgroups `sg` on u.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where u.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }

                // Generete common varialble for email

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['billing_entity'] = $resultb['billing_entity'];

                $booking_details['reason_booking'] = $resultb['reason_booking'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $company_name = $c;

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact,p.cc_emails

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Approver Details

			$sqla = mysqli_query($this->db, "SELECT b.billing_entity,sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`,
				ga.name `approver_2`, ga.email `email_approver_2`, b.id `bk_id`,ssi.sender_id `sms_sender_id`, a.is_sms_sent, a.is_whatsapp_sent, b.ass_code 
				from bookings `b` INNER JOIN subgroups `s` ON b.subgroup_id = s.id INNER JOIN subgroup_authenticater `sa` ON s.authenticater_id = sa.id 
				INNER JOIN `groups` `g` ON b.group_id = g.id INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id INNER JOIN admins `a` on b.admin_id = a.id INNER JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where  b.is_deleted = 0 and b.id = '$booking_id' group by b.id;");



                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['approver_1'] = $resulta['approver_1'];

                $booking_details['email_approve_1'] = $resulta['email_approve_1'];

                $booking_details['approver_2'] = $resulta['approver_2'];
                
                $booking_details['approver1_email'] = $resulta['email_approve_1'];
                
                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resulta['sms_sender_id'];

                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];

                $booking_details['ass_code'] = $resulta['ass_code'];
                
                $billing_entity = $resulta['billing_entity'];

                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");

                if (mysqli_num_rows($sql) > 0) {

                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                    $booking_details['approver1_contact'] = $approver1['contact_no'];

                    $booking_details['approver_1'] = $approver1['name'];

                    $booking_details['email_approve_1'] = $approver1['email'];

                    $booking_details['approver1_cid'] = $approver1['cid'];

                }

                // Communicate to all Authtwo

                /*

                 * $mail_body = bookingDetailsToAuthtwo($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resulta['email_approve_2'],"New Booking TCS",$mail_body);

                 */

                // Communicate to Taxivaxi

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                     $this->sendAsyncEmail("sendEmail",TAXIVAXI_TAXI_EMAILS,$booking_details['reference_no'] . " | New Taxi Booking ",$mail_body,"",'cab@cotrav.co',"","","");

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail(cab@cotrav.co, $booking_details['reference_no'] . " | New Taxi Booking ", $mail_body);

                // }

                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,'1','cab@cotrav.co','Approved',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                 $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                $cc_emails = implode(',', $cc_emails);
                $cc_addresses.=",".$cc_emails;
                    
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingApprovedSpoc($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
    
                    }

                }else{
                   foreach($oes as $oe){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes,'oe', $oe['people_name']);
                         $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");

                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_1'], $user_details, $employee_details, $oes,'oe', $oe['people_name'],$email_content_details);
                        $cc_addresses .= ",parmod.yadav@cotrav.co";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }

                } 
                }
                

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to Taxivaxi

                    //$m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS('9881102875', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }


                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI') {

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => substr($booking_details["pickup_location"],0,29),

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                

                if ($sms_sender_id == 'TXIVXI'){

                    

                    // SMS to Approver 1

                    $m = "Dear " . $booking_details['approver_1'] . ",\n\nBooking with id " . $booking_details['booking_id'] . " has been accepted.\n\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['package'] . ".\nTaxi Type: " . $booking_details['car_type'] . ".\n\nPlease call at " . $booking_details['taxivaxi_number'] . " for any query.\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_approver_1'], $m);

                }

                

                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                if ($resultb['tour_type'] == '0') {

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        if ($sms_sender_id == 'TXIVXI'){

                            $template_name = "Taxi Booking From SPOC"; 

                            $placeholders = [

                                'name' => $resultt['people_name'],

                                'reference_no' => $booking_details['booking_id'],

                                'from' => $booking_details['name'],

                                'pickup_location' => substr($booking_details["pickup_location"],0,29),

                                'time' => $booking_details['pickup_datetime'],

                                'trip_type' => $booking_details['package'],

                                'taxi_type' => $booking_details['car_type'],

                                'number' => 'SPOC number'

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $resultt['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        

                    }

                }

                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Accepted Successfully'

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

                    'error' => 'Could not Accept!!'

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

    private function rejectAuthoneBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthone($token_id);

        $booking_id = $this->_request['booking_id'];

        $reason = $this->_request['reason_cancel'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where  is_deleted = 0 and id = '$booking_id' and status_auth_taxivaxi = 0");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where b.is_deleted = 0 and  b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                // Generete common varialble for email

                // $pickup_datetime = date();

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $booking_details = $resultb;

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['cancel_reason'] = $resultb['cancel_reason'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                
                $billing_entity = $resultb['billing_entity'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,

					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from user_bookings `b`

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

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

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Dis - approver Details

                $sqla = mysqli_query($this->db, "SELECT

					name `disapprover_1`, contact_no `contact_disapprover_1`

					from subgroup_authenticater

					where id = '$auth_id' ");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['disapprover_1'] = $resulta['disapprover_1'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];
                
                

                // $response = array(

                //     'success' => "0",

                //     'error' => $sms_sender_id

                // );

                // $this->response($this->json($response), 200);

                // Communicate to spocs

                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_1'] ,$user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . "  | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],NULL,"","");

                    }

                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_1'], $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Rejected Successfully'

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

                    'error' => 'Could not Reject!!'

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

    private function rejectAuthAdminBooking()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $main_admin_id = $admin['admin_id'];

        $booking_id = $this->_request['booking_id'];

        $reason = $this->_request['reason_cancel'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where  is_deleted = 0 and id = '$booking_id' and status_auth_taxivaxi = 0");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth1 = '2', cancel_reason = '$reason', rejected_date=now(),admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                    $raised_by = $resultb['created_type'];

                    $raised_id = $resultb['created_by'];

                    if($raised_by === 'Employee' || $raised_by === 'employee'){

                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 

                        left join subgroups `sg` on p.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where p.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }else{

                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`

                        left join subgroups `sg` on u.subgroup_id = sg.id

                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 

                        where u.id = '$raised_id'");

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $auth_id = $rlt2['auth_id'];

                    }

                // Generete common varialble for email

                // $pickup_datetime = date();

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $booking_details = $resultb;

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['cancel_reason'] = $resultb['cancel_reason'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                
                $billing_entity = $resultb['billing_entity'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,

					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from user_bookings `b`

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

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

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Dis - approver Details

                $sqla = mysqli_query($this->db, "SELECT

					name `disapprover_1`, contact_no `contact_disapprover_1`

					from subgroup_authenticater

					where id = '$auth_id' ");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['disapprover_1'] = $resulta['disapprover_1'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                // $response = array(

                //     'success' => "0",

                //     'error' => $sms_sender_id

                // );

                // $this->response($this->json($response), 200);

                // Communicate to spocs

                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ",$mail_body,"",'cab@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_1'] ,$user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . "  | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_1'], $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    // sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthOneToSpoc($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_1'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Rejected Successfully'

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

                    'error' => 'Could not Reject!!'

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

    private function getAllAuthtwoBookings()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $type = $this->_request['type'];

        try {

            $sql = mysqli_query($this->db, "SELECT

				b.*,

				u.user_cid `user_cid`, u.user_name `user_name`, u.email `employee_email`

				from bookings `b`

				left join user_bookings `ub` on b.id = ub.booking_id

				left join users `u` on ub.user_id = u.id

				where  b.is_deleted = 0 and b.group_id in (SELECT id from `groups` where authenticater_id ='$auth_id') and b.is_invoice = 0

				order by b.status_auth1, b.status_auth2 asc");

            $current_time = time();

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $bk_time = strtotime($rlt['pickup_datetime']) + (2 * 60 * 60);

                    if ($type == '1') // Active Bookings

                    {

                        if ($bk_time > $current_time)

                            array_push($result, $rlt);

                    } elseif ($type == '2') // Old Bookings

                    {

                        if ($bk_time < $current_time)

                            array_push($result, $rlt);

                    } elseif ($type == '3') // Rejected Bookings

                    {

                        array_push($result, $rlt);

                    }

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

    private function acceptAuthtwoBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_nodes = array();

        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from bookings where  is_deleted = 0 and id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] == 1 || (int)$sql_rlt['status_auth2'] == 1) {
                $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
            $sql = mysqli_query($this->db, "SELECT id, pickup_datetime from bookings where  is_deleted = 0 and id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $pickup_datetime = $rlt['pickup_datetime'];

                if (strtotime($pickup_datetime) <= time()) {

                    $response = array(

                        'success' => "0",

                        'error' => 'Cannot Accept the Booking'

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'Not authorized to accept the booking'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '1', approved_date=now() where id = '$booking_id'");

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                // Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['billing_entity'] = $resultb['billing_entity'];

                $booking_details['reason_booking'] = $resultb['reason_booking'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];
                
                $billing_entity= $resultb['billing_entity'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $company_name = $c;

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact,p.cc_emails

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Approver Details

                $sqla = mysqli_query($this->db, "SELECT sa.name `approver_1`, sa.email `email_approve_1`, sa.contact_no `contact_approver_1`, ga.name `approver_2`, ga.email `email_approver_2`, b.id `bk_id`,ssi.sender_id `sms_sender_id`, a.is_sms_sent, a.is_whatsapp_sent, b.ass_code from bookings `b` INNER JOIN subgroups `s` ON b.subgroup_id = s.id INNER JOIN subgroup_authenticater `sa` ON s.authenticater_id = sa.id INNER JOIN `groups` `g` ON b.group_id = g.id INNER JOIN group_authenticater `ga` ON g.authenticater_id = ga.id INNER JOIN admins `a` on b.admin_id = a.id INNER JOIN sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where  b.is_deleted = 0 and b.id = '$booking_id'");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['approver_1'] = $resulta['approver_1'];

                $booking_details['email_approver_2'] = $resulta['email_approver_2'];

                $booking_details['approver_2'] = $resulta['approver_2'];
                
                $booking_details['approver1_email'] = $resulta['email_approve_1'];
                
                $booking_details['approver2_email'] = $resulta['email_approver_2'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                $booking_details['ass_code'] = $resulta['ass_code'];

                $sms_sender_id = $resulta['sms_sender_id'];

                $is_whatsapp_sent = $resulta['is_whatsapp_sent'];

                $is_sms_sent = $resulta['is_sms_sent'];

                // Communicate to Taxivaxi

                /*

                 * for($i=1; $i<=1; $i++)

                 * {

                 */

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = bookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details);

                    $this->sendAsyncEmail("sendEmail",'corporate.oe@taxivaxi.com',$booking_details['booking_id'] . " | New Taxi Booking ",$mail_body,"",'cab@cotrav.co',"","","");
                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $email_content_details = $this->getEmailContentData($admin_id);

                //     $mail_body = ctbookingDetailsToTaxiVaxiAdmin($booking_details, $i, $user_details, $employee_details,$email_content_details);

                //     sendCotravEmail('cab@cotrav.co',$booking_details['booking_id'] . " | New Taxi Booking ", $mail_body);

                // }

                if ($sms_sender_id == 'TXIVXI'){

                    /*

                    * $m = "Dear ".$booking_details['name_'.$i].", we have got the booking from your company for you with id ".$reference_no.", pickup from ".$pickup_location." on ".$nice_pdate." for ".$taxi_model_name.". Driver details shall be shared 4 hrs prior to pickup. Rgrds, TaxiVaxi.";

                    * sendESMS($booking_details['contact_no_'.$i], $m);

                    */

                    /* } */

                    // SMS to Taxivaxi

                    //$m = "Dear Admin,\n\nWe have got a booking with id " . $booking_details['reference_no'] . " from " . $company_name . " Portal.\nPickup from " . $booking_details['pickup_location'] . " on " . $booking_details['pickup_datetime'] . ".\nTrip Type: " . $booking_details['trip'] . ".\n\nRgrds,\nTaxiVaxi.";

                    //sendESMS('9881102875', $m);

                }else if ($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $ref_no = $booking_details['reference_no'];

                        $dynamicData = ['cab',$ref_no];

                        

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);

                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                    }

                }

                // Email to spoc

                // $mail_body = bookingAcceptToSpoc($booking_details, $i, $user_details, $employee_details);

                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,'1','cab@cotrav.co','Approved',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                 $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                $cc_emails = implode(',', $cc_emails);
                $cc_addresses.=",".$cc_emails;
                    
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingApprovedSpoc($booking_details, $booking_details['approver_2'], $user_details, $employee_details, $oes, 'spoc',$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }else{
                    foreach ($oes as $oe) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = taxiBookingApproved($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingApproved($booking_details,$booking_details['approver_2'],  $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);
                        $cc_addresses .= ",parmod.yadav@cotrav.co";
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                           

                    }

                }
                }


                // SMS to Spoc

                if ($sms_sender_id == 'TXIVXI'){

                    $template_name = "Taxi Booking Approved Long"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['booking_id'],

                        'pickup_location' => $booking_details["pickup_location"],

                        'time' => $booking_details['pickup_datetime'],

                        'trip_type' => $booking_details['package'],

                        'taxi_type' => $booking_details['car_type'],

                        'number' => $booking_details['taxivaxi_number']

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     $template_name = "booking_approved"; 

                //     $placeholders = [

                //         'name' => $booking_details['name'],

                //         'reference_no' => $booking_details['booking_id'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $booking_details['user_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

                // foreach($oes as $oe){

                //     if ($sms_sender_id == 'COTRAV'){

                //         $template_name = "booking_approved"; 

                //         $placeholders = [

                //             'name' => $oe['people_name'],

                //             'reference_no' => $booking_details['booking_id'],

                //         ];

                //         $sms_nodes[] = [

                //             'template_name' => $template_name,

                //             'contact_no' => $oe['people_contact'],

                //             'placeholders' => $placeholders

                //         ];

                //     }

                // }

                // $m = "Dear ".$booking_details['name'].",\n\nTaxi Booking ID ".$booking_details['booking_id']." has been approved.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi";

                // sendSMS($booking_details['user_contact'], $m);

                // SMS to Approver 1

                /*

                 * $m = "Dear ".$booking_details['approver_1'].",\n\nBooking with id ".$booking_details['booking_id']." has been accepted.\n\nPickup from ".$booking_details['pickup_location']." on ".$booking_details['pickup_datetime'].".\nTrip Type: ".$booking_details['package'].".\nTaxi Type: ".$booking_details['car_type'].".\n\nPlease call at ".$booking_details['taxivaxi_number']." for any query.\n\nRgrds,\nTaxiVaxi.";

                 * sendESMS($resulta['contact_approver_1'], $m);

                 */

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Accepted Successfully'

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

                    'error' => 'Could not Accept!!'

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

    private function rejectAuthtwoBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkAuthtwo($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_nodes = array();

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = '';

        }

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where  is_deleted = 0 and id = '$booking_id' and status_auth_taxivaxi = 0");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth2 = '2', cancel_reason = '$reason', rejected_date=now() where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                // Generete common varialble for email

                // $pickup_datetime = date();

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                $booking_details = $resultb;

                $booking_details['created_type'] = $resultb['created_type'];

                $booking_details['cancel_reason'] = $resultb['cancel_reason'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                
                $billing_entity= $resultb['billing_entity'];

                $booking_details['taxivaxi_number'] = TAXIVAXI_LOC_OT_NUMBER;

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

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

                $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Dis - approver Details

                $sqla = mysqli_query($this->db, "SELECT name `disapprover_2` from group_authenticater

					where id = '$auth_id' ");

                $resulta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                $booking_details['disapprover_2'] = $resulta['disapprover_2'];

                $booking_details['booking_id'] = $booking_details['reference_no'];

                // Communicate to spoc

                // $mail_body = rejectionByAuthTwoToSpoc($booking_details, $i, $user_details, $employee_details);

                if($booking_details['created_type'] != "Employee" || $booking_details['created_type'] != "employee"){

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'spoc');

                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected",$mail_body,"",'cab@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejectedSpoc($booking_details,$booking_details['disapprover_2'], $user_details, $employee_details, $oes, 'spoc',$resultt['user_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

                // Email to Employees

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = taxiBookingRejected($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);

                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected",$mail_body,"",'cab@cotrav.co',"","","");
                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejected($booking_details,$booking_details['disapprover_2'] , $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        if(empty($email_content_details['cc_emails'])){

                            if($oe['people_email'] != $booking_details['email'])

                              $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }else{

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_2'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                    // SMS to approver 1

                    $m = "Dear " . $booking_details['disapprover_1'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['disapprover_1'] . ".\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($resulta['contact_disapprover_1'], $m);

                }

                else if ($sms_sender_id == 'COTRAV'){

                    $template_name = "booking_rejected_by_approver"; 

                    $placeholders = [

                        'name' => $booking_details['name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];

                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['user_contact'],

                        'placeholders' => $placeholders

                    ];

                    $user_name = $booking_details['name'];

                    $refno = $booking_details['reference_no'];

                    // $dynamicData = [$user_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                    $dynamicData = [$user_name,$refno,'Cab',$support_number,$regards];

                    if($is_whatsapp_sent){

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                    }

                }

                // Communicate to all employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $mail_body = rejectionByAuthTwoToEmployee($booking_details, $i, $user_details, $employee_details);

                 * sendEmail($resultt['people_email'],"TCS Booking Rejected!!",$mail_body);

                 * }

                 */

                // SMS to all Employees

                /*

                 * $sqlt = mysqli_query($this->db, "SELECT

                 * p.people_cid, p.people_name, p.people_email, p.people_contact

                 * from people_bookings `pb`

                 * left join people `p` on pb.people_id = p.id

                 * where pb.booking_id = '$booking_id'");

                 * while($resultt = mysqli_fetch_array($sqlt,MYSQLI_ASSOC))

                 * {

                 * $m = "Dear ".$resultt['people_name'].",\n\nYour Booking Id ".$booking_details['reference_no']." has been rejected by ".$booking_details['disapprover_2'].".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi";

                 * sendESMS('+91'.$resultt['people_contact'], $m);

                 * }

                 */

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_approver"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Rejected Successfully'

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

                    'error' => 'Could not Reject!!'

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

    private function rejectSpocBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkEmployee($token_id);

        $booking_id = $this->_request['booking_id'];

        if ($this->_request['reason_cancel']) {

            $reason = $this->_request['reason_cancel'];

        } else {

            $reason = 'NA';

        }

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings where  is_deleted = 0 and id = '$booking_id' and status_auth_taxivaxi = 0 and pickup_datetime > now()");

            if (mysqli_num_rows($sql) <= 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'You are not allowed to cancel this booking!'

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_user = '2', spoc_cancel_reason = '$reason', user_cancel_date=now() where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT b.*, r.package_name, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b` left join rates `r`

					on b.rate_id = r.id left join taxi_types `tt`

					on b.taxi_type_id = tt.id 

                    left join admins `a` on b.admin_id = a.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

                    where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                $booking_details = $resultb;

                // Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['spoc_cancel_reason'] = $resultb['spoc_cancel_reason'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];
                
                $billing_entity= $resultb['billing_entity'];

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local Package';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['car_type'] = 'Sedan';

                } else {

                    $booking_details['car_type'] = $resultb['taxi_type_name'];

                }

                // Generate spoc details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact, 

                       a.corporate_name, ssi.sender_id AS sms_sender_id, a.is_sms_sent, a.is_whatsapp_sent

                FROM user_bookings b

                LEFT JOIN users u ON b.user_id = u.id

                LEFT JOIN admins a ON b.admin_id = a.id

                LEFT JOIN sms_sender_ids ssi ON a.sms_sender_id = ssi.id

                WHERE b.booking_id = '$booking_id'");

                $c = 1;

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $sms_sender_id = $resultt['sms_sender_id'];

                    $is_whatsapp_sent = $resultt['is_whatsapp_sent'];

                    $is_sms_sent = $resultt['is_sms_sent'];

                    $booking_details['name'] = $resultt['user_name'];

                    $booking_details['email'] = $resultt['email'];

                    $booking_details['user_cid'] = $resultt['user_cid'];

                    $booking_details['user_contact'] = $resultt['user_contact'];

                    $booking_details['corporate_name'] = $resultt['corporate_name'];

                }

                $user_details = '';

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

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

                $booking_details['booking_id'] = $booking_details['reference_no'];

                if ($sms_sender_id == 'TXIVXI'){

                    // SMS to SPOC

                    $m = "Dear " . $booking_details['name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected.\n\nRgrds,\nTaxiVaxi.";

                    sendESMS($booking_details['user_contact'], $m);

                }

                // Communicate to all employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

					$oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                }

                    if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejected($booking_details,'spoc' , $user_details, $employee_details, $oes, 'oe', $booking_details['name'],$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                           $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejected($booking_details,'spoc' , $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                }

                // SMS to employees

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                    $oes = array();

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $oes[] = $resultt;

                    if ($sms_sender_id == 'TXIVXI'){

                        $m = "Dear " . $resultt['people_name'] . ",\n\nBooking Id " . $booking_details['booking_id'] . " has been rejected by " . $booking_details['name'] . ".\n\nPlease call your administrator for any query.\n\nRgrds,\nTaxiVaxi.";

                        sendESMS($resultt['people_contact'], $m);

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $booking_details["name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details['user_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $booking_details["name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                foreach ($oes as $oe) {

                    if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_spoc"; 

                        $placeholders = [

                            'name' => $oe["people_name"],

                            'reference_no' => $booking_details['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $oe['people_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $oe["people_name"];

                        $refno = $booking_details['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);

                        }

                    }

                }

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Cancelled Successfully'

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

                    'error' => 'Could not Cancel!!'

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

    private function getAllTaxivaxiBookings()
    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];
        $booking_segment = isset($this->_request['booking_segment']) ? strtolower(trim((string)$this->_request['booking_segment'])) : 'all';
        if (!in_array($booking_segment, array('all', 'tcs', 'non_tcs', 'event', 'new_todo'))) {
            $booking_segment = 'all';
        }

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $today = date('Y-m-d', time());

        $hasTaxiTodoDataTable = false;
        $todoTableCheck = mysqli_query($this->db, "SHOW TABLES LIKE 'taxi_booking_todo_data'");
        if ($todoTableCheck && mysqli_num_rows($todoTableCheck) > 0) {
            $hasTaxiTodoDataTable = true;
        }
        $shouldFetchTodoData = $hasTaxiTodoDataTable && in_array($type, array('1', '2', '12', '13'));

        $query = "SELECT b.id,b.days,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, b.reason_booking, 

        b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_employee, b.status_auth1, b.status_auth2, 

        b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, 

        b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`, b.is_extra_driver_charge_applied, 
        u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, b.is_special_booking, b.special_booking_comment, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`,    CASE 
        WHEN b.tour_type = 0 THEN 
            GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_email, ')') ORDER BY p.people_name SEPARATOR ', ')
        ELSE 
            GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ')
        END AS passenger_details,b.route, b.admin_id, b.event_id,
        MAX(CASE WHEN p.gender = 'Female' THEN 1 ELSE 0 END) AS has_female_passenger

                from bookings `b` 

					inner join user_bookings `ub` on ub.booking_id = b.id

					inner join users `u` on ub.user_id = u.id

					left join rates `r` on b.rate_id = r.id

					left join cities `c` on b.city_id = c.id

					left join taxi_types `tt` on b.taxi_type_id = tt.id

					left join `groups` `g` on b.group_id = g.id

					left join admins `a` on b.admin_id = a.id 

                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id 

                    left join taxivaxi_admins `tc` ON tc.id = b.last_accepted_by

                    LEFT JOIN people_bookings AS pb ON b.id = pb.booking_id

                    LEFT JOIN people AS p ON pb.people_id = p.id

                    where  b.is_deleted = 0 and 1 ";

        try {

            switch ($type) {

                case '1': // Active (Unassigned)

                    {

                        if ($booking_segment === 'new_todo') {
                            if ($hasTaxiTodoDataTable) {
                                $query .= "AND EXISTS (SELECT 1 FROM taxi_booking_todo_data td WHERE td.booking_id = b.id AND (td.todo_action_complete_at = '0000-00-00 00:00:00' OR td.todo_action_complete_at IS NULL)) ";
                            } else {
                                $query .= "AND b.is_action_to_be_taken = 1 ";
                            }
                        } else {
                            $query .= "AND b.tour_type != 0 AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";
                            if ($booking_segment === 'tcs') {
                                $query .= "AND b.admin_id = '1' ";
                            } elseif ($booking_segment === 'non_tcs') {
                                $query .= "AND b.admin_id != '1' ";
                            } elseif ($booking_segment === 'event') {
                                $query .= "AND (b.event_id IS NOT NULL AND b.event_id != '' AND b.event_id != '0') ";
                            }
                        }

                        break;

                    }

                case '12': // Active (Unassigned Radio Bookings)

                    {

                        $query .= "AND b.tour_type = 0 AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";

                        break;

                    }

                case '3': // Archived Assigned

                    {

                        $query .= "AND b.booking_date > '2024-04-01' AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime ";

                        break;

                    }

                case '5': // Archived Unassigned

                    {

                        $query .= "AND b.booking_date > '2024-04-01' AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime  ";

                        break;

                    }

                case '4': // Cancelled / Rejected

                    {

                        $query .= "AND b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2 ";

                        break;

                    }

                case '2': // Active (Assigned)

                    {

                        $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";

                        break;

                    }
                case '13': // Price Approval Pending
                    {
                        $query .= "AND b.status_user = 1 AND b.status_employee = 1 AND b.status_auth_taxivaxi = 4 ";
                        break;
                    }

                case 'operator_issue':

                    {

                        $query .= "AND b.has_operator_issue = 1 ";

                        break;

                    }

                case '6':

                    {

                        $query .= "AND b.has_operator_issue = 1 ";

                        break;

                    }

                case '0': // Today's Bookings

                    {

                        $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";

                        break;

                    }

                case 'today':

                    {

                        $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";

                        break;

                    }

                case 'upcoming':

                    {

                        $query .= "AND DATE_SUB(NOW(), INTERVAL 2 HOUR) < b.pickup_datetime ";

                        break;

                    }

            }

             // Get Operation Management Access Details

                $sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$auth_id' and service_type_id IN (1,2,3)");

                $rslt_access = "";

                while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {

                        //array_push($rslt_access, $rlt);

                        $rslt_access = $rlt['admin_id'].",";

                }

                if(mysqli_num_rows($sql_get_access) > 0){

                    $query.= " AND b.admin_id IN ('$rslt_access')";

                }

                // END Get Operation Management Access Details

                if($type == '2' || $type == '0' || $type == '1' || $type == '12' || $type == '13' || $type == 'today' || $type == 'upcoming' || $auth_id == '5'){

                    $query.= " GROUP BY b.id order by pickup_datetime asc";

                }else{

                    $query.= " GROUP BY b.id order by pickup_datetime desc";

                }

                if($type == '4') //IF Cancelled, Show top 100 results

                	$query .= " LIMIT 0,100";       

			//echo $query; die;

        // 			$response = array('success' => "0", 'error' => $query);

        //             $this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if ($sql && mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['id'];

                    /*$sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from 

					taxi_booking_accept_log `tbal`

					left join taxivaxi_admins `ta` on tbal.taxivaxi_user_id = ta.id

					WHERE tbal.booking_id = '$booking_id' ORDER BY tbal.accept_time desc LIMIT 1");

                    if (mysqli_num_rows($sqla) > 0) {

                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);

                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];

                    } else {

                        $rlt['accepted_by_name'] = '';

                    }

                    $sql2 = mysqli_query($this->db, "select p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid`, p.has_ola_app_access from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' LIMIT 1");

                    if (mysqli_num_rows($sql2) > 0) {

                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                        $rlt['employee_name'] = $rlt2['employee_name'];

                        $rlt['employee_contact'] = $rlt2['employee_contact'];

                        $rlt['employee_email'] = $rlt2['employee_email'];

                        $rlt['employee_cid'] = $rlt2['employee_cid'];

                        $rlt['has_ola_app_access'] = $rlt2['has_ola_app_access'];

                    }

                    $sqlslslsl = "SELECT tbts.*,ta.username from taxi_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";

                    $sql3 = mysqli_query($this->db, $sqlslslsl);

                    if ($rlt3 = mysqli_fetch_array($sql3)) {

                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";

                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to ". $rlt3['assign_to_name'] ." </strong>" ;

                    } else {

                        $taxivaxi_comment1 = "";

                        $taxivaxi_comment2 = "";

                    }

                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;*/

                    $rlt['taxi_booking_status'] = '';

                    $todo_list_arr = array();
                    if ($shouldFetchTodoData) {
                        $sql_todos = mysqli_query($this->db, "SELECT id AS `todo_action_id`, todo_action_text, todo_action_source, todo_action_proof, todo_action_complete_at FROM taxi_booking_todo_data WHERE booking_id = $booking_id AND (todo_action_complete_at = '0000-00-00 00:00:00' OR todo_action_complete_at IS NULL) ORDER BY todo_action_taken_at ASC");
                        if ($sql_todos && mysqli_num_rows($sql_todos) > 0) {
                            while ($rlt_todo = mysqli_fetch_array($sql_todos, MYSQLI_ASSOC)) {
                                $todo_list_arr[] = $rlt_todo;
                            }
                        }
                    }
                    $rlt['todo_list'] = $todo_list_arr;

                    if ($booking_segment === 'new_todo' && !empty($todo_list_arr)) {
                        foreach ($todo_list_arr as $todo_item) {
                            $todo_booking = $rlt;
                            $todo_booking['_todo_item'] = $todo_item;
                            $todo_booking['todo_action_id'] = $todo_item['todo_action_id'];
                            $todo_booking['todo_action_text'] = $todo_item['todo_action_text'];
                            $todo_booking['todo_action_source'] = $todo_item['todo_action_source'];
                            $todo_booking['todo_action_proof'] = $todo_item['todo_action_proof'];
                            $todo_booking['is_action_to_be_taken'] = '1';
                            $result[] = $todo_booking;
                        }
                    } else {
                        if (!empty($todo_list_arr)) {
                            $rlt['_todo_item'] = $todo_list_arr[0];
                            $rlt['todo_action_id'] = $todo_list_arr[0]['todo_action_id'];
                            $rlt['todo_action_text'] = $todo_list_arr[0]['todo_action_text'];
                            $rlt['todo_action_source'] = $todo_list_arr[0]['todo_action_source'];
                            $rlt['todo_action_proof'] = $todo_list_arr[0]['todo_action_proof'];
                            $rlt['is_action_to_be_taken'] = '1';
                        } else {
                            $rlt['is_action_to_be_taken'] = '0';
                        }
                        $result[] = $rlt;
                    }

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

    private function acceptTaxivaxiBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_nodes = array();

        try {

            $sql = mysqli_query($this->db, "SELECT id from bookings WHERE  is_deleted = 0 and id = '$booking_id' and status_auth_taxivaxi in (1,3)");

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => "Taxi Booking # $booking_id is already accepted."

                );

                $this->response($this->json($response), 200);

            }

            $query = mysqli_query($this->db, "UPDATE bookings set status_auth_taxivaxi = '1',assigned_to='$auth_id', tv_accept_reject_date=now(), last_accepted_by = '$auth_id' where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "INSERT INTO taxi_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");

                $sqlb = mysqli_query($this->db, "SELECT

					b.*,

					r.package_name,

					tt.name `taxi_type_name`,

					a.has_auth_level,ssi.sender_id `sms_sender_id`, a.send_accept_sms,a.corporate_name,a.taxivaxi_loc_ot_number,

					u.user_cid,u.user_name, u.user_contact, u.email,a.is_sms_sent,a.is_whatsapp_sent

					from bookings `b`

					left join taxi_types `tt` on b.taxi_type_id = tt.id

					left join rates `r` on b.rate_id = r.id

					left join admins `a` on b.admin_id = a.id

					left join user_bookings `ub` on b.id = ub.booking_id

					left join users `u` on ub.user_id = u.id

					inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                if ($resultb['tour_type'] == '1') {

                    $resultb['trip'] = 'Local';

                } else

                    $resultb['trip'] = 'Outstation';

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                // Shall be replaced with proper Sender Name from the Database Later

                if ($sms_sender_id == 'TLPARO')

                    $sms_sender_name = 'TravelParo';

                elseif ($sms_sender_id == 'LALVIS') {

                    $sms_sender_name = 'Fujirebio India Private Limited';

                    $sms_sender_id = 'TXIVXI';

                } else

                    $sms_sender_name = 'TaxiVaxi Corporate';

                $send_accept_sms = $resultb['send_accept_sms'];

                $pickup_datetime = date('d M Y h:i A', strtotime($resultb['pickup_datetime']));

                if (time() > strtotime($resultb['pickup_datetime'])) {

                    $send_accept_sms = 0;

                }

                // SMS to SPOC in case of Approver not there

                if ($resultb['tour_type'] != '0') {

                    // Get Employees to send SMS

                    $sqlt = mysqli_query($this->db, "SELECT

						p.people_cid, p.people_name, p.people_email, p.people_contact

						from people_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id' ORDER BY pb.id");

                    $oes = array();

                    $i = 0;

                    $oe_names = "";

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $oes[] = $resultt;

                        if ($i == 0)

                            $oe_names .= $resultt['people_name'];

                        else

                            $oe_names .= ', ' . $resultt['people_name'];

                        $i ++;

                    }

                    // SMS to SPOC

                    if ($send_accept_sms == '1') {

                        if ($sms_sender_id == 'TXIVXI'){

                            $m = "Dear " . $resultb['user_name'] . "\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                            sendESMS($resultb['user_contact'], $m, $sms_sender_id);

                            if ($resultb['admin_id'] == '35') // DLIGHT

                            {

                                $m = "Dear Akhileshwar Jha\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                                sendESMS('8178859659', $m, $sms_sender_id);

                            }

                        }

                        // else if ($sms_sender_id == 'COTRAV'){

                        //     $template_name = "taxi_booking_confirmed"; 

                        //     $placeholders = [

                        //         'name' => $resultb['user_name'],

                        //         'reference_no' => $resultb['reference_no'],

                        //     ];

                        //     $sms_nodes[] = [

                        //         'template_name' => $template_name,

                        //         'contact_no' => $resultb['user_contact'],

                        //         'placeholders' => $placeholders

                        //     ];

                        //     if ($resultb['admin_id'] == '35') // DLIGHT

                        //     {

                        //         $template_name = "taxi_booking_confirmed"; 

                        //         $placeholders = [

                        //             'name' => 'Akhileshwar Jha',

                        //             'reference_no' => $resultb['reference_no'],

                        //         ];

                        //         $sms_nodes[] = [

                        //             'template_name' => $template_name,

                        //             'contact_no' => '8178859659',

                        //             'placeholders' => $placeholders

                        //         ];

                        //     }

                        // }

                        // SMS to all OEs

                        foreach ($oes as $oe) {

                            if ($sms_sender_id == 'TXIVXI'){

                                $m = "Dear " . $oe['people_name'] . "\n\nWe have received the booking for you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                                sendESMS($oe['people_contact'], $m, $sms_sender_id);

                            }

                            // else if ($sms_sender_id == 'COTRAV'){

                            //     $template_name = "taxi_booking_confirmed"; 

                            //     $placeholders = [

                            //         'name' => $oe['people_name'],

                            //         'reference_no' => $resultb['reference_no'],

                            //     ];

                            //     $sms_nodes[] = [

                            //         'template_name' => $template_name,

                            //         'contact_no' => $oe['people_contact'],

                            //         'placeholders' => $placeholders

                            //     ];

                            // }

                        }

                        $user_details = array();

                        $employee_details = array();

                        // if ($sms_sender_id == 'TXIVXI') {

                        //     $mail_body = taxiBookingAccepted($resultb, $user_details, $employee_details, $oes, 'spoc');

                        //     $email_ids = $resultb['email'];

                        //     if ($resultb['admin_id'] == '35')

                        //         $email_ids .= ", akhileshwar.jha@dlight.com";
                        //     if ($resultb['admin_id'] != '1'){
                        //         $this->sendAsyncEmail("sendEmail",$email_ids, $resultb['reference_no'] . " | Taxi Booking Confirmed By Taxivaxi",$mail_body,"",'cab@cotrav.co',$cc,"","");
                        //     }

                        // }else if($sms_sender_id == 'COTRAV'){

                        //     $email_content_details = $this->getEmailContentData($admin_id,'Taxi');

                        //     $mail_body = cttaxiBookingAcceptedByCotrav($resultb, $user_details, $employee_details, $oes, 'spoc','',$email_content_details);

                        //     $email_ids = $resultb['email'];

                        //     if ($resultb['admin_id'] == '35')

                        //         $email_ids .= ", akhileshwar.jha@dlight.com";

                        //     if(empty($email_content_details['cc_emails']))

                        //         $this->sendAsyncEmail("sendCotravCustomizeEmail",$email_ids, $resultb['reference_no'] . " | Taxi Booking Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        //     foreach ($oes as $oe) {

                        //         $mail_body = cttaxiBookingAcceptedByCotrav($resultb, $user_details, $employee_details, $oes, 'employee',$oe['people_name'],$email_content_details);

                        //         $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $resultb['reference_no'] . " | Taxi Booking Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                        //     }

                        // }

                    }

                }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Accepted Successfully'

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

                    'error' => 'Could not Accept!!'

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

        private function sendBookingConfirmation()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_nodes = array();

        try {

            $sqlb = mysqli_query($this->db, "SELECT

				b.*,

				r.package_name,

				tt.name `taxi_type_name`,

				a.has_auth_level,ssi.sender_id `sms_sender_id`, a.send_accept_sms,a.corporate_name,a.taxivaxi_loc_ot_number,

				u.user_name, u.user_contact, u.email,a.is_sms_sent,a.is_whatsapp_sent

				from bookings `b`

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join rates `r` on b.rate_id = r.id

				left join admins `a` on b.admin_id = a.id

				left join user_bookings `ub` on b.id = ub.booking_id

				left join users `u` on ub.user_id = u.id

				inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where  b.is_deleted = 0 and b.id = '$booking_id' ");

            $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

            if ($resultb['tour_type'] == '1') {

                $resultb['trip'] = 'Local';

            } else

                $resultb['trip'] = 'Outstation';

            $sms_sender_id = $resultb['sms_sender_id'];

            $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

            $is_sms_sent = $resultb['is_sms_sent'];

            $admin_id = $resultb['admin_id'];
            
            $billing_entity= $resultb['billing_entity'];

            // Shall be replaced with proper Sender Name from the Database Later

            if ($sms_sender_id == 'TLPARO')

                $sms_sender_name = 'TravelParo';

            elseif ($sms_sender_id == 'LALVIS') {

                $sms_sender_name = 'Fujirebio India Private Limited';

                $sms_sender_id = 'TXIVXI';

            } else

                $sms_sender_name = 'TaxiVaxi Corporate';

            $pickup_datetime = date('d M Y H:i', strtotime($resultb['pickup_datetime']));

            // Get Employees to send SMS

            $sqlt = mysqli_query($this->db, "SELECT

				p.people_cid, p.people_name, p.people_email, p.people_contact

				from people_bookings `pb`

				left join people `p` on pb.people_id = p.id

				where pb.booking_id = '$booking_id' ORDER BY pb.id");

            $oes = array();

            $i = 0;

            $oe_names = "";

            while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                $oes[] = $resultt;

                if ($i == 0)

                    $oe_names .= $resultt['people_name'];

                else

                    $oe_names .= ', ' . $resultt['people_name'];

                $i ++;

            }

            if ($sms_sender_id == 'TXIVXI'){

                // SMS to SPOC

                $m = "Dear " . $resultb['user_name'] . "\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                sendESMS($resultb['user_contact'], $m, $sms_sender_id);

                if ($resultb['admin_id'] == '35') // DLIGHT

                {

                    $m = "Dear Akhileshwar Jha\n\nWe have received the booking from you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\nPassenger: " . $oe_names . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                    sendESMS('8178859659', $m, $sms_sender_id);

                }

            }

            // else if ($sms_sender_id == 'COTRAV'){

            //     $template_name = "taxi_booking_confirmed"; 

            //     $placeholders = [

            //         'name' => $resultb['user_name'],

            //         'reference_no' => $resultb['reference_no'],

            //     ];

            //     $sms_nodes[] = [

            //         'template_name' => $template_name,

            //         'contact_no' => $resultb['user_contact'],

            //         'placeholders' => $placeholders

            //     ];

            //     if ($resultb['admin_id'] == '35') // DLIGHT

            //     {

            //         $template_name = "taxi_booking_confirmed"; 

            //         $placeholders = [

            //             'name' => 'Akhileshwar Jha',

            //             'reference_no' => $resultb['reference_no'],

            //         ];

            //         $sms_nodes[] = [

            //             'template_name' => $template_name,

            //             'contact_no' => '8178859659',

            //             'placeholders' => $placeholders

            //         ];

            //     }

            // }

            // SMS to all OEs

            foreach ($oes as $oe) {

                if ($sms_sender_id == 'TXIVXI') {

                    $m = "Dear " . $oe['people_name'] . "\n\nWe have received the booking for you and the booking is confirmed. The details of your booking are:\n\nBooking Id: " . $resultb['reference_no'] . "\nPickup From: " . $resultb['pickup_location'] . "\nPick on: " . $pickup_datetime . "\nCar: " . $resultb['taxi_type_name'] . "\n\nThe car and driver details shall be shared 4 working hours before the pick-up. For any assistance, please call us at " . TAXIVAXI_NUMBER . "\n\nRegards\n$sms_sender_name";

                    sendESMS($oe['people_contact'], $m, $sms_sender_id);

                }

                // else if($sms_sender_id == 'COTRAV'){

                //     $template_name = "taxi_booking_confirmed"; 

                //     $placeholders = [

                //         'name' => $oe["people_name"],

                //         'reference_no' => $resultb['reference_no'],

                //     ];

                //     $sms_nodes[] = [

                //         'template_name' => $template_name,

                //         'contact_no' => $oe['people_contact'],

                //         'placeholders' => $placeholders

                //     ];

                // }

            }

            $user_details = array();

            $employee_details = array();

            if ($sms_sender_id == 'TXIVXI') {

                $mail_body = taxiBookingAccepted($resultb, $user_details, $employee_details, $oes, 'spoc');

                $email_ids = $resultb['email'];

                if ($resultb['admin_id'] == '35')

                    $email_ids .= ", akhileshwar.jha@dlight.com";

                $this->sendAsyncEmail("sendEmail",$email_ids, $resultb['reference_no'] . " | Taxi Booking Confirmed By Taxivaxi",$mail_body,"",'cab@cotrav.co',$cc,"","");

            }else if ($sms_sender_id == 'COTRAV'){

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $mail_body = cttaxiBookingAccepted($resultb, $user_details, $employee_details, $oes, 'spoc','',$email_content_details);

                $email_ids = $resultb['email'];

                if ($resultb['admin_id'] == '35')

                    $email_ids .= ", akhileshwar.jha@dlight.com";

                $this->sendAsyncEmail("sendCotravCustomizeEmail",$email_ids, $resultb['reference_no'] . " | Taxi Booking Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

            }

            if($is_sms_sent){

                newsmstemplatefunction($sms_nodes,$sms_sender_id);

            }

            $result = array(

                'booking_id' => $booking_id,

                'message' => 'Confirmation Sent Successfully'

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

    private function rejectTaxivaxiBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $reason = mysqli_escape_string($this->db, $this->_request['reason_cancel']);

        $cancelled_by = $this->_request['cancelled_by'];

        $cancellation_charge = $this->_request['cancellation_charge'];

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];
        $operator_cancellation_charge = isset($this->_request['operator_cancellation_charge']) ? floatval($this->_request['operator_cancellation_charge']) : 0;
        $operator_base_rate = isset($this->_request['operator_base_rate']) ? floatval($this->_request['operator_base_rate']) : 0;

        $sms_nodes =array();
        
        $sq=mysqli_query($this->db,"SELECT pickup_datetime,city_id,taxi_type_id,tour_type,is_invoice FROM bookings WHERE  is_deleted = 0 and id='$booking_id' LIMIT 1");
        $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
        $pickup_datetime = $rlt['pickup_datetime'];
        $city_id = $rlt['city_id'];
        $taxi_type_id = $rlt['taxi_type_id'];
        $tour_type = $rlt['tour_type'];
        $is_invoice = $rlt['is_invoice'];
        
        $pickup_ts = strtotime($pickup_datetime);
        $limit_ts  = strtotime('+2 days', $pickup_ts);
        if (time() > $limit_ts && $is_invoice==1) {
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot cancel this booking."
            );
            $this->response($this->json($success), 200);
        }

        try {

            $query = mysqli_query($this->db, "UPDATE bookings set

				status_auth_taxivaxi = '2' , cancel_reason = '$reason', rejected_date = now()

				where id = '$booking_id'");

            if ($query) {

                mysqli_query($this->db, "INSERT INTO taxi_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");

                mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

                $sqlb = mysqli_query($this->db, "SELECT

					b.*, a.billing_state_id, a.gst_id, be.gst_id `entity_gst_id`, c.name `city`,

					r.package_name, r.base_rate, r.km_rate, r.hour_rate, tt.name `taxi_type_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from bookings `b`

					inner join admins `a` on b.admin_id = a.id

					left join billing_entities `be` on b.billing_entity = be.entity_name

					left join rates `r` on b.rate_id = r.id

					left join taxi_types `tt`on b.taxi_type_id = tt.id

                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    left join cities `c` on b.city_id = c.id

					where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];
                
                $billing_entity= $resultb['billing_entity'];

                $booking_details = $resultb;

                $resultb['cancel_reason'] = $reason;

                $resultb['cancelled_by'] = $cancelled_by;

                // Generete common varialble for email

                if ($resultb['tour_type'] == '0') {

                    $resultb['trip'] = 'Radio Taxi';

                } elseif ($resultb['tour_type'] == '1') {

                    $resultb['trip'] = 'Local Package';

                } else {

                    $resultb['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $resultb['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $resultb['package'] = $resultb['package_name'];

                } else {

                    $resultb['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $resultb['car_type'] = 'Sedan';

                } else {

                    $resultb['car_type'] = $resultb['taxi_type_name'];

                }

                // Generate user details for email

                $sqlt = mysqli_query($this->db, "SELECT u.user_cid, u.user_name, u.email, u.user_contact,

					a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from user_bookings `b`

					left join users `u` on b.user_id = u.id

					left join admins `a` on b.admin_id = a.id

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where b.booking_id = '$booking_id'");

                $c = 1;

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $resultb['name'] = $resultt['user_name'];

                    $resultb['email'] = $resultt['email'];

                    $resultb['user_cid'] = $resultt['user_cid'];

                    $resultb['user_contact'] = $resultt['user_contact'];

                    $resultb['corporate_name'] = $resultt['corporate_name'];

                }

                $user_details = '';

                $company_name = '';

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $resultb['user_cid'];

                    $n = $resultb['name'];

                    $c = $resultb['corporate_name'];

                    $company_name = $c;

                    $e = $resultb['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $passengers = array();

                $sqlt = mysqli_query($this->db, "SELECT

					p.people_cid, p.people_name, p.people_email, p.people_contact

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $passengers[] = $resultt;

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                $resultb['Passengers'] = $passengers;

                $resultb['booking_id'] = $resultb['reference_no'];

                if ($send_email) {

                    // Communicate to all employees

                    $sqlt = mysqli_query($this->db, "SELECT

						p.people_cid, p.people_name, p.people_email, p.people_contact

						from people_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

						$oes= array();

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $oes[] = $resultt;

                    }

                    // Communicate to spocs

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = rejectionByTaxivaxiToSpoc($resultb, $i, $user_details, $employee_details);

                        $this->sendAsyncEmail("sendEmail",$resultb['email'], $resultb['reference_no'] . " | Taxi Booking Rejected By Taxivaxi",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                        $mail_body = cttaxiBookingRejectedSpoc($resultb,'Vendor' , $user_details, $employee_details, $oes, 'spoc','',$email_content_details);

                        if(empty($email_content_details['cc_emails']))

                           $this->sendAsyncEmail("sendCotravCustomizeEmail",$resultb['email'], $resultb['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                    }

                    foreach($oes as $oe){

                        if ($sms_sender_id == 'TXIVXI'){

                            $mail_body = rejectionByTaxivaxiToEmployee($resultb, $i, $user_details, $employee_details);

                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], $resultb['reference_no'] . " | Taxi Booking Rejected By Taxivaxi",$mail_body,"",'cab@cotrav.co',"","","");

                        }else if ($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                            $mail_body = cttaxiBookingRejected($resultb,'Vendor', $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);

                            if(empty($email_content_details['cc_emails'])){

                                if($oe['people_email'] != $resultb['email'])

                                  $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $resultb['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                            }else{

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $resultb['reference_no'] . " | Taxi Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

                            }

                        }

                    }

                }

                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                $regards = $email_content_details['regards'];

                $support_number = $email_content_details['cab_support_number'];

                $action_by = $email_content_details['action_by'];

                if ($send_sms) {

                    if ($sms_sender_id == 'TXIVXI'){

                        // SMS to SPOC

                        $m = "Dear " . $resultb['name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                        sendESMS($resultb['user_contact'], $m);

                    }

                    else if ($sms_sender_id == 'COTRAV'){

                        $template_name = "booking_rejected_by_cotrav"; 

                        $placeholders = [

                            'name' => $resultb['name'],

                            'reference_no' => $resultb['reference_no'],

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $resultb['user_contact'],

                            'placeholders' => $placeholders

                        ];

                        $people_name = $resultb['name'];

                        $refno = $resultb['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$action_by,$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['user_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);

                        }

                    } 

                    // SMS to all Employees

                    $sqlt = mysqli_query($this->db, "SELECT

						p.people_cid, p.people_name, p.people_email, p.people_contact

						from people_bookings `pb`

						left join people `p` on pb.people_id = p.id

						where pb.booking_id = '$booking_id'");

                        $oes = [];

                    while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                        $oes[] = $resultt;

                        if ($sms_sender_id == 'TXIVXI'){

                            $m = "Dear " . $resultt['people_name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been rejected by TaxiVaxi due to unavailability of Cab.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi.";

                            sendESMS($resultt['people_contact'], $m);

                        }

                    }

                    foreach ($oes as $oe) {

                        if ($sms_sender_id == 'COTRAV'){

                            $template_name = "booking_rejected_by_cotrav"; 

                            $placeholders = [

                                'name' => $oe['people_name'],

                                'reference_no' => $resultb['reference_no'],

                            ];

                            $sms_nodes[] = [

                                'template_name' => $template_name,

                                'contact_no' => $oe['people_contact'],

                                'placeholders' => $placeholders

                            ];

                        }

                        $people_name = $oe["people_name"];

                        $refno = $resultb['reference_no'];

                        // $dynamicData = [$people_name,$refno,'Cab',TAXIVAXI_LOC_OT_NUMBER];

                        $dynamicData = [$people_name,$refno,'Cab',$action_by,$support_number,$regards];

                        if($is_whatsapp_sent){

                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);

                        }

                    }

                }

                // Email to Operator

                if ($resultb['operator_id'] && $send_email == '1') {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = "Dear " . $resultb['operator_name'] . ",<br><br>Booking Id " . $resultb['reference_no'] . " has been cancelled by TaxiVaxi.<br><br>Please call at " . TAXIVAXI_NUMBER . " for any query.<br><br>Rgrds,<br>TaxiVaxi.";

                        $this->sendAsyncEmail("sendEmail",$resultb['operator_email'], $resultb['reference_no'] . " | Booking Cancelled By TaxiVaxi",$mail_body,"",'cab@cotrav.co',"","","");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $mail_body = "Dear " . $resultb['operator_name'] . ",<br><br>This is to inform you that the taxi booking with Booking Id " . $resultb['reference_no'] . " has been cancelled by Cotrav.<br><br>For any issues, please contact: " . TAXIVAXI_NUMBER . " .<br><br>Best regards,<br>Cotrav.";

                        $this->sendAsyncEmail("sendCotravEmail",$resultb['operator_email'], $resultb['reference_no'] . " | Booking Cancelled By Cotrav",$mail_body,"",'cab@cotrav.co',"","","");

                    }

                }

                if ($sms_sender_id == 'TXIVXI'){

                    if ($resultb['driver_name'] && $send_sms == '1') {

                        if ($sms_sender_id == 'TXIVXI'){

                            $msg_body = "Dear " . $resultb['driver_name'] . ",\n\nBooking Id " . $resultb['reference_no'] . " has been cancelled by TaxiVaxi.\n\nPlease call at " . TAXIVAXI_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                            sendESMS($resultb['driver_contact'], $msg_body);

                        }

                    }

                }else if ($sms_sender_id == 'COTRAV'){

                    if ($resultb['driver_name'] && $send_sms == '1') {

                        $driver_name = $resultb['driver_name'];

                        $refno = $resultb['reference_no'];

                        $number =TAXIVAXI_NUMBER;

                        $dynamicData = [$driver_name,$refno,$number];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['driver_contact'],'taxi_booking_cancelled_to_driver', $dynamicData);

                    }

                    $driver_name = $resultb['operator_name'];

                    $refno = $resultb['reference_no'];

                    $number =TAXIVAXI_NUMBER;

                    $dynamicData = [$driver_name,$refno,$number];

                    if ($send_sms == '1') {
                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['operator_contact'],'taxi_booking_cancelled_to_operator', $dynamicData);
                    }

                }

                if ($cancellation_charge > 0) // Create Invoice, duty slip and bill

                {

                    $resultb['cancellation_charge'] = $cancellation_charge;
                    $resultb['operator_cancellation_charge'] = $operator_cancellation_charge;
                    $resultb['operator_base_rate'] = $operator_base_rate;
                     $resultb['auth_id'] = $auth_id;

                    $resultb['booking_id'] = $booking_id;

                    $pdf_url = $this->createCancellationInvoice($resultb);

                    // $response = array(

                    //     'success' => "0",

                    //     'error' => $pdf_url

                    // );

                    // $this->response($this->json($response), 200);

                }

                // newsmstemplatefunction($sms_nodes,$sms_sender_id);

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Rejected Successfully'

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

                    'error' => 'Could not Reject!!'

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

    private function taximodelsByBookingId()

    {

        $booking_id = $this->_request['booking_id'];

        try {

            $sqlt = mysqli_query($this->db, "select taxi_type_id,admin_id from bookings where  is_deleted = 0 and id='$booking_id'");

            $rltt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

            $taxi_type_id = $rltt['taxi_type_id'];

            $admin_id = $rltt['admin_id'];

            if ($taxi_type_id) {

                // $sql = mysqli_query($this->db, "SELECT * from taxi_models where taxi_type_id = '$taxi_type_id'");

                $sql = mysqli_query($this->db, "SELECT * from taxi_models");

                if (mysqli_num_rows($sql) > 0) {

                    $result = array();

                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);

                        // $result[] = $rlt;

                    }

                    $result = array(

                        'access_token' => "",

                        'Taxis' => $result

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

                        'error' => 'No Result Found1-' . $taxi_type_id . "--" . $admin_id

                    );

                    $this->response($this->json($response), 200);

                }

            } else {

                $sql = mysqli_query($this->db, "select * from taxi_models");

                if (mysqli_num_rows($sql) > 0) {

                    $result = array();

                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                        array_push($result, $rlt);

                        // $result[] = $rlt;

                    }

                    $result = array(

                        'access_token' => "",

                        'Taxis' => $result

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

                        'error' => 'No Result Found2'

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

    private function assignTaxivaxiBooking()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        if($this->_request['reference_no'])

        	$reference_no = $this->_request['reference_no'];

        else

        	$reference_no = '';

        $driver_name = $this->_request['driver_name'];

        $driver_contact = $this->_request['driver_contact'];

        $garage_location = $this->_request['garage_location'];

        $garage_distance = $this->_request['garage_distance'];

        $operator_id = $this->_request['operator_id'];

        $operator_package = $this->_request['operator_package'];

        $sqlo = mysqli_query($this->db, "SELECT * from operators where id = '$operator_id'");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $operator_name = $resulto['operator_name'];

        $operator_contact = $resulto['operator_contact'];

        $operator_email = $resulto['operator_email'];

        $taxi_model_id = $this->_request['taxi_model_id'];

        $taxi_reg_no = $this->_request['taxi_reg_no'];

        $send_sms = $this->_request['send_sms'];

        $send_email = $this->_request['send_email'];

        $send_driver_sms = $this->_request['send_driver_sms'];
        
        $is_extra_driver_charge_applied = $this->_request['is_extra_driver_charge_applied'];
        
        if($is_extra_driver_charge_applied == '0'){
            $extra_driver_allowance = 0;
            $vendor_extra_driver_allowance = 0;
        }else{
            $extra_driver_allowance = $this->_request['extra_driver_allowance'];
            $vendor_extra_driver_allowance = $this->_request['vendor_extra_driver_allowance'];
        }
        
        $sq=mysqli_query($this->db,"SELECT pickup_datetime,city_id,taxi_type_id,tour_type FROM bookings WHERE  is_deleted = 0 and id='$booking_id' LIMIT 1");
        $rlt = mysqli_fetch_array($sq, MYSQLI_ASSOC);
        $pickup_datetime = $rlt['pickup_datetime'];
        $city_id = $rlt['city_id'];
        $taxi_type_id = $rlt['taxi_type_id'];
        $tour_type = $rlt['tour_type'];
        
        $pickup_ts = strtotime($pickup_datetime);
         $limit_ts  = strtotime('+2 days', $pickup_ts);
        if (time() > $limit_ts && $auth_id != '8' && $auth_id != '7' && $auth_id != '103') {
        
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot assign or reassign."
            );
        
            $this->response($this->json($success), 200);
        }

        $sqltt = mysqli_query($this->db, "select id from operator_rates where city_id='$city_id' and taxi_type_id='$taxi_type_id' and operator_id='$operator_id' and tour_type = '$tour_type' and package_name='$operator_package'");

        $rlttt = mysqli_fetch_array($sqltt, MYSQLI_ASSOC);

        $operator_rate_id = mysqli_escape_string($this->db, $rlttt['id']);
        
        if($operator_rate_id == 0){
            $success = array( 'success' => "0", "error" => "Operator package not selected.Please try again.");
            $this->response($this->json($success), 200);
        }
         
        $query1=mysqli_query($this->db,"SELECT id, pickup_datetime FROM bookings WHERE  is_deleted = 0 and driver_contact = '$driver_contact' AND pickup_datetime BETWEEN DATE_SUB('$pickup_datetime', INTERVAL 12 HOUR) AND DATE_ADD('$pickup_datetime', INTERVAL 12 HOUR)");
      
        // if (mysqli_num_rows($query1) > 0) {
        //     $response = array( 'success' => "0",'error' => 'Driver is already assigned to another booking. Please assign a different driver.');
        //     $this->response($this->json($response), 200);
        // }
       
        $sms_nodes = array();

        try {

            // Delete from operator portal if assigned previously

            mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

            mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");
            $sq=mysqli_query($this->db,"SELECT id from invoice where booking_id='$booking_id'");
             if (mysqli_num_rows($sq) > 0) {
                  $query = mysqli_query($this->db, "UPDATE bookings set external_reference_no = '$reference_no', driver_name = '$driver_name',

				driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',

				operator_contact = '$operator_contact', operator_email = '$operator_email', operator_package = '$operator_package',

				taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,

				status_auth_taxivaxi = 3, status = 'Assigned' , last_assign_time=now(), garage_location = '$garage_location',

				garage_distance = '$garage_distance', last_assigned_by = '$auth_id',is_extra_driver_charge_applied='$is_extra_driver_charge_applied',extra_driver_allowance='$extra_driver_allowance',
				
				vendor_extra_driver_allowance='$vendor_extra_driver_allowance',operator_rate_id='$operator_rate_id'

				where id = '$booking_id'");
             }else{
             $query = mysqli_query($this->db, "UPDATE bookings set external_reference_no = '$reference_no', driver_name = '$driver_name',

				driver_contact='$driver_contact', operator_id = '$operator_id', operator_name = '$operator_name',

				operator_contact = '$operator_contact', operator_email = '$operator_email', operator_package = '$operator_package',

				taxi_model_id = '$taxi_model_id', taxi_reg_no = '$taxi_reg_no', is_assign = 1,

				status_auth_taxivaxi = 3, status = 'Assigned' , assign_date=now(), garage_location = '$garage_location',

				garage_distance = '$garage_distance', last_assigned_by = '$auth_id',is_extra_driver_charge_applied='$is_extra_driver_charge_applied',extra_driver_allowance='$extra_driver_allowance',
				
				vendor_extra_driver_allowance='$vendor_extra_driver_allowance',operator_rate_id='$operator_rate_id'

				where id = '$booking_id'");
             }
            // Get RM1 and RM2

            $query = mysqli_query($this->db, "SELECT rm1.email `rm1_email`, rm2.email `rm2_email` from bookings `b` left join admin_rms `rm` on b.admin_id = rm.admin_id left join taxivaxi_admins `rm1` on rm.rm1_id = rm1.id left join taxivaxi_admins `rm2` on rm.rm2_id = rm2.id where  b.is_deleted = 0 and b.id = '$booking_id' LIMIT 1");

            $rm1_email = '';

            $rm2_email = '';

            $cc = array();

            if (mysqli_num_rows($query) > 0) {

                $rlt = mysqli_fetch_array($query, MYSQLI_ASSOC);

                $rm1_email = $rlt['rm1_email'];

                $rm2_email = $rlt['rm2_email'];

            }

            if ($rm1_email && $rm2_email)

                $cc[] = $rm1_email;

            $cc[] = $rm2_email;

            if ($query) {

                $sqlb = mysqli_query($this->db, "SELECT b.*,

					r.package_name,

					tm.name `taxi_model_namee`,

					tt.name `tt_name`	,

					a.contact_name `tcs_name`, a.contact_no `tcs_no` ,a.notification_to_passengers, a.taxivaxi_loc_ot_number, ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

					from bookings `b`

					left join rates `r` on b.rate_id = r.id

					left join taxi_types `tt` on b.taxi_type_id = tt.id

					left join taxi_models `tm`on b.taxi_model_id = tm.id

					left join admins `a` on b.admin_id = a.id

					left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

					where  b.is_deleted = 0 and b.id = '$booking_id' ");

                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);

                $booking_ref_no = $resultb['reference_no'];

                $city_id = $resultb['city_id'];

                $booking_details['ass_code'] = $resultb['ass_code'];

                $booking_details['reason_booking'] = $resultb['reason_booking'];

                $booking_details['billing_entity'] = $resultb['billing_entity'];

                $sms_sender_id = $resultb['sms_sender_id'];

                $is_whatsapp_sent = $resultb['is_whatsapp_sent'];

                $is_sms_sent = $resultb['is_sms_sent'];

                $admin_id = $resultb['admin_id'];

                // Shall be replaced with proper Sender Name from the Database Later

                if ($sms_sender_id == 'TLPARO') {

                    $sms_sender_name = 'TravelParo';

                    $mail_from = "cab@cotrav.co";

                    // $send_email = 0;

                } elseif ($sms_sender_id == 'LALVIS') {

                    $sms_sender_id = 'ASSIGN';

                    $sms_sender_name = 'Fujirebio India Private Limited';

                    $mail_from = "cab@cotrav.co";

                    $send_email = 0;

                } else {

                    $sms_sender_name = 'TaxiVaxi';

                    $mail_from = "cab@cotrav.co";

                }

                // For sms to tcs
                $booking_details['created_type'] = $resultb['created_type'];
                $booking_details['admin_id'] = $resultb['admin_id'];

                $booking_details['tcs_name'] = $resultb['tcs_name'];

                $booking_details['tcs_no'] = $resultb['tcs_no'];

                $booking_details['booking_date'] = $resultb['booking_date'];

                $notification_to_passengers = $resultb['notification_to_passengers'];

                // Generete common varialble for email

                // $pickup_datetime = date();

                $booking_details['tour_type'] = $resultb['tour_type'];

                $booking_details['taxi_type_name'] = $resultb['tt_name'];

                $booking_details['id'] = $resultb['id'];

                $booking_details['reference_no'] = $resultb['reference_no'];

                $booking_details['pickup_location'] = $resultb['pickup_location'];

                $booking_details['drop_location'] = $resultb['drop_location'];

                $booking_details['pickup_datetime'] = $resultb['pickup_datetime'];

                $pickup_datetime = date('d M Y h:i A', strtotime($booking_details['pickup_datetime']));

                $booking_details['taxivaxi_number'] = $resultb['taxivaxi_loc_ot_number'];
                
                $billing_entity = $resultb['billing_entity'];

                if ($resultb['tour_type'] == '0') {

                    $booking_details['trip'] = 'Radio Taxi';

                    $booking_details['taxivaxi_number'] = TAXIVAXI_RADIO_NUMBER;

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['trip'] = 'Local';

                } else {

                    $booking_details['trip'] = 'Outstation';

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['package'] = 'Radio';

                } elseif ($resultb['tour_type'] == '1') {

                    $booking_details['package'] = $resultb['package_name'];

                } else {

                    $booking_details['package'] = $resultb['days'] . " Days";

                }

                if ($resultb['tour_type'] == '0') {

                    $booking_details['taxi_model_name'] = 'Sedan';

                } else {

                    $booking_details['taxi_model_name'] = $resultb['taxi_model_namee'];

                }

                $booking_details['taxi_reg_no'] = $resultb['taxi_reg_no'];

                $booking_details['driver_name'] = $resultb['driver_name'];

                $booking_details['driver_contact'] = $resultb['driver_contact'];

                // $driver_id = $this->_addDriver($operator_id,$booking_details['driver_name'],$booking_details['driver_contact']);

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

                for ($i = 1; $i <= 1; $i ++) {

                    $e_id = $booking_details['user_cid'];

                    $n = $booking_details['name'];

                    $c = $booking_details['corporate_name'];

                    $company_name = $c;

                    $e = $booking_details['email'];

                    $user_details .= $user_details . 'Spoc Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Company Name          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                }

                // Generate employee details for email

                $sqlt = mysqli_query($this->db, "SELECT

					p.*

					from people_bookings `pb`

					left join people `p` on pb.people_id = p.id

					where pb.booking_id = '$booking_id'");

                $employee_details = '';

                $oes = array();

                $i = 0;

                $oe_names = "";

                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {

                    $e_id = $resultt['people_cid'];

                    $n = $resultt['people_name'];

                    $c = $resultt['people_contact'];

                    $e = $resultt['people_email'];

                    $oes[] = $resultt;

                    if ($i == 0)

                        $oe_names .= $resultt['people_name'];

                    else

                        $oe_names .= ', ' . $resultt['people_name'];

                    $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';

                    $i ++;

                }

                $booking_details['booking_id'] = $booking_details['reference_no'];
                $raised_by = $booking_details['created_type'];

                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Taxi',$sms_sender_id,'1','cab@cotrav.co','Assigned',$billing_entity);
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                 $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                $cc_emails = implode(',', $cc_emails);
                $cc_addresses.=",".$cc_emails;

                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($send_email == '1') {
                    $spoc_email = $booking_details['email'];
                    if ($booking_details['admin_id'] == '138')
                        $cc_addresses .= ", sapna@pragati.group";

                    if ($sms_sender_id == 'TLPARO'){
                        $mail_body = tp_taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");

                    }else if($sms_sender_id == 'TXIVXI'){
                        $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'spoc', '');
                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                    }

                    else if($sms_sender_id == 'COTRAV'){
                        $mail_body = cttaxiBookingAssignedSpoc($booking_details, $user_details, $employee_details, $oes, 'spoc',$booking_details['name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                    }
                }
                }else{
                    if ($send_email == '1') {
                         foreach ($oes as $oe) {
                            if ($sms_sender_id == 'TLPARO'){
                                $mail_body = tp_taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                                $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                            }else if($sms_sender_id == 'TXIVXI'){
                                $mail_body = taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name']);
                                $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed",$mail_body,"",'cab@cotrav.co',$cc_addresses,"","");
                            }else if($sms_sender_id == 'COTRAV'){
                                $mail_body = cttaxiBookingAssignedEmployee($booking_details, $user_details, $employee_details, $oes, 'oe', $oe['people_name'],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Taxi Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");

                            }

                        }
                    }
                }

                if ($send_sms == '1') 
                {

                    if ($sms_sender_id == 'TXIVXI'){

                        // SMS to SPOC

                        $m = "Dear " . $booking_details["name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . substr($booking_details["pickup_location"],0,29) . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\nPassenger: " . substr($oe_names,0,29) . "\n\nFor any assistance, please call us at " . substr($booking_details['taxivaxi_number'],0,22) . "\n\n$sms_sender_name";

                        $data['msg'] = $m;

                        $data['contact_no'] = $booking_details['user_contact'];
                        

                        $data['sms_sender_id'] = $sms_sender_id;

                        $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                    }

                    if ($booking_details['admin_id'] == '35') {

                        if ($sms_sender_id == 'TXIVXI'){

                            $m = "Dear Akhileshwar Jha\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . substr($booking_details["pickup_location"],0,29) . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\nPassenger: " . substr($oe_names,0,29) . "\n\nFor any assistance, please call us at " . substr($booking_details['taxivaxi_number'],0,22) . "\n\n$sms_sender_name";

                            $data['msg'] = $m;

                            $data['contact_no'] = '8178859659';

                            $data['sms_sender_id'] = $sms_sender_id;

                            $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                        }

                        // else if ($sms_sender_id == 'COTRAV'){

                        //     $template_name = "taxi_booking_confirmed"; 

                        //     $placeholders = [

                        //         'name' => 'Akhileshwar Jha',

                        //         'reference_no' => $booking_details['booking_id'],

                        //     ];

                        //     $sms_nodes[] = [

                        //         'template_name' => $template_name,

                        //         'contact_no' => '8178859659',

                        //         'placeholders' => $placeholders

                        //     ];

                        // }

                        //sendSMS($data['contact_no'], $m);

                    }

                    // SMS to all Employees

                    $email_content_details = $this->getEmailContentData($admin_id,'Taxi',$billing_entity);

                    $regards = $email_content_details['regards'];

                    $support_number = $email_content_details['cab_support_number'];

                    if ($notification_to_passengers == '1') {

                        foreach ($oes as $oe) {

                            if ($sms_sender_id == 'TXIVXI') {

                                $template_name = "Taxi Assign Details to Emp"; 

                                $placeholders = [

                                    'name' => $oe["people_name"],

                                    'reference_no' => $booking_details['booking_id'],

                                    'from_city' => substr($booking_details["pickup_location"],0,29),

                                    'to_city' => $pickup_datetime,

                                    'car' => $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")",

                                    'driver' => $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")",

                                    'number' => substr($booking_details['taxivaxi_number'],0,22)

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }else if($sms_sender_id == 'COTRAV'){

                                $template_name = "booking_assigned"; 

                                $placeholders = [

                                    'name' => $oe["people_name"],

                                    'reference_no' => $booking_details['booking_id'],

                                ];

                                $sms_nodes[] = [

                                    'template_name' => $template_name,

                                    'contact_no' => $oe['people_contact'],

                                    'placeholders' => $placeholders

                                ];

                            }

                            // $m = "Dear " . $oe["people_name"] . "\n\nYour Booking ID " . $booking_details["booking_id"] . " is confirmed.\n\nPickup From: " . substr($booking_details["pickup_location"],0,29) . "\nPickup on: " . $pickup_datetime . "\nCar: " . $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")\nDriver: " . $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")\n\nFor any assistance, please call us at " . substr($booking_details['taxivaxi_number'],0,22) . "\n\nRegards\n$sms_sender_name";

                            // $data['msg'] = $m;

                            // $data['contact_no'] = $oe['people_contact'];

                            // $data['sms_sender_id'] = $sms_sender_id;

                            // $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                            $people_name = $oe["people_name"];

                            $pickup_location = $booking_details['pickup_location'];

                            $taxi_detail = $booking_details["taxi_model_name"] . " (" . $booking_details["taxi_reg_no"] . ")";

                            $driver_detail = $booking_details["driver_name"] . " (" . $booking_details["driver_contact"] . ")";

                            $taxivaxi_support_number = $booking_details['taxivaxi_number'];

                            $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";

                            if ($sms_sender_id == 'TXIVXI'){

                                $dynamicData = [$people_name, $booking_ref_no, $pickup_location, $pickup_datetime, $taxi_detail, $driver_detail , $taxivaxi_support_number];

                                sendWhatsappMessage('taxi_booking_assigned', $dynamicData, $taxivaxi_corporate_logo, '91'.$oe['people_contact'], $reference_no);

                            }else if($sms_sender_id == 'COTRAV'){

                                if($is_whatsapp_sent){

                                    $dynamicData = [$people_name, $booking_ref_no, $pickup_location, $pickup_datetime, $taxi_detail, $driver_detail ,$support_number,$regards];

                                    sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'taxi_booking_assigned4', $dynamicData);

                                }

                            }

                            //$res = sendWhatsappMessage('taxi_booking_assigned', $dynamicData, $taxivaxi_corporate_logo, '91'.$oe['people_contact'], $reference_no);

                        }

                    }

                    // sendESMS($driver_contact, $m);

                }

                // SMS to driver

                if ($send_driver_sms) {

                    $guest = "";

                    $i = 0;

                    foreach ($oes as $oe) {

                        $guest .= $oe["people_name"];

                        if ($i == 0) {

                            $guest .= " (" . $oe['people_contact'] . ")";

                        }

                        $guest .= ",";

                        $i ++;

                    }

                    $guest = rtrim($guest, ',');

                    if ($sms_sender_id == 'TXIVXI'){

                        $template_name = "Taxi Booking Details to Driver"; 

                        $placeholders = [

                            'reference_no' => $booking_details['reference_no'],

                            'car_type' => $booking_details['taxi_model_name'],

                            'from_city' => substr($booking_details["pickup_location"],0,29),

                            'to_city' => date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])),

                            'guest' => $guest,

                        ];

                        $sms_nodes[] = [

                            'template_name' => $template_name,

                            'contact_no' => $booking_details["driver_contact"],

                            'placeholders' => $placeholders

                        ];

                    }else if($sms_sender_id == 'COTRAV'){

                        $pickup_location = substr($booking_details["pickup_location"],0,29);

                        $drop_location = date('d M Y - h:i a', strtotime($resultb['pickup_datetime']));

                        $refno = $booking_details['reference_no'];

                        $car_type = $booking_details['taxi_model_name'];

                        $driver_name=$booking_details["driver_name"];

                        $dynamicData = [$driver_name,$refno,$car_type,$pickup_location,$drop_location,$guest];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details["driver_contact"],'taxi_booking_assigned_to_driver', $dynamicData);

                    }

                    // $m = "Booking from TaxiVaxi.\nBooking Id: " . $booking_details['reference_no'] . "\nCar Type: " . $booking_details['taxi_model_name'] . "\nFrom: " . substr($booking_details["pickup_location"],0,29) . "\nTime: " . date('d M Y - h:i a', strtotime($resultb['pickup_datetime'])) . "\nGuest: " . $guest . "\n\nCarry Duty Slip and put the booking Id. Report 15 mins before time.\n\nRegards\nTaxiVaxi";

                    // $data['msg'] = $m;

                    // $data['contact_no'] = $booking_details["driver_contact"];

                    // $data['sms_sender_id'] = 'TXIVXI';

                    // $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                    // sendSMS($data['contact_no'], $m);

                }

                // Send SMS

                // $this->sendMultipleRequestCurl($ssms_nodes);

                $taxi_id = $this->_addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $resultb['taxi_type_id']);

                $driver_id = $this->_addDriver($operator_id, $driver_name, $driver_contact);

                if($is_sms_sent){

                    newsmstemplatefunction($sms_nodes,$sms_sender_id);

                }

                /*

                 * if(!$taxi_id || !$driver_id)

                 * {

                 * $response = array('success' => "0", 'error' => 'Could not Assign to Operator!!');

                 * $this->response($this->json($response),200);

                 * }

                 */

                // mysqli_query($this->db, "UPDATE operator_bookings set driver_id = '$driver_id', driver_name = '$driver_name', driver_contact = '$driver_contact', taxi_id = '$taxi_id', taxi_reg_no = '$taxi_reg_no', is_assigned = 1, status = 'Assigned', assign_time = now() WHERE booking_id = '$booking_id'");

                mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id, booking_ref_no, driver_id, driver_name, driver_contact, taxi_id, taxi_reg_no, is_assigned, status, assign_time, operator_id, city_id) VALUES ('$booking_id', '$booking_ref_no', '$driver_id', '$driver_name', '$driver_contact', '$taxi_id', '$taxi_reg_no', 1, 'Assigned', now(), '$operator_id', '$city_id')");

                mysqli_query($this->db, "INSERT INTO trip_details (booking_id, driver_id, taxi_id, trip_status) VALUES ('$booking_id','$driver_id','$taxi_id','Driver Assigned')");

                // Insert Assign Log

                mysqli_query($this->db, "INSERT INTO taxi_assign_log(booking_id,user_id,driver_id,taxi_id,driver_name, driver_contact, taxi_reg_no, operator_id, external_ref_no) VALUES ('$booking_id','$auth_id','$driver_id','$taxi_id','$driver_name','$driver_contact','$taxi_reg_no','$operator_id','$reference_no')");

                $result = array(

                    'booking_id' => $booking_id,

                    'message' => 'Booking Assigned Successfully'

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

                    'error' => 'Could not Assign!!'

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

    private function _addTaxi($operator_id, $taxi_reg_no, $taxi_model_id, $taxi_type_id)

    {

        $sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ON DUPLICATE KEY UPDATE taxi_model_id='$taxi_model_id',reg_no='$taxi_reg_no',taxi_type_id = '$taxi_type_id'");

        $taxi_id = mysqli_insert_id($this->db);

        if ($taxi_id == 0) {

            $taxi_id = mysqli_query($this->db, "SELECT id FROM operator_taxis WHERE reg_no = '$taxi_reg_no' AND taxi_type_id = '$taxi_type_id' AND taxi_model_id = '$taxi_model_id' LIMIT 1");

            $taxi_id = mysqli_fetch_assoc($taxi_id)['id'];

        }

        if (!$taxi_id){

            $sql = mysqli_query($this->db, "INSERT INTO operator_taxis (operator_id, reg_no, taxi_model_id, taxi_type_id) VALUES ('$operator_id','$taxi_reg_no','$taxi_model_id','$taxi_type_id') ");

            $taxi_id = mysqli_insert_id($this->db);

        }

        else

            return $taxi_id;

    }

    private function _addDriver($operator_id, $driver_name, $driver_contact)

    {

        $sql = mysqli_query($this->db, "INSERT INTO operator_drivers (operator_id, driver_name, driver_contact) VALUES ('$operator_id','$driver_name','$driver_contact') ON DUPLICATE KEY UPDATE driver_name='$driver_name'");

        $driver_id = mysqli_insert_id($this->db);

        if ($driver_id == 0) {

            $driver_id = mysqli_query($this->db, "SELECT id FROM operator_drivers WHERE driver_name = '$driver_name' AND driver_contact = '$driver_contact' LIMIT 1");

            $driver_id = mysqli_fetch_assoc($driver_id)['id'];

        }

        if (!$driver_id)

            return 0;

        else

            return $driver_id;

    }

    private function viewBookingTaxivaxi()

    {

        $token_id = $this->_request['access_token'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $user_type = $this->_request['user_type'];

        $authorize = $this->getauthorize($user_type,$token_id,$booking_id,'taxi');

        try {

        if($authorize){

            $sql = mysqli_query($this->db, "SELECT b.*, c.name `city`, ta.username `created_by`,r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,

                or.package_name `op_rate_name`,or.kms `op_kms`,or.hours `op_hours`,or.km_rate `op_km_rate`, or.hour_rate `op_hour_rate`,or.base_rate `op_base_rate`,or.night_rate `op_night_rate`,o.night_start_time `op_night_start_time`,o.night_end_time `op_night_end_time`,or.fuel_rate `op_fuel_rate`,o.tds_rate `op_tds_rate`,

				tm.name `taxi_model_name_o`, tt.name `taxi_type_name`,

				u.id `user_id`, u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time,i.base_rate `booking_base_rate`,i.kms_done,i.extra_hours_charge,i.extra_kms_charge,i.driver,i.extras,i.tax,i.total,i.sub_total,i.is_billed,i.bill_id,i.status `invoice_status`,i.created `invoice_created`,i.start_km,i.end_km,i.extra_kms,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.hours_done,i.extra_hours,

				bill.is_paid,bill.bill_reference_no,bill.created_at `bill_created`,a.corporate_name,a.taxi_mgmt_fee,a.radio_mgmt_fee,a.is_radio_service_tax_applicable,a.is_radio_mgmt_fee_fixed,i.comment_client,i.comment_taxivaxi,

				 i.status `invoice_status`,i.approval_comment, i.proof_of_approval,
                 i.is_created_by_vendor `invoice_is_created_by_vendor`,i.invoice_approved_by `invoice_approved_by_id`,taa.username `invoice_approved_by`,

                tac.username `accepted_by_username`, tas.username `assigned_by_username`,sga.contact_no `approver1_contact`,sga.name `approver1_name`, 

				sga.email `approver1_email`,ga.email `approver2_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,
				e.event_code,e.event_name,o.gst_id,be.billing_state_id,osi.pickup_date `operator_pickup_date`,osi.pickup_time `operator_pickup_time`,osi.drop_date `operator_drop_date`,
				osi.drop_time `operator_drop_time`,osi.start_km `operator_start_km`,osi.end_km `operator_end_km`,osi.bill_amount `operator_bill_amount`
				,osi.bill_number `operator_bill_number`,osi.igst `operator_igst`,osi.cgst `operator_cgst`,osi.sgst `operator_sgst`,osi.recorded_base_package `recorded_base_package`,osi.recorded_extra_kms_charge `recorded_extra_kms_charge`,
				osi.recorded_extra_hours_charge `recorded_extra_hours_charge`,osi.recorded_driver_allowance `recorded_driver_allowance`,osi.recorded_fuel_charge `recorded_fuel_charge`,osi.amount_payable_level_2,osi.operator_bill_date,
                oi.extras `operator_extras`,oi.is_cancelled `operator_invoice_is_cancelled`
				from bookings `b`

				INNER join admins `a` on b.admin_id = a.id

				left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				left join cities `c` on b.city_id = c.id

				left join rates `r` on b.rate_id = r.id

				left join taxi_models `tm` on b.taxi_model_id = tm.id

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join user_bookings `ub` on ub.booking_id = b.id

				INNER join users `u` on ub.user_id = u.id

				left join invoice `i` on b.invoice_id = i.id

				left join bills `bill` on i.bill_id = bill.id

				left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id

                left join taxivaxi_admins `taa` ON taa.id = i.invoice_approved_by

                left join taxivaxi_admins `tac` ON tac.id = b.last_accepted_by

                left join taxivaxi_admins `tas` ON tas.id = b.last_assigned_by

				INNER join `groups` `g` on b.group_id = g.id

    			INNER join group_authenticater `ga` on ga.id = g.authenticater_id

    			INNER join subgroups `sg` on b.subgroup_id = sg.id

    			INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

    			left join operator_rates `or` on b.operator_rate_id = or.id

                left join operators `o` on or.operator_id = o.id
                
                LEFT JOIN events `e` ON b.event_id = e.id
                
                LEFT JOIN operator_self_invoices `osi` ON b.id = osi.booking_id
                
                LEFT JOIN operator_invoices `oi` ON b.id = oi.booking_id
                 AND COALESCE(oi.is_cancelled, 0) <> 1
                
                left join billing_entities `be` on be.admin_id = ta.id

					where  b.is_deleted = 0 and b.id = '$booking_id'
					LIMIT 1");

            $result['invoice_status_str'] = '';

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $sms_sender_id = $result['sms_sender_id'];

                $is_whatsapp_sent = $result['is_whatsapp_sent'];

                $is_sms_sent = $result['is_sms_sent'];

                switch ($result['tour_type']) {

                    case '0':

                        {

                            $result['tour_type_name'] = 'Radio';

                            break;

                        }

                    case '1':

                        {

                            $result['tour_type_name'] = 'Local';

                            break;

                        }

                    case '2':

                        {

                            $result['tour_type_name'] = 'Outstation';

                            break;

                        }

                }

                $result2 = array();

                switch ($result['invoice_status']) {

                    case '1':

                        $result['invoice_status_str'] = 'Pending SPOC Approval';

                        break;

                    case '2':

                        $result['invoice_status_str'] = 'Pending Admin Approval';

                        break;

                    case '3':

                        $result['invoice_status_str'] = 'Comment By Client';

                        break;

                    case '4':

                        $result['invoice_status_str'] = 'Billed';

                        break;

                    case '5':

                        $result['invoice_status_str'] = 'Paid';

                        break;

                    case '6':

                        $result['invoice_status_str'] = 'Cleared for Billing';

                        break;

                    case '7':

                        $result['invoice_status_str'] = 'Invoice Rejected By Client';

                        $result['invoice_status'] = '3';

                        break;

                    case '8':

                        $result['invoice_status_str'] = 'Not to be Billed';

                        break;

                    case '9':

                        $result['invoice_status_str'] = 'Pending for Billing Approval';

                        break;

                    case '10':

                        $result['invoice_status_str'] = 'Proforma Invoice Generated';

                        break;

                }

                // $response = array('success' => "0", 'error' => $result['status_auth_taxivaxi'] == '2');

                // $this->response($this->json($response), 200);

                $result['booking_status'] = '';

                if ($result['status_user'] == '1' && $result['status_employee'] == '1'  ) {

                    if ($result['status_auth1'] == '1' || $result['status_auth2'] == '1') {

                        if ($result['status_auth_taxivaxi'] == '1') {

                            if ($sms_sender_id == 'TXIVXI') {

                                $result['booking_status'] = 'Accepted By TaxiVaxi';

                            } else if ($sms_sender_id == 'COTRAV') {

                                $result['booking_status'] = 'Accepted By Vendor';

                            }

                        } else if ($result['status_auth_taxivaxi'] == '2') {

                            if ($sms_sender_id == 'TXIVXI') {

                                $result['booking_status'] = 'Rejected By TaxiVaxi';

                            } else if ($sms_sender_id == 'COTRAV') {

                                $result['booking_status'] = 'Rejected By Vendor';

                            }

                        }

                        elseif ($result['status_auth_taxivaxi'] == '3')

                            $result['booking_status'] = 'Assigned';

                        else

                            $result['booking_status'] = 'Approved';

                    } elseif ($result['status_auth1'] == '2' || $result['status_auth2'] == '2')

                        $result['booking_status'] = 'Rejected By Approver';

                    else

                        $result['booking_status'] = 'Pending for Approval';

                } else {

                    if($result['status_user'] == '2'){

                        $result['booking_status'] = 'Cancelled By SPOC';

                    }elseif($result['status_employee'] == '2'){

                        $result['booking_status'] = 'Cancelled By Employee';

                    }

                }

                $sqlfeedback = mysqli_query($this->db, "SELECT *

					from feedback_types

					where service_id = 0 OR service_id = 16");

				$resultfeedback = array();

				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {

                    array_push($resultfeedback, $rltfeedabck);

                }

				$result['Feedback_type'] = $resultfeedback;

				$sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,

            		CASE

                        WHEN tsf.user_type = 'employee' THEN p.people_name

                            ELSE u.user_name

                        END AS user_name,

                        (SELECT AVG(rating) FROM taxi_services_feedback WHERE booking_id = '$booking_id') AS average_rating

                    from taxi_services_feedback `tsf`

					left join feedback_types `ft` on ft.id = tsf.issue_type

                    left join feedback_details `fd` on fd.id = tsf.issue_detail

                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'

                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'

                    where booking_id = '$booking_id'");

				$resultfeedbackd = array();

				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {

                    array_push($resultfeedbackd, $rltfeedabckd);

                }

				$result['Feedback_details'] = $resultfeedbackd;

                $sql2 = mysqli_query($this->db, "SELECT p.*,d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`

                    from people `p`

                    left join people_bookings `pb` on pb.people_id = p.id

					LEFT JOIN designations d ON d.id = p.designation

					LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id

					where pb.booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {

                        $quota = $rlt2['taxi_tour_type'];

                        $quota_values = explode(',', $quota);

                        $quota_names = array();

                        foreach ($quota_values as $quota_value) {

                            switch (trim($quota_value)) {

                                case '1':

                                    $quota_names[] = "Local";

                                    break;

                                case '2':

                                    $quota_names[] = "Outstation";

                                    break;

                                case '3':

                                    $quota_names[] = "Radio";

                                    break;

                                default:

                                    $quota_names[] = "No Limit"; 

                                    break;

                            }

                        }

                        $rlt2['quota_name'] = implode(', ', $quota_names);

                    array_push($result2, $rlt2);

                }

                $result['People'] = $result2;

                $taxivaxi_comment = '';

                $sql2 = mysqli_query($this->db, "SELECT tc.comment, tc.comment_date, ta.username `comment_by` from

					taxivaxi_taxi_booking_comments `tc`

					left join taxivaxi_admins `ta` on tc.taxivaxi_user_id = ta.id

					where tc.booking_id = '$booking_id' and tc.comment != ''");

                while ($rlt2 = mysqli_fetch_array($sql2)) 

                {

                    $taxivaxi_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";

                }

                $result['taxivaxi_user_comments'] = $taxivaxi_comment;

                $invoice_comments = '';

                $sql2 = mysqli_query($this->db, "SELECT * from taxi_invoice_comment_log where booking_id = '$booking_id'");

                while ($rlt2 = mysqli_fetch_array($sql2)) 

                {

                    $invoice_comments .= "<strong>" . $rlt2['user_name'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";

                }

                $result['invoice_comments'] = $invoice_comments;

                $result = array(

                    'access_token' => $token_id,

                    'BookingDetail' => $result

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

        }else{

            $response = array('success' => "0", 'error' => 'You are not authorized to view or manage this booking.', 'id' => $booking_id);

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

    private function addTaxiFeedbackBooking()

    {

        $booking_id = $this->_request['booking_id'];

        $rating = $this->_request['rating'];

        $issue_type = $this->_request['issue_type'];

        $issue_detail = $this->_request['issue_detail'];

        $comment = $this->_request['comment'];

        $user_id = $this->_request['user_id'];

        $user_type = $this->_request['user_type'];

        try{

            mysqli_query($this->db, "INSERT INTO taxi_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");

            if (!mysqli_error($this->db)) {

                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");

                $this->response($this->json($success), 200);

            }else{

                $response = array('success' => "0", 'error' => mysqli_error($this->db));

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function reportOperatorIssue()

    {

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

    private function addInvoiceRadio()

    {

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

        $tour_type = $this->_request['tour_type'];

		$kms_done = floatval($this->_request['kms_done']);

        $total_ex_tax = floatval($this->_request['total']);

        $tax_rate = floatval($this->_request['tax_rate']);

        $tax = floatval($this->_request['tax']);

        $total = $total_ex_tax + $tax;

        $service_tax_rate = 0;

        $sbc_rate = 0;

        $kkc_rate = 0;

        $service_tax = 0;

        $sbc = 0;

        $kkc = 0;

        if ($tax_rate == 15) {

            $service_tax_rate = 14;

            $sbc_rate = 0.5;

            $kkc_rate = 0.5;

            $service_tax = ($total_ex_tax * $service_tax_rate) / 100;

            $sbc = ($total_ex_tax * $sbc_rate) / 100;

            $kkc = ($total_ex_tax * $kkc_rate) / 100;

        }

        $taxivaxi_rate = floatval($this->_request['taxivaxi_rate']);

        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);

        $taxivaxi_tax_rate = 14;

        $taxivaxi_sbc_rate = 0.5;

        $taxivaxi_kkc_rate = 0.5;

        $taxivaxi_service_tax = ($taxivaxi_tax_rate * $taxivaxi_charge) / 100;

        $taxivaxi_sbc = ($taxivaxi_sbc_rate * $taxivaxi_charge) / 100;

        $taxivaxi_kkc = ($taxivaxi_kkc_rate * $taxivaxi_charge) / 100;

        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);

        $sub_total = floatval($this->_request['sub_total']);

        try {

            $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.is_radio_service_tax_applicable from  bookings `b`  left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");

            $has_billing_spoc_auth_level;

            $has_billing_admin_auth_level;

            $is_radio_service_tax_applicable = 0;

            if (mysqli_num_rows($sql) > 0) {

                $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];

                $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];

                $is_radio_service_tax_applicable = $result_a['is_radio_service_tax_applicable'];

            }

            if ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '0') {

                $status = 6;

                $prev_status = 2;

            } elseif ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '1') {

                $status = 2;

                $prev_status = 1;

            } else {

                $status = 1;

                $prev_status = 0;

            }

            $sql = mysqli_query($this->db, "SELECT id from invoice where booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $invoice_id = $rlt['id'];

                mysqli_query($this->db, "UPDATE invoice set kms_done = '$kms_done', total_ex_tax = '$total_ex_tax', tax_rate = '$service_tax_rate', tax = '$tax', total = '$total', taxivaxi_rate = '$taxivaxi_rate', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge', sub_total = '$sub_total',sbc_rate = '$sbc_rate', kkc_rate = '$kkc_rate', sbc = '$sbc', kkc = '$kkc', taxivaxi_sbc_rate = '$taxivaxi_sbc_rate', taxivaxi_kkc_rate = '$taxivaxi_kkc_rate', taxivaxi_sbc = '$taxivaxi_sbc', taxivaxi_kkc = '$taxivaxi_kkc', service_tax = '$service_tax', taxivaxi_service_tax = '$taxivaxi_service_tax' where id = '$invoice_id'");

            } else {

                mysqli_query($this->db, "INSERT into invoice (booking_id, kms_done, tour_type,total_ex_tax,tax_rate,sbc_rate,kkc_rate,service_tax,sbc,kkc,tax,total,taxivaxi_rate,taxivaxi_charge, taxivaxi_tax_rate,taxivaxi_sbc_rate,taxivaxi_kkc_rate,taxivaxi_service_tax,taxivaxi_sbc,taxivaxi_kkc,taxivaxi_tax_charge, sub_total,

					status, previous_status)

					VALUES ('$booking_id', '$kms_done', '$tour_type','$total_ex_tax','$service_tax_rate','$sbc_rate','$kkc_rate','$service_tax','$sbc','$kkc','$tax','$total',

					'$taxivaxi_rate', '$taxivaxi_charge', '$taxivaxi_tax_rate','$taxivaxi_sbc_rate','$taxivaxi_kkc_rate','$taxivaxi_service_tax','$taxivaxi_sbc','$taxivaxi_kkc', '$taxivaxi_tax_charge', '$sub_total',

					'$status', '$prev_status')");

                $invoice_id = mysqli_insert_id($this->db);

                if ($invoice_id)

                    mysqli_query($this->db, "UPDATE bookings SET is_invoice=1, invoice_id='$invoice_id' WHERE id = '$booking_id'");

            }

            if ($invoice_id) {

                // Insert Invoice Update Log

                mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id) VALUES ('$invoice_id','$admin_id')");

                $result = array(

                    'rate_id' => $invoice_id,

                    'message' => 'Invoice Generated Successfully'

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

    private function addInvoiceLocal()

    {

        if ($this->get_request_method() != "POST") {

            $response = array(

                'success' => "0",

                'error' => "Method Not Acceptable"

            );

            $this->response($this->json($response), 406);

        }

        $bookingData = $this->_request['bookingData'];

        $token_id = $bookingData['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $bookingData['booking_id'];

        $tour_type = $bookingData['tour_type'];

        $rate_id = $bookingData['rate_id'];

        $rate_name = $bookingData['rate_name'];

        $taxi_model_id = $bookingData['taxi_model_id'];

        $taxi_model_name = $bookingData['taxi_model_name'];

        $pickup_date = $bookingData['pickup_date'];

        $pickup_time = $bookingData['pickup_time'];

        $drop_date = $bookingData['drop_date'];

        $drop_time = $bookingData['drop_time'];

        $hours_done = floatval($bookingData['hours_done']);

        $allowed_hrs = floatval($bookingData['allowed_hrs']);

        $extra_hours = floatval($bookingData['extra_hours']);

        $hour_rate = floatval($bookingData['hour_rate']);

        $extra_hours_charge = floatval($bookingData['extra_hours_charge']);

        $start_km = floatval($bookingData['start_km']);

        $end_km = floatval($bookingData['end_km']);

        $kms_done = floatval($bookingData['kms_done']);

        $allowed_kms = floatval($bookingData['allowed_kms']);

        $extra_kms = floatval($bookingData['extra_kms']);

        $km_rate = floatval($bookingData['km_rate']);

        $extra_kms_charge = floatval($bookingData['extra_kms_charge']);

        $parking = floatval($bookingData['parking']);

        $driver = floatval($bookingData['driver']);

        $base_rate = floatval($bookingData['base_rate']);

        $total_ex_tax = floatval($bookingData['total_ex_tax']);

        $tax_rate = floatval($bookingData['tax_rate']);

        $tax = floatval($bookingData['tax']);

        $total = floatval($bookingData['total']);

        $taxivaxi_rate = floatval($bookingData['taxivaxi_rate']);

        $taxivaxi_charge = floatval($bookingData['taxivaxi_charge']);

        $taxivaxi_tax_rate = floatval($bookingData['taxivaxi_tax_rate']);

        $taxivaxi_tax_charge = floatval($bookingData['taxivaxi_tax_charge']);

        $sub_total = floatval($bookingData['sub_total']);

        $client_info = $bookingData['client_info'];

        $ip = $client_info['REMOTE_ADDR'];

        $op_pickup_date = $bookingData['op_pickup_date'];

        $op_pickup_time = $bookingData['op_pickup_time'];

        $op_drop_time = $bookingData['op_drop_time'];

        $op_drop_date = $bookingData['op_drop_date'];

        $op_hours_done = $bookingData['op_hours_done'];

        $op_allowed_hrs = $bookingData['op_allowed_hrs'];

        $op_extra_hours = $bookingData['op_extra_hours'];

        $op_hour_rate = $bookingData['op_hour_rate'];

        $op_start_km = $bookingData['op_start_km'];

        $op_end_km = $bookingData['op_end_km'];

        $op_kms_done = $bookingData['op_kms_done'];

        $op_allowed_kms = $bookingData['op_allowed_kms'];

        $op_extra_kms = $bookingData['op_extra_kms'];

        $op_km_rate = $bookingData['op_km_rate'];

        $op_base_rate = $bookingData['op_base_rate'];

        $op_extra_hours_charge = $bookingData['op_extra_hours_charge'];

        $op_extra_kms_charge = $bookingData['op_extra_kms_charge'];

        $op_driver = $bookingData['op_driver'];

        $op_extra_fuel_charge = $bookingData['op_fuel_rate'];

        $op_total_ex_tax = $bookingData['op_total_ex_tax'];

        $op_tax_rate = $bookingData['op_tax_rate'];

        $op_tax = $bookingData['op_tax'];

        $op_extras = $bookingData['op_parking'];

        $op_total = $bookingData['op_total'];

        $op_tds_rate = $bookingData['op_tds_rate'];

        $op_tds = $bookingData['op_tds'];

        $op_net_payable = $bookingData['op_net_payable'];

        $bill_number='';

        $op_package_name = $bookingData['op_package_name'];

        $op_rate_id = $bookingData['op_rate_id'];

        $op_bill_id = $bookingData['bill_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from  bookings `b`  left join admins `a` on b.admin_id = a.id where b.id = '$booking_id'");

            $has_billing_spoc_auth_level;

            $has_billing_admin_auth_level;

            if (mysqli_num_rows($sql) > 0) {

                $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];

                $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];

            }

            if ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '0') {

                mysqli_query($this->db, "INSERT into invoice (booking_id,tour_type,rate_id,taxi_model_id,pickup_date,pickup_time,

					drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,

					start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,

					extras,driver,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,

					rate_name,taxi_model_name,

					sub_total,

					status, previous_status)

					VALUES ('$booking_id','$tour_type','$rate_id','$taxi_model_id','$pickup_date','$pickup_time',

					'$drop_date','$drop_time','$hours_done','$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',

					'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',

					'$parking','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge',

					'$rate_name', '$taxi_model_name',

					'$sub_total',

					6, 2)");

            } elseif ($has_billing_spoc_auth_level == '0' && $has_billing_admin_auth_level == '1') {

                mysqli_query($this->db, "INSERT into invoice (booking_id,tour_type,rate_id,taxi_model_id,pickup_date,pickup_time,

					drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,

					start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,

					extras,driver,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,

					rate_name,taxi_model_name,

					sub_total,

					status, previous_status)

					VALUES ('$booking_id','$tour_type','$rate_id','$taxi_model_id','$pickup_date','$pickup_time',

					'$drop_date','$drop_time','$hours_done','$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',

					'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',

					'$parking','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge',

					'$rate_name', '$taxi_model_name',

					'$sub_total',

					2, 1)");

            } else {

                mysqli_query($this->db, "INSERT into invoice (booking_id,tour_type,rate_id,taxi_model_id,pickup_date,pickup_time,

					drop_date,drop_time,hours_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,

					start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,

					extras,driver,base_rate,total_ex_tax,tax_rate,tax,total,taxivaxi_rate,taxivaxi_charge,taxivaxi_tax_rate,taxivaxi_tax_charge,

					rate_name,taxi_model_name,

					sub_total)

					VALUES ('$booking_id','$tour_type','$rate_id','$taxi_model_id','$pickup_date','$pickup_time',

					'$drop_date','$drop_time','$hours_done','$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',

					'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',

					'$parking','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$total','$taxivaxi_rate','$taxivaxi_charge','$taxivaxi_tax_rate','$taxivaxi_tax_charge',

					'$rate_name', '$taxi_model_name',

					'$sub_total')");

            }

            $invoice_id = mysqli_insert_id($this->db);

            if ($invoice_id) {

                $query = mysqli_query($this->db, "UPDATE bookings SET is_invoice=true, invoice_id='$invoice_id' WHERE id = '$booking_id'");

                // Insert Invoice Update Log

                mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id) VALUES ('$invoice_id','$admin_id')");

                mysqli_query($this->db,"INSERT INTO operator_invoices(booking_id, tour_type, rate_id, package_name, pickup_date, pickup_time, drop_date, drop_time, days_or_hours_done, days_done, hours_done, allowed_hrs, extra_hours, hour_rate, extra_hours_charge, start_km, end_km, kms_done, allowed_kms, extra_kms, km_rate, extra_kms_charge, parking, driver, extras, base_rate, total_ex_tax, tax_rate, tax, fuel_allowance, tds, payable_amount, sub_total,

                status, previous_status, comment_operator, comment_taxivaxi, approved_by, rejected_by, taxivaxi_approved_time, taxivaxi_reject_time, is_billed, bill_id, is_paid, created, modified) 

                VALUES ('$booking_id',1,'$op_rate_id','$op_package_name','$op_pickup_date','$op_pickup_time','$op_drop_date','$op_drop_time','$op_hours_done',0,'$op_hours_done','$op_allowed_hrs',

                '$op_extra_hours','$op_hour_rate','$op_extra_hours_charge','$op_start_km','$op_end_km','$op_kms_done','$op_allowed_kms','$op_extra_kms','$op_km_rate','$op_extra_kms_charge',0,'$op_driver','$op_extras','$op_base_rate',

                '$op_total_ex_tax','$op_tax_rate','$op_tax','$op_extra_fuel_charge','$op_tds', '$op_net_payable','$op_total',1,1,'','','','',NULL,NULL,1,'$op_bill_id',0,NOW(),NOW())");                

                $result = array(

                    'rate_id' => $invoice_id,

                    'message' => 'Invoice Generated Successfully'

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

    private function addOperatorInvoice()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $tour_type = $this->_request['tour_type'];

        $rate_id = $this->_request['rate_id'];

        $package_name = $this->_request['package_name'];

        $taxi_type = $this->_request['taxi_type'];

        $pickup_date = $this->_request['pickup_date'];

        $pickup_time = $this->_request['pickup_time'];

        $drop_date = $this->_request['drop_date'];

        $drop_time = $this->_request['drop_time'];

        $hours_done = floatval($this->_request['hours_done']);

        $days_done = floatval($this->_request['days_done']);

        $allowed_hrs = floatval($this->_request['allowed_hrs']);

        $extra_hours = floatval($this->_request['extra_hours']);

        $hour_rate = floatval($this->_request['hour_rate']);

        $extra_hours_charge = floatval($this->_request['extra_hours_charge']);

        $start_km = floatval($this->_request['start_km']);

        $end_km = floatval($this->_request['end_km']);

        $kms_done = floatval($this->_request['kms_done']);

        $allowed_kms = floatval($this->_request['allowed_kms']);

        $extra_kms = floatval($this->_request['extra_kms']);

        $km_rate = floatval($this->_request['km_rate']);

        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

        $extras = $this->_request['extras'];

        $driver = floatval($this->_request['driver']);

        $base_rate = floatval($this->_request['base_rate']);

        $total_ex_tax = floatval($this->_request['total_ex_tax']);

        $tax_rate = floatval($this->_request['tax_rate']);

        $tax = floatval($this->_request['tax']);

        $sub_total = floatval($this->_request['sub_total']);

        try {

            $sql = mysqli_query($this->db, "SELECT id from operator_invoices where booking_id = '$booking_id' and is_corporate = 1");

            if (mysqli_num_rows($sql) > 0) {

                $this->sendErrorResponse('Operator Invoice already exist for this booking');

            }

            mysqli_query($this->db, "INSERT into operator_invoices (booking_id,tour_type,rate_id,pickup_date,

				pickup_time,drop_date,drop_time,hours_done,days_done,allowed_hrs,extra_hours,hour_rate,extra_hours_charge,

				start_km,end_km,kms_done,allowed_kms,extra_kms,km_rate,extra_kms_charge,

				extras,driver,base_rate,total_ex_tax,tax_rate,tax,sub_total,

				package_name,status, previous_status)

				VALUES ('$booking_id','$tour_type','$rate_id','$pickup_date','$pickup_time',

				'$drop_date','$drop_time','$hours_done','$days_done', '$allowed_hrs','$extra_hours','$hour_rate','$extra_hours_charge',

				'$start_km','$end_km','$kms_done','$allowed_kms','$extra_kms','$km_rate','$extra_kms_charge',

				'$extras','$driver','$base_rate','$total_ex_tax','$tax_rate','$tax','$sub_total',

				'$package_name',1, 0)");

            $invoice_id = mysqli_insert_id($this->db);

            if ($invoice_id) {

                $query = mysqli_query($this->db, "UPDATE bookings SET is_op_invoice=1, op_invoice_id='$invoice_id', op_invoice_amount = '$sub_total' WHERE id = '$booking_id'");

                $success_msg = "Invoice Generated Successfully for Booking ID #$booking_id";

                $this->sendSuccessResponse('', '', $success_msg, $token_id);

            } else {

                $this->sendErrorResponse(mysqli_error($this->db));

            }

        } catch (Exception $e) {

            $this->sendErrorResponse($e->getMessage());

        }

    }

    private function viewInvoice()

    {

        $token_id = $this->_request['access_token'];

        // $admin_id = $this->checkAdmin($token_id);

        $invoice_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT

				i.*,

				b.reference_no, b.duty_slip , b.booking_date

				from invoice `i`

				left join bookings `b` on i.booking_id=b.id

				where i.id = '$invoice_id'");

            $sql2 = mysqli_query($this->db, "SELECT b.*,

				r.package_name `rate_name`, r.kms, r.hours, r.km_rate, r.hour_rate, r.base_rate, r.night_rate,

				tm.name `taxi_model_name`,

				u.user_name, u.email `user_email`, u.user_contact, u.user_cid,

				i.total

				from bookings `b`

				left join rates `r` on b.rate_id = r.id

				left join taxi_models `tm` on b.taxi_model_id = tm.id

				left join user_bookings `ub` on ub.booking_id = b.id

				left join users `u` on ub.user_id = u.id

				left join invoice `i` on b.invoice_id = i.id

				where   b.is_deleted = 0 and i.id = '$invoice_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

                $result = array(

                    'access_token' => $token_id,

                    'Invoice' => $result,

                    'BookingDetails' => $result2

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

                    'error' => $booking_id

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

    // For further uses

    private function getAllTaxiTypes()

    {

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

    private function getRateByCityAndTaxi()

    {

        $token_id = $this->_request['access_token'];

        $user_type = $this->_request['user'];

        if ($user_type != 'Taxivaxi' && $user_type != 'Admin' && $user_type != 'Admin (online)')

            $employee_id = $this->checkEmployee($token_id);

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $admin_id = $this->_request['admin_id'];

        $tour_type = $this->_request['tour_type'];

        try {

            $sql = mysqli_query($this->db, "select * from rates  where city_id='$city_id' and taxi_type_id='$taxi_type_id' and admin_id='$admin_id' and tour_type = '$tour_type' and is_active = 1 AND NOW() between active_from and active_till");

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


    public function assignOperator()
    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $operator_id = $this->_request['operator_id'];

        $package_name = $this->_request['package_name'];

        $instruction_to_operator = $this->_request['instruction_to_operator'];

        $sms_nodes = array();

        $sqlo = mysqli_query($this->db, "SELECT * from operators where id = '$operator_id'");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $name = mysqli_escape_string($this->db, $resulto['operator_name']);

        $email = $resulto['operator_email'];

        $contact_no = $resulto['operator_contact'];

        $sqlt = mysqli_query($this->db, "SELECT city_id ,taxi_type_id,tour_type,pickup_datetime from bookings where  is_deleted = 0 and id = '$booking_id'");

        $resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

        $city_id = mysqli_escape_string($this->db, $resultt['city_id']);

        $taxi_type_id = mysqli_escape_string($this->db, $resultt['taxi_type_id']);

        $tour_type = mysqli_escape_string($this->db, $resultt['tour_type']);
        $pickup_datetime = $resultt['pickup_datetime'];

        $pickup_ts = strtotime($pickup_datetime);
         $limit_ts  = strtotime('+2 days', $pickup_ts);
 
       if (time() > $limit_ts && $auth_id != '8' && $auth_id != '103') {
        
            $success = array(
                'success' => "0",
                'error' => "Journey date has already passed. You cannot assign or reassign."
            );
        
            $this->response($this->json($success), 200);
        }

        $sql = mysqli_query($this->db, "select id from operator_rates where city_id='$city_id' and taxi_type_id='$taxi_type_id' and operator_id='$operator_id' and tour_type = '$tour_type' and package_name='$package_name'");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $operator_rate_id = mysqli_escape_string($this->db, $rlt['id']);
        
        if($operator_rate_id == 0){
            $success = array( 'success' => "0", "error" => "Operator package not selected.Please try again.");
            $this->response($this->json($success), 200);
        }

        $sqlo = mysqli_query($this->db, "SELECT * from operator_contacts where operator_id = '$operator_id'");

        if (mysqli_num_rows($sqlo) > 0) {

            $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

            if ($resulto['email'])

                $email .= "," . $resulto['email'];

        }

        // Delete from Operator portal if assigned previously

        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

        mysqli_query($this->db, "UPDATE bookings SET operator_id='$operator_id', operator_name = '$name',operator_email = '$email',operator_contact = '$contact_no', operator_package = '$package_name', instruction_to_operator = '$instruction_to_operator',operator_rate_id='$operator_rate_id',operator_assign_by='$auth_id',operator_assign_date=now() where id = '$booking_id'");

        $sqll = mysqli_query($this->db, "SELECT

			b.*,

			r.package_name,c.name `city`,

			tt.name `taxi_type_namee`,

			g.group_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

			from bookings `b`

			left join `groups` `g` on b.group_id = g.id

			left join rates `r` on b.rate_id = r.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

			left join cities `c` on b.city_id = c.id

            left join admins `a` on b.admin_id = a.id

			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

			where  b.is_deleted = 0 and b.id = '$booking_id'");

        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

        $r_no = $resultl['reference_no'];

        // Generete common varialble for email

        // $pickup_datetime = date();

        $city_id = $resultl['city_id'];

        $taxi_type_name = $resultl['taxi_type_name'];

        $booking_ref_no = $resultl['reference_no'];

        $sms_sender_id = $resultl['sms_sender_id'];

        $is_whatsapp_sent = $resultl['is_whatsapp_sent'];

        $is_sms_sent = $resultl['is_sms_sent'];

        $booking_details['booking_id'] = $resultl['reference_no'];

        $booking_details['city'] = $resultl['city'];

        $booking_details['pickup_datetime'] = date("d M Y - h:i a", strtotime($resultl['pickup_datetime']));

        $booking_details['pickup_location'] = $resultl['pickup_location'];

        $booking_details['drop_location'] = $resultl['drop_location'];

        $booking_details['instruction_to_operator'] = $resultl['instruction_to_operator'];

        $tour_type = $resultl['tour_type'];

        $booking_details['route'] = $resultl['route'];

        // Assign Booking to reflect on Operator Portal (Will be replaced with external API)

        if ($tour_type == '1' || $tour_type == '2') {

            $sql = mysqli_query($this->db, "SELECT id from operator_bookings where booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0)

                mysqli_query($this->db, "UPDATE operator_bookings set operator_id = '$operator_id', taxi_id = NULL, taxi_reg_no = '', driver_id = NULL, driver_name = '', driver_contact = '', package_name = '$package_name', is_accepted = 0, accept_time = '0000-00-00', is_rejected = 0, reject_time = '0000-00-00', is_assigned = 0, assign_time = '0000-00-00', status = 'Pending' WHERE booking_id = '$booking_id'");

            else

                mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id,booking_ref_no, operator_id, city_id, taxi_type,package_name) VALUES ('$booking_id','$booking_ref_no', '$operator_id', '$city_id', '$taxi_type_name','$package_name')");

        }

        if ($tour_type == '0') {

            $booking_details['tour_type'] = 'Radio Taxi';

        } elseif ($tour_type == '1') {

            $booking_details['tour_type'] = 'Local Package';

        } else {

            $booking_details['tour_type'] = 'Outstation';

        }

        /*

         * if($tour_type == '0')

         * {

         * $booking_details['package'] = 'Radio';

         * }

         */

        if ($tour_type == '1') {

            $booking_details['package'] = $package_name;

        } else {

            $booking_details['package'] = $resultl['days'] . " Days";

        }

        // $booking_details['package'] = $package_name;

        if ($tour_type == '0') {

            $booking_details['taxi_type_name'] = 'Sedan';

        } else {

            $booking_details['taxi_type_name'] = $resultl['taxi_type_namee'];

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

        // Communication to Operator

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = bookingDetailsToOperator($booking_details, $employee_details);

            $this->sendAsyncEmail("sendEmail",$email, "TaxiVaxi Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]",$mail_body,"",'cab@cotrav.co',"","","");

        }else if ($sms_sender_id == 'COTRAV'){

            $mail_body = ctbookingDetailsToOperator($booking_details, $employee_details,$name);

            $this->sendAsyncEmail("sendCotravEmail",$email, "Cotrav Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]",$mail_body,"",'cab@cotrav.co',"","","");
        }

        // sms to operator

        $sqlt = mysqli_query($this->db, "SELECT

			p.people_cid, p.people_name, p.people_email, p.people_contact

			from people_bookings `pb`

			left join people `p` on pb.people_id = p.id

			where pb.booking_id = '$booking_id' LIMIT 1");

        $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

        if ($tour_type == '2') 

        {

            $to_location = $booking_details['drop_location'];

        }

        else

        {

			$to_location = "NA";

		}

		$package = '';

		if($booking_details['package']){

		    $package = $booking_details['package'];

		}else{

		    $package = 'NA';

		}

        if ($sms_sender_id == 'TXIVXI'){

            $template_name = "Taxi Details| Vendor Full Loc"; 

            $placeholders = [

                'name' => $name,

                'reference_no' => $booking_details['booking_id'],

                'car_type' => $booking_details['taxi_type_name'],

                'package' => $booking_details['tour_type'],

                'use' => $package,

                'from_location' => $booking_details['pickup_location'],

                'from_date' => '',

                'from_time' => '',

                'to_location' => $to_location,

                'to_date' => '',

                'to_time' => '',

                'time' => date('d M Y - H:i', strtotime($resultl['pickup_datetime'])),

                'guest_type' => $resulttmp['people_name'],

                'guest_no' => $resulttmp['people_contact']

            ];

            $sms_nodes[] = [

                'template_name' => $template_name,

                'contact_no' => $contact_no,

                'placeholders' => $placeholders

            ];

        }else if ($sms_sender_id == 'COTRAV'){

            $name = $name;

            $booking_id =  $booking_details['booking_id'];

            $car_type = $booking_details['taxi_type_name'] ;

            $packagedetails = $package;

            $trip_type =$booking_details['tour_type'];

            $from = $booking_details['pickup_location'];

            $to =$to_location ;

            $time = date('d M Y - H:i', strtotime($resultl['pickup_datetime']));

            $guest = $resulttmp['people_name'] . "(" . $resulttmp['people_contact'] . ")";

            $dynamicData = [$name,$booking_id,$car_type,$packagedetails,$trip_type,$from,$to,$time,$guest];

            sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact_no,'taxi_booking_assigned_to_operator', $dynamicData);

        }

        // $m = "Dear " . $name . ",\n\nBooking from TaxiVaxi.\nBooking Id: " . $booking_details['booking_id'] . "\nCar Type: " . $booking_details['taxi_type_name'] . "\nPackage: " . $booking_details['tour_type'] . "\nUse: " . $booking_details['package'] . "\nFrom: " . $booking_details['pickup_location'];

        // if ($tour_type == '2') 

        // {

        //     $m .= "\nTo: " . $booking_details['drop_location'];

        // }

        // else

        // {

		// 	$m .= "\nTo: NA";

		// }

        // $m .= "\nTime: " . date('d M Y - H:i', strtotime($resultl['pickup_datetime'])) . "\nGuest: " . $resulttmp['people_name'] . " - " . $resulttmp['people_contact'] . "\n\nEmail also Sent. Please allocate Car and Driver to this booking at the earliest.\n\nRgrds\nTaxiVaxi";

        // sendSMS($contact_no, $m);

        // Send Response

        if($is_sms_sent){

            newsmstemplatefunction($sms_nodes,$sms_sender_id);

        }

        $result = array(

            'access_token' => $token_id,

            'Message' => 'Details Sent Successfully',

            "sms" => $m,

            "sql_result" => $resulttmp

        );

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => $result

        );

        $this->response($this->json($success), 200);

    }

    public function addAndAssignOperator()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $sms_nodes =array();

        $booking_id = $this->_request['booking_id'];

        $operator_name = mysqli_escape_string($this->db, $this->_request['operator_name']);

        $operator_contact = $this->_request['operator_contact'];

        $operator_email = $this->_request['operator_email'];

        $website = $this->_request['website'];

        $contact_name = $this->_request['contact_name'];

        $contact_no = $this->_request['contact_no'];

        $contact_email = $this->_request['contact_email'];

        $instruction_to_operator = $this->_request['instruction_to_operator'];

        $query = "INSERT into operators (operator_name, operator_contact, operator_email, website, contact_name, contact_no, contact_email)

		values

		('$operator_name','$operator_contact','$operator_email',

		'$website',

		'$contact_name','$contact_no','$contact_email')";

        if (! mysqli_query($this->db, $query)) {

            // echo("Error description: " . mysqli_error($con));

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db)

            );

            $this->response($this->json($response), 200);

        }

        $operator_id = mysqli_insert_id($this->db);

        $sqlo = mysqli_query($this->db, "SELECT *

			from operators

			where id = '$operator_id'");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $name = $resulto['operator_name'];

        $email = $resulto['operator_email'];

        $contact_no = $resulto['operator_contact'];

        mysqli_query($this->db, "UPDATE bookings SET instruction_to_operator = '$instruction_to_operator', operator_id='$operator_id', operator_name = '$name',operator_email = '$email',operator_contact = '$contact_no' where id = '$booking_id'");

        $sqll = mysqli_query($this->db, "SELECT

			b.*,

			r.package_name,

			tt.name `taxi_type_namee`,

			g.group_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

			from bookings `b`

			left join `groups` `g` on b.group_id = g.id

			left join rates `r` on b.rate_id = r.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

            left join admins `a` on b.admin_id = a.id

			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

			where  b.is_deleted = 0 and b.id = '$booking_id'");

        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

        $r_no = $resultl['reference_no'];

        // Generete common varialble for email

        // $pickup_datetime = date();

        $booking_details['booking_id'] = $resultl['reference_no'];

        $sms_sender_id = $resultl['sms_sender_id'];

        $is_whatsapp_sent = $resultl['is_whatsapp_sent'];

        $is_sms_sent = $resultl['is_sms_sent'];

        $admin_id = $resultl['admin_id'];

        $booking_details['city'] = $resultl['group_name'];

        $booking_details['pickup_datetime'] = date("d M Y - h:i a", strtotime($resultl['pickup_datetime']));

        $booking_details['pickup_location'] = $resultl['pickup_location'];

        $booking_details['drop_location'] = $resultl['drop_location'];

        $booking_details['instruction_to_operator'] = $resultl['instruction_to_operator'];

        $tour_type = $resultl['tour_type'];

        if ($tour_type == '0') {

            $booking_details['tour_type'] = 'Radio Taxi';

        } elseif ($tour_type == '1') {

            $booking_details['tour_type'] = 'Local Package';

        } else {

            $booking_details['tour_type'] = 'Outstation';

        }

        if ($tour_type == '0') {

            $booking_details['package'] = 'Radio';

        } elseif ($tour_type == '1') {

            $booking_details['package'] = $resultl['package_name'];

        } else {

            $booking_details['package'] = $resultl['days'] . " Days";

        }

        if ($tour_type == '0') {

            $booking_details['taxi_type_name'] = 'Sedan';

        } else {

            $booking_details['taxi_type_name'] = $resultl['taxi_type_namee'];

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

        // Communication to Operator

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = bookingDetailsToOperator($booking_details, $employee_details);

            $this->sendAsyncEmail("sendEmail",$email, "TaxiVaxi Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "] | [" . $booking_details['city'] . "]",$mail_body,"",'cab@cotrav.co',"","","");
        }

        else if ($sms_sender_id == 'COTRAV'){

            $mail_body = ctbookingDetailsToOperator($booking_details, $employee_details);

            $this->sendAsyncEmail("sendCotravEmail",$email, "Cotrav Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "] | [" . $booking_details['city'] . "]", $mail_body,"",'cab@cotrav.co',"","","");
        }

        // sms to operator

        $sqlt = mysqli_query($this->db, "SELECT

			p.people_cid, p.people_name, p.people_email, p.people_contact

			from people_bookings `pb`

			left join people `p` on pb.people_id = p.id

			where pb.booking_id = '$booking_id' LIMIT 1");

        $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

        if ($sms_sender_id == 'TXIVXI'){

            $template_name = "Taxi Booking to Operator"; 

            $placeholders = [

                'name' => $name,

                'reference_no' => $booking_details['booking_id'],

                'car_type' => $booking_details['taxi_type_name'],

                'package' => $booking_details['tour_type'],

                'use' => $booking_details['package'],

                'from_city' => $booking_details['pickup_location'],

                'to_city' => $trip_type,

                'time' => date('d M Y - h:i a', strtotime($resultl['pickup_datetime'])),

                'guest' => $resulttmp['people_name'],

                'guest_no' => $resulttmp['people_contact']

            ];

            $sms_nodes[] = [

                'template_name' => $template_name,

                'contact_no' => $contact_no,

                'placeholders' => $placeholders

            ];

        }

        // $m = "Dear " . $name . ",\nBooking from TaxiVaxi.\nBooking Id: " . $booking_details['booking_id'] . "\nCar Type: " . $booking_details['taxi_type_name'] . "\nPackage: " . $booking_details['tour_type'] . "\nUse: " . $booking_details['package'] . "\nFrom: " . $booking_details['pickup_location'] . "\nTime: " . date('d M Y - h:i a', strtotime($resultl['pickup_datetime'])) . "\nGuest: " . $resulttmp['people_name'] . "-" . $resulttmp['people_contact'] . "\n\nEmail also Sent. Please allocate Car and Driver to this booking at the earliest.\nRegards\nTaxiVaxi";

        // sendESMS($contact_no, $m);

        if($is_sms_sent){

            newsmstemplatefunction($sms_nodes,$sms_sender_id);

        }

        // Send Response

        $result = array(

            'access_token' => $token_id,

            'Message' => 'Sent Successfully',

            "sms" => $m,

            "sql_result" => $resulttmp

        );

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => $result

        );

        $this->response($this->json($success), 200);

    }

    public function resetBooking()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            mysqli_query($this->db, "UPDATE bookings SET

				operator_name = '', driver_name='', driver_contact='', taxi_type_name='',

				taxi_model_name='', taxi_reg_no='', status='', is_assign=0, status_auth_taxivaxi=1

				where id = '$booking_id'");

            mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 406);

        }

        // Send Response

        $result = array(

            'access_token' => $token_id,

            'Message' => 'Send Successfully'

        );

        $success = array(

            'success' => "1-" . $booking_id,

            "error" => "",

            "response" => $result

        );

        $this->response($this->json($success), 200);

    }

    private function getTaxiVaxiBookingReport()
    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_type = $this->_request['booking_type'];

        $filter_by = $this->_request['filter_by'];

        $download_from_date = $this->_request['download_from_date'];

        // $download_to_date = $this->_request['download_to_date'];
        $download_to_date = date('Y-m-d', strtotime($this->_request['download_to_date']));

        $download_to_date .= " 23:59:59";

        $booking_company_id = $this->_request['booking_company_id'];

        $booking_status = $this->_request['booking_status'];

        $invoice_id = $this->_request['invoice_id'];

        $to_date = $this->_request['download_to_date'];

        $subject = "taxi_booking_report_from_{$download_from_date}_to_{$to_date}";

        $insertquery = mysqli_query($this->db, "INSERT INTO reports (user_id,subject,from_date,to_date) 

		VALUES ('$admin_id','$subject','$download_from_date','$to_date')");

        if (!mysqli_error($this->db)) {

            $inserted_id = mysqli_insert_id($this->db);

        }

        $query = "SELECT a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`,b.assessment_city, b.id, b.driver_name,

                b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, 

                b.operator_package, b.external_reference_no,

		b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,

                r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,

                b.pickup_datetime,b.status_user,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, 

                b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.employee_cancel_date,b.cancel_reason,b.assign_date,

                b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,

		g.group_name,sg.subgroup_name,u.user_name,u.user_cid,

		i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,

                i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,

                i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc,

                bill.bill_reference_no, DATE(bill.created_at) `bill_date`,os.recorded_base_package, os.recorded_extra_kms_charge, 

                os.recorded_extra_hours_charge, os.recorded_driver_allowance, os.recorded_fuel_charge, os.bill_amount, 

                os.system_operator_amount, os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2,   

                os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, 

                o.gst_id, i.created

		from user_bookings `ub`

		left join bookings `b` on ub.booking_id = b.id

		left join cities `c` on b.city_id = c.id

		left join taxi_types `tt` on b.taxi_type_id = tt.id

		left join rates `r` on b.rate_id = r.id

		INNER join users `u` on u.id = ub.user_id

		INNER join subgroups `sg` on b.subgroup_id = sg.id

		INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id

		INNER join `groups` `g` on b.group_id = g.id

		INNER join group_authenticater `ga` on g.authenticater_id = ga.id

		left join invoice `i` on i.booking_id = b.id

		left join bills `bill` on i.bill_id = bill.id

		left join operator_self_invoices `os` on os.booking_id = b.id 

		left join operators `o` on b.operator_id = o.id

		INNER join admins `a` on b.admin_id = a.id where 1 ";

        $download_booking_type = "";

        try {

            if (empty($invoice_id)) {

                switch ($booking_status) {

                    case '1': // Active (Unassigned)

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";

                            $download_booking_type = "active_unassigned";

                            break;

                        }

                    case '3': // Archived Assigned

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1  and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime ";

                            $download_booking_type = "archived_assigned";

                            break;

                        }

                    case '5': // Archived Unassigned

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) > b.pickup_datetime  ";

                            $download_booking_type = "archived_unassigned";

                            break;

                        }

                    case '4': // Cancelled / Rejected

                        {

                            $query .= "AND b.status_user = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2";

                            $download_booking_type = "cancelled";

                            break;

                        }

                    case '2': // Active (Assigned)

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 12 HOUR) < b.pickup_datetime ";

                            $download_booking_type = "active_assigned";

                            break;

                        }

                    case 'operator_issue':

                        {

                            $query .= "AND b.has_operator_issue = 1 ";

                            break;

                        }

                    case '6':

                        {

                            $query .= "AND b.has_operator_issue = 1 ";

                            break;

                        }

                    case 'today':

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";

                            $download_booking_type = "today";

                            break;

                        }

                    case '0':

                        {

                            $query .= "AND b.status_user = 1 AND b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi < 2 and b.pickup_datetime like '%$today%' ";

                            break;

                        }

                    case 'upcoming':

                        {

                            $query .= "AND DATE_SUB(NOW(), INTERVAL 2 HOUR) < b.pickup_datetime ";

                            break;

                        }

                    case 'all':

                        {

                            $query .= "";

                            break;

                        }

                }

            } else {

                if ($booking_status != 3) // This can be 3 or 7

                {

                    $query .= "AND b.is_invoice = 1 and i.status = $booking_status";

                } else {

                    $query .= "AND b.is_invoice = 1 and (i.status =3 or i.status=7)";

                }

            }

            if ($filter_by == '0') {

                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else

                    $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";

            } elseif ($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4') {

                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else

                    $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";

            } else {

                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else

                    $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";

            }

            if (! empty($booking_company_id)) {

                $query .= " AND b.admin_id = '$booking_company_id'";

            }

            $query .= " order by b.id asc";

            //$response = array('success'=> "0",'error' => $query);

            //$this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

                {

                    $is_invoice = 0;

                    $is_invoice = $rlt['is_invoice'];

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    //Initialize CSV File with Headers

                    $rlt2 = array();

                    $rlt2['Booking ID'] = '';

                    $rlt2['CRN No.'] = '';

                    $rlt2['Billing Entity'] = '';

                    $rlt2['City'] = '';

                    $rlt2['Assessment Code'] = '';

                    $rlt2['Assessment City'] = '';

                    $rlt2['Reason for Booking'] = '';

                    $rlt2['Zone'] = '';

                    $rlt2['Group Name'] = '';

                    $rlt2['Subgroup Name'] = '';

                    $rlt2['SPOC Name'] = '';

                    $rlt2['Passengers'] = '';

                    $rlt2['Booking Date'] = '';

                    $rlt2['Booking Time'] = '';

                    $rlt2['SPOC Status'] = '';

                    $rlt2['Approver Name'] = '';

                    $rlt2['Approved Date'] = '';

                    $rlt2['Approved Time'] = '';

                    $rlt2['Approver Status'] = '';

                    $rlt2['Pickup Location'] = '';

                    $rlt2['Drop Location'] = '';

                    $rlt2['Pickup Date'] = '';

                    $rlt2['Pickup Time'] = '';

                    $rlt2['Drop Date'] = '';

                    $rlt2['Drop Time'] = '';

                    $rlt2['Package Name'] = '';

                    $rlt2['Tour Type'] = '';

                    $rlt2['Vehicle Type'] = '';

                    $rlt2['Driver Name'] = '';

                    $rlt2['Driver Contact'] = '';

                    $rlt2['Taxi Reg No.'] = '';

                    $rlt2['Operator Name'] = '';

                    $rlt2['Operator Package'] = '';

                    $rlt2['No. Of Seats'] = '';

                    $rlt2['TaxiVaxi Status'] = '';

                    $rlt2['Assign Date'] = '';

                    $rlt2['Assign Time'] = '';

                    $rlt2['Rejected By'] = '';

                    $rlt2['Reject Reason'] = '';

                    $rlt2['Reject Date'] = '';

                    $rlt2['Reject Time'] = '';

                    $rlt2['Current Booking Status'] = '';

                    $rlt2['Estimated Amount'] = '';

                    $rlt2['Hours Done'] = '';

                    $rlt2['Allowed Hours'] = '';

                    $rlt2['Extra Hours'] = '';

                    $rlt2['Rate per Hour'] = '';

                    $rlt2['Extra Hour Charge'] = '';

                    $rlt2['Kms Done'] = '';

                    $rlt2['Allowed Kms'] = '';

                    $rlt2['Extra Kms'] = '';

                    $rlt2['Rate Per Km'] = '';

                    $rlt2['Extra Km Charge'] = '';

                    $rlt2['Driver/Night Charge'] = '';

                    $rlt2['Base Price'] = '';

                    $rlt2['Reimbursement Tax'] = '';

                    $rlt2['Extras'] = '';

                    $rlt2['Usage Charge'] = '';

                    $rlt2['Management Fee'] = '';

                    $rlt2['GST'] = '';

                    $rlt2['Sub Total'] = '';

                    $rlt2['Bill ID'] = '';

                    $rlt2['Bill Date'] = '';

                    $rlt2['Operator Data Start'] = "";

                    $rlt2['Recorded Base Package'] = '';

                    $rlt2['Recorded Extra Km Charge'] = '';

                    $rlt2['Recorded Extra Hour Charge'] = '';

                    $rlt2['Recorded Driver Allowance'] = '';

                    $rlt2['Recorded Fuel Charge'] = '';

                    $rlt2['Recorded Bill Amount'] = '';

                    $rlt2['System Bill Amount'] = '';

                    $rlt2['Comment'] = '';

                    $rlt2['Adjustment Amount'] = '';

                    $rlt2['Amount Payable'] = '';

                    $rlt2['Operator Bill Number'] = '';

                    $rlt2['IGST'] = '';

                    $rlt2['CGST'] = '';

                    $rlt2['SGST'] = '';

                    $rlt2['TDS'] = '';

                    $rlt2['Operator Bill Date'] = '';

                    $rlt2['GST ID'] = '';

                    $rlt2['Booking ID'] = $rlt['reference_no'];

                    $rlt2['CRN No.'] = $rlt['external_reference_no'];

                    $rlt2['Billing Entity'] = $rlt['billing_entity'];

                    $rlt2['City'] = '';

                    $rlt2['Assessment Code'] = '';

                    $rlt2['Assessment City'] = '';

                    $rlt2['Reason for Booking'] = $rlt['reason_booking'];

                    $rlt2['Zone'] = '';

                    $rlt2['Group Name'] = '';

                    $rlt2['Subgroup Name'] = '';

                    $rlt2['SPOC Name'] = '';

                    $rlt2['Passengers'] = '';

                    $rlt2['Booking Date'] = '';

                    $rlt2['Booking Time'] = '';

                    $rlt2['SPOC Status'] = '';

                    $rlt2['Approver Name'] = '';

                    $rlt2['Approved Date'] = '';

                    $rlt2['Approved Time'] = '';

                    $rlt2['Approver Status'] = '';

                    $rlt2['Pickup Location'] = '';

                    $rlt2['Drop Location'] = '';

                    $rlt2['Pickup Date'] = '';

                    $rlt2['Pickup Time'] = '';

                    $rlt2['Drop Date'] = '';

                    $rlt2['Drop Time'] = '';

                    $rlt2['Package Name'] = '';

                    $rlt2['Tour Type'] = '';

                    $rlt2['Vehicle Type'] = '';

                    $rlt2['Driver Name'] = $rlt['driver_name'];

                    $rlt2['Driver Contact'] = $rlt['driver_contact'];

                    $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];

                    $rlt2['Operator Name'] = $rlt['operator_name'];

                    $rlt2['Operator Package'] = $rlt['operator_package'];

                    $rlt2['No. Of Seats'] = '';

                    $rlt2['TaxiVaxi Status'] = '';

                    $rlt2['Assign Date'] = '';

                    $rlt2['Assign Time'] = '';

                    $rlt2['Rejected By'] = '';

                    $rlt2['Reject Reason'] = '';

                    $rlt2['Reject Date'] = '';

                    $rlt2['Reject Time'] = '';

                    $rlt2['Current Booking Status'] = '';

                    $rlt2['Estimated Amount'] = '';

                    if ($is_invoice == '1') 

                    {

                        $rlt2['Recorded Base Package'] = $rlt['recorded_base_package'];

                        $rlt2['Recorded Extra Km Charge'] = $rlt['recorded_extra_kms_charge'];

                        $rlt2['Recorded Extra Hour Charge'] = $rlt['recorded_extra_hours_charge'];

                        $rlt2['Recorded Driver Allowance'] = $rlt['recorded_driver_allowance'];

                        $rlt2['Recorded Fuel Charge'] = $rlt['recorded_fuel_charge'];

                        $rlt2['Recorded Bill Amount'] = $rlt['bill_amount'];

                        $rlt2['System Bill Amount'] = $rlt['system_operator_amount'];

                        $rlt2['Comment'] = $rlt['comment_level_2'];

                        $rlt2['Adjustment Amount'] = $rlt['adjustment_level_2'];

                        $rlt2['Amount Payable'] = $rlt['amount_payable_level_2'];

                        $rlt2['Operator Name'] = $rlt['operator_name'];

                        $rlt2['Operator Bill Number'] = $rlt['bill_number'];

                        $rlt2['IGST'] = $rlt['igst'];

                        $rlt2['CGST'] = $rlt['cgst'];

                        $rlt2['SGST'] = $rlt['sgst'];

                        $rlt2['TDS'] = $rlt['tds'];

                        $rlt2['Operator Bill Date'] = date('Y-m-d', strtotime($rlt['operator_bill_date']));

                        $rlt2['GST ID'] = $rlt['gst_id'];

                    }

                    $booking_id = $rlt['id'];

                    $passenger_names = '';

                    $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_cid from people_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {

                        $passenger_names .= $rlt3['people_name'] . ", ";

                    }

                    $passenger_names = rtrim($passenger_names, ", ");

                    $rlt2['Passengers'] = $passenger_names;

                    $booking_datetime = $rlt['booking_date'];

                    $booking_date = explode(' ', $booking_datetime)[0];

                    $booking_time = explode(' ', $booking_datetime)[1];

                    $pickup_datetime = $rlt['pickup_datetime'];

                    $pickup_date = explode(' ', $pickup_datetime)[0];

                    $pickup_time = explode(' ', $pickup_datetime)[1];

                    $user_cancel_datetime = $rlt['user_cancel_date'];

                    $employee_cancel_datetime = $rlt['employee_cancel_date'];

                    $approved_datetime = $rlt['approved_date'];

                    $rejected_datetime = $rlt['rejected_date'];

                    $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];

                    $assign_datetime = $rlt['assign_date'];

                    $rlt2['Booking ID'] = $rlt['booking_id'];

                    $rlt2['City'] = $rlt['city'];

                    $rlt2['Assessment Code'] = $rlt['ass_code'];

                    $rlt2['Assessment City'] = $rlt['assessment_city'];

                    switch ($rlt['tour_type']) {

                        case '0':

                            {

                                $rlt2['Tour Type'] = 'Radio';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['Tour Type'] = 'Local';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Tour Type'] = 'Outstation';

                                break;

                            }

                    }

                    $rlt2['No. Of Seats'] = $rlt['no_of_seats'];

                    $rlt2['Vehicle Type'] = $rlt['taxi_type'];

                    $rlt2['Package Name'] = $rlt['package_name'];

                    $rlt2['Pickup Location'] = $rlt['pickup_location'];

                    $rlt2['Drop Location'] = $rlt['drop_location'];

                    $rlt2['Booking Date'] = $booking_date;

                    $rlt2['Booking Time'] = $booking_time;

                    $rlt2['Pickup Date'] = $pickup_date;

                    $rlt2['Pickup Time'] = $pickup_time;

                    switch ($rlt['status_user']) {

                        case '1':

                            {

                                $rlt2['SPOC Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['SPOC Status'] = 'Cancelled';

                                break;

                            }

                    }

                    switch ($rlt['status_employee']) {

                        case '1':

                            {

                                $rlt2['Employee Status'] = 'Active';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['Employee Status'] = 'Cancelled';

                                break;

                            }

                    }

                    if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {

                        $rlt2['Pickup Date'] = $rlt['pickup_date'];

                        $rlt2['Pickup Time'] = $rlt['pickup_time'];

                        $rlt2['Drop Date'] = $rlt['drop_date'];

                        $rlt2['Drop Time'] = $rlt['drop_time'];

                    }

                    /*

                     * $rlt2['SPOC Cancel Date'] = "";

                     * $rlt2['SPOC Cancel Time'] = "";

                     * if($user_cancel_datetime)

                     * {

                     * $rlt2['SPOC Cancel Date'] = explode(' ',$user_cancel_datetime)[0];

                     * $rlt2['SPOC Cancel Time'] = explode(' ',$user_cancel_datetime)[1];

                     * }

                     */

                    if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {

                        $rlt2['Approver Status'] = 'No Action';

                    }

                    if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {

                        $rlt2['Approver Status'] = 'Approved';

                        if ($rlt['status_auth1'] == '1')

                            $rlt2['Approver Name'] = $rlt['approver1_name'];

                        else

                            $rlt2['Approver Name'] = $rlt['approver2_name'];

                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {

                        $rlt2['Approver Status'] = 'Cancelled';

                    }

                    if ($approved_datetime) {

                        $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];

                        $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];

                    }

                    if ($rejected_datetime) {

                        $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];

                        $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];

                    }

                    switch ($rlt['status_auth_taxivaxi']) {

                        case '0':

                            {

                                $rlt2['TaxiVaxi Status'] = 'No Action';

                                break;

                            }

                        case '1':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Accepted';

                                break;

                            }

                        case '2':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Cancelled';

                                break;

                            }

                        case '3':

                            {

                                $rlt2['TaxiVaxi Status'] = 'Assigned';

                                break;

                            }

                    }

                    if ($assign_datetime) {

                        $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];

                        $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];

                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {

                        if ($rlt['status_auth1'] == '2')

                            $rlt2['Rejected By'] = $rlt['approver1_name'];

                        else

                            $rlt2['Rejected By'] = $rlt['approver2_name'];

                        $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];

                    } elseif ($rlt['status_auth_taxivaxi'] == '2') {

                        $rlt2['Rejected By'] = "TaxiVaxi";

                        $rlt2['Reject Date'] = explode(' ', $rlt['tv_accept_reject_date'])[0];

                        $rlt2['Reject Time'] = explode(' ', $rlt['tv_accept_reject_date'])[1];

                        $rlt2['Reject Reason'] = $rlt['taxivaxi_comment'];

                    }

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')

                        $rlt2['Current Booking Status'] = 'Cancelled';

                    elseif ($rlt['status_auth_taxivaxi'] == '1')

                        $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';

                    elseif ($rlt['status_auth_taxivaxi'] == '3')

                        $rlt2['Current Booking Status'] = 'Assigned';

                    elseif ($rlt['status_auth_taxivaxi'] == '0') {

                        if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')

                            $rlt2['Current Booking Status'] = 'Pending | Approver';

                        else

                            $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';

                    }

                    $rlt2['Zone'] = $rlt['zone_name'];

                    $rlt2['Group Name'] = $rlt['group_name'];

                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];

                    $rlt2['SPOC Name'] = $rlt['user_name'];

                    if ($is_invoice == '1') {

                        if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {

                            $rlt2['Hours Done'] = $rlt['hours_done'];

                            $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];

                            $rlt2['Extra Hours'] = $rlt['extra_hours'];

                            $rlt2['Rate per Hour'] = $rlt['hour_rate'];

                            $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];

                            $rlt2['Kms Done'] = $rlt['kms_done'];

                            $rlt2['Allowed Kms'] = $rlt['allowed_kms'];

                            $rlt2['Extra Kms'] = $rlt['extra_kms'];

                            $rlt2['Rate Per Km'] = $rlt['km_rate'];

                            $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];

                            $rlt2['Driver/Night Charge'] = $rlt['driver'];

                            $rlt2['Base Price'] = $rlt['base_rate'];

                            $rlt2['Reimbursement Tax'] = $rlt['tax'];

                            $rlt2['Extras'] = $rlt['extras'];

                        }

                        $rlt2['Usage Charge'] = $rlt['total'];

                        $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];

                        $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];

                        $rlt2['Sub Total'] = $rlt['sub_total'];

                        $rlt2['Bill ID'] = $rlt['bill_reference_no'];

                        $rlt2['Bill Date'] = $rlt['bill_date'];

                    }

                    $rlt2['Estimated Amount'] = '';

                    if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')

                        $rlt2['Estimated Amount'] = '';

                    else

                        $rlt2['Estimated Amount'] = ($rlt['rate_base_rate'] + $rlt['rate_night_rate']) * 1.18;

                    array_push($result, $rlt2);

                }

                $csv_data = array();
                if (!empty($result)) {
                    $csv_data[] = array_keys($result[0]); // This adds the header row
                }

                foreach ($result as $row) {

                    $csv_data[] = array_values($row);

                }
                

                $res = generateCSVResponse($admin_id,$csv_data,$download_from_date,$to_date,'taxi_'.$download_booking_type);

                $sql2 = mysqli_query($this->db, "update reports set generate_csv = '$res' where id = '$inserted_id'");

                $response = array(

                    'success' => "1",

                    'message' => "Report Generated Successfully"

                );

                $this->response($this->json($response), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => 'No Result Found',

                    'id' => $admin_id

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

    }

    // Billings

    private function adminCommentInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $admin = $this->checkAdmin($token_id);

        $rejected_by = $this->_request['rejected_by'];

        $admin_id = $admin['admin_id'];

        $admin_login_id = $admin['admin_login_id'];

        $admin_name = $admin['admin_name'];

        $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=status, status=7,

			comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");

        $sql = mysqli_query($this->db, "SELECT i.booking_id from invoice `i` inner join bookings `b` on i.booking_id = b.id where i.status = 2 and b.admin_id = '$admin_id' order by i.booking_id");

        $pending_invoices = array();

        if (mysqli_num_rows($sql) > 0) {

            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $pending_invoices[] = $row['booking_id'];

            }

        }

		$sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, c.name `city`, b.pickup_location, 

				r.package_name `rate_name`, tt.name `taxi_type_name`,

				u.id `user_id`, u.user_name, u.email `user_email`, u.user_contact, DATE(b.pickup_datetime) `pickup_date`, DATE(b.pickup_datetime) `pickup_time` ,i.drop_date,i.drop_time, i.status `invoice_status`,i.created `invoice_created`, i.comment_client, i.comment_taxivaxi,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from bookings `b`

				left join admins `a` on b.admin_id = a.id

				left join cities `c` on b.city_id = c.id

				left join rates `r` on b.rate_id = r.id

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join user_bookings `ub` on ub.booking_id = b.id

				left join users `u` on ub.user_id = u.id

				left join invoice `i` on b.invoice_id = i.id

				left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id

                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where   b.is_deleted = 0 and b.invoice_id = '$invoice_id'");

		$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

		$booking_id = $rlt['id'];

        $sms_sender_id = $rlt['sms_sender_id'];

        $is_whatsapp_sent = $rlt['is_whatsapp_sent'];

        $is_sms_sent = $rlt['is_sms_sent'];

		$pickup_date = date('d-m-Y', strtotime($rlt['pickup_date']));

		$mail_cc = array('vinod@taxivaxi.com');

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = "Dear TaxiVaxi Team,<br><br>Admin has rejected the invoice of Booking ID ".$rlt['reference_no']." and pushed it under correction bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br>SPOC Name: ".$rlt['user_name']."<br><br><b>Admin Comment: ".$rlt['comment_client']."</b><br><br>Regards,<br>TaxiVaxi.";


            $this->sendAsyncEmail("sendEmail",'sashikanta.dey@taxivaxi.com', $rlt['reference_no'] . " | " . "Comment By Admin",$mail_body,"",'cab@cotrav.co',$mail_cc,"","");

        }

        // else if ($sms_sender_id == 'COTRAV'){

        //     $mail_body = "Dear Cotrav Team,<br><br>Admin has rejected the invoice of Booking ID ".$rlt['reference_no']." and pushed it under correction bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br>SPOC Name: ".$rlt['user_name']."<br><br><b>Admin Comment: ".$rlt['comment_client']."</b><br><br>Regards,<br>Cotrav.";

        //     sendCotravEmail('sashikanta.dey@taxivaxi.com', $rlt['reference_no'] . " | " . "Comment By Admin", $mail_body, "Cotrav<bookings@cotrav.co>", $mail_cc);

        // }

		//Add Comment Log

        $query = mysqli_query($this->db, "INSERT INTO taxi_invoice_comment_log (booking_id, comment_by, user_id, user_name, comment) VALUES ($booking_id, 'Admin', $admin_login_id, '$admin_name', '$comment')");

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => array(

                'message' => "Success",

                'PendingInvoices' => $pending_invoices

            )

        );

        $this->response($this->json($success), 200);

    }

    private function adminClearInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $accepted_by = $this->_request['accepted_by'];

        $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=status,

			status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");

        mysqli_query($this->db, "UPDATE bookings `b` INNER JOIN invoice `i` ON b.invoice_id = i.id SET b.duty_slip_status = 5 WHERE b.invoice_id = '$invoice_id' AND b.duty_slip_status = 4");

        mysqli_query($this->db,"UPDATE duty_slip_log `dsl` INNER JOIN bookings `b` ON dsl.booking_id = b.id INNER JOIN invoice `i` ON i.booking_id = b.id SET dsl.client_approval_done_by='8', dsl.client_approval_done_date=NOW() WHERE i.id = '$invoice_id' AND b.duty_slip_status = 4");

        $q = "SELECT i.booking_id from invoice `i` inner join bookings `b` on i.booking_id = b.id where i.status = 2 and b.admin_id = '$admin_id' order by i.booking_id";

        $sql = mysqli_query($this->db, $q);

        $pending_invoices = array();

        if (mysqli_num_rows($sql) > 0) {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $pending_invoices[] = $rlt['booking_id'];

            }

        }

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => array(

                'message' => "Success",

                'PendingInvoices' => $pending_invoices

            )

        );

        $this->response($this->json($success), 200);

    }

    private function spocClearInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $admin_id = $this->checkEmployee($token_id);

        $accepted_by = $this->_request['accepted_by'];

        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from invoice `i` left join bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");

        $has_billing_spoc_auth_level = 0;

        $has_billing_admin_auth_level = 0;

        if (mysqli_num_rows($sql) > 0) {

            $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];

            $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];

        }

        if ($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {

            $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=2,

				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");

        } else {

            $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=status,

				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");

        }

        $q = "SELECT i.booking_id from invoice `i` inner join bookings `b` on i.booking_id = b.id inner join user_bookings `ub` on ub.booking_id = b.id  where i.status = 1 and ub.user_id = '$admin_id' order by i.booking_id";

        $sql = mysqli_query($this->db, $q);

             $pending_invoices = array();

        if (mysqli_num_rows($sql) > 0) {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $pending_invoices[] = $rlt['booking_id'];

            }

        }

        $success = array(

            'success' => "1",

            "error" => "",

             "response" => array(

                'message' => "Success",

                'PendingInvoices' => $pending_invoices

            )

        );

        $this->response($this->json($success), 200);

    }

    private function spocCommentInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $spoc_id = $this->checkEmployee($token_id);

        $rejected_by = $this->_request['rejected_by'];

        $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=status, status=3,

			comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");

		$sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, c.name `city`, b.pickup_location, 

				r.package_name `rate_name`, tt.name `taxi_type_name`,

				u.id `user_id`, u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time, i.status `invoice_status`,i.created `invoice_created`, i.comment_client, i.comment_taxivaxi,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from bookings `b`

				left join admins `a` on b.admin_id = a.id

				left join cities `c` on b.city_id = c.id

				left join rates `r` on b.rate_id = r.id

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join user_bookings `ub` on ub.booking_id = b.id

				left join users `u` on ub.user_id = u.id

				left join invoice `i` on b.invoice_id = i.id

				left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id

                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where   b.is_deleted = 0 and b.invoice_id = '$invoice_id'");

		$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

		$booking_id = $rlt['id'];

        $sms_sender_id = $rlt['sms_sender_id'];

        $is_whatsapp_sent = $rlt['is_whatsapp_sent'];

        $is_sms_sent = $rlt['is_sms_sent'];

		$user_id = $rlt['user_id'];

		$user_name = $rlt['user_name'];

		$pickup_date = date('d-m-Y', strtotime($rlt['pickup_date']));

		$mail_cc = array('vinod@taxivaxi.com');

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = "Dear TaxiVaxi Team,<br><br>SPOC has rejected the invoice of Booking ID ".$rlt['reference_no']." and pushed it under correction bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br>SPOC Name: ".$rlt['user_name']."<br><br><b>SPOC Comment: ".$rlt['comment_client']."</b><br><br>Regards,<br>TaxiVaxi.";

            $this->sendAsyncEmail("sendEmail",'ankitg@taxivaxi.com', $rlt['reference_no'] . " | " . "Comment By SPOC",$mail_body,"",'cab@cotrav.co',$mail_cc,"","");


        }

        // else if ($sms_sender_id == 'COTRAV'){

        //     $mail_body = "Dear Cotrav Team,<br><br>SPOC has rejected the invoice of Booking ID ".$rlt['reference_no']." and pushed it under correction bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br>SPOC Name: ".$rlt['user_name']."<br><br><b>SPOC Comment: ".$rlt['comment_client']."</b><br><br>Regards,<br>Cotrav.";

        //     sendCotravEmail('ankitg@taxivaxi.com', $rlt['reference_no'] . " | " . "Comment By SPOC", $mail_body, "Cotrav<bookings@cotrav.co>", $mail_cc);

        // }

                //Add Comment Log

                $query = mysqli_query($this->db, "INSERT INTO taxi_invoice_comment_log (booking_id, comment_by, user_id, user_name, comment) VALUES ($booking_id, 'SPOC', $user_id, '$user_name', '$comment')");

            $q = "SELECT i.booking_id from invoice `i` inner join bookings `b` on i.booking_id = b.id inner join user_bookings `ub` on ub.booking_id = b.id  where i.status = 1 and ub.user_id = '$spoc_id' order by i.booking_id";

        $sql = mysqli_query($this->db, $q);

             $pending_invoices = array();

        if (mysqli_num_rows($sql) > 0) {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $pending_invoices[] = $rlt['booking_id'];

            }

        }

        $success = array('success' => "1", "error" => "",   "response" => array(

            'message' => "Success",

            'PendingInvoices' => $pending_invoices

        ));

        $this->response($this->json($success), 200);

    }

    private function taxivaxiAdminCommentInvoice()

    {

        $token_id = $this->_request['access_token'];

        $invoice_id = intval($this->_request['invoice_id']);

        $comment = $this->_request['comment'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql = mysqli_query($this->db, "UPDATE invoice SET previous_status=status, status=1, comment_taxivaxi='$comment' WHERE id = $invoice_id");

        $sql = mysqli_query($this->db, "SELECT b.billing_entity,b.reference_no, b.id, c.name `city`, b.pickup_location, b.pickup_datetime, b.tour_type, b.admin_id as company_id,

				r.package_name `rate_name`, tt.name `taxi_type_name`, ta.username `taxivaxi_username`,

				u.id `user_id`, u.user_name, u.email `user_email`, u.user_contact,i.pickup_date,i.pickup_time,i.drop_date,i.drop_time, i.status `invoice_status`,i.created `invoice_created`, i.comment_client, i.comment_taxivaxi,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent

				from bookings `b`

				left join admins `a` on b.admin_id = a.id

				left join cities `c` on b.city_id = c.id

				left join rates `r` on b.rate_id = r.id

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join user_bookings `ub` on ub.booking_id = b.id

				left join users `u` on ub.user_id = u.id

				left join invoice `i` on b.invoice_id = i.id

                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				left join taxivaxi_admins `ta` on ta.id = '$admin_id'

				where  b.is_deleted = 0 and  b.invoice_id = '$invoice_id'");

		$rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

		$booking_id = $rlt['id'];

        $company_id = $rlt['company_id'];

		$pickup_date = date('d-m-Y', strtotime($rlt['pickup_date']));

		if($rlt['tour_type'] == '0')

		{

		    $pickup_date = date('d-m-Y', strtotime($rlt['pickup_datetime']));

		    $pickup_time = date('H:i', strtotime($rlt['pickup_datetime']));

		}

		$taxivaxi_username = $rlt['taxivaxi_username'];

        $sms_sender_id = $rlt['sms_sender_id'];

        $is_whatsapp_sent = $rlt['is_whatsapp_sent'];

        $is_sms_sent = $rlt['is_sms_sent'];
        
        $billing_entity = $rlt['billing_entity'];

		$mail_cc = array('pradeep.palan@tcs.com');

        if ($sms_sender_id == 'TXIVXI'){

            $mail_body = "Dear " . $rlt['user_name'] . ",<br><br>TaxiVaxi has replied on your comment for Booking ID ".$rlt['reference_no']." and pushed it your bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br><br>Your Comment: ".$rlt['comment_client']."<br><br><b>TaxiVaxi Comment: ".$rlt['comment_taxivaxi']."</b><br><br>Regards,<br>TaxiVaxi.";

            $this->sendAsyncEmail("sendEmail",$rlt['user_email'], $rlt['reference_no'] . " | " . "Comment By TaxiVaxi",$mail_body,"",'cab@cotrav.co',"","","");

        }

        else if ($sms_sender_id == 'COTRAV'){

            $email_content_details = $this->getEmailContentData($company_id,'Taxi',$billing_entity);

            $mail_body = "Dear " . $rlt['user_name'] . ",<br><br>Cotrav has replied on your comment for Booking ID ".$rlt['reference_no']." and pushed it your bucket. Please take the necessary action on the same.<br><br>Please find the details below: <br><br>Booking ID: " . $rlt['reference_no'] . "<br>Pickup Datetime: ".$pickup_date." | ".$rlt['pickup_time']."<br>Pickup City: ".$rlt['city']."<br>Pickup Location: ".$rlt['pickup_location']."<br><br>Your Comment: ".$rlt['comment_client']."<br><br><b>Cotrav Comment: ".$rlt['comment_taxivaxi']."</b><br><br>Regards,<br>Cotrav.";

            $this->sendAsyncEmail("sendCotravCustomizeEmail",$rlt['user_email'], $rlt['reference_no'] . " | " . "Comment By Cotrav", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");

        }

        //Add Comment Log

        $query = mysqli_query($this->db, "INSERT INTO taxi_invoice_comment_log (booking_id, comment_by, user_id, user_name, comment) VALUES ($booking_id, 'TaxiVaxi', $admin_id, '$taxivaxi_username', '$comment')");

        $success = array('success' => "1", "error" => "", "response" => "Success");

        $this->response($this->json($success), 200);

    }

    public function invoiceStatusBilled()

    {

        $token_id = $this->_request['access_token'];

        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");

        $invoice_count = count(explode(',', $invoice_ids));

        $booking_ids = rtrim($this->_request['booking_ids'], ",");

        $tour_type = $this->_request['tour_type'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $query2 = "SELECT b.reference_no, b.tour_type, b.billing_entity,i.* FROM invoice `i` left join bookings `b` on b.invoice_id = i.id WHERE i.id IN ($invoice_ids)";

        $sql = mysqli_query($this->db, $query2);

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

        $taxivaxi_charge = 0;

        $taxable_amount = 0;

        $billing_entity = '';

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            if ($rlt['bill_id']) {

                $response = array(

                    'success' => "0",

                    'error' => 'One of the invoice is already Billed'

                );

                $this->response($this->json($response), 200);

            }

            if ($rlt['tour_type'] == '0') {

                $taxivaxi_charge += $rlt['taxivaxi_charge'];

                $taxable_amount = $rlt['total'];

                if ($rlt['is_cancelled'] == '1')

                    $taxable_amount = $rlt['cancellation_charge'];

                $basic_price = $taxable_amount + $rlt['extras'];

                $basic_value += $basic_price;

                $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];

            } else {

                $taxivaxi_charge += $rlt['taxivaxi_charge'];

                $driver += $rlt['driver'];

                $extras += $rlt['extras'];

                $taxable_amount = $rlt['total_ex_tax'];

                $basic_price = $taxable_amount; // + $rlt['extras'];

                $basic_value += $basic_price;

                $gst += $rlt['tax'] + $rlt['taxivaxi_tax_charge'];

            }

            $total_tax = $gst;

            $sub_total += $rlt['sub_total'];

            $billing_entity = $rlt['billing_entity'];

        }

        $tds = 0.02 * ($basic_value + $taxivaxi_charge + $extras);

        $payable_amount = $sub_total - $tds;

        $bk_id = intval(explode(",", $booking_ids)[0]);

        $sql_query3 = "SELECT b.admin_id, a.corporate_code, be.id `billing_entity_id` 

        FROM bookings `b` 

        LEFT JOIN admins `a` ON b.admin_id = a.id 

        LEFT JOIN billing_entities `be` ON be.entity_name = b.billing_entity

        WHERE  b.is_deleted = 0 and b.id='$bk_id' LIMIT 1";

        $sql3 = mysqli_query($this->db, $sql_query3);

        $result3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);

        $admin_id = intval($result3['admin_id']);

        $corporate_code = $result3['corporate_code'];

        $billing_entity_id = $result3['billing_entity_id'];

        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, "

                . "admin_id, payable_amount, tds, outstanding_amount, billing_entity, total_tax, "

                . "invoice_count, is_tax_invoice, billing_entity_id) VALUES ('$invoice_ids', '$booking_ids', '$sub_total', "

                . "'$tour_type', '$admin_id', '$payable_amount', '$tds', '$payable_amount', "

                . "'$billing_entity', '$total_tax', '$invoice_count', 0, '$billing_entity_id')");

        if(mysqli_error($this->db))

        {

        	$response = array('success' => "0", 'error' => mysqli_error($this->db));

        	$this->response($this->json($response), 200);

        }

        $bill_id = (string) mysqli_insert_id($this->db);

        $b_id = intval($bill_id);

        $bill_ref_no = $corporate_code . "BILL" . str_pad($b_id, 4, "0", STR_PAD_LEFT);

        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;

        $query = mysqli_query($this->db, $sql_query);

        $sql_query = "UPDATE invoice SET previous_status=status, status=4, bill_id='$bill_id', is_billed=1 WHERE id IN(" . $invoice_ids . ")";

        $query = mysqli_query($this->db, $sql_query);

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => $sub_total,

            "bill_id" => $bill_ref_no

        );

        $this->response($this->json($success), 200);

    }

    public function invoiceStatusPaid()

    {

        $token_id = $this->_request['access_token'];

        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $sql_query = "UPDATE invoice SET previous_status=status, status=5, is_paid=1 WHERE id IN(" . $invoice_ids . ")";

        $query = mysqli_query($this->db, $sql_query);

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => "",

            "bill_id" => $sql_query

        );

        $this->response($this->json($success), 200);

    }

    private function getAllRates()

    {

        $token_id = $this->_request['access_token'];

        $user = $this->_request['user'];

        $is_download = $this->_request['is_download'];

        try {

            if ($user == 'Admin') // If User is Company Admin

            {

                $admin = $this->checkAdmin($token_id);

                $admin_id = $admin['admin_id'];

                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, a.corporate_name FROM rates `r` left join cities `c` on r.city_id=c.id left join taxi_types `t` on r.taxi_type_id = t.id left join admins `a` on r.admin_id = a.id WHERE r.admin_id='$admin_id' AND r.is_active = 1 AND NOW() between r.active_from and r.active_till");

            } elseif ($user == 'Taxivaxi') // If User is TaxiVaxi Admin

            {

                $admin_id = '';

                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, a.corporate_name,s.name `state_name` FROM rates `r` left join cities `c` on r.city_id=c.id left join states `s` ON c.state_id=s.id left join taxi_types `t` on r.taxi_type_id = t.id left join admins `a` on r.admin_id = a.id WHERE r.is_active = 1 AND NOW() between r.active_from and r.active_till");
            }

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    if ($is_download == '1') {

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

                        array_push($result, $rlt2);

                    } else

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

    private function getAllOperators()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        try {

            $sql = mysqli_query($this->db, "SELECT * FROM operators WHERE is_deleted = 0");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                }

                $result = array(

                    'access_token' => $token_id,

                    'Operators' => $result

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

    // Start Edit Invoice

    private function editInvoiceRadio()

    {

        if ($this->get_request_method() != "POST") {

            $response = array(

                'success' => "0",

                'error' => "Method Not Acceptable"

            );

            $this->response($this->json($response), 406);

        }

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $total = floatval($this->_request['total']);

        $taxivaxi_rate = floatval($this->_request['taxivaxi_rate']);

        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);

        $taxivaxi_tax_rate = floatval($this->_request['taxivaxi_tax_rate']);

        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);

        $sub_total = floatval($this->_request['sub_total']);

        try {

            mysqli_query($this->db, "UPDATE invoice SET

				total='$total',

				taxivaxi_charge='$taxivaxi_charge',

				taxivaxi_tax_rate='$taxivaxi_tax_rate', taxivaxi_tax_charge='$taxivaxi_tax_charge',

				sub_total='$sub_total'

				where id='$invoice_id'");

            // Insert Invoice Update Log

            mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action) VALUES ('$invoice_id','$admin_id','edited')");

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

    private function editInvoiceOutstation()

    {

        if ($this->get_request_method() != "POST") {

            $response = array(

                'success' => "0",

                'error' => "Method Not Acceptable"

            );

            $this->response($this->json($response), 406);

        }

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $pickup_date = $this->_request['pickup_date'];

        $pickup_time = $this->_request['pickup_time'];

        $drop_date = $this->_request['drop_date'];

        $drop_time = $this->_request['drop_time'];

        $hours_done = floatval($this->_request['hours_done']);

        $allowed_hrs = floatval($this->_request['allowed_hrs']);

        $extra_hours = floatval($this->_request['extra_hours']);

        $hour_rate = floatval($this->_request['hour_rate']);

        $extra_hours_charge = floatval($this->_request['extra_hours_charge']);

        $start_km = floatval($this->_request['start_km']);

        $end_km = floatval($this->_request['end_km']);

        $kms_done = floatval($this->_request['kms_done']);

        $allowed_kms = floatval($this->_request['allowed_kms']);

        $extra_kms = floatval($this->_request['extra_kms']);

        $km_rate = floatval($this->_request['km_rate']);

        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

        $parking = floatval($this->_request['parking']);

        $driver = floatval($this->_request['driver']);

        $base_rate = floatval($this->_request['base_rate']);

        $total_ex_tax = floatval($this->_request['total_ex_tax']);

        $tax_rate = floatval($this->_request['tax_rate']);

        $tax = floatval($this->_request['tax']);

        $total = floatval($this->_request['total']);

        $taxivaxi_rate = floatval($this->_request['taxivaxi_rate']);

        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);

        $taxivaxi_tax_rate = floatval($this->_request['taxivaxi_tax_rate']);

        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);

        $sub_total = floatval($this->_request['sub_total']);

        try {

            try {

                mysqli_query($this->db, "UPDATE invoice SET

					pickup_date='$pickup_date',pickup_time='$pickup_time',

					drop_date='$drop_date',drop_time='$drop_time',hours_done='$hours_done',allowed_hrs='$allowed_hrs',

					extra_hours='$extra_hours',hour_rate='$hour_rate',extra_hours_charge='$extra_hours_charge',

					start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',

					extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',

					extras='$parking',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',

					tax_rate='$tax_rate',tax='$tax',total='$total',

					taxivaxi_rate='$taxivaxi_rate',taxivaxi_charge='$taxivaxi_charge',

					taxivaxi_tax_rate='$taxivaxi_tax_rate',taxivaxi_tax_charge='$taxivaxi_tax_charge',

					sub_total='$sub_total' where id='$invoice_id'");

                // Insert Invoice Update Log

                mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action) VALUES ('$invoice_id','$admin_id','edited')");

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => "Updated Successfully"

                );

                $this->response($this->json($success), 200);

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

    private function editInvoiceLocal()

    {

        if ($this->get_request_method() != "POST") {

            $response = array(

                'success' => "0",

                'error' => "Method Not Acceptable"

            );

            $this->response($this->json($response), 406);

        }

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $pickup_date = $this->_request['pickup_date'];

        $pickup_time = $this->_request['pickup_time'];

        $drop_date = $this->_request['drop_date'];

        $drop_time = $this->_request['drop_time'];

        $hours_done = floatval($this->_request['hours_done']);

        $allowed_hrs = floatval($this->_request['allowed_hrs']);

        $extra_hours = floatval($this->_request['extra_hours']);

        $hour_rate = floatval($this->_request['hour_rate']);

        $extra_hours_charge = floatval($this->_request['extra_hours_charge']);

        $start_km = floatval($this->_request['start_km']);

        $end_km = floatval($this->_request['end_km']);

        $kms_done = floatval($this->_request['kms_done']);

        $allowed_kms = floatval($this->_request['allowed_kms']);

        $extra_kms = floatval($this->_request['extra_kms']);

        $km_rate = floatval($this->_request['km_rate']);

        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

        $parking = floatval($this->_request['parking']);

        $driver = floatval($this->_request['driver']);

        $base_rate = floatval($this->_request['base_rate']);

        $total_ex_tax = floatval($this->_request['total_ex_tax']);

        $tax_rate = floatval($this->_request['tax_rate']);

        $tax = floatval($this->_request['tax']);

        $total = floatval($this->_request['total']);

        $taxivaxi_rate = floatval($this->_request['taxivaxi_rate']);

        $taxivaxi_charge = floatval($this->_request['taxivaxi_charge']);

        $taxivaxi_tax_rate = floatval($this->_request['taxivaxi_tax_rate']);

        $taxivaxi_tax_charge = floatval($this->_request['taxivaxi_tax_charge']);

        $sub_total = floatval($this->_request['sub_total']);

        $client_info = $this->_request['client_info'];

        $ip = $client_info['REMOTE_ADDR'];

        try {

            try {

                mysqli_query($this->db, "UPDATE invoice SET

					pickup_date='$pickup_date',pickup_time='$pickup_time',

					drop_date='$drop_date',drop_time='$drop_time',hours_done='$hours_done',allowed_hrs='$allowed_hrs',

					extra_hours='$extra_hours',hour_rate='$hour_rate',extra_hours_charge='$extra_hours_charge',

					start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',

					extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',

					extras='$parking',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',

					tax_rate='$tax_rate',tax='$tax',total='$total',

					taxivaxi_rate='$taxivaxi_rate',taxivaxi_charge='$taxivaxi_charge',

					taxivaxi_tax_rate='$taxivaxi_tax_rate',taxivaxi_tax_charge='$taxivaxi_tax_charge',

					sub_total='$sub_total' where id='$invoice_id'");

                // Insert Invoice Update Log

                mysqli_query($this->db, "INSERT INTO taxi_invoice_log(invoice_id,taxivaxi_user_id,action,ip) VALUES ('$invoice_id','$admin_id','edited','$ip')");

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => "Updated Successfully"

                );

                $this->response($this->json($success), 200);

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

    // End Edit Invoice

    private function addAssessmentCode()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];

        $assessment_code = $this->_request['assessment_code'];

        $code_desc = mysqli_escape_string($this->db, $this->_request['code_desc']);

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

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

                mysqli_query($this->db, "INSERT into assessment_codes (assessment_code,code_desc,from_date,to_date,admin_id) VALUES ('$assessment_code','$code_desc','$from_date','$to_date','$admin_id')");

                $id = mysqli_insert_id($this->db);

                if ($id) {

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

    private function addCompanyRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $admin_id = $this->_request['admin_id'];

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $tour_type = $this->_request['tour_type'];

        $package_name = $this->_request['package_name'];

        $base_rate = $this->_request['base_rate'];

        $kms = $this->_request['kms'];

        $hours = $this->_request['hours'];

        $km_rate = $this->_request['km_rate'];

        $hour_rate = $this->_request['hour_rate'];

        $night_rate = $this->_request['night_rate'];

        $driver_day_rate = $this->_request['driver_day_rate'];

        $night_start_time = $this->_request['night_start_time'];

        $night_end_time = $this->_request['night_end_time'];

        try {

            $sql = mysqli_query($this->db, "SELECT * FROM rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and taxi_type_id = '$taxi_type_id' and package_name = '$package_name' and is_active = 1");

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'Package rate already exist for the selected company,city and taxi type'

                );

                $this->response($this->json($response), 200);

            } else {

                mysqli_query($this->db, "INSERT INTO rates (admin_id,city_id,taxi_type_id,tour_type,"

                        . "package_name,base_rate,kms,hours,km_rate,hour_rate,night_rate, driver_day_rate, "

                        . "night_start_time, night_end_time, added_by, modified_by, active_from) VALUES "

                        . "('$admin_id','$city_id','$taxi_type_id','$tour_type','$package_name','$base_rate',"

                        . "'$kms','$hours','$km_rate','$hour_rate','$night_rate', '$driver_day_rate', "

                        . "'$night_start_time', '$night_end_time', '$taxivaxi_admin_id', '$taxivaxi_admin_id', DATE(now()))");

                if (! mysqli_error($this->db)) {

                    $result = array(

                        'access_token' => $token_id,

                        'message' => "Rate Added for $package_name Successfully!!!"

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

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getAllOperatorRates()

    {

        $token_id = $this->_request['access_token'];

        $user = isset($this->_request['user']) ? $this->_request['user'] : '';

        $is_download = isset($this->_request['is_download']) ? $this->_request['is_download'] : '0';

        $sql = false;

        try {

            if ($user == 'Operator') {

                $operator_id = $this->checkTaxivaxiAdmin($token_id);

                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0 LEFT JOIN cities `c` ON r.city_id = c.id LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id WHERE r.operator_id = '$operator_id' AND r.is_approved = 1 AND r.is_deleted = 0");

            } elseif ($user == 'Taxivaxi') {

                $admin_id = '';

                if ($is_download == '1') {
                    $query = "SELECT
                        r.operator_id AS `Operator Id`,
                        o.operator_name AS `Operator Name`,
                        r.package_name AS `Package Name`,
                        r.city_id AS `City Id`,
                        c.name AS `City Name`,
                        r.taxi_type_id AS `Taxi Type Id`,
                        t.name AS `Taxi Type`,
                        r.base_rate AS `Base Rate`,
                        r.kms AS `Kms Included`,
                        r.hours AS `Hours Included`,
                        r.km_rate AS `Rate Per Km`,
                        r.hour_rate AS `Rate Per Hour`,
                        r.night_rate AS `Driver Charge`
                    FROM operator_rates `r`
                    INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0
                    LEFT JOIN cities `c` ON r.city_id = c.id
                    LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id
                    WHERE r.is_approved = 1 AND r.is_deleted = 0
                    ORDER BY r.operator_id";
                } else {
                    $query = "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name
                    FROM operator_rates `r`
                    INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0
                    LEFT JOIN cities `c` ON r.city_id = c.id
                    LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id
                    WHERE r.is_approved = 1 AND r.is_deleted = 0
                    ORDER BY r.operator_id";
                }

                $sql = mysqli_query($this->db, $query);

            }

            if (!$sql) {

                throw new Exception($user === '' ? 'User type is required' : mysqli_error($this->db));

            }

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    if ($is_download == '1' && $user == 'Taxivaxi') {

                        $result[] = $rlt;

                        continue;

                    }

                    if ($is_download == '1') {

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

    private function addOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $operator_id = $this->_request['operator_id'];

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $tour_type = $this->_request['tour_type'];

        $package_name = $this->_request['package_name'];

        $base_rate = $this->_request['base_rate'];

        $kms = $this->_request['kms'];

        $hours = $this->_request['hours'];

        $km_rate = $this->_request['km_rate'];

        $hour_rate = $this->_request['hour_rate'];

        $night_rate = $this->_request['night_rate'];

        $fuel_rate = $this->_request['fuel_rate'];

        $driver_day_rate = $this->_request['driver_day_rate'];

        $night_start_time = $this->_request['night_start_time'];

        $night_end_time = $this->_request['night_end_time'];

        $is_kms_included_per_extra_hour = $this->_request['is_kms_included_per_extra_hour'];

        $kms_included_per_extra_hour = $this->_request['kms_included_per_extra_hour'];
        $extra_driver_allowance = $this->_request['extra_driver_allowance'];

        try {

            $query=mysqli_query($this->db,"SELECT is_super_admin from taxivaxi_admins WHERE id='$taxivaxi_admin_id' limit 1");

            $res = mysqli_fetch_array($query, MYSQLI_ASSOC);

            $is_super_admin=$res['is_super_admin'];

            $sql = mysqli_query($this->db, "SELECT * FROM operator_rates WHERE operator_id = '$operator_id' and city_id = '$city_id' and taxi_type_id = '$taxi_type_id' and package_name = '$package_name' and is_deleted = 0 and is_rejected = 0");

            if (mysqli_num_rows($sql) > 0) {

                $response = array( 'success' => "0", 'error' => 'Package rate already exist for the selected operator,city and taxi type',  'id' => $admin_id );

                $this->response($this->json($response), 200);

            } 

            else {

                mysqli_query($this->db, "INSERT INTO operator_rates (operator_id,city_id,taxi_type_id,"

                        . "tour_type,package_name,base_rate,kms,hours,km_rate,hour_rate,night_rate, "

                        . "fuel_rate, driver_day_rate, night_start_time, night_end_time,is_kms_included_per_extra_hour,kms_included_per_extra_hour,added_by,extra_driver_allowance) "

                        . "VALUES ('$operator_id','$city_id','$taxi_type_id','$tour_type','$package_name',"

                        . "'$base_rate','$kms','$hours','$km_rate','$hour_rate','$night_rate','$fuel_rate', "

                        . "'$driver_day_rate', '$night_start_time', '$night_end_time','$is_kms_included_per_extra_hour','$kms_included_per_extra_hour','$taxivaxi_admin_id','$extra_driver_allowance')");

                $rate_id = mysqli_insert_id($this->db);

                if($is_super_admin == 1){

                     mysqli_query($this->db, "UPDATE operator_rates SET is_approved =1 WHERE id='$rate_id'");

                }

					if($tour_type == 1)

					$tourType='Local';

					else

					$tourType='Outstation';

					$sq = mysqli_query($this->db, "SELECT operator_name FROM operators WHERE id = '$operator_id' limit 1");

					$rlt = mysqli_fetch_array($sq);

					$operator_name=	$rlt['operator_name'];

					$sqt = mysqli_query($this->db, "SELECT name FROM cities WHERE id = '$city_id' limit 1");

					$rltt = mysqli_fetch_array($sqt);

					$city_name=	$rltt['name'];
					
					$billing_entity = '';

					 $email_content_details = $this->getEmailContentData(76,'Taxi',$billing_entity);

					if($is_super_admin == 1){ 

					   if (! mysqli_error($this->db)) {

                            $result = array('access_token' => $token_id,'message' => "Rate Added for $package_name Successfully!!!" );

                            $success = array('success' => "1","error" => "","response" => $result);

                            $this->response($this->json($success), 200);

                        } else {

                            $response = array('success' => "0",'error' => mysqli_error($this->db) );

                            $this->response($this->json($response), 200);

                        }

                    }else{

                         if($kms_included_per_extra_hour == '')

				        $kms_included_per_extra_hour=0;

				       $dynamicData = [$rate_id,$operator_name,$tourType,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$kms_included_per_extra_hour,$night_rate,$driver_day_rate,$fuel_rate,$night_start_time,$night_end_time];

					   $test=sendCheerioWhatsTXIVXIappMessageWithoutHeader('8130374111','operator_rate_approval', $dynamicData);

    					$mail_body = rateApprovalEmailBody($rate_id,$tourType,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$night_rate,$fuel_rate,$driver_day_rate,$night_start_time,$night_end_time,$kms_included_per_extra_hour,$operator_name,$email_content_details);

                        $this->sendAsyncEmail("sendEmail",'ankitg@taxivaxi.com',"New Rate Pending Approval - " . $operator_name." | ".$city_name." | ". $package_name,$mail_body,"",'cab@cotrav.co',"","","");
                        $result = array('access_token' => $token_id,'message' => "Rate Added for $package_name Successfully,Pending approval!!!" );

                        $success = array('success' => "1","error" => "","response" => $result);

                        $this->response($this->json($success), 200);

                    }

            }

        } catch (Exception $e) {

            $response = array( 'success' => "0", 'error' => $e->getMessage() );

            $this->response($this->json($response), 200);

        }

    }

    private function editOperatorRate()
    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        $operator_id = $this->_request['operator_id'];

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $tour_type = $this->_request['tour_type'];

        $package_name = $this->_request['package_name'];

        $base_rate = $this->_request['base_rate'];

        $kms = $this->_request['kms'];

        $hours = $this->_request['hours'];

        $km_rate = $this->_request['km_rate'];

        $hour_rate = $this->_request['hour_rate'];

        $night_rate = $this->_request['night_rate'];

        $fuel_rate = $this->_request['fuel_rate'];

        $is_kms_included_per_extra_hour = $this->_request['is_kms_included_per_extra_hour'];

        $kms_included_per_extra_hour = $this->_request['kms_included_per_extra_hour'];

        $is_edited = $this->_request['is_edited'];
        $extra_driver_allowance = $this->_request['extra_driver_allowance'];

        try {

            $query=mysqli_query($this->db,"SELECT is_super_admin from taxivaxi_admins WHERE id='$taxivaxi_admin_id' limit 1");

            $res = mysqli_fetch_array($query, MYSQLI_ASSOC);

            $is_super_admin=$res['is_super_admin'];

            $rate_status_query = mysqli_query($this->db, "SELECT is_approved FROM operator_rates WHERE id = '$rate_id' LIMIT 1");
            $rate_status = mysqli_fetch_array($rate_status_query, MYSQLI_ASSOC);
            $is_existing_rate_approved = isset($rate_status['is_approved']) ? (int)$rate_status['is_approved'] : 0;

            if($is_edited == 0){

            $sql = mysqli_query($this->db, "SELECT * FROM operator_rates WHERE operator_id = '$operator_id' and city_id = '$city_id' and taxi_type_id = '$taxi_type_id' and package_name = '$package_name' and id != '$rate_id' AND is_approved='1' AND is_rejected='0'");

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'Package rate already exist for the selected operator,city and taxi type',

                    'id' => $admin_id

                );

                $this->response($this->json($response), 200);

            } else {

                if($is_super_admin == 1){

                    mysqli_query($this->db, "UPDATE operator_rates set operator_id = '$operator_id', city_id = '$city_id' ,taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',package_name = '$package_name',base_rate = '$base_rate',kms = '$kms',hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',night_rate = '$night_rate', fuel_rate = '$fuel_rate',is_kms_included_per_extra_hour='$is_kms_included_per_extra_hour',kms_included_per_extra_hour='$kms_included_per_extra_hour',last_edited_by='$taxivaxi_admin_id',is_approved='1',extra_driver_allowance='$extra_driver_allowance' WHERE id = '$rate_id'");
                    mysqli_query($this->db,"DELETE FROM unapprove_operator_rates where rate_id='$rate_id'");

                }else{

                    if($is_existing_rate_approved == 0){
                        mysqli_query($this->db, "UPDATE operator_rates set operator_id = '$operator_id', city_id = '$city_id' ,taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',package_name = '$package_name',base_rate = '$base_rate',kms = '$kms',hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',night_rate = '$night_rate', fuel_rate = '$fuel_rate',is_kms_included_per_extra_hour='$is_kms_included_per_extra_hour',kms_included_per_extra_hour='$kms_included_per_extra_hour',last_edited_by='$taxivaxi_admin_id',is_approved='0',extra_driver_allowance='$extra_driver_allowance' WHERE id = '$rate_id'");
                    }else{
                        mysqli_query($this->db,"DELETE FROM unapprove_operator_rates where rate_id='$rate_id'");
				        mysqli_query($this->db, "INSERT INTO unapprove_operator_rates (operator_id,city_id,taxi_type_id,"

                        . "tour_type,package_name,base_rate,kms,hours,km_rate,hour_rate,night_rate, "

                        . "fuel_rate, is_kms_included_per_extra_hour,kms_included_per_extra_hour,rate_id,last_edited_by,extra_driver_allowance) "

                        . "VALUES ('$operator_id','$city_id','$taxi_type_id','$tour_type','$package_name',"

                        . "'$base_rate','$kms','$hours','$km_rate','$hour_rate','$night_rate','$fuel_rate', "

                        . "'$is_kms_included_per_extra_hour','$kms_included_per_extra_hour','$rate_id','$taxivaxi_admin_id','$extra_driver_allowance')");   
                    }

                }

		            if($tour_type == 1)

					$tourType='Local';

					else

					$tourType='Outstation';

					$sq = mysqli_query($this->db, "SELECT operator_name FROM operators WHERE id = '$operator_id' limit 1");

					$rlt = mysqli_fetch_array($sq);

					$operator_name=	$rlt['operator_name'];

					$sqt = mysqli_query($this->db, "SELECT name FROM cities WHERE id = '$city_id' limit 1");

					$rltt = mysqli_fetch_array($sqt);

					$city_name=	$rltt['name'];
					
					$billing_entity = '';

					$email_content_details = $this->getEmailContentData(76,'Taxi',$billing_entity);

				if($is_super_admin == 1){

				     if (!mysqli_error($this->db)) {
                        $result = array(
                            'access_token' => $token_id, 'message' => "Rate Edited for $package_name Successfully!!!"
                        );

                        $success = array( 'success' => "1", "error" => "", "response" => $result );
                        $this->response($this->json($success), 200);

                    } else {

                        $response = array(  'success' => "0", 'error' => mysqli_error($this->db) );
                        $this->response($this->json($response), 200);

                    }

                }else{

				      if($kms_included_per_extra_hour == '')
				        $kms_included_per_extra_hour=0;
				        $dynamicData = [$rate_id,$operator_name,$tourType,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$kms_included_per_extra_hour,$night_rate,$fuel_rate];
					    sendCheerioWhatsTXIVXIappMessageWithoutHeader('8130374111','edited_op_rate', $dynamicData);
    					$mail_body = editRateApprovalEmailBody($rate_id,$tourType,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$night_rate,$fuel_rate,$kms_included_per_extra_hour,$operator_name,$email_content_details);
                        $this->sendAsyncEmail("sendEmail",'ankitg@taxivaxi.com',"Edited Rate Pending Approval - " . $operator_name." | ".$city_name." | ".$package_name,$mail_body,"",'cab@cotrav.co',"","","");
				        $result = array(
                            'access_token' => $token_id, 'message' => "Rate edited for $package_name successfully, pending approval!!"
                        );

                        $success = array( 'success' => "1", "error" => "", "response" => $result );
                        $this->response($this->json($success), 200);
				 }
            }

            }else{

                if($is_super_admin == 1){
                  mysqli_query($this->db, "UPDATE operator_rates set operator_id = '$operator_id', city_id = '$city_id' ,taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',package_name = '$package_name',base_rate = '$base_rate',kms = '$kms',hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',night_rate = '$night_rate', fuel_rate = '$fuel_rate',is_kms_included_per_extra_hour='$is_kms_included_per_extra_hour',kms_included_per_extra_hour='$kms_included_per_extra_hour',last_edited_by='$taxivaxi_admin_id',is_approved='1',extra_driver_allowance='$extra_driver_allowance' WHERE id = '$rate_id'");

                    mysqli_query($this->db,"DELETE FROM unapprove_operator_rates where rate_id='$rate_id'");

                    $result = array( 'access_token' => $token_id, 'message' => "Rate Edited for $package_name Successfully!!!" );
                }else{
                    mysqli_query($this->db, "UPDATE unapprove_operator_rates set operator_id = '$operator_id', city_id = '$city_id' ,taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',package_name = '$package_name',base_rate = '$base_rate',kms = '$kms',hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',night_rate = '$night_rate', fuel_rate = '$fuel_rate',is_kms_included_per_extra_hour='$is_kms_included_per_extra_hour',kms_included_per_extra_hour='$kms_included_per_extra_hour',last_edited_by='$taxivaxi_admin_id',extra_driver_allowance='$extra_driver_allowance' WHERE rate_id = '$rate_id' AND is_rejected='0'");

                    $result = array( 'access_token' => $token_id, 'message' => "Rate edited for $package_name successfully, pending approval!!" );
                }
                    $success = array( 'success' => "1", "error" => "", "response" => $result );
                    $this->response($this->json($success), 200);
            }

        } catch (Exception $e) {
            $response = array( 'success' => "0",'error' => $e->getMessage() );
            $this->response($this->json($response), 200);
        }

    }

    private function editCompanyRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        $admin_id = $this->_request['admin_id'];

        $city_id = $this->_request['city_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $tour_type = $this->_request['tour_type'];

        $package_name = $this->_request['package_name'];

        $base_rate = $this->_request['base_rate'];

        $kms = $this->_request['kms'];

        $hours = $this->_request['hours'];

        $km_rate = $this->_request['km_rate'];

        $hour_rate = $this->_request['hour_rate'];

        $night_rate = $this->_request['night_rate'];

        $driver_day_rate = $this->_request['driver_day_rate'];

        $night_start_time = $this->_request['night_start_time'];

        $night_end_time = $this->_request['night_end_time'];

        $is_active = $this->_request['is_active'];

        try {

            $query = "SELECT * FROM rates WHERE admin_id = '$admin_id' and city_id = '$city_id' and taxi_type_id = '$taxi_type_id' and package_name = '$package_name' and is_active = 1 and id != '$rate_id'";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'Package rate already exist for the selected company,city and taxi type',

                    'id' => $admin_id

                );

                $this->response($this->json($response), 200);

            } 

            else 

            {

                $query = "SELECT * FROM rates WHERE id = $rate_id";

                $sql = mysqli_query($this->db, $query);

                $rlt = mysqli_fetch_array($sql);

                $active_till = $rlt['active_till'];

                if($is_active == 0)

                    $active_till = date('Y-m-d', time());

                mysqli_query($this->db, "UPDATE rates set admin_id = '$admin_id', city_id = '$city_id' ,"

                        . "taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',"

                        . "package_name = '$package_name',base_rate = '$base_rate',kms = '$kms',"

                        . "hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',"

                        . "night_rate = '$night_rate', driver_day_rate = '$driver_day_rate', "

                        . "night_start_time = '$night_start_time', night_end_time = '$night_end_time', "

                        . "is_active = '$is_active', modified_by = '$taxivaxi_admin_id', active_till = '$active_till' "

                        . "WHERE id = '$rate_id'");

                if (! mysqli_error($this->db)) {

                    $result = array(

                        'access_token' => $token_id,

                        'message' => "Rate Edited for $package_name Successfully!!!"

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

                    $response = array('success' => "0",'error' => mysqli_error($this->db));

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

    private function deleteOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT * FROM operator_bookings WHERE rate_id = '$rate_id'");

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!'

                );

                $this->response($this->json($response), 200);

            } else {

                // mysqli_query($this->db, "DELETE from operator_rates where id = '$rate_id'");

                mysqli_query($this->db, "UPDATE operator_rates SET is_deleted=1,deleted_by='$taxivaxi_admin_id',deleted_at=NOW() where id = '$rate_id'");

                if (! mysqli_error($this->db)) {

                    $result = array(

                        'access_token' => $token_id,

                        'message' => "Rate Deleted Successfully!!!"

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

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 200);

        }

    }

    private function deleteCompanyRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT * FROM bookings WHERE  is_deleted = 0 and rate_id = '$rate_id'");

            if (mysqli_num_rows($sql) > 0) {

                $response = array(

                    'success' => "0",

                    'error' => 'Rate cannot be deleted as there is some booking associated with it. Please ask administrator for help!'

                );

                $this->response($this->json($response), 200);

            } else {

                mysqli_query($this->db, "DELETE from rates where id = '$rate_id'");

                if (! mysqli_error($this->db)) {

                    $result = array(

                        'access_token' => $token_id,

                        'message' => "Rate Deleted Successfully!!!"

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

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getOperatorRateDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT r.*,r.id `rate_id` from operator_rates `r` where id = '$rate_id'");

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

    private function getOperatorPackage()

    {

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

    private function getCompanyRateDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT * from rates where id = '$rate_id'");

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

    private function viewOperatorInvoice()

    {

        $token_id = $this->_request['access_token'];

        // $admin_id = $this->checkAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT o.is_service_tax_applicable,o.tds_rate,

				i.*,b.operator_package,b.operator_id,b.tour_type,b.city_id,c.name `city_name`, b.taxi_type_id, tt.name `taxi_type`,b.operator_name,

				b.reference_no, b.duty_slip , b.booking_date, r.night_rate, tm.name `taxi_model_name`,ti.extras `system_extras`

				from operator_invoices `i`

				left join bookings `b` on i.booking_id=b.id

				left join taxi_models `tm` on b.taxi_model_id = tm.id

				left join cities `c` on b.city_id = c.id

				left join taxi_types `tt` on b.taxi_type_id = tt.id

				left join operator_rates `r` on i.rate_id = r.id

				left join operators `o` on b.operator_id = o.id

                left join invoice `ti` ON ti.booking_id=b.id

				where i.booking_id = '$booking_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $this->sendSuccessResponse('Invoice', $result, '', $token_id);

            } else {

                $this->sendErrorResponse("Operator Invoice Doesn't Exist for Booking ID #$booking_id");

            }

        } catch (Exception $e) {

            $this->sendErrorResponse($e->getMessage());

        }

    }

    private function getOperatorPackagesbyBookingId()

    {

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

    private function getDistinctOperatorPackages()

    {

        $operator_id = $this->_request['operator_id'];

        $taxi_type_id = $this->_request['taxi_type_id'];

        $city_id = $this->_request['city_id'];

        $tour_type = $this->_request['tour_type'];

        try {
            if(!empty( $taxi_type_id)){
            $sql = mysqli_query($this->db, "SELECT DISTINCT id,package_name

				FROM operator_rates

				WHERE operator_id='$operator_id' and taxi_type_id='$taxi_type_id' and city_id='$city_id' and is_approved=1 AND is_rejected=0 AND is_deleted=0 AND tour_type='$tour_type'");
            }else{
                $sql = mysqli_query($this->db, "SELECT DISTINCT id,package_name

				FROM operator_rates

				WHERE operator_id='$operator_id' and city_id='$city_id' and is_approved=1 AND is_rejected=0 AND is_deleted=0 AND tour_type='$tour_type'");
            }
            
            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt);

                }

                $result = array(

                    'access_token' => $token_id,

                    'Packages' => $result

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

    private function getDistinctPackages()

    {

        try {

            $sql = mysqli_query($this->db, "SELECT DISTINCT package_name from operator_rates");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt['package_name']);

                }

                $result = array(

                    'access_token' => $token_id,

                    'Packages' => $result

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

    private function getDistinctCompanyPackages()

    {

        try {

            $sql = mysqli_query($this->db, "SELECT DISTINCT package_name from rates");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt['package_name']);

                }

                $result = array(

                    'access_token' => "",

                    'Packages' => $result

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

    private function editOperatorInvoice()

    {

        if ($this->get_request_method() != "POST") {

            $response = array(

                'success' => "0",

                'error' => "Method Not Acceptable"

            );

            $this->response($this->json($response), 406);

        }

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $invoice_id = $this->_request['invoice_id'];

        $tour_type = $this->_request['tour_type'];

        $package_name = $this->_request['package_name'];

        $rate_id = $this->_request['rate_id'];

        $pickup_date = $this->_request['pickup_date'];

        $pickup_time = $this->_request['pickup_time'];

        $drop_date = $this->_request['drop_date'];

        $drop_time = $this->_request['drop_time'];

        $days_done = floatval($this->_request['days_done']);

        $hours_done = floatval($this->_request['hours_done']);

        $allowed_hrs = floatval($this->_request['allowed_hrs']);

        $extra_hours = floatval($this->_request['extra_hours']);

        $hour_rate = floatval($this->_request['hour_rate']);

        $extra_hours_charge = floatval($this->_request['extra_hours_charge']);

        $start_km = floatval($this->_request['start_km']);

        $end_km = floatval($this->_request['end_km']);

        $kms_done = floatval($this->_request['kms_done']);

        $allowed_kms = floatval($this->_request['allowed_kms']);

        $extra_kms = floatval($this->_request['extra_kms']);

        $km_rate = floatval($this->_request['km_rate']);

        $extra_kms_charge = floatval($this->_request['extra_kms_charge']);

        $extras = floatval($this->_request['extras']);

        $driver = floatval($this->_request['driver']);

        $base_rate = floatval($this->_request['base_rate']);

        $total_ex_tax = floatval($this->_request['total_ex_tax']);

        $tax_rate = floatval($this->_request['tax_rate']);

        $tax = floatval($this->_request['tax']);

        $sub_total = floatval($this->_request['sub_total']);

        try {

            try {

                $query = '';

                if ($tour_type == '1')

                    $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',

				pickup_date='$pickup_date',pickup_time='$pickup_time',

				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',allowed_hrs='$allowed_hrs',

				extra_hours='$extra_hours',hour_rate='$hour_rate',extra_hours_charge='$extra_hours_charge',

				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',

				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',

				extras='$extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',

				tax_rate='$tax_rate',tax='$tax',

				sub_total='$sub_total' where id='$invoice_id'";

                else

                    $query = "UPDATE operator_invoices SET rate_id='$rate_id',package_name='$package_name',

				pickup_date='$pickup_date',pickup_time='$pickup_time',

				drop_date='$drop_date',drop_time='$drop_time',days_done='$days_done',hours_done='$hours_done',

				start_km='$start_km',end_km='$end_km',kms_done='$kms_done',allowed_kms='$allowed_kms',

				extra_kms='$extra_kms',km_rate='$km_rate',extra_kms_charge='$extra_kms_charge',

				extras='$extras',driver='$driver',base_rate='$base_rate',total_ex_tax='$total_ex_tax',

				tax_rate='$tax_rate',tax='$tax',

				sub_total='$sub_total' where id='$invoice_id'";

                mysqli_query($this->db, $query);

                if (! mysqli_error($this->db)) {

                    mysqli_query($this->db, "UPDATE bookings set op_invoice_amount = '$sub_total', operator_package = '$package_name' where op_invoice_id = '$invoice_id'");

                    $response = array(

                        'message' => 'Operator Invoice updated successfully'

                    );

                    $success = array(

                        'success' => "1",

                        "error" => "",

                        "response" => $response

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

    private function getOperatorInvoiceReport()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

		$date_type = $this->_request['date_type'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'] . " 23:59:59";

        $operator_id = $this->_request['operator_id'];

        $company_id = $this->_request['company_id'];

        $query = "SELECT b.id, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, 

            b.driver_name, b.driver_contact, b.ass_code, i.pickup_date, i.pickup_time, i.drop_date, 

            i.drop_time, i.start_km, i.end_km, i.extras, i.total `reimbursement_amount`, 

            tt.name `taxi_type`, tm.name `taxi_model_name`, b.taxi_reg_no, os.package_name, 

            os.recorded_base_package, os.recorded_extra_kms_charge, os.recorded_extra_hours_charge, 

            os.recorded_driver_allowance, os.recorded_fuel_charge, os.bill_amount, 

            os.system_operator_amount, os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 

            b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, os.kkc, os.sbc, 

            os.tds, os.operator_bill_date, o.gst_id, i.created, a.corporate_name, b.tour_type, 

            c.name `city_name`, b.billing_entity

            from bookings `b` 

            inner join admins `a` ON a.id = b.admin_id

            inner join taxi_types `tt` on b.taxi_type_id = tt.id 

                    left join cities `c` on c.id = b.city_id

            left join operator_self_invoices `os` on os.booking_id = b.id 

            left join operators `o` on b.operator_id = o.id 

            inner join invoice `i` on b.invoice_id = i.id 

            where  b.is_deleted = 0 and os.operator_bill_date between '$from_date' and '$to_date'";

		if($date_type == 'booking_date')

			$query .= "b.booking_date between  '$from_date' and '$to_date'";

		if($date_type == 'pickup_date')

			$query .= "b.pickup_datetime between  '$from_date' and '$to_date'";

		if($date_type == 'client_bill_date')

			$query .= "bill.created_at  '$from_date' and '$to_date'";

		switch($date_type)

		{

			case 'booking_date':

			{

                            $query = "SELECT b.id, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, 

                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, 

                                b.drop_location, b.driver_name, b.driver_contact, 

                                DATE(b.pickup_datetime) `booking_pickup_date`, 

                                TIME(b.pickup_datetime) `booking_pickup_time`, i.pickup_date, i.pickup_time, 

                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 

                                i.total `reimbursement_amount`, tt.name `taxi_type`, os.package_name, 

                                os.recorded_base_package, os.recorded_extra_kms_charge, 

                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 

                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 

                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 

                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, 

                                os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, 

                                i.created, bills.bill_reference_no, bills.created_at, a.corporate_name, 

                                b.tour_type, c.name `city_name`, b.billing_entity

				from bookings `b` 

				inner join admins `a` ON a.id = b.admin_id

				inner join taxi_types `tt` on b.taxi_type_id = tt.id 

				left join cities `c` on c.id = b.city_id

				left join taxi_models `tm` on tm.id = b.taxi_model_id 

				left join operator_self_invoices `os` on os.booking_id = b.id 

				left join operators `o` on b.operator_id = o.id 

				left join invoice `i` on b.invoice_id = i.id 

				left join bills on i.bill_id = bills.id 

				where  b.is_deleted = 0 and b.status_user !=2 and b.status_employee !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and b.booking_date between '$from_date' and '$to_date'";

				break;

			}

			case 'pickup_date':

			{

                            $query = "SELECT b.id, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, 

                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, 

                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 

                                TIME(b.pickup_datetime) `booking_pickup_time`, i.pickup_date, i.pickup_time, 

                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 

                                i.total `reimbursement_amount`, tt.name `taxi_type`, os.package_name, 

                                os.recorded_base_package, os.recorded_extra_kms_charge, 

                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 

                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 

                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 

                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, 

                                os.basic_service_tax, os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, 

                                i.created, bills.bill_reference_no, bills.created_at, a.corporate_name, 

                                b.tour_type, c.name `city_name`, b.billing_entity

				from bookings `b` 

				inner join admins `a` ON a.id = b.admin_id

				inner join taxi_types `tt` on b.taxi_type_id = tt.id 

				left join cities `c` on c.id = b.city_id

				left join taxi_models `tm` on tm.id = b.taxi_model_id 

				left join operator_self_invoices `os` on os.booking_id = b.id 

				left join operators `o` on b.operator_id = o.id 

				left join invoice `i` on b.invoice_id = i.id 

				left join bills on i.bill_id = bills.id 

				where  b.is_deleted = 0 and b.status_user !=2 and b.status_employee !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and b.pickup_datetime between '$from_date' and '$to_date'";

				break;

			}

			case 'client_bill_date':

			{

                            $query = "SELECT b.id, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, 

                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, 

                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 

                                TIME(b.pickup_datetime) `booking_pickup_time`, i.pickup_date, i.pickup_time, 

                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 

                                i.total `reimbursement_amount`, tt.name `taxi_type`, os.package_name, 

                                os.recorded_base_package, os.recorded_extra_kms_charge, 

                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 

                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 

                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 

                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, 

                                os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, i.created, 

                                bills.bill_reference_no, bills.created_at, a.corporate_name, b.tour_type, 

                                c.name `city_name`, b.billing_entity

				from bookings `b` 

				inner join admins `a` ON a.id = b.admin_id

				inner join taxi_types `tt` on b.taxi_type_id = tt.id 

				left join cities `c` on c.id = b.city_id

				left join taxi_models `tm` on tm.id = b.taxi_model_id 

				left join operator_self_invoices `os` on os.booking_id = b.id 

				left join operators `o` on b.operator_id = o.id 

				inner join invoice `i` on b.invoice_id = i.id 

				inner join bills on i.bill_id = bills.id 

				where  b.is_deleted = 0 and  b.status_user !=2 b.status_employee !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and bills.created_at between '$from_date' and '$to_date'";

				break;

			}

			case 'operator_bill_date':

			{

                            $query = "SELECT b.id, b.ass_code, b.taxi_reg_no, tm.name `taxi_model_name`, 

                                b.duty_slip, b.reference_no, b.booking_date, b.pickup_location, b.drop_location, 

                                b.driver_name, b.driver_contact, DATE(b.pickup_datetime) `booking_pickup_date`, 

                                TIME(b.pickup_datetime) `booking_pickup_time`, i.pickup_date, i.pickup_time, 

                                i.drop_date, i.drop_time, i.start_km, i.end_km, i.extras, 

                                i.total `reimbursement_amount`, tt.name `taxi_type`, os.package_name, 

                                os.recorded_base_package, os.recorded_extra_kms_charge, 

                                os.recorded_extra_hours_charge, os.recorded_driver_allowance, 

                                os.recorded_fuel_charge, os.bill_amount, os.system_operator_amount, 

                                os.comment_level_2, os.adjustment_level_2, os.amount_payable_level_2, 

                                b.operator_name,  os.bill_number, os.igst, os.cgst, os.sgst, os.basic_service_tax, 

                                os.kkc, os.sbc, os.tds, os.operator_bill_date, o.gst_id, i.created, 

                                bills.bill_reference_no, bills.created_at, a.corporate_name, b.tour_type, 

                                c.name `city_name`, b.billing_entity

				from bookings `b` 

				inner join admins `a` ON a.id = b.admin_id

				inner join taxi_types `tt` on b.taxi_type_id = tt.id 

				left join cities `c` on c.id = b.city_id

				left join taxi_models `tm` on tm.id = b.taxi_model_id 

				left join operator_self_invoices `os` on os.booking_id = b.id 

				left join operators `o` on b.operator_id = o.id 

				inner join invoice `i` on b.invoice_id = i.id 

				left join bills on i.bill_id = bills.id where  b.is_deleted = 0 and  b.status_user !=2 and b.status_employee !=2 and b.status_auth1 != 2 and b.status_auth2 !=2 and b.status_auth_taxivaxi != 2 and os.operator_bill_date between '$from_date' and '$to_date'";

				break;

			}

		}

        if ($operator_id != 'all')

            $query .= " AND b.operator_id = '$operator_id'";

        if ($company_id != 'all')

            $query .= " AND b.admin_id = '$company_id'";

        $query .= " ORDER BY b.id";

        /*

         * $response = array('success' => "0", 'error' => $query);

         * $this->response($this->json($response),200);

         */

        $sql = mysqli_query($this->db, $query);

        $result = array();

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            $rlt2['Booking ID'] = $rlt['reference_no'];

            $rlt2['Client Name'] = $rlt['corporate_name'];

            $rlt2['Billing Entity'] = $rlt['billing_entity'];

            $rlt2['Assessment Code'] = $rlt['ass_code'];

            if($rlt['city_name'])

            	$rlt2['City'] = $rlt['city_name'];

            else

            	$rlt2['City'] = 'NA';

            $rlt2['Tour Type'] = 'NA';

        	switch($rlt['tour_type'])

        	{

        		case '0':

        		{

        			$rlt2['Tour Type'] = 'Radio';

        			break;

        		}

        		case '1':

        		{

        			$rlt2['Tour Type'] = 'Local';

        			break;

        		}

        		case '2':

        		{

        			$rlt2['Tour Type'] = 'Outstation';

        			break;

        		}

        	}

            $rlt2['Pickup Location'] = $rlt['pickup_location'];

            $rlt2['Drop Location'] = $rlt['drop_location'];

            $rlt2['Booking Date'] = date('Y-m-d', strtotime($rlt['booking_date']));

            $rlt2['Booking Time'] = date('H:i', strtotime($rlt['booking_date']));

            if($rlt['invoice_id'])

            {

				$rlt2['Pickup Date'] = date('Y-m-d', strtotime($rlt['pickup_date']));

           		$rlt2['Pickup Time'] = $rlt['pickup_time'];

            	$rlt2['Drop Date'] = date('Y-m-d', strtotime($rlt['drop_date']));

            	$rlt2['Drop Time'] = $rlt['drop_time'];

			}

           	else

           	{

				$rlt2['Pickup Date'] = date('Y-m-d', strtotime($rlt['booking_pickup_date']));

           		$rlt2['Pickup Time'] = $rlt['booking_pickup_time'];

            	$rlt2['Drop Date'] = 'NA';

            	$rlt2['Drop Time'] = 'NA';

			}

            $rlt2['Duty Slip'] = $rlt['duty_slip'];

            $rlt2['Start Km'] = $rlt['start_km'];

            $rlt2['End Km'] = $rlt['end_km'];

            $rlt2['Others'] = $rlt['extras'];

            $rlt2['Taxi Type'] = $rlt['taxi_type'];

            $rlt2['Package Name'] = $rlt['package_name'];

            $rlt2['Reimbursement Amount'] = $rlt['reimbursement_amount'];

            $rlt2['Recorded Base Package'] = $rlt['recorded_base_package'];

            $rlt2['Recorded Extra Km Charge'] = $rlt['recorded_extra_kms_charge'];

            $rlt2['Recorded Extra Hour Charge'] = $rlt['recorded_extra_hours_charge'];

            $rlt2['Recorded Driver Allowance'] = $rlt['recorded_driver_allowance'];

            $rlt2['Recorded Fuel Charge'] = $rlt['recorded_fuel_charge'];

            $rlt2['Recorded Bill Amount'] = $rlt['bill_amount'];

            $rlt2['System Bill Amount'] = $rlt['system_operator_amount'];

            $rlt2['Comment'] = $rlt['comment_level_2'];

            $rlt2['Adjustment Amount'] = $rlt['adjustment_level_2'];

            $rlt2['Amount Payable'] = $rlt['amount_payable_level_2'];

            $rlt2['Operator Name'] = $rlt['operator_name'];

            $rlt2['Driver Name'] = $rlt['driver_name'];

            $rlt2['Drive Contact'] = $rlt['driver_contact'];

            $rlt2['Taxi Model'] = $rlt['taxi_model_name'];

            $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];

            $rlt2['Operator Bill Number'] = $rlt['bill_number'];

            $rlt2['IGST'] = $rlt['igst'];

            $rlt2['CGST'] = $rlt['cgst'];

            $rlt2['SGST'] = $rlt['sgst'];

            /*$rlt2['Basic Service Tax'] = $rlt['basic_service_tax'];

            $rlt2['KKC'] = $rlt['kkc'];

            $rlt2['SBC'] = $rlt['sbc'];*/

            $rlt2['TDS'] = $rlt['tds'];

            if($rlt['invoice_id'])

            {

				$rlt2['Operator Bill Date'] = date('Y-m-d', strtotime($rlt['operator_bill_date']));

            	$rlt2['GST ID'] = $rlt['gst_id'];

            	$rlt2['Company Invoice Created'] = $rlt['created'];

            	$rlt2['Client Bill ID'] = $rlt['bill_reference_no'];

				$rlt2['Client Bill Date'] = date('Y-m-d', strtotime($rlt['created_at']));

			}

            else

            {

				$rlt2['Operator Bill Date'] = 'NA';

            	$rlt2['GST ID'] = $rlt['gst_id'];

            	$rlt2['Company Invoice Created'] = 'NA';

            	$rlt2['Client Bill ID'] = 'NA';

				$rlt2['Client Bill Date'] = 'NA';

			}	

            array_push($result, $rlt2);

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

    private function getCityId($city_name)

    {

        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");

        if (mysqli_num_rows($sql) > 0) {

            $res = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $city_id = $res['id'];

            return $city_id;

        }

        return 0;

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

            $sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id`, al.name `admin_name` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");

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

    public function checkEmployee($token_id)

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

    public function checkAuthone($token_id)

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

    public function checkAuthtwo($token_id)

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

    public function checkTaxivaxiAdmin($token_id)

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

    public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)

    {

        $output_path = getcwd();

        $pos = strrpos($output_path, "/api");

        $output_path = substr($output_path, 0, $pos + 1);

        if ($image_name)

            $img_name = $image_name . "." . $image_ext;

        else

            $img_name = time() . "." . $image_ext;

		$output_path = $_SERVER['DOCUMENT_ROOT']."images/" . $folder_name . "/" . $img_name;

        // $output_path .= "images / ".$folder_name." / ".$img_name;

        $output = base64_to_image($base64_string, $output_path);

        return $img_name; // return image name to save in database

    }

    // Generate Password

    private function randomPassword()

    {

        $alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";

        $pass = array(); // remember to declare $pass as an array

        $alphaLength = strlen($alphabet) - 1; // put the length - 1 in cache

        for ($i = 0; $i < 8; $i ++) {

            $n = rand(0, $alphaLength);

            $pass[] = $alphabet[$n];

        }

        return implode($pass); // turn the array into a string

    }

    private function getAllCodes()

    {

        $token_id = $this->_request['access_token'];

        // $employee_id = $this->checkEmployee($token_id);

        $admin_id = $this->_request['admin_id'];

        $user_type = $this->_request['user_type'];

        try {

            $query = '';

            if ($user_type == 'cadmin')

                $query = "select * from assessment_codes where admin_id='$admin_id' ORDER BY is_active desc";

            else

                $query = "select * from assessment_codes where admin_id='$admin_id' and is_active = 1 and to_date > now()";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $rlt['code_desc'] = $this->clean($rlt['code_desc']);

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

    private function getCodeDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth = $this->checkAdmin($token_id);

        $admin_id = $auth['admin_id'];

        $assessment_id = $this->_request['assessment_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT * from assessment_codes where id = '$assessment_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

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

    private function editAssessmentCode()

    {

        $token_id = $this->_request['access_token'];

        $auth = $this->checkAdmin($token_id);

        $admin_id = $auth['admin_id'];

        $assessment_id = $this->_request['assessment_id'];

        $code_desc = $this->_request['code_desc'];

        $assessment_code = $this->_request['assessment_code'];

        $from_date = $this->_request['from_date'];

        $to_date = $this->_request['to_date'];

        $is_active = $this->_request['is_active'];

        try {

            mysqli_query($this->db, "UPDATE assessment_codes set code_desc = '$code_desc', assessment_code = '$assessment_code' ,from_date = '$from_date',to_date = '$to_date',is_active = '$is_active' WHERE id = '$assessment_id'");

            if (! mysqli_error($this->db)) {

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

    private function getTourPackageSuggestion() // In case of Local Taxi

    {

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

    private function addTaxiComment()

    {

        $access_token = $this->_request['access_token'];

        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

        $booking_id = $this->_request['booking_id'];

        $comment = mysqli_escape_string($this->db, $this->_request['comment']);

        mysqli_query($this->db, "INSERT INTO taxivaxi_taxi_booking_comments (taxivaxi_user_id,booking_id,comment) VALUES ('$taxivaxi_user_id','$booking_id','$comment')");

        $comment_id = mysqli_insert_id($this->db);

        if (! $comment_id) {

            $this->sendErrorResponse(mysqli_error($this->db));

        } else {

            $this->sendSuccessResponse('response', array(), "Comment Added Successfully", $access_token);

        }

    }

    private function getRunningTrips()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        // echo $driver_id; die;

        try {

            $sql = mysqli_query($this->db, "SELECT b.id `booking_id` , b.reference_no, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.operator_contact, b.pickup_datetime, b.pickup_location, td.start_location, b.drop_location, td.end_location,td.driver_start_time, td.trip_status, td.track_url, td.start_otp, td.end_otp, b.tour_type, c.name `city_name`, r.package_name from bookings `b` inner join trip_details `td` on td.booking_id = b.id inner join rates `r` on b.rate_id = r.id inner join cities `c` on b.city_id = c.id inner join operator_drivers `d` on d.driver_contact = b.driver_contact where  b.is_deleted = 0 and td.trip_status in ('Driver Started','Reached to Pickup','Trip Started') order by td.driver_start_time desc");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['booking_id'];

                    switch ($rlt['tour_type']) {

                        case 1:

                            {

                                $rlt['tour_type'] = "Local";

                                break;

                            }

                        case 2:

                            {

                                $rlt['tour_type'] = "Outstation";

                                break;

                            }

                    }

                    $passengers = array();

                    $sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");

                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {

                        $passengers[] = $rltp;

                    }

                    $rlt['Passengers'] = $passengers;

                    $result[] = $rlt;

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

    private function sendSMSTaxiVaxi()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $sms_template_id = $this->_request['sms_template_id'];

        $pickup_location = $this->_request['pickup_location'];

        $drop_location = $this->_request['drop_location'];

        $pickup_datetime = $this->_request['pickup_datetime'];

        $passenger_name = $this->_request['passenger_name'];

        $passenger_contact = $this->_request['passenger_contact'];

        $driver_name = $this->_request['driver_name'];

        $driver_contact = $this->_request['driver_contact'];

        $taxi_model = $this->_request['taxi_model'];

        $taxi_reg_no = $this->_request['taxi_reg_no'];

        $taxivaxi_contact_name = $this->_request['taxivaxi_contact_name'];

        $taxivaxi_number = $this->_request['taxivaxi_number'];

        // $pickup_datetime = $pickup_date." ".$pickup_time;

        $pickup_datetime = date("d M Y H:i", strtotime($pickup_datetime));

        $query = "SELECT * from sms_templates where id = '$sms_template_id'";

        $sql = mysqli_query($this->db, $query);

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $sms_content = $rlt['content'];

        // $this->sendErrorResponse($sms_content);

        $passenger_names = explode(',', $passenger_name);

        $passenger_contacts = explode(',', $passenger_contact);

        $count = sizeof($passenger_contacts);

        $sms_nodes = array();

        for ($i = 0; $i < $count; $i ++) {

            $passenger_name = $passenger_names[$i];

            

            $m = "Dear $passenger_name,\n\nThe car and driver has been allocated to your booking with Id $booking_id. The details are:\n\nPickup: $pickup_location on $pickup_datetime\nDrop: $drop_location\nCar: $taxi_model ($taxi_reg_no)\nDriver: $driver_name ($driver_contact)\n\nFor any assistance, please call us at $taxivaxi_number\n\nRegards\nTaxiVaxi Corporate";

            // echo $m; die;

            $data['msg'] = $m;

            $data['contact_no'] = $passenger_contacts[$i];

            sendESMS($data['contact_no'], $m);

            // $sms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

        }

        

        $this->sendSuccessResponse('', null, 'Messages Sent Successfully', $token_id);

    }

    private function getDistance()

    {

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

    private function getTaxiInvoicesSumAmountByType()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        
        $filter_by = $this->_request['filter_by'];
        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $booking_company_id = $this->_request['booking_company_id'];


        if (empty($type))

            $type = 1;

        $query = "select SUM(i.sub_total) as 'inv_total_sub', SUM(i.taxivaxi_tax_charge) as 'inv_total_gst' , SUM(i.taxivaxi_charge) as 'inv_total_mgmt', SUM(i.driver) as 'inv_total_driver' from invoice `i` 
        left join bookings b on b.id = i.booking_id
        where i.status ='$type'";

        if($type == '3')

            $query = "select SUM(i.sub_total) as 'inv_total_sub', SUM(i.taxivaxi_tax_charge) as 'inv_total_gst' , SUM(i.taxivaxi_charge) as 'inv_total_mgmt', SUM(i.driver) as 'inv_total_driver' from invoice `i`
            left join bookings b on b.id = i.booking_id
            where i.status in (3,7)";

        if($type == '100')

            $query = "select SUM(i.sub_total) as 'inv_total_sub', SUM(i.taxivaxi_tax_charge) as 'inv_total_gst' , SUM(i.taxivaxi_charge) as 'inv_total_mgmt', SUM(i.driver) as 'inv_total_driver' from invoice `i` 
            left join bookings b on b.id = i.booking_id
            where i.status in (1,2,3,6,7)";
            
       
            
            if ($filter_by == '0') {
    
                if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                    $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
                
            } elseif ($filter_by == '1') {
                
                    if ($download_from_date == date('Y-m-d',strtotime($download_to_date))) {} else
                
                        $query .= " AND b.pickup_datetime between '$download_from_date' and '$download_to_date'";
                
            } 
                
                           
            

                        
            if (! empty($booking_company_id)) {
                
                $query .= " AND b.admin_id = '$booking_company_id'";
                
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

                    'sum_amount' => $result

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

    private function addTaxiBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $status_booking_id = $this->_request['status_booking_id'];

        $booking_status = mysqli_real_escape_string($this->db, $this->_request['booking_status']);
        $remark_category = isset($this->_request['remark_category']) ? $this->_request['remark_category'] : '';
        $remark_category = mysqli_real_escape_string($this->db, $remark_category);

        $hod_sql = mysqli_query($this->db, "SELECT is_taxi_hod from taxivaxi_admins where id = '$admin_id' LIMIT 1");
        $hod_user = $hod_sql ? mysqli_fetch_array($hod_sql, MYSQLI_ASSOC) : array();
        if (!empty($hod_user) && $hod_user['is_taxi_hod'] == '1') {
            $remark_category = 'HOD Remarks';
        }

        if ($remark_category == 'HOD Remarks') {
            if (empty($hod_user) || $hod_user['is_taxi_hod'] != '1') {
                $response = array(
                    'success' => "0",
                    'error' => 'Only Taxi HOD can add HOD Remarks'
                );
                $this->response($this->json($response), 200);
                return;
            }
        }

        $has_remark_category_column = $this->hasTableColumnBus('taxi_booking_tracking_status', 'remark_category');

        if ($remark_category != '' && $has_remark_category_column) {
            mysqli_query($this->db, "INSERT INTO taxi_booking_tracking_status (tracking_status,remark_category,booking_id,user_id,status_date) VALUES ('$booking_status','$remark_category','$status_booking_id','$admin_id',NOW())");
        } else {
            mysqli_query($this->db, "INSERT INTO taxi_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");
        }

        $booking_status_id = mysqli_insert_id($this->db);

        if (! $booking_status_id) {

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db)

            );

            $this->response($this->json($response), 200);

        } else {

            $response = array(

                'success' => "1",

                'error' => 'Status Added Successfully'

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getTaxiBookingTrackingStatus()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))

            $type = 0;

        $query = "select tbts.*,ta.username from taxi_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";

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

                    'Trackings' => $result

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

    private function getTaxiBookingTrackingStatusByID()

    {

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $booking_id = $this->_request['booking_id'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))

            $type = 0;

        $remarkCategorySelect = $this->hasTableColumnBus('taxi_booking_tracking_status', 'remark_category') ? "tbts.remark_category" : "'' AS remark_category";

        $query = "select tbts.*,$remarkCategorySelect,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from taxi_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id 

        left join taxivaxi_admins `tb` ON tbts.assigned_by = tb.id 

        left join taxivaxi_admins `tc` ON tbts.assigned_to = tc.id

        where tbts.booking_id = '$booking_id' ORDER BY tbts.status_date DESC,tbts.id DESC";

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

                    'Trackings' => $result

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

                    'error' => $query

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

	private function addTaxiBookingAssignTo()

    {

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $booking_status = $this->_request['booking_status'];

        $agent_id = $this->_request['agent_id'];

        mysqli_query($this->db, "INSERT INTO taxi_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by,assigned_to,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");

        $booking_status_id = mysqli_insert_id($this->db);

        if($agent_id)

        mysqli_query($this->db, "UPDATE bookings set assigned_by = '$admin_id', assigned_to = '$agent_id'where id = '$booking_id'");

        if (! $booking_status_id) {

            $response = array(

                'success' => "0",

                'error' => mysqli_error($this->db)

            );

            $this->response($this->json($response), 200);

        } else {

            $response = array(

                'success' => "1",

                'error' => 'Status Added Successfully'

            );

            $this->response($this->json($response), 200);

        }

    }

    private function getAllAgentsByAccessType(){

        $token_id = $this->_request['access_token'];

        $type = $this->_request['type'];

        $booking_id = $this->_request['booking_id'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (empty($type))

            $type = 0;

        $query = "";

        switch($type)

        {

            case 'taxi':

                {

                    $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_taxi_booking_access = 1) AND status = 1";

                    break;

                }

            case 'bus':

                {

                    $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_bus_booking_access = 1) AND status = 1";

                    break;

                }

            case 'train':

                {

                    $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_train_booking_access = 1) AND status = 1";

                    break;

                }

            case 'flight':

                {

                    $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_flight_booking_access = 1) AND status = 1";

                    break;

                }

            case 'hotel':

                {

                    $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_hotel_booking_access = 1) AND status = 1";

                    break;

                }

            default:

            {

                $query = "select id,username from taxivaxi_admins where (is_super_admin = 1 OR has_taxi_booking_access = 1) AND status = 1";

                break;

            }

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

                    'Agents' => $result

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

                    'error' => $query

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

    private function getDistinctLocation()

    {

        $user_id = $this->_request['user_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT DISTINCT b.pickup_location,b.drop_location from user_bookings `ub`

										INNER JOIN bookings `b` ON b.id = ub.booking_id

										WHERE ub.user_id = '$user_id'");

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                $result2 = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    array_push($result, $rlt['pickup_location']);

                    array_push($result2, $rlt['drop_location']);

                }

                $result = array(

                    'access_token' => $token_id,

                    'pickup_location' => $result,

                    'drop_location' => $result2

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

    private function taxivaxiApproveforBilling()

    {

        $token_id = $this->_request['access_token'];

        $invoice_raw=$this->_request['invoice_id'];

        if (is_array($invoice_raw)) {

            $invoice_ids = explode(",", $invoice_raw[0]);

        } else {

            $invoice_ids = explode(",", $invoice_raw);

        }

        $invoice_ids = array_filter(array_map('trim', $invoice_ids));

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $approval_comment = $this->_request['approval_comment'];

        $proof_of_approval = $this->_request['proof_of_approval'];

        foreach($invoice_ids as $invoice_id){

        $query = mysqli_query($this->db, "UPDATE invoice SET previous_status=1, status=6, "

                . "accepted_by='Spoc', spoc_accept_time=now(), proof_of_approval = '$proof_of_approval', "

                . "approval_comment = '$approval_comment', invoice_approved_by = '$auth_id' "

                . "WHERE id = $invoice_id");

        if(mysqli_error($this->db))

        {

            $this->sendErrorResponse(mysqli_error($this->db));

        }

        //Update Duty Slip Status

        mysqli_query($this->db, "UPDATE bookings `b` INNER JOIN invoice `i` ON b.invoice_id = i.id SET b.duty_slip_status = 5 WHERE b.invoice_id = '$invoice_id' AND b.duty_slip_status = 4");

        //Update Duty Slip Log Table

        mysqli_query($this->db,"UPDATE duty_slip_log `dsl` INNER JOIN bookings `b` ON dsl.booking_id = b.id INNER JOIN invoice `i` ON i.booking_id = b.id SET dsl.client_approval_done_by = '$auth_id', dsl.client_approval_done_date=NOW() WHERE i.id = '$invoice_id' AND b.duty_slip_status = 4");

        $q = "SELECT i.booking_id from invoice `i` inner join bookings `b` on i.booking_id = b.id inner join user_bookings `ub` on ub.booking_id = b.id  where i.status = 1 order by i.booking_id";

        $sql = mysqli_query($this->db, $q);

             $pending_invoices = array();

        if (mysqli_num_rows($sql) > 0) {

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $pending_invoices[] = $rlt['booking_id'];

            }

        }

        }

        $success = array('success' => "1", "error" => "", "response" => array('message' => "Success", 'PendingInvoices' => $pending_invoices )  );

        $this->response($this->json($success), 200);

    }

    private function getTaxiBookingVoucherDetails(){

        try{

            $token_id = $this->_request['access_token'];

            $booking_id = $this->_request['booking_id'];

            $admin_id = $this->checkTaxivaxiAdmin($token_id);

            $sql=mysqli_query($this->db,"select reference_no from bookings where  is_deleted = 0 and id='$booking_id'");

            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

            $reference_no=$rlt['reference_no'];

            $query = "select v.*,op.operator_name, "

                . "v.vendor_name `voucher_vendor_name`, ta.username as `raised_by_name` , td.username as `voucher_approved_by_name` , "

                . "tb.username as `account_approved_by_name` , tc.username as `approved_level2_by_name` , te.username as `voucher_paid_name` , "

                . "tf.username as `voucher_reject_name` , tg.username as `voucher_delete_name` from vendor_payment_voucher `v` "

                . "left join operators `op` ON v.vendor_id = op.id left join taxivaxi_admins `ta` ON v.voucher_created_by = ta.id "

                . "left join taxivaxi_admins `tb` ON v.voucher_account_approved_by = tb.id left join taxivaxi_admins `tc` "

                . "ON v.voucher_approved_level2_by = tc.id left join taxivaxi_admins `td` ON v.voucher_approved_by = td.id "

                . "left join taxivaxi_admins `te` ON v.voucher_paid_by = te.id  left join taxivaxi_admins `tf` ON v.voucher_reject_by = tf.id "

                . "left join taxivaxi_admins `tg` ON v.voucher_delete_by = tg.id "

                . "left join water_bottle_vendors `wbv` ON v.vendor_id = wbv.id "

                . "left join meal_vendors `mv` ON v.vendor_id = mv.id "

                . "left join bus_vendors `b` ON v.vendor_id = b.id "

                . "left join flight_vendors `f` ON v.vendor_id = f.id "

                . "left join train_vendors `t` ON v.vendor_id = t.id "

                . "left join hotels `h` ON v.vendor_id = h.id where v.remarks like '%$reference_no%' order by v.id desc";

             $result=array();

            $sqlt=mysqli_query($this->db,$query);

            while($rltt=mysqli_fetch_array($sqlt,MYSQLI_ASSOC)){

                $result[]=$rltt;

            }

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 200);

        }

    }

    private function calculateHoursDone($pickup_datetime,$drop_datetime){

        $pick_datetime= new DateTime($pickup_datetime); 

        $d_datetime= new DateTime($drop_datetime); 

        $interval= $pick_datetime->diff($d_datetime); // get difference between two dates

        $total_hours = $interval->h; 

        $total_minutes = $interval->i; 

        $total_hours += $interval->days * 24; 

        $hours_done = sprintf('%d.%02d', $total_hours, $total_minutes);

        return $hours_done;

    }

    private function calculate_extra_hour($hours_done,$allowed_hrs){

        if ($hours_done > $allowed_hrs) {

            $diff_hours = $hours_done - $allowed_hrs;

            $extra_hours = ceil(abs(number_format($diff_hours, 2)));

        } else {

            $extra_hours = 0;

        }

        return $extra_hours;

    }

    private function calculate_extra_kms($kms_done,$allowed_kms){

        if ($kms_done > $allowed_kms) {

            $extra_kms = $kms_done - $allowed_kms;

        } else {

            $extra_kms = 0;

        }

        return $extra_kms;

    }

    private function calculate_driver_allowance($pickup_time,$drop_time,$night_start_hour,$night_end_hour,$night_rate){

        $driver_night_done=0;

        $pick_hour = (int) explode(":", $pickup_time)[0];

        $drop_hour = (int) explode(":", $drop_time)[0];

        if($hours_done_float >= 14){

            $driver_night_done=2;

        }else if (($pick_hour >= $night_start_hour || $pick_hour <= $night_end_hour && $hours_done < 14) || ($drop_hour >= $night_start_hour || $drop_hour <= $night_end_hour && $hours_done < 14)){

            $driver_night_done=$driver_night_done+1;

        }

        if(($pick_hour < 7 || $pick_hour >= 22) && ($drop_hour < 7 || $drop_hour >= 22)){

			$driver=$night_rate * 2;

		}  else if(($pick_hour < 7 || $pick_hour >= 22) || ($drop_hour < 7 || $drop_hour >= 22)) {

            $driver=$night_rate;

		} else {

			$driver=0;

		}

        return $driver;

    }

    private function sendErrorResponse($error_msg)

    {

        $response = array(

            'success' => "0",

            'error' => $error_msg

        );

        $this->response($this->json($response), 200);

    }

    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)

    {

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

    private function sendAsyncSMS()

    {

        $msg = $this->_request['msg'];

        $contact_no = $this->_request['contact_no'];

        $sms_sender_id = $this->_request['sms_sender_id'];

        sendSMS($contact_no, $msg, $sms_sender_id);

    }

    private function getTaxiInvoiceCommentLog($booking_id)

    {

            $query = "SELECT * FROM taxi_invoice_comment_log WHERE booking_id = '$booking_id'";

            $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 

        {

            $logs = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

            {

            }

        }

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

    private function getEmailContentData($admin_id, $service_type = '', $billing_entity = '')
    {
        $billing_entity_id = 0;
    
        if (!empty($billing_entity)) {
            $sql = mysqli_query($this->db,"
                SELECT id
                FROM billing_entities
                WHERE entity_name='$billing_entity'
                AND admin_id='$admin_id'
                LIMIT 1
            ");
    
            if (mysqli_num_rows($sql) > 0) {
                $billing_entity_id = mysqli_fetch_assoc($sql)['id'];
            }
        }
    
        // 1. Billing Entity + Service Type
        if ($billing_entity_id > 0) {
            $query = "
                SELECT *, from_email_name AS short_name
                FROM admin_email_customize
                WHERE billing_entity_id='$billing_entity_id'
                AND service_type='$service_type'
                AND admin_id='$admin_id'
                LIMIT 1";
                
            $result = mysqli_query($this->db, $query);
    
            if (mysqli_num_rows($result) > 0) {
                return mysqli_fetch_assoc($result);
            }
        }
    
        // 2. Admin + Service Type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='$admin_id'
            AND service_type='$service_type'
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 3. Admin + Blank Service Type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='$admin_id'
            AND service_type=''
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 4. Default (admin_id = 0)
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='0'
            AND service_type='$service_type'
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        if (mysqli_num_rows($result) > 0) {
            return mysqli_fetch_assoc($result);
        }
    
        // 5. Default blank service type
        $query = "
            SELECT *, from_email_name AS short_name
            FROM admin_email_customize
            WHERE admin_id='0'
            AND service_type=''
            LIMIT 1";
    
        $result = mysqli_query($this->db, $query);
    
        return mysqli_fetch_assoc($result);
    }

    private function uploadtaxibookingemail()

    {

        $booking_id = $this->_request['booking_id'];

        $booking_email = $this->_request['booking_email'];

        mysqli_query($this->db, "UPDATE bookings set booking_email = '$booking_email' where id = '$booking_id'");

        if (!mysqli_error($this->db)) {

            mysqli_query($this->db, "INSERT INTO taxi_booking_edit_log(booking_id, booking_email) VALUES ('$booking_id','$booking_email')");

            $result = array('access_token' => $token_id, 'message' => 'Booking Eamil Upload Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }

    }

    private function updateTaxiCompanyDetails()

    {

        $token_id = $this->_request['access_token'];

        $booking_id = $this->_request['booking_id'];

        $admin_id = $this->_request['admin_id'];

        $billing_entity = $this->_request['billing_entity'];
        
        $billing_entity_id = $this->_request['billing_entity_id'];

        $user_id = $this->_request['user_id'];

            $sqluser = mysqli_query($this->db, "SELECT * from users where id = '$user_id'");

            if (mysqli_num_rows($sqluser) > 0) {

                $rltuser = mysqli_fetch_array($sqluser, MYSQLI_ASSOC);

                $group_id = $rltuser['group_id'];

                $subgroup_id = $rltuser['subgroup_id'];

            }

        mysqli_query($this->db, "UPDATE bookings set admin_id = '$admin_id',billing_entity='$billing_entity',billing_entity_id='$billing_entity_id',group_id='$group_id',subgroup_id='$subgroup_id' where id = '$booking_id'");

        mysqli_query($this->db, " UPDATE user_bookings set admin_id = '$admin_id',user_id = '$user_id',group_id='$group_id',subgroup_id='$subgroup_id' where booking_id ='$booking_id' ");

        if (!mysqli_error($this->db)) {

            $result = array('access_token' => $token_id, 'message' => 'Booking Details Updated Successfully');

            $success = array('success' => "1", "error" => "", "response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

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

    private function getauthorize($type,$token,$booking_id,$service){

        if($type == 'spoc'){

            $id = $this->checkEmployee($token);

            if($service == 'bus'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from bus_bookings `bb`

				where  bb.id = '$booking_id' and bb.user_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'flight'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from flight_bookings `bb`

				where  bb.id = '$booking_id' and bb.user_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'hotel'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from hotel_bookings `bb`

				where  bb.id = '$booking_id' and bb.user_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'train'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from train_bookings `bb`

				where  bb.id = '$booking_id' and bb.user_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'taxi'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from user_bookings `bb`

				where  bb.booking_id = '$booking_id' and bb.user_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }

        }else if($type == 'approver1'){

            $id = $this->checkAuthone($token);

            if($service == 'bus'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from bus_bookings `bb`

				left join subgroups `s` on s.id = bb.subgroup_id

				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'flight'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from flight_bookings `bb`

				left join subgroups `s` on s.id = bb.subgroup_id

				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'hotel'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from hotel_bookings `bb`

				left join subgroups `s` on s.id = bb.subgroup_id

				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'train'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from train_bookings `bb`

				left join subgroups `s` on s.id = bb.subgroup_id

				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'taxi'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from user_bookings `bb`

				left join subgroups `s` on s.id = bb.subgroup_id

				left join subgroup_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.booking_id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }

        }else if($type == 'approver2'){

            $id = $this->checkAuthtwo($token);

            if($service == 'bus'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from bus_bookings `bb`

				left join `groups` `s` on s.id = bb.group_id

				left join group_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'flight'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from flight_bookings `bb`

				left join `groups` `s` on s.id = bb.group_id

				left join group_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'hotel'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from hotel_bookings `bb`

				left join `groups` `s` on s.id = bb.group_id

				left join group_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'train'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from train_bookings `bb`

				left join `groups` `s` on s.id = bb.group_id

				left join group_authenticater `sa` on sa.id = s.authenticater_id

				where  bb.id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'taxi'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from user_bookings `bb`

				left join `groups` `s` on s.id = bb.group_id

				left join group_authenticater `sa` on sa.id = s.authenticater_id

				where bb.booking_id = '$booking_id' and sa.id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }

        }else if($type == 'admin'){

            $admin = $this->checkAdmin($token);

            $id = $admin['admin_id'];

            if($service == 'bus'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from bus_bookings `bb`

				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'flight'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from flight_bookings `bb`

				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'hotel'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from hotel_bookings `bb`

				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'train'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from train_bookings `bb`

				where  bb.id = '$booking_id' and bb.admin_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'taxi'){

                $sql = mysqli_query($this->db, "SELECT bb.*

				from bookings `bb`

				where  bb.is_deleted = 0 and  bb.id = '$booking_id' and bb.admin_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }

        }else if($type == 'employee'){

            $id = $this->checkPeople($token);

            if($service == 'bus'){

                $sql = mysqli_query($this->db, "SELECT p.*

				from people_bus_bookings `p`

				where p.booking_id = '$booking_id' and p.people_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'flight'){

                $sql = mysqli_query($this->db, "SELECT p.*

				from people_flight_bookings `p`

				where p.booking_id = '$booking_id' and p.people_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'hotel'){

                $sql = mysqli_query($this->db, "SELECT p.*

				from people_hotel_bookings `p`

				where p.booking_id = '$booking_id' and p.people_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'train'){

                $sql = mysqli_query($this->db, "SELECT p.*

				from people_train_bookings `p`

				where p.booking_id = '$booking_id' and p.people_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }else if($service == 'taxi'){

                $sql = mysqli_query($this->db, "SELECT p.*

				from people_bookings `p`

				where p.booking_id = '$booking_id' and p.people_id ='$id' ");

    			if (mysqli_num_rows($sql) > 0) {

                    return true;

                }else{

                    return false;

                }

            }

        }else{

            return true;

        }

    }

    private function getAllTaxivaxiBookingsForDutySlip()

    {

        $token_id = $this->_request['access_token'];

        $status_id = $this->_request['status_id'];

        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $today = date('Y-m-d', time());

        $query = "SELECT b.billing_entity,b.duty_slip_status,b.id,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_auth1, b.status_auth2, b.operator_package, b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`,dsac.username `duty_slip_accepted_by`, dsac.contact_no `duty_slip_accepted_by_contact`, dssa.username `sent_for_upload_by`, dssa.contact_no `sent_for_upload_by_contact`,upa.username `uploaded_by`,upa.contact_no`uploaded_by_contact`, uac.username `client_approval_done_by`,uac.contact_no `client_approval_done_by_contact`,upd.username `vendor_payment_done_by`, upd.contact_no `vendor_payment_done_by_contact`, ds.accepted_date,ds.sent_for_upload_date,ds.uploaded_date,ds.client_approval_done_date,ds.vendor_payment_done_date, u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, b.passenger_details, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`,osi.bill_amount `vendor_amount`,osi.bill_number,osi.operator_bill_date,vvc.username `vendor_voucher_created_by`,vvc.contact_no `vendor_voucher_created_by_contact`,ds.vendor_voucher_created_date

        FROM bookings `b` 

        INNER JOIN user_bookings `ub` on ub.booking_id = b.id

        INNER JOIN users `u` on ub.user_id = u.id

        INNER JOIN rates `r` on b.rate_id = r.id

        INNER JOIN cities `c` on b.city_id = c.id

        INNER JOIN taxi_types `tt` on b.taxi_type_id = tt.id

        left join `groups` `g` on b.group_id = g.id

        INNER JOIN admins `a` on b.admin_id = a.id 

        left join taxivaxi_admins `tb` ON b.assigned_by = tb.id 

        left join taxivaxi_admins `tc` ON tc.id = b.last_accepted_by

        left join duty_slip_log `ds` ON ds.booking_id = b.id

        left join taxivaxi_admins `dsac` ON dsac.id = ds.accepted_by

        left join taxivaxi_admins `dssa` ON dssa.id = ds.sent_for_upload_by

        left join taxivaxi_admins `upa` ON upa.id = ds.uploaded_by

        left join taxivaxi_admins `uac` ON uac.id = ds.client_approval_done_by

        left join taxivaxi_admins `vvc` ON vvc.id = ds.vendor_voucher_created_by

        left join taxivaxi_admins `upd` ON upd.id = ds.vendor_payment_done_by

        left join operator_self_invoices `osi` ON osi.booking_id = b.id

        where  b.is_deleted = 0 and b.tour_type IN (1,2) AND b.pickup_datetime > '2025-02-01' ";

        try {

            if($status_id == '1') 

            {

                $query .= " AND b.status_auth_taxivaxi = 3 and b.is_invoice = 0 AND b.duty_slip_status = 1 ";

            }

			elseif($status_id == '8') 

            {

                $query .= " AND b.status_auth_taxivaxi = 3 and b.is_invoice = 0 AND b.duty_slip_status IN (1,2,3) ";

            }

            else

            {

                $query .= " AND b.duty_slip_status='$status_id' "; 

            }
            if($status_id=='2'){
                $query.= " order by b.pickup_datetime desc";
            }else{
                $query.= " order by b.pickup_datetime asc";
            }
            

 			//$response = array('success' => "0", 'error' => $query);
            // $this->response($this->json($response),200);

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {

                $result = array();

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $booking_id = $rlt['id'];

                     $pickup_date = $rlt['pickup_datetime'];

                    $pickupDate = new DateTime($pickup_date);

                    $currentDate = new DateTime();

                    $interval = $pickupDate->diff($currentDate);

                    $daysDifference =$interval->days+1;

                    if(!$rlt['operator_bill_date'])

                        $rlt['operator_bill_date'] = "NA";

                    else

                        $rlt['operator_bill_date'] = date('d M Y', strtotime($rlt['operator_bill_date']));

                    $rlt['days_passed_from_pickup'] =$daysDifference;

                    $rlt['taxi_booking_status'] = '';

                    $result[] = $rlt;

                }

                $result = array('access_token' => $token_id,'Bookings' => $result);

                $success = array( 'success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0",'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array( 'success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    private function dutySlipUploadedChangeStatus()

    {

        try{

            $token_id = $this->_request['access_token'];

            $admin_id = $this->checkTaxivaxiAdmin($token_id);

            $booking_ids = $this->_request['booking_ids'];

            $status = $this->_request['status'];

            $status_message = '';

            if(!empty($booking_ids)){

                if (!is_array($booking_ids)) {

                    $booking_ids = [$booking_ids]; 

                }

            $booking_ids_string=implode(', ',$booking_ids);

            $booking_ids_array=explode(', ',$booking_ids_string);       

            if(!empty($booking_ids_array)){

                foreach($booking_ids_array as $booking_id){

                    mysqli_query($this->db,"UPDATE bookings SET duty_slip_status='$status' WHERE id='$booking_id'");

                    if($status == '2'){

                        mysqli_query($this->db,"INSERT INTO duty_slip_log (booking_id,accepted_by,accepted_date) VALUES ('$booking_id','$admin_id',NOW() )");

                        $status_message = 'Moved to Duty Slips Received Section!!!';

                    }

                    if($status == '3'){

                        mysqli_query($this->db,"UPDATE duty_slip_log SET sent_for_upload_by='$admin_id',sent_for_upload_date=NOW() WHERE booking_id='$booking_id'");

                        $status_message = 'Moved to Duty Slips Sent for Upload Section!!!';

                    }

                    if($status == '4'){

                        mysqli_query($this->db,"UPDATE duty_slip_log SET uploaded_by='$admin_id',uploaded_date=NOW() WHERE booking_id='$booking_id'");

                        $status_message = 'Moved to Duty Slips Uploaded Section!!!';

                    }

                    if($status == '5'){

                        mysqli_query($this->db,"UPDATE duty_slip_log SET client_approval_done_by='$admin_id',client_approval_done_date=NOW() WHERE booking_id='$booking_id'");

                        $status_message = 'Moved to Client Approval Done Section!!!';

                    }

                    if($status == '6'){

                        mysqli_query($this->db,"UPDATE duty_slip_log SET vendor_voucher_created_by = '$admin_id',vendor_voucher_created_date = NOW() WHERE booking_id='$booking_id'");

                        $status_message = 'Moved to Vendor Voucher Created Section!!!';

                    }

                    if($status == '7'){

                        mysqli_query($this->db,"UPDATE duty_slip_log SET vendor_payment_done_by='$admin_id',vendor_payment_done_date=NOW() WHERE booking_id='$booking_id'");

                        $status_message = 'Moved to Vendor Payment Done Section!!!';

                    }

                }

            }

            }

            $response = array('success' => "1",'error' => "",'response' => $status_message);

            $this->response($this->json($response), 200);

        }catch(Exception $e){

            $response = array('success' => "0",'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        } 

    }

    private function downloadDutySlipStatusReport(){

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $company_id = $this->_request['company_id'];

        $duty_slip_status = $this->_request['duty_slip_status'];

        $from_date = $this->_request['download_from_date'];

        $to_date = $this->_request['download_to_date'];

      $query = "SELECT b.billing_entity,b.duty_slip_status,b.id,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_auth1, b.status_auth2, b.operator_package, b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`,dsac.username `duty_slip_accepted_by`, dsac.contact_no `duty_slip_accepted_by_contact`, dssa.username `sent_for_upload_by`, dssa.contact_no `sent_for_upload_by_contact`,upa.username `uploaded_by`,upa.contact_no`uploaded_by_contact`, uac.username `client_approval_done_by`,uac.contact_no `client_approval_done_by_contact`,

      vvc.username `vendor_voucher_created_by`,vvc.contact_no `vendor_voucher_created_by_contact`,ds.vendor_voucher_created_date ,upd.username `vendor_payment_done_by`, upd.contact_no `vendor_payment_done_by_contact`, ds.accepted_date,ds.sent_for_upload_date,ds.uploaded_date,ds.client_approval_done_date,ds.vendor_payment_done_date, u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, b.passenger_details, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`,osi.bill_amount `vendor_amount`,osi.bill_number,osi.operator_bill_date

        FROM bookings `b` 

        INNER JOIN user_bookings `ub` on ub.booking_id = b.id

        INNER JOIN users `u` on ub.user_id = u.id

        INNER JOIN rates `r` on b.rate_id = r.id

        INNER JOIN cities `c` on b.city_id = c.id

        INNER JOIN taxi_types `tt` on b.taxi_type_id = tt.id

        left join `groups` `g` on b.group_id = g.id

        INNER JOIN admins `a` on b.admin_id = a.id 

        left join taxivaxi_admins `tb` ON b.assigned_by = tb.id 

        left join taxivaxi_admins `tc` ON tc.id = b.last_accepted_by

        left join duty_slip_log `ds` ON ds.booking_id = b.id

        left join taxivaxi_admins `dsac` ON dsac.id = ds.accepted_by

        left join taxivaxi_admins `dssa` ON dssa.id = ds.sent_for_upload_by

        left join taxivaxi_admins `upa` ON upa.id = ds.uploaded_by

        left join taxivaxi_admins `uac` ON uac.id = ds.client_approval_done_by

        left join taxivaxi_admins `vvc` ON vvc.id = ds.vendor_voucher_created_by

        left join taxivaxi_admins `upd` ON upd.id = ds.vendor_payment_done_by

        left join operator_self_invoices `osi` ON osi.booking_id = b.id

       where  b.is_deleted = 0 and b.tour_type IN (1,2) AND b.pickup_datetime BETWEEN '$from_date 00:00:00' AND '$to_date 23:59:59' ";

            if($duty_slip_status == '1') 

            {

                $query .= " AND b.status_auth_taxivaxi = 3 and b.is_invoice = 0 AND b.duty_slip_status = 1 ";

            }else if($duty_slip_status == 'all'){

                $query .= " AND b.duty_slip_status>='1' "; 

            }

            else

            {

                $query .= " AND b.duty_slip_status='$duty_slip_status' "; 

            }

        if (!empty($company_id) && is_array($company_id) && array_filter($company_id, fn($value) => $value !== "")) { 

            if (in_array("0", $company_id)) {

                $query .= " AND b.admin_id > 1";

            } else {

                $company_ids = implode(",", array_map('intval', $company_id));

                $query .= " AND b.admin_id IN ($company_ids)";

            }

        }

        $query.= " order by b.pickup_datetime asc";

        $sql = mysqli_query($this->db, $query);

        $result = array();

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            $rlt2 = array();

            $rlt2['Booking ID'] = $rlt['reference_no'];

            $rlt2['Company Name'] = $rlt['corporate_name'];

            $rlt2['Billing Entity'] = $rlt['billing_entity'];

            $booking_id = $rlt['id'];

            $duty_slip_status_id = $rlt['duty_slip_status'];

            $rlt2['Pickup Date'] = date("d M Y - h:i a", strtotime($rlt['pickup_datetime']));

            $rlt2['Pickup Time'] = date("d M Y - h:i a", strtotime($rlt['pickup_datetime']));

            $rlt2['Pickup City'] = $rlt['city_name'];

            $rlt2['Pickup Location'] = $rlt['pickup_location'];

            $rlt2['Spoc Details'] = $rlt['spoc_name']." (".$rlt['spoc_contact'].")";

            $rlt2['Vendor Name and Number'] = $rlt['operator_name']." (".$rlt['operator_contact'].")";

            $rlt2['Vehicle Type and No.'] = $rlt['taxi_reg_no']." / ".$rlt['driver_name'] ."<br>(".$rlt['driver_contact'].")";

            $rlt2['Vendor Package'] = $rlt['operator_package'];

            $pickup_date = $rlt['pickup_datetime'];

            $pickupDate = new DateTime($pickup_date);

            $currentDate = new DateTime();

            $interval = $pickupDate->diff($currentDate);

            $daysDifference =$interval->days+1;

            $rlt2['No of Days passed from the Pick-up date'] = $daysDifference;

             if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 1) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id > '1') )

            $rlt2['Accepted By RM Details'] = $rlt['duty_slip_accepted_by']." (".$rlt['duty_slip_accepted_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['accepted_date']));

            else

             $rlt2['Accepted By RM Details'] = 'NA';

            if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 2) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id > '2'))

             $rlt2['Sent for Upload by RM Details'] = $rlt['sent_for_upload_by']." (".$rlt['sent_for_upload_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['sent_for_upload_date']));

            else

             $rlt2['Sent for Upload by RM Details'] = 'NA';

            if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 3) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id > '3'))

             $rlt2['Duty Slip Uploaded By RM Details'] = $rlt['uploaded_by']." (".$rlt['uploaded_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['uploaded_date']));

            else

             $rlt2['Duty Slip Uploaded By RM Details'] = 'NA';

            if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 4) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id > '4'))

            $rlt2['Client Approval Done By RM Details'] = $rlt['client_approval_done_by']." (".$rlt['client_approval_done_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['client_approval_done_date']));

            else

             $rlt2['Client Approval Done By RM Details'] = 'NA';

            if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 5) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id >'5'))

            $rlt2['Voucher Created By RM Details'] = $rlt['vendor_voucher_created_by']." (".$rlt['vendor_voucher_created_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['vendor_voucher_created_date']));

            else

             $rlt2['Voucher Created By RM Details'] = 'NA';

            if((is_numeric($duty_slip_status) && (int)$duty_slip_status > 6) || ($duty_slip_status == 'all' && (int)$duty_slip_status_id >'6'))

            $rlt2['Vendor Payment Done By RM'] = $rlt['vendor_payment_done_by']." (".$rlt['vendor_payment_done_by_contact'].") | ". date("d M Y - h:i a", strtotime($rlt['vendor_payment_done_date']));

            else

             $rlt2['Vendor Payment Done By RM'] = 'NA';

            if((is_numeric($duty_slip_status) && ($duty_slip_status == '4' || $duty_slip_status == '5' || $duty_slip_status =='6' || $duty_slip_status == '7')) || ($duty_slip_status == 'all' && ((int)$duty_slip_status_id > '3'))){

            $rlt2['Vendor Bill ID/ Date'] = $rlt['bill_number']." | " .date("d M Y", strtotime($rlt['operator_bill_date']));

            $rlt2['Vendor Amount'] = $rlt['vendor_amount'];

            }else{

                $rlt2['Vendor Bill ID/ Date'] = 'NA';

                $rlt2['Vendor Amount'] = 'NA';

            }

              if((is_numeric($duty_slip_status) && $duty_slip_status == '4') || ($duty_slip_status == 'all' && ($duty_slip_status_id == '4'))){

                   $rlt2['Client Approval Status'] = 'Pending';

              }

              else if((is_numeric($duty_slip_status) && ($duty_slip_status=='5' || $duty_slip_status=='6' || $duty_slip_status=='7')) || ($duty_slip_status == 'all' && ($duty_slip_status_id > '4'))){

                    $rlt2['Client Approval Status'] ='Approved';

              } else{

                   $rlt2['Client Approval Status'] = 'NA';

              }

            if((is_numeric($duty_slip_status) && ($duty_slip_status=='5' || $duty_slip_status=='6')) || ($duty_slip_status == 'all' && ($duty_slip_status_id == '5' || $duty_slip_status_id == '6'))){

               $rlt2['Vendor Payment Status'] = 'Pending';

            }else if((is_numeric($duty_slip_status) && $duty_slip_status=='7') || ($duty_slip_status == 'all' && ($duty_slip_status_id == '7'))){

                $rlt2['Vendor Payment Status'] = 'Paid';

            }else{

                 $rlt2['Vendor Payment Status'] = 'NA';

            }

            array_push($result, $rlt2);

        }

        try {

            if (count($result) > 0) {

                $result = array('access_token' => $token_id, 'ReportData' => $result);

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

    private function DutySlipStatusData(){

    try{

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $company_id = $this->_request['company_id'];

        $duty_slip_status = $this->_request['duty_slip_status'];

        $from_date = $this->_request['filter_from_date'];

        $to_date = $this->_request['filter_to_date'];

      $query = "SELECT b.billing_entity,b.duty_slip_status,b.id,r.package_name `rate_name`, b.reference_no, b.external_reference_no, b.booking_date, b.approved_date, b.pickup_datetime, b.pickup_location, b.drop_location, b.tour_type, b.status_user, b.status_auth1, b.status_auth2, b.operator_package, b.status_auth_taxivaxi, b.operator_name, b.operator_contact, b.taxi_reg_no, b.driver_name, b.driver_contact, b.is_assign, g.group_name, a.corporate_name, tt.name `taxi_type_name`, c.name `city_name`, u.user_name `spoc_name`,dsac.username `duty_slip_accepted_by`, dsac.contact_no `duty_slip_accepted_by_contact`, dssa.username `sent_for_upload_by`, dssa.contact_no `sent_for_upload_by_contact`,upa.username `uploaded_by`,upa.contact_no`uploaded_by_contact`, uac.username `client_approval_done_by`,uac.contact_no `client_approval_done_by_contact`,

      vvc.username `vendor_voucher_created_by`,vvc.contact_no `vendor_voucher_created_by_contact`,ds.vendor_voucher_created_date ,upd.username `vendor_payment_done_by`, upd.contact_no `vendor_payment_done_by_contact`, ds.accepted_date,ds.sent_for_upload_date,ds.uploaded_date,ds.client_approval_done_date,ds.vendor_payment_done_date, u.user_contact `spoc_contact`, b.is_invoice, b.is_op_invoice, b.passenger_details, tc.username `accepted_by_name`, tc.contact_no `accepted_by_contact`,osi.bill_amount `vendor_amount`,osi.bill_number,osi.operator_bill_date

        FROM bookings `b` 

        INNER JOIN user_bookings `ub` on ub.booking_id = b.id

        INNER JOIN users `u` on ub.user_id = u.id

        INNER JOIN rates `r` on b.rate_id = r.id

        INNER JOIN cities `c` on b.city_id = c.id

        INNER JOIN taxi_types `tt` on b.taxi_type_id = tt.id

        left join `groups` `g` on b.group_id = g.id

        INNER JOIN admins `a` on b.admin_id = a.id 

        left join taxivaxi_admins `tb` ON b.assigned_by = tb.id 

        left join taxivaxi_admins `tc` ON tc.id = b.last_accepted_by

        left join duty_slip_log `ds` ON ds.booking_id = b.id

        left join taxivaxi_admins `dsac` ON dsac.id = ds.accepted_by

        left join taxivaxi_admins `dssa` ON dssa.id = ds.sent_for_upload_by

        left join taxivaxi_admins `upa` ON upa.id = ds.uploaded_by

        left join taxivaxi_admins `uac` ON uac.id = ds.client_approval_done_by

        left join taxivaxi_admins `vvc` ON vvc.id = ds.vendor_voucher_created_by

        left join taxivaxi_admins `upd` ON upd.id = ds.vendor_payment_done_by

        left join operator_self_invoices `osi` ON osi.booking_id = b.id

        where  b.is_deleted = 0 and b.tour_type IN (1,2) AND b.pickup_datetime BETWEEN '$from_date 00:00:00' AND '$to_date 23:59:59' ";

            if($duty_slip_status == '1') 

            {

                $query .= " AND b.status_auth_taxivaxi = 3 and b.is_invoice = 0 AND b.duty_slip_status = 1 ";

            }

			else if($duty_slip_status == 'all'){

                $query .= " AND b.duty_slip_status >= 1 "; 

            }

			elseif($duty_slip_status == '8') 

            {

                $query .= " AND b.status_auth_taxivaxi = 3 and b.is_invoice = 0 AND b.duty_slip_status IN (1,2,3) ";

            }

            else

            {

                $query .= " AND b.duty_slip_status='$duty_slip_status' "; 

            }

        if (!empty($company_id) && is_array($company_id) && array_filter($company_id, fn($value) => $value !== "")) { 

            if (in_array("0", $company_id)) {

                $query .= " AND b.admin_id > 1";

            } else {

                $company_ids = implode(",", array_map('intval', $company_id));

                $query .= " AND b.admin_id IN ($company_ids)";

            }

        }

        $query.= " order by b.pickup_datetime asc";

                //      $success = array( 'success' => "1", "error" => "",'message'=>"Data Found Successfully", "response" => $query);

                // $this->response($this->json($success), 200);

        $sql = mysqli_query($this->db, $query);

        $result = array();

        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

            $booking_id = $rlt['id'];

            $pickup_date = $rlt['pickup_datetime'];

            $pickupDate = new DateTime($pickup_date);

            $currentDate = new DateTime();

            $interval = $pickupDate->diff($currentDate);

            $daysDifference =$interval->days+1;

            if(!$rlt['operator_bill_date'])

                $rlt['operator_bill_date'] = "NA";

            else

                $rlt['operator_bill_date'] = date('d M Y', strtotime($rlt['operator_bill_date']));

                $rlt['days_passed_from_pickup'] =$daysDifference;

                $rlt['taxi_booking_status'] = '';

                $result[] = $rlt;

        }

            if (count($result) > 0) {

                $result = array('access_token' => $token_id,'Bookings' => $result);

                $success = array( 'success' => "1", "error" => "",'message'=>"Data Found Successfully", "response" => $result);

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

    private function editTaxiBookingCharges()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $client_fixed_cost = $this->_request['client_fixed_cost'];

        $client_labour_charges = $this->_request['client_labour_charges'];

        $operator_fixed_cost = $this->_request['operator_fixed_cost'];

        $operator_labour_charges = $this->_request['operator_labour_charges'];

        $client_driver_charges = $this->_request['client_driver_charges'];

        $operator_driver_charges = $this->_request['operator_driver_charges'];

        mysqli_query($this->db, "UPDATE bookings set client_fixed_cost='$client_fixed_cost',client_labour_charges='$client_labour_charges',operator_fixed_cost='$operator_fixed_cost',operator_labour_charges='$operator_labour_charges',client_driver_charges='$client_driver_charges',operator_driver_charges='$operator_driver_charges' where id = '$booking_id'");

        if (! mysqli_error($this->db)) {

            mysqli_query($this->db, "INSERT INTO taxi_booking_edit_log(booking_id,client_fixed_cost,client_labour_charges,operator_fixed_cost,operator_labour_charges,client_driver_charges,operator_driver_charges  ) VALUES ('$booking_id','$client_fixed_cost','$client_labour_charges','$operator_fixed_cost','$operator_labour_charges','$client_driver_charges','$operator_driver_charges' )");

            $result = array( 'access_token' => $token_id, 'message' => 'Booking Charges Edited Successfully' );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );

            $this->response($this->json($response), 200);

        }

    }

    private function approveOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        if(empty($rate_id)){

             $success = array('success' => "0","error" => "","response" => 'Please enter rate Id.');

            $this->response($this->json($success), 200);

        }

        mysqli_query($this->db, "UPDATE operator_rates set is_approved=1,approve_by='$taxivaxi_admin_id',approve_date=NOW() where id = '$rate_id'");

        $sql= mysqli_query($this->db,"SELECT opr.*, ta.email,ta.username,o.operator_name,c.name `city_name` from operator_rates `opr` INNER JOIN taxivaxi_admins `ta` ON opr.added_by=ta.id INNER JOIN operators `o` ON o.id=opr.operator_id INNER JOIN cities `c` ON c.id= opr.city_id where opr.id = '$rate_id' ");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $operator_id=$rlt['operator_id'];

        $city_id=$rlt['city_id'];

        $taxi_type_id=$rlt['taxi_type_id'];

        $tour_type=$rlt['tour_type'];

        $package_name=$rlt['package_name'];

        $base_rate=$rlt['base_rate'];

        $kms=$rlt['kms'];

        $hours=$rlt['hours'];

        $km_rate=$rlt['km_rate'];

        $hour_rate=$rlt['hour_rate'];

        $night_rate=$rlt['night_rate'];

        $fuel_rate=$rlt['fuel_rate'];

        $edited_by=$rlt['edited_by'];

        $edited_by_email=$rlt['email'];

        $edited_by_name=$rlt['username'];

        $is_kms_included_per_extra_hour=$rlt['is_kms_included_per_extra_hour'];

        $kms_included_per_extra_hour=$rlt['kms_included_per_extra_hour'];

        $added_by_name=$rlt['username'];

        $added_by_email=$rlt['email'];

        $night_start_time=$rlt['night_start_time'];

        $night_end_time=$rlt['night_end_time'];

        $operator_name=$rlt['operator_name'];

        $city_name=$rlt['city_name'];
        
        $billing_entity = '';

        $email_content_details = $this->getEmailContentData(76,'Taxi',$billing_entity);

	    $mail_body = addedRateApprovalSuccessEmailBody($rate_id,$tour_type,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$night_rate,$fuel_rate,$kms_included_per_extra_hour,$operator_name,$email_content_details,$added_by_name,$night_start_time,$night_end_time);

        $this->sendAsyncEmail("sendEmail",$added_by_email,"Added Rate Approved successfully - " . $operator_name." | ".$city_name." | ".$package_name ,$mail_body,"",'cab@cotrav.co',"","","");

        if (!mysqli_error($this->db)) {

            $result = array( 'access_token' => $token_id, 'message' => 'Rate Approve Successfully' );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );

            $this->response($this->json($response), 200);

        }

    }

    private function approveEditedOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        $sql=mysqli_query($this->db,"select ua.*,ta.email,ta.username from unapprove_operator_rates `ua` INNER JOIN taxivaxi_admins `ta` ON ua.last_edited_by=ta.id where ua.rate_id='$rate_id'");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $operator_id=$rlt['operator_id'];

        $city_id=$rlt['city_id'];

        $taxi_type_id=$rlt['taxi_type_id'];

        $tour_type=$rlt['tour_type'];

        $package_name=$rlt['package_name'];

        $base_rate=$rlt['base_rate'];

        $kms=$rlt['kms'];

        $hours=$rlt['hours'];

        $km_rate=$rlt['km_rate'];

        $hour_rate=$rlt['hour_rate'];

        $night_rate=$rlt['night_rate'];

        $fuel_rate=$rlt['fuel_rate'];

        $edited_by=$rlt['edited_by'];

        $edited_by_email=$rlt['email'];

        $edited_by_name=$rlt['username'];

        // $rate_id=$rlt['rate_id'];

        $is_kms_included_per_extra_hour=$rlt['is_kms_included_per_extra_hour'];

        $kms_included_per_extra_hour=$rlt['kms_included_per_extra_hour'];

        mysqli_query($this->db, "UPDATE operator_rates set operator_id = '$operator_id', city_id = '$city_id' ,taxi_type_id = '$taxi_type_id',tour_type = '$tour_type',package_name = '$package_name',

        base_rate = '$base_rate',kms = '$kms',hours = '$hours',km_rate = '$km_rate',hour_rate = '$hour_rate',night_rate = '$night_rate', fuel_rate = '$fuel_rate',is_kms_included_per_extra_hour='$is_kms_included_per_extra_hour',kms_included_per_extra_hour='$kms_included_per_extra_hour',is_approved='1',last_edited_by='$taxivaxi_admin_id' WHERE id = '$rate_id'");

		        mysqli_query($this->db,"DELETE FROM unapprove_operator_rates where rate_id='$rate_id'");

				$sq = mysqli_query($this->db, "SELECT operator_name FROM operators WHERE id = '$operator_id' limit 1");

					$rlt = mysqli_fetch_array($sq);

					$operator_name=	$rlt['operator_name'];

					$sqt = mysqli_query($this->db, "SELECT name FROM cities WHERE id = '$city_id' limit 1");

					$rltt = mysqli_fetch_array($sqt);

					$city_name=	$rltt['name'];
					
					$billing_entity = '';

					$email_content_details = $this->getEmailContentData(76,'Taxi',$billing_entity);

            	    $mail_body = editRateApprovalSuccessEmailBody($rate_id,$tour_type,$package_name,$base_rate,$kms,$hours,$km_rate,$hour_rate,$night_rate,$fuel_rate,$kms_included_per_extra_hour,$operator_name,$email_content_details,$edited_by_name);

                    $this->sendAsyncEmail("sendEmail",$edited_by_email,"Updated Rate Approved successfully - " . $operator_name." | ".$city_name." | ".$package_name ,$mail_body,"",'cab@cotrav.co',"","","");
        if (!mysqli_error($this->db)) {

            $result = array( 'access_token' => $token_id, 'message' => 'Rate Approve Successfully' );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );

            $this->response($this->json($response), 200);

        }

    }

    private function getAllstatusWiseOperatorRates()

    {

        $token_id = $this->_request['access_token'];

        $user = isset($this->_request['user']) ? $this->_request['user'] : '';

        $is_download = isset($this->_request['is_download']) ? $this->_request['is_download'] : '0';

        $status = isset($this->_request['status']) ? (int) $this->_request['status'] : 1;

        $sql = false;

        $sql1 = false;

        if (isset($this->_request['draw'], $this->_request['start'], $this->_request['length'])) {
            return $this->getStatusWiseOperatorRatesDataTable($status);
        }

        try {

            if($status == 1){

                $admin_id = '';

                $sql = mysqli_query($this->db, "SELECT r.*, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0 LEFT JOIN cities `c` ON r.city_id = c.id LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id WHERE r.is_approved = 1 AND r.is_rejected = 0 AND r.is_deleted = 0 ORDER BY r.operator_id");

            }else{

                $admin_id = '';                

                $sql = mysqli_query($this->db, "SELECT r.*, ta.username `added_by_name`, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM operator_rates `r` INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0 LEFT JOIN cities `c` ON r.city_id = c.id LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id LEFT JOIN taxivaxi_admins `ta` ON ta.id = r.added_by WHERE r.is_approved = 0 AND r.is_rejected = 0 AND r.is_deleted = 0 ORDER BY r.operator_id");

                $sql1 = mysqli_query($this->db, "SELECT r.*, r.rate_id AS id, ta.username `edited_by_name`, c.name `city_name`, t.name `taxi_type`, o.operator_name FROM unapprove_operator_rates `r` INNER JOIN operators `o` ON r.operator_id = o.id AND o.is_deleted = 0 LEFT JOIN cities `c` ON r.city_id = c.id LEFT JOIN taxi_types `t` ON r.taxi_type_id = t.id LEFT JOIN taxivaxi_admins `ta` ON ta.id = r.last_edited_by WHERE r.is_rejected = 0 ORDER BY r.operator_id");

            }

            $result = array();

            $appendRate = function ($rate) use (&$result, $is_download) {
                if ($is_download != '1') {
                    $result[] = $rate;
                    return;
                }

                $result[] = array(
                    'Operator Id' => $rate['operator_id'],
                    'Operator Name' => $rate['operator_name'],
                    'Package Name' => $rate['package_name'],
                    'City Id' => $rate['city_id'],
                    'City Name' => $rate['city_name'],
                    'Taxi Type Id' => $rate['taxi_type_id'],
                    'Taxi Type' => $rate['taxi_type'],
                    'Base Rate' => $rate['base_rate'],
                    'Kms Included' => $rate['kms'],
                    'Hours Included' => $rate['hours'],
                    'Rate Per Km' => $rate['km_rate'],
                    'Rate Per Hour' => $rate['hour_rate'],
                    'Driver Charge' => $rate['night_rate']
                );
            };

            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            if ($status != 1 && !$sql1) {
                throw new Exception(mysqli_error($this->db));
            }

            if (mysqli_num_rows($sql) > 0) {

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    $appendRate($rlt);

                }

            } 

            if ($sql1 && mysqli_num_rows($sql1) > 0) {

                while ($rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC)) {

                    $appendRate($rlt);

                }

            } 

            if (!empty($result)) {

                  $result = array(

                    'access_token' => $token_id,

                    'Rates' => $result

                );

                $success = array( 'success' => "1", "error" => "", "response" => $result );

                $this->response($this->json($success), 200);

            }else {

                $response = array( 'success' => "0",'error' => 'No Result Found', 'id' => $admin_id );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array( 'success' => "0", 'error' => $e->getMessage() );

            $this->response($this->json($response), 200);

        }

    }

    private function getStatusWiseOperatorRatesDataTable($status)
    {
        $draw = max(1, (int) $this->_request['draw']);
        $start = max(0, (int) $this->_request['start']);
        $length = (int) $this->_request['length'];
        if ($length < 1 || $length > 100) {
            $length = 25;
        }

        $search = isset($this->_request['search']['value'])
            ? trim($this->_request['search']['value'])
            : '';
        $searchSql = '';
        if ($search !== '') {
            $searchConditions = array();
            $searchTerms = preg_split('/\s+/', $search);

            foreach ($searchTerms as $term) {
                $term = trim($term);
                if ($term === '') {
                    continue;
                }

                $escaped = mysqli_real_escape_string($this->db, $term);
                $searchConditions[] = "(CAST(r.id AS CHAR) LIKE '%$escaped%'
                    OR o.operator_name LIKE '%$escaped%'
                    OR r.package_name LIKE '%$escaped%'
                    OR c.name LIKE '%$escaped%'
                    OR t.name LIKE '%$escaped%')";
            }

            if (!empty($searchConditions)) {
                $searchSql = ' AND (' . implode(' AND ', $searchConditions) . ')';
            }
        }

        $fetchRows = function ($query) {
            $rows = array();
            $result = mysqli_query($this->db, $query);
            if (!$result) {
                throw new Exception(mysqli_error($this->db));
            }
            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }
            return $rows;
        };

        $fetchCount = function ($query) {
            $result = mysqli_query($this->db, $query);
            if (!$result) {
                throw new Exception(mysqli_error($this->db));
            }
            return (int) mysqli_fetch_assoc($result)['total'];
        };

        try {
            if ((int) $status === 1) {
                $from = " FROM operator_rates r
                    INNER JOIN operators o ON r.operator_id = o.id AND o.is_deleted = 0
                    LEFT JOIN cities c ON r.city_id = c.id
                    LEFT JOIN taxi_types t ON r.taxi_type_id = t.id
                    WHERE r.is_approved = 1 AND r.is_rejected = 0 AND r.is_deleted = 0";
                $totalFrom = " FROM operator_rates r
                    INNER JOIN operators o ON r.operator_id = o.id AND o.is_deleted = 0
                    WHERE r.is_approved = 1 AND r.is_rejected = 0 AND r.is_deleted = 0";

                $recordsTotal = $fetchCount("SELECT COUNT(*) AS total" . $totalFrom);
                $recordsFiltered = $fetchCount("SELECT COUNT(*) AS total" . $from . $searchSql);
                $data = $fetchRows("SELECT r.*, c.name AS city_name, t.name AS taxi_type, o.operator_name"
                    . $from . $searchSql . " ORDER BY r.operator_id, r.id LIMIT $start, $length");
            } else {
                $fromAdded = " FROM operator_rates r
                    INNER JOIN operators o ON r.operator_id = o.id AND o.is_deleted = 0
                    LEFT JOIN cities c ON r.city_id = c.id
                    LEFT JOIN taxi_types t ON r.taxi_type_id = t.id
                    LEFT JOIN taxivaxi_admins ta ON ta.id = r.added_by
                    WHERE r.is_approved = 0 AND r.is_rejected = 0 AND r.is_deleted = 0";
                $fromEdited = " FROM unapprove_operator_rates r
                    INNER JOIN operators o ON r.operator_id = o.id AND o.is_deleted = 0
                    LEFT JOIN cities c ON r.city_id = c.id
                    LEFT JOIN taxi_types t ON r.taxi_type_id = t.id
                    LEFT JOIN taxivaxi_admins ta ON ta.id = r.last_edited_by
                    WHERE r.is_rejected = 0";

                $addedTotal = $fetchCount("SELECT COUNT(*) AS total" . $fromAdded);
                $editedTotal = $fetchCount("SELECT COUNT(*) AS total" . $fromEdited);
                $addedFiltered = $fetchCount("SELECT COUNT(*) AS total" . $fromAdded . $searchSql);
                $editedFiltered = $fetchCount("SELECT COUNT(*) AS total" . $fromEdited . $searchSql);
                $recordsTotal = $addedTotal + $editedTotal;
                $recordsFiltered = $addedFiltered + $editedFiltered;
                $data = array();

                if ($start < $addedFiltered) {
                    $takeAdded = min($length, $addedFiltered - $start);
                    $data = $fetchRows("SELECT r.*, ta.username AS added_by_name, NULL AS edited_by_name,
                        c.name AS city_name, t.name AS taxi_type, o.operator_name"
                        . $fromAdded . $searchSql
                        . " ORDER BY r.operator_id, r.id LIMIT $start, $takeAdded");
                }

                $remaining = $length - count($data);
                if ($remaining > 0) {
                    $editedStart = max(0, $start - $addedFiltered);
                    $editedRows = $fetchRows("SELECT r.*, r.rate_id AS id, NULL AS added_by_name,
                        ta.username AS edited_by_name, c.name AS city_name, t.name AS taxi_type,
                        o.operator_name"
                        . $fromEdited . $searchSql
                        . " ORDER BY r.operator_id, r.rate_id LIMIT $editedStart, $remaining");
                    $data = array_merge($data, $editedRows);
                }
            }

            echo json_encode(array(
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data
            ));
        } catch (Exception $e) {
            echo json_encode(array(
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => array(),
                'error' => $e->getMessage()
            ));
        }
        exit;
    }

    private function getTaxiAnalytic(){

        $token_id = $this->_request['access_token'];

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $year = isset($this->_request['year']) ? (int)$this->_request['year'] : null;

        $month = isset($this->_request['month']) ? (int)$this->_request['month'] : null;

        if (!$year) {

            $year = date('Y'); 

        }

        if (!$month) {

            $month = date('m');

        }

        $year = (int)$year;

        $month = (int)$month;

        if ($month < 1 || $month > 12) {

            $response = array('success' => "0", 'message' => "Invalid month provided.");

            $this->response($this->json($response), 400); 

            return;

        }

        // mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url', operator_total='$operator_total', operator_commission='$operator_commission'

        $query = "Select 

            COUNT(CASE WHEN b.admin_id = 1 and b.tour_type = 0 THEN 1 END) AS radio_tcs_count,

            COUNT(CASE WHEN b.admin_id = 1 and b.tour_type = 1 THEN 1 END) AS local_tcs_count,

            COUNT(CASE WHEN b.admin_id = 1 and b.tour_type = 2 THEN 1 END) AS outstation_tcs_count,

            COUNT(CASE WHEN b.admin_id != 1 and b.tour_type = 0 THEN 1 END) AS radio_non_tcs_count,

            COUNT(CASE WHEN b.admin_id != 1 and b.tour_type = 1 THEN 1 END) AS local_non_tcs_count,

            COUNT(CASE WHEN b.admin_id != 1 and b.tour_type = 2 THEN 1 END) AS outstation_non_tcs_count,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 0 THEN b.no_of_seats ELSE 0 END) AS radio_tcs_seats,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 1 THEN b.no_of_seats ELSE 0 END) AS local_tcs_seats,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 2 THEN b.no_of_seats ELSE 0 END) AS outstation_tcs_seats,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 0 THEN b.no_of_seats ELSE 0 END) AS radio_non_tcs_seats,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 1 THEN b.no_of_seats ELSE 0 END) AS local_non_tcs_seats,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 2 THEN b.no_of_seats ELSE 0 END) AS outstation_non_tcs_seats,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 0 THEN i.total ELSE 0 END) AS radio_tcs_ticket,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 1 THEN i.total ELSE 0 END) AS local_tcs_ticket,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 2 THEN i.total ELSE 0 END) AS outstation_tcs_ticket,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 0 THEN i.total ELSE 0 END) AS radio_non_tcs_ticket,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 1 THEN i.total ELSE 0 END) AS local_non_tcs_ticket,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 2 THEN i.total ELSE 0 END) AS outstation_non_tcs_ticket,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 0 THEN i.taxivaxi_charge ELSE 0 END) AS radio_tcs_mngt,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 1 THEN i.taxivaxi_charge ELSE 0 END) AS local_tcs_mngt,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 2 THEN i.taxivaxi_charge ELSE 0 END) AS outstation_tcs_mngt,            

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 0 THEN i.taxivaxi_charge ELSE 0 END) AS radio_non_tcs_mngt,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 1 THEN i.taxivaxi_charge ELSE 0 END) AS local_non_tcs_mngt,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 2 THEN i.taxivaxi_charge ELSE 0 END) AS outstation_non_tcs_mngt,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 0 THEN i.taxivaxi_tax_charge ELSE 0 END) AS radio_tcs_gst,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS local_tcs_gst,

            SUM(CASE WHEN b.admin_id = 1 and b.tour_type = 2 THEN i.taxivaxi_tax_charge ELSE 0 END) AS outstation_tcs_gst,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 0 THEN i.taxivaxi_tax_charge ELSE 0 END) AS radio_non_tcs_gst,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS local_non_tcs_gst,

            SUM(CASE WHEN b.admin_id != 1 and b.tour_type = 2 THEN i.taxivaxi_tax_charge ELSE 0 END) AS outstation_non_tcs_gst,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id = 1 and b.tour_type = 0 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id = 1 and b.tour_type = 0 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS radio_tcs_profit,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id != 1 and b.tour_type = 0 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id != 1 and b.tour_type = 0 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS radio_non_tcs_profit,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id = 1  and b.tour_type = 1 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id = 1  and b.tour_type = 1 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS local_tcs_profit,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id != 1  and b.tour_type = 1 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id != 1  and b.tour_type = 1 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS local_non_tcs_profit,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id = 1 and b.tour_type = 2 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id = 1 and b.tour_type = 2 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS outstation_tcs_profit,

            SUM(CASE 

                WHEN i.is_cancelled = 1 AND b.admin_id != 1 and b.tour_type = 2 THEN i.cancellation_charge

                WHEN i.is_cancelled = 0 AND b.admin_id != 1 and b.tour_type = 2 THEN (i.total_ex_tax + i.extras) - (aoid.final_bill_amount - aoid.tax)

                ELSE 0

            END) AS outstation_non_tcs_profit

            from bookings `b`

            left join invoice i on i.booking_id = b.id

            left join approve_operator_invoice_details aoid on aoid.booking_id = b.id

            WHERE  b.is_deleted = 0 and YEAR(b.pickup_datetime) = $year AND MONTH(b.pickup_datetime) = $month";

        $sql = mysqli_query($this->db, $query);

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $rlt['radio_tcs_gross_profit'] = $rlt['radio_tcs_profit'] + $rlt['radio_tcs_mngt'];

        $rlt['local_tcs_gross_profit'] = $rlt['local_tcs_profit'] + $rlt['local_tcs_mngt'];

        $rlt['outstation_tcs_gross_profit'] = $rlt['outstation_tcs_profit'] + $rlt['outstation_tcs_mngt'];

        $rlt['radio_non_tcs_gross_profit'] = $rlt['radio_non_tcs_profit'] + $rlt['radio_non_tcs_mngt']; 

        $rlt['local_non_tcs_gross_profit'] = $rlt['local_non_tcs_profit'] + $rlt['local_non_tcs_mngt']; 

        $rlt['outstation_non_tcs_gross_profit'] = $rlt['outstation_non_tcs_profit'] + $rlt['outstation_non_tcs_mngt']; 

        $response = array('success' => "1", 'data'=> $rlt);

        $this->response($this->json($response), 200);

    }

    private function rejectEditedOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        $reject_reason = isset($this->_request['reject_reason']) ? trim($this->_request['reject_reason']) : '';
        if ($reject_reason == '') {
            $response = array( 'success' => "0", 'error' => 'Reject reason is required' );
            $this->response($this->json($response), 200);
            return;
        }

        $reject_reason = mysqli_real_escape_string($this->db, $reject_reason);
        $reason_update = '';
        foreach (array('reject_reason', 'rejection_reason', 'rejected_reason') as $reason_column) {
            $column_check = mysqli_query($this->db, "SHOW COLUMNS FROM unapprove_operator_rates LIKE '$reason_column'");
            if ($column_check && mysqli_num_rows($column_check) > 0) {
                $reason_update = ", $reason_column='$reject_reason'";
                break;
            }
        }

		mysqli_query($this->db,"UPDATE unapprove_operator_rates SET is_rejected=1,rejected_by='$taxivaxi_admin_id', rejected_at=NOW() $reason_update where rate_id='$rate_id'");

        if (!mysqli_error($this->db)) {

            $result = array( 'access_token' => $token_id, 'message' => 'Rate Reject Successfully' );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );

            $this->response($this->json($response), 200);

        }

    }

    private function rejectAddedOperatorRate()

    {

        $token_id = $this->_request['access_token'];

        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

		mysqli_query($this->db,"UPDATE operator_rates SET is_rejected=1,rejected_by='$taxivaxi_admin_id', rejected_at=NOW() where id='$rate_id'");

        if (!mysqli_error($this->db)) {

            $result = array( 'access_token' => $token_id, 'message' => 'Rate Reject Successfully' );

            $success = array('success' => "1","error" => "","response" => $result);

            $this->response($this->json($success), 200);

        } else {

            $response = array( 'success' => "0", 'error' => mysqli_error($this->db)  );

            $this->response($this->json($response), 200);

        }

    }

    private function getOperatorEditedRateDetails()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $rate_id = $this->_request['rate_id'];

        try {

            $sql = mysqli_query($this->db, "SELECT * from unapprove_operator_rates where rate_id = '$rate_id' AND is_rejected=0 LIMIT 1");

            $sql1 = mysqli_query($this->db, "SELECT driver_day_rate,night_start_time,night_end_time from operator_rates where id = '$rate_id' AND is_rejected=0 LIMIT 1 ");

            if (mysqli_num_rows($sql) > 0) {

           $result = [];

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $result = array_merge($result, mysqli_fetch_array($sql1, MYSQLI_ASSOC));

                $result = array(

                    'access_token' => $token_id,

                    'Rate' => $result

                );

                $success = array( 'success' => "1", "error" => "", "response" => $result  );

                $this->response($this->json($success), 200);

            } else {

                $response = array( 'success' => "0",'error' => 'No Result Found' );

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

    private function getCabTravelPolicyByPeople(){

        $token_id = $this->_request['access_token'];

        // $people_id = $this->checkPeople($token_id);

        $people_id = $this->_request['people_id'];

        $query = "SELECT

            d.name AS designation_name,

            hbp.max_budget AS taxi_budget,hbp.tier as taxi_tier, GROUP_CONCAT(DISTINCT c.name

            ORDER BY c.name ASC) AS taxi_city_names

            FROM people p

            LEFT JOIN designations d ON d.id = p.designation

            INNER JOIN taxi_budget_policies hbp ON hbp.designation_id = d.id

            LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.city_ids)

            WHERE p.id = '$people_id'

            group by p.id,hbp.tier;";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) 

        {

            $logs = array();

            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 

            {

                        $tier = $rlt['taxi_tier'];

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

                        $rlt['taxi_eligibility_tier'] = $tier_name;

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
    
    public function updateTaxiOperatorDetails()
    {
        try{
        mysqli_begin_transaction($this->db);

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->_request['booking_id'];

        $operator_id = $this->_request['operator_id'];

        $operator_rate_id = $this->_request['operator_rate_id'];


        $sqlo = mysqli_query($this->db, "SELECT * from operators where id = '$operator_id' LIMIT 1");

        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

        $name = mysqli_escape_string($this->db, $resulto['operator_name']);

        $email = $resulto['operator_email'];

        $contact_no = $resulto['operator_contact'];

        $sqlt = mysqli_query($this->db, "SELECT city_id, taxi_type_id, tour_type, pickup_datetime, operator_package, operator_id, operator_name, reference_no, is_invoice FROM bookings WHERE  is_deleted = 0 and id = '$booking_id'");

        $resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);

        $city_id = mysqli_escape_string($this->db, $resultt['city_id']);

        $taxi_type_id = mysqli_escape_string($this->db, $resultt['taxi_type_id']);

        $tour_type = mysqli_escape_string($this->db, $resultt['tour_type']);
        $journey_date =  $resultt['pickup_datetime'];
        $existing_operator_id = $resultt['operator_id'];
        $existing_operator_name = $resultt['operator_name'];
        $reference_no = $resultt['reference_no'];
     
        if(strtotime($journey_date) <= time() && $auth_id!=103 && $auth_id != 8){
            $success = array( 'success' => "0", "error" => "Journey date has already passed. You cannot update operator.");
            $this->response($this->json($success), 200);
        }

        $sql = mysqli_query($this->db, "select package_name,tour_type from operator_rates where id='$operator_rate_id'");

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $package_name = $rlt['package_name'];
        $op_rate_tour_type = $rlt['tour_type'];

        $operator_invoice = mysqli_query($this->db, "SELECT id, op_level_status FROM operator_invoices WHERE booking_id = '$booking_id' LIMIT 1");
        if (!$operator_invoice) {
            throw new Exception(mysqli_error($this->db));
        }

        $has_operator_invoice = mysqli_num_rows($operator_invoice) > 0;
        if ($has_operator_invoice) {
            $operator_invoice_data = mysqli_fetch_array($operator_invoice, MYSQLI_ASSOC);
            if ((int)$resultt['is_invoice'] !== 1 || (int)$operator_invoice_data['op_level_status'] >= 3) {
                mysqli_rollback($this->db);
                $response = array(
                    'success' => "0",
                    'error' => "Operator Invoice cannot be updated. Please contact System Admin"
                );
                $this->response($this->json($response), 200);
                return;
            }
        }

        $sqlo = mysqli_query($this->db, "SELECT * from operator_contacts where operator_id = '$operator_id'");

        if (mysqli_num_rows($sqlo) > 0) {

            $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);

            if ($resulto['email'])

                $email .= "," . $resulto['email'];

        }

        // Do not allow operator change once voucher has been raised against this booking.
        if ((string)$existing_operator_id !== (string)$operator_id) {
            $has_voucher_raised = false;

            $sqlv = mysqli_query($this->db, "SELECT id FROM duty_slip_log WHERE booking_id = '$booking_id' AND vendor_voucher_created_date IS NOT NULL AND vendor_voucher_created_date != '0000-00-00 00:00:00' LIMIT 1");
            if ($sqlv && mysqli_num_rows($sqlv) > 0) {
                $has_voucher_raised = true;
            }

            if (!$has_voucher_raised && $reference_no) {
                $reference_no_escaped = mysqli_real_escape_string($this->db, $reference_no);
                $sqlv2 = mysqli_query($this->db, "SELECT id FROM vendor_payment_voucher WHERE remarks LIKE '%$reference_no_escaped%' LIMIT 1");
                if ($sqlv2 && mysqli_num_rows($sqlv2) > 0) {
                    $has_voucher_raised = true;
                }
            }

            if ($has_voucher_raised) {
                $notify_email = TAXIVAXI_TAXI_EMAILS;
                $admin_name = 'Admin';
                $sqla = mysqli_query($this->db, "SELECT username,email FROM taxivaxi_admins WHERE id = '$auth_id' LIMIT 1");
                if ($sqla && mysqli_num_rows($sqla) > 0) {
                    $admin_data = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                    if (!empty($admin_data['email'])) {
                        $notify_email = $admin_data['email'];
                    }
                    if (!empty($admin_data['username'])) {
                        $admin_name = $admin_data['username'];
                    }
                }

                $mail_subject = $reference_no . " | Operator Change Blocked | Advance Voucher Raised";
                $mail_body = "Hi " . $admin_name . ",<br><br>"
                    . "IT Team will discuss tomorrow because you couldn't change operator right now, because advance voucher is already raised against this booking.<br><br>"
                    . "Booking ID: " . $reference_no . "<br>"
                    . "Current Operator: " . $existing_operator_name . "<br>"
                    . "New Operator: " . $name . "<br><br>"
                    . "Regards,<br>TaxiVaxi";
                    
                    
                $this->sendAsyncEmail("sendEmail", $notify_email, $mail_subject, $mail_body, '', 'cab@cotrav.co', "sonali.magar@cotrav.co", "", "");

                mysqli_rollback($this->db);
                $success = array('success' => "0", "error" => "Advance voucher already raised against this booking. Operator cannot be changed right now.");
                $this->response($this->json($success), 200);
                return;
            }
        }
        
        // Delete from Operator portal if assigned previously

        mysqli_query($this->db, "DELETE from operator_bookings where booking_id = '$booking_id' and is_corporate = 1");

        mysqli_query($this->db, "UPDATE bookings SET operator_id='$operator_id', operator_name = '$name',operator_email = '$email',operator_contact = '$contact_no', operator_package = '$package_name',operator_rate_id='$operator_rate_id',operator_assign_by='$auth_id',operator_assign_date=now() where id = '$booking_id'");

            // Recalculate an existing operator invoice whenever the operator or
            // rate is updated. Different rates can share the same package name.
            if ($has_operator_invoice) {
                if ($op_rate_tour_type == 1) {
                    $this->updateLocalOperatorSystemInvoice($booking_id, $auth_id);
                } elseif ($op_rate_tour_type == 2) {
                    $this->updateOutstationOperatorSystemInvoice($booking_id, $auth_id);
                }
            }
        
        $sqll = mysqli_query($this->db, "SELECT b.*, r.package_name,c.name `city`, tt.name `taxi_type_namee`, g.group_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from bookings `b`

			left join `groups` `g` on b.group_id = g.id

			left join rates `r` on b.rate_id = r.id

			left join taxi_types `tt` on b.taxi_type_id = tt.id

			left join cities `c` on b.city_id = c.id

            left join admins `a` on b.admin_id = a.id

			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

			where  b.is_deleted = 0 and b.id = '$booking_id'");

        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);

        $r_no = $resultl['reference_no'];

        $city_id = $resultl['city_id'];

        $taxi_type_name = $resultl['taxi_type_name'];

        $booking_ref_no = $resultl['reference_no'];

        $tour_type = $resultl['tour_type'];


        if ($tour_type == '1' || $tour_type == '2') {
            mysqli_query($this->db, "INSERT INTO operator_bookings (booking_id,booking_ref_no, operator_id, city_id, taxi_type,package_name,rate_id) VALUES ('$booking_id','$booking_ref_no', '$operator_id', '$city_id', '$taxi_type_name','$package_name','$operator_rate_id')");
        }
        
        mysqli_commit($this->db);

        $result = array(

            'access_token' => $token_id,

            'Message' => 'Operator Details Updated Successfully',

        );

        $success = array(

            'success' => "1",

            "error" => "",

            "response" => $result

        );

        $this->response($this->json($success), 200);

    } catch (Exception $e) {
    mysqli_rollback($this->db); 
            $response = array(

                'success' => "0",

                'error' => $e->getMessage()

            );

            $this->response($this->json($response), 200);

        }
    }
    
    private function checkIsOperatorAlreadyAssign()
    {

        $pickup_datetime = $this->_request['pickup_datetime'];

        $driver_contact = $this->_request['driver_contact'];
        $taxi_reg_no = $this->_request['taxi_reg_no'];
         
        $query1=mysqli_query($this->db,"SELECT id, pickup_datetime FROM bookings WHERE  is_deleted = 0 and (driver_contact = '$driver_contact' OR taxi_reg_no='$taxi_reg_no') AND pickup_datetime BETWEEN DATE_SUB('$pickup_datetime', INTERVAL 12 HOUR) AND DATE_ADD('$pickup_datetime', INTERVAL 12 HOUR)");
      
        if (mysqli_num_rows($query1) > 0) {
            $response = array( 'success' => "0",'error' => 'Driver is already assigned to another booking. Please assign a different driver.');
            $this->response($this->json($response), 200);
        }else{
          $response = array( 'success' => "1",'message' => 'Driver not assign to any booking');
            $this->response($this->json($response), 200);  
        }
    }
    
    
    private function getAllAdminInvoiceTaxiBookings()

    {

        $token_id = $this->_request['access_token'];

        $admin = $this->checkAdmin($token_id);

        $admin_id = $admin['admin_id'];
        
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate)); 
        $endDate = $endDate." 23:59:59";
        $pending_invoices = array();
        
        $status = $this->_request['status'];
        $billing_date_basis = $this->_request['billing_date_basis'];
        
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status']; 

        if (is_string($invoice_status)) {
            if($invoice_status != 'all'){
                $invoice_status = explode(',', $invoice_status);
            }
        }
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }

        $booking_id = $this->_request['booking_id'];
        
        try {

            $query = "SELECT 
            c.name `city`,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`,ga.name `approver2_name`,sga.name `approver1_name`,

			g.group_name,sg.subgroup_name,u.user_cid, i.status, 

			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,
			i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,
			 i.tentative_bill_id, pba.passenger_names,ob.tax_invoice_id,ob.reimbursement_invoice_id,

                    b.*, 
                    tt.name AS `taxi_type_name`, 
                    g.zone_name, 
                    u.user_name, 
                    u.user_contact, 
                    i.created AS `invoice_created`, 
                    i.sub_total, 
                    i.spoc_accept_time, 
                    i.admin_accept_time, 
                    i.is_billed, 
                    i.status AS `invoice_status`, 
                    i.previous_status, 
                    i.is_auto_cleared_by_spoc, 
                    i.comment_client, 
                    i.rejected_by, 
                    i.spoc_reject_time, 
                    i.admin_reject_time, 
                    bills.bill_reference_no, 
                    bills.is_paid, 
                    bills.created_at AS `bill_date`, 
                    bills.payment_date,
                    r.package_name `rate_name`,
                    pba.passenger_details,
                    feedback.average_rating,
                    feedback.userf_name_with_ratings

                FROM 
                    `bookings` AS `b`
                    left join cities `c` on b.city_id = c.id
                    LEFT JOIN `invoice` AS `i` ON b.invoice_id = i.id 
                    LEFT JOIN `bills` ON i.bill_id = bills.id
                    LEFT JOIN `user_bookings` AS `ub` ON ub.booking_id = b.id 
                    LEFT JOIN `users` AS `u` ON ub.user_id = u.id
                    LEFT JOIN `subgroups` AS `sg` ON b.subgroup_id = sg.id
                    LEFT join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                    LEFT JOIN `groups` AS `g` ON b.group_id = g.id
                    LEFT join group_authenticater `ga` on g.authenticater_id = ga.id
                    LEFT JOIN `taxi_types` AS `tt` ON b.taxi_type_id = tt.id
                    LEFT JOIN `rates` `r` ON b.rate_id = r.id
                    left join bills_offline ob on ob.id = b.offline_bill_id
                    left join (
        				SELECT pbp.booking_id,
                            GROUP_CONCAT(CONCAT(IFNULL(p.people_name, ''), ' (', IFNULL(p.people_cid, ''), ')') ORDER BY pbp.id SEPARATOR ', ') `passenger_names`,
                            GROUP_CONCAT(DISTINCT CONCAT(IFNULL(p.people_name, ''), ' (', IFNULL(p.people_contact, ''), ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details
        				from people_bookings `pbp`
        				left join people `p` on pbp.people_id = p.id
        				group by pbp.booking_id
        			) `pba` on pba.booking_id = b.id
                    left join (
                        SELECT tsf.booking_id,
                            AVG(tsf.rating) AS average_rating,
                            GROUP_CONCAT(
                                CONCAT(
                                    CASE 
                                        WHEN tsf.user_type = 'employee' THEN pf.people_name
                                        ELSE uf.user_name
                                    END,
                                    ' (', 
                                    tsf.rating, ')'
                                ) ORDER BY tsf.rating DESC SEPARATOR ','
                            ) AS userf_name_with_ratings
                        from taxi_services_feedback `tsf`
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
                        group by tsf.booking_id
                    ) feedback on feedback.booking_id = b.id
                WHERE 
                    ub.admin_id = '$admin_id' ";
                    
                    if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.pickup_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                $query .= " AND i.status IN ($status_list) ";
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND ub.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
                    }elseif($is_filter == 2){
                        
                        if($booking_id){
                            $query .= " AND (b.id = '$booking_id' or b.reference_no = '$booking_id' ) ";
                        }
                        
                        if($from_date){
                            if($billing_date_basis=='service_date'){
                                $query .= " AND b.pickup_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }else{
                                $query .= " AND b.booking_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                if($status_list){
                                    $query .= " AND i.status IN ($status_list) ";
                                }
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma)  ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND ub.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date'){
                            $query .= " AND b.pickup_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
            
            
            
            
            
            $query .= " GROUP BY b.id ";
                    
            if($billing_date_basis=='service_date'){
                $query .= "ORDER BY b.pickup_datetime";
            }else{
                $query .= "ORDER BY b.booking_date";
            }        

            $sql = mysqli_query($this->db, $query);

            if (!$sql) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db), 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
            
            // echo $query;die;

            if (mysqli_num_rows($sql) > 0) {

                $result = array();
                $result1 = array();
               

                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                    // $rlt_id = $rlt['id'];

                    // $queryrate = "Select r.package_name as rate_name from rates `r` left join bookings `b` on b.rate_id = r.id where b.id = '$rlt_id' ";

                    // $sqlrate = mysqli_query($this->db, $queryrate);

                    // $rltrate = mysqli_fetch_array($sqlrate, MYSQLI_ASSOC);

                    // $rlt['rate_name'] = $rltrate['rate_name'];

                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];

                    $status_spoc = $rlt['status_user'];

                    $status_employee = $rlt['status_employee'];

                    $status_taxivaxi_color = 'blue';

                    $status_auth1 = $rlt['status_auth1'];

                    $status_auth2 = $rlt['status_auth2'];

                    $status_company = '';

                    $status_company_color = 'blue';

                    $rlt['booking_type'] = '';

                    if ($status_spoc == '2') {

                        $status_company = 'Cancelled | SPOC';

                        $status_company_color = 'red';

                    }elseif ($status_employee == '2') {

                        $status_company = 'Cancelled | Employee';

                        $status_company_color = 'red';

                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {

                        $status_company = 'Pending | Approver';

                        $status_company_color = 'orange';

                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {

                        $status_company = 'Rejected | Approver';

                        $status_company_color = 'red';

                    } else {

                        $status_company = 'Approved';

                        $status_company_color = 'green';

                    }

                    switch ($status_taxivaxi) {

                        case '0':

                            {

                                $status_taxivaxi = 'Pending';

                                $status_taxivaxi_color = 'orange';

                                break;

                            }

                        case '1':

                            {

                                $status_taxivaxi = 'Accepted';

                                $status_taxivaxi_color = 'blue';

                                break;

                            }

                        case '2':

                            {

                                $status_taxivaxi = 'Rejected';

                                $status_taxivaxi_color = 'red';

                                break;

                            }

                        case '3':

                            {

                                $status_taxivaxi = 'Assigned';

                                $status_taxivaxi_color = 'green';

                                break;

                            }

                    }

                    $pickup_datetime = $rlt['pickup_datetime'];

                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {

                        $rlt['booking_type'] = 'rejected';

                    } elseif ($rlt['is_invoice'] == '1') {

                        switch ($rlt['invoice_status']) {

                            case '1':

                                $rlt['booking_type'] = 'unbilled';

                                break;

                            case '2':

                                $rlt['booking_type'] = 'pending_admin_approval';

                                $pending_invoices[] = $rlt['id'];

                                break;

                            case '3':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                            case '4':

                                $rlt['booking_type'] = 'billed';

                                break;

                            case '5':

                                $rlt['booking_type'] = 'paid';

                                break;

                            case '6':

                                $rlt['booking_type'] = 'cleared_for_billing';

                                break;

                            case '7':

                                $rlt['booking_type'] = 'pending_correction';

                                break;

                        }

                    } elseif (time() < (strtotime($pickup_datetime) + 43200)) {

                        if ($status_taxivaxi == 'Assigned') {

                            $rlt['booking_type'] = 'assigned';

                        } else {

                            $rlt['booking_type'] = 'unassigned';

                        }

                    } else {

                        $rlt['booking_type'] = 'archived';

                    }

                    if ($rlt['tour_type'] == '0')

                        $rlt['tour_type'] = 'Radio';

                    elseif ($rlt['tour_type'] == '1')

                        $rlt['tour_type'] = 'Local';

                    else

                        $rlt['tour_type'] = 'Outstation';

                    $rlt['status_company'] = $status_company;

                    $rlt['status_company_color'] = $status_company_color;

                    $rlt['status_taxivaxi'] = $status_taxivaxi;

                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    array_push($result, $rlt);
                    
                    if($is_filter == 1){
                        $rlt2 = array();
                    $booking_datetime = $rlt['booking_date'];
    
                        $booking_date = explode(' ', $booking_datetime)[0];
    
                        $booking_time = explode(' ', $booking_datetime)[1];
    
                        $pickup_datetime = $rlt['pickup_datetime'];
    
                        $pickup_date = explode(' ', $pickup_datetime)[0];
    
                        $pickup_time = explode(' ', $pickup_datetime)[1];

    
                        $rlt2['Booking ID'] = $rlt['reference_no'];
                        
                        if($admin_id == '1'){
                            $rlt2['Booking ID'] = '';
    
                            // $rlt2['Booking Type'] = $rlt['booking_type'];
        
                            $rlt2['Duty Slip'] = $rlt['duty_slip'];
        
                            $rlt2['City'] = '';
        
                            $rlt2['Assessment Code'] = '';
        
                            $rlt2['Assessment City'] = '';
        
                            $rlt2['Reason for Booking'] = $rlt['reason_booking'];
        
                            $rlt2['Zone'] = '';
        
                            $rlt2['Group Name'] = '';
        
                            $rlt2['Subgroup Name'] = '';
        
                            $rlt2['SPOC Name'] = '';
        
                            $rlt2['Passengers'] = '';
        
                            $rlt2['Booking Date'] = '';
        
                            $rlt2['Booking Time'] = '';
        
                            //$rlt2['SPOC Status'] = '';
        
                            $rlt2['Approver Name'] = '';
        
                            $rlt2['Approved Date'] = '';
    
                            $rlt2['Approved Time'] = '';
        
                            //$rlt2['Approver Status'] = '';
        
                            $rlt2['Pickup Location'] = '';
        
                            $rlt2['Drop Location'] = '';
        
                            $rlt2['Pickup Date'] = '';
        
                            $rlt2['Pickup Time'] = '';
        
                            $rlt2['Drop Date'] = '';
        
                            $rlt2['Drop Time'] = '';
        
                            $rlt2['Package Name'] = '';
        
                            $rlt2['Tour Type'] = '';
        
                            $rlt2['Vehicle Type'] = '';
        
                            $rlt2['Driver Name'] = $rlt['driver_name'];
        
                            $rlt2['Driver Contact'] = $rlt['driver_contact'];
        
                            $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
        
                            // $rlt2['Operator Name'] = $rlt['operator_name'];
        
                            $rlt2['No. Of Seats'] = '';
        
                            //$rlt2['TaxiVaxi Status'] = '';
        
                            $rlt2['Assign Date'] = '';
        
                            $rlt2['Assign Time'] = '';
        
                            $rlt2['Rejected By'] = '';
        
                            $rlt2['Reject Reason'] = '';
        
                            $rlt2['Reject Date'] = '';
        
                            $rlt2['Reject Time'] = '';
        
                            $rlt2['Current Booking Status'] = '';
        
                            $rlt2['Hours/Days Done'] = '';
        
                            $rlt2['Allowed Hours'] = '';
        
                            $rlt2['Extra Hours'] = '';
        
                            $rlt2['Rate per Hour'] = '';
        
                            $rlt2['Extra Hour Charge'] = '';
        
                            $rlt2['Kms Done'] = '';
        
                            $rlt2['Allowed Kms'] = '';
        
                            $rlt2['Extra Kms'] = '';
        
                            $rlt2['Rate Per Km'] = '';
        
                            $rlt2['Extra Km Charge'] = '';
        
                            $rlt2['Regular Driver Charge'] = $regular_driver_charge;
        
                            $rlt2['Extra Driver Allowance'] = $extra_driver_charge;
        
                            $rlt2['Base Price'] = '';
    
                            $rlt2['Reimbursement Tax'] = '';
        
                            $rlt2['Extras'] = '';
        
                            $rlt2['Usage Charge'] = '';
        
                            $rlt2['Management Fee'] = '';
        
                            $rlt2['Base AMT'] = '';
        
                            $rlt2['GST'] = '';
        
                            $rlt2['Sub Total'] = '';
        
                            $rlt2['Estimated Amount'] = '';
        
                            $rlt2['Is Auto Approved'] = '';
        
                            //$rlt2['Bill ID'] = '';
        
                            //$rlt2['Bill Date'] = '';
        
                            $rlt2['Billing Entity'] = $rlt['billing_entity'];
        
                            $rlt2['Invoice Created'] = $rlt['invoice_created'];
        
                            $rlt2['SPOC Cleared Date'] = $rlt['spoc_accept_time'];
        
                            $booking_id = $rlt['id'];
    
                            if($hourdiff >= 48) //If booking is older than 1 day, then show the booking as cancelled if it is not assigned'
        
                        	{
        
        						if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
        
                        			$rlt2['Current Booking Status'] = 'Cancelled';
        
                        		if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
        
                        			$rlt2['Current Booking Status'] = 'Cancelled';
        
        					}
        
                            $rlt2['Passengers'] = $rlt['passenger_names'];
        
                            //$rlt2['Passengers'] = $rlt['passenger_details'];
        
                            $booking_datetime = $rlt['booking_date'];
        
                            $booking_date = explode(' ', $booking_datetime)[0];
        
                            $booking_time = explode(' ', $booking_datetime)[1];
        
                            $pickup_datetime = $rlt['pickup_datetime'];
        
                            $pickup_date = explode(' ', $pickup_datetime)[0];
        
                            $pickup_time = explode(' ', $pickup_datetime)[1];
        
                            $user_cancel_datetime = $rlt['user_cancel_date'];
        
                            $employee_cancel_datetime = $rlt['employee_cancel_date'];
        
                            $approved_datetime = $rlt['approved_date'];
        
                            $rejected_datetime = $rlt['rejected_date'];
        
                            $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
        
                            $assign_datetime = $rlt['assign_date'];
        
                            $rlt2['Booking ID'] = $rlt['reference_no'];
        
                            $rlt2['City'] = $rlt['city'];
        
                            $rlt2['Assessment Code'] = $rlt['ass_code'];
        
                            $rlt2['Assessment City'] = $rlt['assessment_city'];
    
                            switch ($rlt['tour_type']) {
        
                                case '0':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Radio';
        
                                        break;
        
                                    }
        
                                case '1':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Local';
        
                                        break;
        
                                    }
        
                                case '2':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Outstation';
        
                                        break;
        
                                    }
        
                            }
    
                            $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
        
                            $rlt2['Vehicle Type'] = $rlt['taxi_type_name'];
        
                            $rlt2['Package Name'] = $rlt['rate_name'];
        
                            $rlt2['Pickup Location'] = $rlt['pickup_location'];
        
                            $rlt2['Drop Location'] = $rlt['drop_location'];
        
                            $rlt2['Booking Date'] = $booking_date;
        
                            $rlt2['Booking Time'] = $booking_time;
        
                            $rlt2['Pickup Date'] = $pickup_date;
        
                            $rlt2['Pickup Time'] = $pickup_time;
    
                            /*switch ($rlt['status_user']) {
        
                                case '1':
        
                                    {
        
                                        $rlt2['SPOC Status'] = 'Active';
        
                                        break;
        
                                    }
        
                                case '2':
        
                                    {
        
                                        $rlt2['SPOC Status'] = 'Cancelled';
        
                                        break;
        
                                    }
        
                            }*/
    
                            if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
        
                                $rlt2['Pickup Date'] = $rlt['pickup_date'];
        
                                $rlt2['Pickup Time'] = $rlt['pickup_time'];
        
                                $rlt2['Drop Date'] = $rlt['drop_date'];
        
                                $rlt2['Drop Time'] = $rlt['drop_time'];
        
                            }
        
                            /*
        
                             * $rlt2['SPOC Cancel Date'] = "";
        
                             * $rlt2['SPOC Cancel Time'] = "";
        
                             * if($user_cancel_datetime)
        
                             * {
        
                             * $rlt2['SPOC Cancel Date'] = explode(' ',$user_cancel_datetime)[0];
        
                             * $rlt2['SPOC Cancel Time'] = explode(' ',$user_cancel_datetime)[1];
        
                             * }
        
                             */
        
                            /*if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
        
                                $rlt2['Approver Status'] = 'No Action';
        
                            }*/
    
                            if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
        
                                $rlt['Approver Status'] = 'Approved';
        
                                if ($rlt['status_auth1'] == '1')
        
                                    $rlt2['Approver Name'] = $rlt['approver1_name'];
        
                                else
        
                                    $rlt2['Approver Name'] = $rlt['approver2_name'];
        
                            }
    
                            /*if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
        
                                $rlt2['Approver Status'] = 'Cancelled';
        
                            }*/
        
                            if ($approved_datetime) {
        
                                $rlt2['Approved Date'] = explode(' ', $approved_datetime)[0];
        
                                $rlt2['Approved Time'] = explode(' ', $approved_datetime)[1];
        
                            }
        
                            if ($rejected_datetime) {
        
                                $rlt2['Reject Date'] = explode(' ', $rejected_datetime)[0];
        
                                $rlt2['Reject Time'] = explode(' ', $rejected_datetime)[1];
        
                            }
        
                            if($rlt['Approver Status'] != 'Approved')
        
                            {
        
        						$rlt2['Approved Date'] = '';
        
                                $rlt2['Approved Time'] = '';
        
        					}
    
                            /*switch ($rlt['status_auth_taxivaxi']) {
        
                                case '0':
        
                                    {
        
                                        $rlt2['TaxiVaxi Status'] = 'No Action';
        
                                        break;
        
                                    }
        
                                case '1':
        
                                    {
        
                                        $rlt2['TaxiVaxi Status'] = 'Accepted';
        
                                        break;
        
                                    }
        
                                case '2':
        
                                    {
        
                                        $rlt2['TaxiVaxi Status'] = 'Cancelled';
        
                                        break;
        
                                    }
        
                                case '3':
        
                                    {
        
                                        $rlt2['TaxiVaxi Status'] = 'Assigned';
        
                                        break;
        
                                    }
        
                            }*/
    
                            if ($assign_datetime) {
        
                                $rlt2['Assign Date'] = explode(' ', $assign_datetime)[0];
        
                                $rlt2['Assign Time'] = explode(' ', $assign_datetime)[1];
        
                            }
        
                            if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
        
                                if ($rlt['status_auth1'] == '2')
        
                                    $rlt2['Rejected By'] = $rlt['approver1_name'];
        
                                else
        
                                    $rlt2['Rejected By'] = $rlt['approver2_name'];
        
                                $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
        
                            } elseif ($rlt['status_auth_taxivaxi'] == '2') {
        
                                $rlt2['Rejected By'] = "TaxiVaxi";
        
                                $rlt2['Reject Date'] = explode(' ', $rlt['tv_accept_reject_date'])[0];
        
                                $rlt2['Reject Time'] = explode(' ', $rlt['tv_accept_reject_date'])[1];
        
                                $rlt2['Reject Reason'] = $rlt['cancel_reason'];
        
                            }
    
        					if($rlt['is_billed'] == '1')
        
        					{
        
        						$rlt2['Current Booking Status'] = 'Billed';
        
        					}
        
                            elseif($rlt['status'] == '10') //Proforma Invoice Generated
        
                            {
        
                                $rlt2['Current Booking Status'] = 'Billed';
        
                            }
        
        					elseif($rlt['status'] == '9')
        
        					{
        
        						$rlt2['Current Booking Status'] = 'Shared for Finance Validation';
        
        					}
    
        					elseif($rlt['is_invoice'] == '1')
        
        					{
        
                                switch($rlt['status'])
        
                                {
        
                                    case '1':
        
                                        $rlt2['Current Booking Status'] = 'Pending for SPOC Approval';
        
                                        break;
        
                                    case '2':
        
                                        $rlt2['Current Booking Status'] = 'Pending for Admin Approval';
        
                                        break;
        
                                    case '3':
        
                                        $rlt2['Current Booking Status'] = 'Under Correction Raised By SPOC';
        
                                        break;
        
                                    case '7':
        
                                        $rlt2['Current Booking Status'] = 'Under Correction Raised By Admin';
        
                                        break;
        
                                    case '6':
        
                                        $rlt2['Current Booking Status'] = 'Cleared for Billing';
        
                                        break;
        
                                    case '4':
        
                                        $rlt2['Current Booking Status'] = 'Billed';
        
                                        break;
        
                                    case '5':
        
                                        $rlt2['Current Booking Status'] = 'Billed';
        
                                        break;
        
                                    case '8':
        
                                        $rlt2['Current Booking Status'] = 'Not to be Billed';
        
                                        break;
        
                                }
        
        					}
    
                            elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
        
                                $rlt2['Current Booking Status'] = 'Cancelled';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
        
                                $rlt2['Current Booking Status'] = 'Accepted By TaxiVaxi';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
        
                                $rlt2['Current Booking Status'] = 'Assigned';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
        
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
        
                                    $rlt2['Current Booking Status'] = 'Pending | Approver';
        
                                else
        
                                    $rlt2['Current Booking Status'] = 'Pending | TaxiVaxi';
        
                            }
        
                            $rlt2['Zone'] = $rlt['zone_name'];
    
                            $rlt2['Group Name'] = $rlt['group_name'];
        
                            $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
        
                            $rlt2['SPOC Name'] = $rlt['user_name'];
        
                            $rlt2['Hours/Days Done'] = "";
        
                            $rlt2['Allowed Hours'] = "";
        
                            $rlt2['Extra Hours'] = "";
        
                            $rlt2['Rate per Hour'] = "";
        
                            $rlt2['Extra Hour Charge'] = "";
        
                            $rlt2['Kms Done'] = "";
        
                            $rlt2['Allowed Kms'] = "";
        
                            $rlt2['Extra Kms'] = "";
        
                            $rlt2['Rate Per Km'] = "";
        
                            $rlt2['Extra Km Charge'] = "";
        
                            //$rlt2['Driver/Night Charge'] = "";
        
                            $rlt2['Base Price'] = "";
        
                            $rlt2['Reimbursement Tax'] = "";
        
                            $rlt2['Extras'] = "";
    
                            if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
        
                                $rlt2['Hours/Days Done'] = $rlt['hours_done'];
        
                                $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
        
                                $rlt2['Extra Hours'] = $rlt['extra_hours'];
        
                                $rlt2['Rate per Hour'] = $rlt['hour_rate'];
        
                                $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
        
                                $rlt2['Kms Done'] = $rlt['kms_done'];
        
                                $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
        
                                $rlt2['Extra Kms'] = $rlt['extra_kms'];
        
                                $rlt2['Rate Per Km'] = $rlt['km_rate'];
        
                                $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
        
                                //$rlt2['Driver/Night Charge'] = $rlt['driver'];
        
                                $rlt2['Base Price'] = $rlt['base_rate'];
        
                                $rlt2['Reimbursement Tax'] = $rlt['tax'];
        
                                $rlt2['Extras'] = $rlt['extras'];
        
                            }
        
                            $rlt2['Usage Charge'] = $rlt['total'];
        
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
        
                            $rlt2['Base AMT'] = $rlt['sub_total'] - $rlt['taxivaxi_tax_charge'];
        
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
    
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Estimated Amount'] = '';
        
                            if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')
        
                                $rlt2['Estimated Amount'] = '';
        
                            else
        
                                $rlt2['Estimated Amount'] = $rlt['rate_base_rate'] + $rlt['rate_night_rate'] + (0.05 * ($rlt['rate_base_rate'] + $rlt['rate_night_rate'])) + 118;
        
                            $rlt2['Is Auto Approved'] = 'NA';
        
                            if ($rlt['is_auto_cleared_by_spoc'] == '1')
        
                                $rlt2['Is Auto Approved'] = 'Yes';
        
                            elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
        
                                $rlt2['Is Auto Approved'] = 'No';
        
                            //$rlt2['Bill ID'] = $rlt['bill_reference_no'];
        
                            //$rlt2['Bill Date'] = $rlt['bill_date'];
        
                            array_push($result1, $rlt2);
                        }else{
                            $rlt2['Booking ID'] = '';
                            
                            // $rlt2['Booking Type'] = $rlt['booking_type'];
        
                            $rlt2['Duty Slip'] = $rlt['duty_slip'];
        
                            $rlt2['City'] = '';
        
                            $rlt2['Assessment Code'] = '';
        
                            $rlt2['Assessment City'] = '';
        
                            $rlt2['Reason for Booking'] = $rlt['reason_booking'];
        
                            
                            $rlt2['SPOC Name'] = '';
        
                            $rlt2['Passengers'] = '';
        
                            $rlt2['Booking Date'] = '';
        
                            $rlt2['Booking Time'] = '';
        
                            //$rlt2['SPOC Status'] = '';
        
                            
        
                            $rlt2['Pickup Location'] = '';
        
                            $rlt2['Drop Location'] = '';
        
                            $rlt2['Pickup Date'] = '';
        
                            $rlt2['Pickup Time'] = '';
        
                            $rlt2['Drop Date'] = '';
        
                            $rlt2['Drop Time'] = '';
        
                            $rlt2['Package Name'] = '';
        
                            $rlt2['Tour Type'] = '';
        
                            $rlt2['Vehicle Type'] = '';
        
                            $rlt2['Driver Name'] = $rlt['driver_name'];
        
                            $rlt2['Driver Contact'] = $rlt['driver_contact'];
        
                            $rlt2['Taxi Reg No.'] = $rlt['taxi_reg_no'];
        
                            // $rlt2['Operator Name'] = $rlt['operator_name'];
        
                            $rlt2['No. Of Seats'] = '';
        
                            $rlt2['Hours/Days Done'] = '';
        
                            $rlt2['Allowed Hours'] = '';
        
                            $rlt2['Extra Hours'] = '';
        
                            $rlt2['Rate per Hour'] = '';
        
                            $rlt2['Extra Hour Charge'] = '';
        
                            $rlt2['Kms Done'] = '';
        
                            $rlt2['Allowed Kms'] = '';
        
                            $rlt2['Extra Kms'] = '';
        
                            $rlt2['Rate Per Km'] = '';
        
                            $rlt2['Extra Km Charge'] = '';
        
                            $rlt2['Regular Driver Charge'] = $regular_driver_charge;
        
                            $rlt2['Extra Driver Allowance'] = $extra_driver_charge;
        
                            $rlt2['Base Price'] = '';
    
                            $rlt2['Reimbursement Tax'] = '';
        
                            $rlt2['Extras'] = '';
        
                            $rlt2['Usage Charge'] = '';
        
                            $rlt2['Management Fee'] = '';
        
                            $rlt2['Base AMT'] = '';
        
                            $rlt2['GST'] = '';
        
                            $rlt2['Sub Total'] = '';
        
                            $rlt2['Estimated Amount'] = '';
        
                            $rlt2['Is Auto Approved'] = '';
        
                            //$rlt2['Bill ID'] = '';
        
                            //$rlt2['Bill Date'] = '';
        
                            $rlt2['Billing Entity'] = $rlt['billing_entity'];
        
                            $rlt2['Invoice Created'] = $rlt['invoice_created'];
        
                            $rlt2['SPOC Cleared Date'] = $rlt['spoc_accept_time'];
        
                            $booking_id = $rlt['id'];
    
                            if($hourdiff >= 48) //If booking is older than 1 day, then show the booking as cancelled if it is not assigned'
        
                        	{
        
        						if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
        
                        			$rlt2['Booking Status'] = 'Cancelled By Vendor';
        
                        		if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
        
                        			$rlt2['Booking Status'] = 'Cancelled By Client';
        
        					}
        
                            $rlt2['Passengers'] = $rlt['passenger_names'];
        
                            //$rlt2['Passengers'] = $rlt['passenger_details'];
        
                            $booking_datetime = $rlt['booking_date'];
        
                            $booking_date = explode(' ', $booking_datetime)[0];
        
                            $booking_time = explode(' ', $booking_datetime)[1];
        
                            $pickup_datetime = $rlt['pickup_datetime'];
        
                            $pickup_date = explode(' ', $pickup_datetime)[0];
        
                            $pickup_time = explode(' ', $pickup_datetime)[1];
        
                            $user_cancel_datetime = $rlt['user_cancel_date'];
        
                            $employee_cancel_datetime = $rlt['employee_cancel_date'];
        
                            $approved_datetime = $rlt['approved_date'];
        
                            $rejected_datetime = $rlt['rejected_date'];
        
                            $tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
        
                            $assign_datetime = $rlt['assign_date'];
        
                            $rlt2['Booking ID'] = $rlt['reference_no'];
        
                            $rlt2['City'] = $rlt['city'];
        
                            $rlt2['Assessment Code'] = $rlt['ass_code'];
        
                            $rlt2['Assessment City'] = $rlt['assessment_city'];
    
                            switch ($rlt['tour_type']) {
        
                                case '0':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Radio';
        
                                        break;
        
                                    }
        
                                case '1':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Local';
        
                                        break;
        
                                    }
        
                                case '2':
        
                                    {
        
                                        $rlt2['Tour Type'] = 'Outstation';
        
                                        break;
        
                                    }
        
                            }
    
                            $rlt2['No. Of Seats'] = $rlt['no_of_seats'];
        
                            $rlt2['Vehicle Type'] = $rlt['taxi_type_name'];
        
                            $rlt2['Package Name'] = $rlt['rate_name'];
        
                            $rlt2['Pickup Location'] = $rlt['pickup_location'];
        
                            $rlt2['Drop Location'] = $rlt['drop_location'];
        
                            $rlt2['Booking Date'] = $booking_date;
        
                            $rlt2['Booking Time'] = $booking_time;
        
                            $rlt2['Pickup Date'] = $pickup_date;
        
                            $rlt2['Pickup Time'] = $pickup_time;
    
                            if ($rlt['is_invoice'] == '1' && $rlt['tour_type'] != '0') {
        
                                $rlt2['Pickup Date'] = $rlt['pickup_date'];
        
                                $rlt2['Pickup Time'] = $rlt['pickup_time'];
        
                                $rlt2['Drop Date'] = $rlt['drop_date'];
        
                                $rlt2['Drop Time'] = $rlt['drop_time'];
        
                            }
        
                            
                            if($rlt['is_billed'] == '1')
        
        					{
        
        						$rlt2['Booking Status'] = 'Assigned';
        
        					}
        
                            elseif($rlt[''] == '10') 
        
                            {
        
                                $rlt2['Booking Status'] = 'Assigned';
        
                            }
        
        					elseif($rlt['status'] == '9')
        
        					{
        
        						$rlt2['Booking Status'] = 'Assigned';
        
        					}
    
        					elseif($rlt['is_invoice'] == '1')
        
        					{
        
                                $rlt2['Booking Status'] = 'Assigned';
        
        					}
    
                            elseif ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2')
        
                                $rlt2['Booking Status'] = 'Cancelled By Client';
                                
                            elseif ($rlt['status_auth_taxivaxi'] == '2')
                            
                                $rlt2['Booking Status'] = 'Cancelled By Vendor';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '1')
        
                                $rlt2['Booking Status'] = 'Accepted By Vendor';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '3')
        
                                $rlt2['Booking Status'] = 'Assigned';
        
                            elseif ($rlt['status_auth_taxivaxi'] == '0') {
        
                                if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
        
                                    $rlt2['Booking Status'] = 'Pending from Client';
        
                                else
        
                                    $rlt2['Booking Status'] = 'Pending from Vendor';
        
                            }
                            
        
                            $rlt2['SPOC Name'] = $rlt['user_name'];
        
                            $rlt2['Hours/Days Done'] = "";
        
                            $rlt2['Allowed Hours'] = "";
        
                            $rlt2['Extra Hours'] = "";
        
                            $rlt2['Rate per Hour'] = "";
        
                            $rlt2['Extra Hour Charge'] = "";
        
                            $rlt2['Kms Done'] = "";
        
                            $rlt2['Allowed Kms'] = "";
        
                            $rlt2['Extra Kms'] = "";
        
                            $rlt2['Rate Per Km'] = "";
        
                            $rlt2['Extra Km Charge'] = "";
        
                            //$rlt2['Driver/Night Charge'] = "";
        
                            $rlt2['Base Price'] = "";
        
                            $rlt2['Reimbursement Tax'] = "";
        
                            $rlt2['Extras'] = "";
    
                            if ($rlt['tour_type'] == '1' || $rlt['tour_type'] == '2') {
        
                                $rlt2['Hours/Days Done'] = $rlt['hours_done'];
        
                                $rlt2['Allowed Hours'] = $rlt['allowed_hrs'];
        
                                $rlt2['Extra Hours'] = $rlt['extra_hours'];
        
                                $rlt2['Rate per Hour'] = $rlt['hour_rate'];
        
                                $rlt2['Extra Hour Charge'] = $rlt['extra_hours_charge'];
        
                                $rlt2['Kms Done'] = $rlt['kms_done'];
        
                                $rlt2['Allowed Kms'] = $rlt['allowed_kms'];
        
                                $rlt2['Extra Kms'] = $rlt['extra_kms'];
        
                                $rlt2['Rate Per Km'] = $rlt['km_rate'];
        
                                $rlt2['Extra Km Charge'] = $rlt['extra_kms_charge'];
        
                                //$rlt2['Driver/Night Charge'] = $rlt['driver'];
        
                                $rlt2['Base Price'] = $rlt['base_rate'];
        
                                $rlt2['Reimbursement Tax'] = $rlt['tax'];
        
                                $rlt2['Extras'] = $rlt['extras'];
        
                            }
        
                            $rlt2['Usage Charge'] = $rlt['total'];
        
                            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
        
                            $rlt2['Base AMT'] = $rlt['sub_total'] - $rlt['taxivaxi_tax_charge'];
        
                            $rlt2['GST'] = $rlt['taxivaxi_tax_charge'];
    
                            $rlt2['Sub Total'] = $rlt['sub_total'];
        
                            $rlt2['Estimated Amount'] = '';
        
                            if ($rlt['tour_type'] == '0' || $rlt['status_user'] == '2' || $rlt['status_employee'] == '2' || $rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_auth_taxivaxi'] == '2' || $rlt['is_invoice'] == '1')
        
                                $rlt2['Estimated Amount'] = '';
        
                            else
        
                                $rlt2['Estimated Amount'] = $rlt['rate_base_rate'] + $rlt['rate_night_rate'] + (0.05 * ($rlt['rate_base_rate'] + $rlt['rate_night_rate'])) + 118;
        
                            $rlt2['Is Auto Approved'] = 'NA';
        
                            if ($rlt['is_auto_cleared_by_spoc'] == '1')
        
                                $rlt2['Is Auto Approved'] = 'Yes';
        
                            elseif ($rlt['is_auto_cleared_by_spoc'] == '0')
        
                                $rlt2['Is Auto Approved'] = 'No';
        
                            //$rlt2['Bill ID'] = $rlt['bill_reference_no'];
        
                            $rlt2['Remark'] = '';
                            
                            $rlt2['Tax Invoice Id'] = $rlt['tax_invoice_id'];
                            $rlt2['Reimbursement Invoice Id'] = $rlt['reimbursement_invoice_id'];
                            
                            
        
                            array_push($result1, $rlt2);
                        }
                    }
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //       if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }
                        
                        // array_push($result1, $rlt2);
                      
                }
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'taxi_invoice_data');
        
                    $result = array(
                        'access_token' => $token_id,
                        'InvoicesReport' => $filter_data_csv,
                    );
                }else{
                      $result = array(
                        'access_token' => $token_id,
                        'Bookings' => $result,
                        'PendingInvoices' => $pending_invoices
    
                    );
                    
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
  
    private function getPeopleEmailsCsv($oes,$cotrav_service_email) {
        $emails = [];
        foreach ($oes as $oe) {
            if (!empty($oe['people_email'])) {
                $emails[] = $oe['people_email'];
            }
        }
        return implode(',', $emails);
    }

    private function buildCcList($oes, $spoc_email, $cc_emails, $cotrav_service_email, $approver_emails) {
    $emails = [];

    if (!empty($oes)) {
        $oe_emails = $this->getPeopleEmailsCsv($oes,$cotrav_service_email); 
        if (!empty($oe_emails)) {
            $emails = array_merge($emails, explode(',', $oe_emails));
        }
    }

    if (!empty($spoc_email)) {
        $emails[] = $spoc_email;
    }

    if (!empty($cc_emails)) {
        $emails = array_merge($emails, explode(',', $cc_emails));
    }

    if (!empty($cotrav_service_email)) {
        $emails[] = $cotrav_service_email;
    }

    if (!empty($approver_emails)) {
        $emails = array_merge($emails, explode(',', $approver_emails));
    }

    $emails = array_filter(array_unique(array_map('trim', $emails)));

    return implode(',', $emails);
    }

    private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event,$billing_entity)
    {
         
        $emailSendDetails = array();
        // Get is_email_send_to_spoc
        if ($booking_details['no_of_seats'] == 1) {
            $people_cid = $oes[0]['people_cid'];
            if(empty($people_cid)){
               $this->response($this->json(array('success' => "0", 'error' => 'People CID is empty')), 200);
            }
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from people where people_cid = '$people_cid' LIMIT 1");
        } else {
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from admins where id = '$admin_id' LIMIT 1");
        }
        
        $sqlspoc = mysqli_query($this->db, "select has_only_spoc_notify_on_approval from admins where id = '$admin_id' LIMIT 1");
        $rltspoc = mysqli_fetch_array($sqlspoc, MYSQLI_ASSOC);
        $has_only_spoc_notify_on_approval = $rltspoc['has_only_spoc_notify_on_approval'];


        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
        $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
        if($booking_details['approver1_email']!=$booking_details['approver2_email'])
        $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
        else
        $approver_emails = $booking_details['approver1_email'];
        
        $email_content_details = [];
        if ($sms_sender_id == 'COTRAV') {
            $email_content_details = $this->getEmailContentData($admin_id, $service_type,$billing_entity);
        }
            // Get TO and CC
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;

                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $spoc_email;
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $oes[0]['people_email'];
                            $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                         $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            } else {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            }
        return $emailSendDetails;
    }   
    
    private function getAllRatesList()
{
    $token_id    = $this->_request['access_token'] ?? '';
    $user        = $this->_request['user'] ?? '';
    $is_download = $this->_request['is_download'] ?? '';

    $limit  = (int)($this->_request['length'] ?? 10);
    $start  = (int)($this->_request['start'] ?? 0);
    $draw   = (int)($this->_request['draw'] ?? 1);
    $search = isset($this->_request['search']['value'])
        ? mysqli_real_escape_string($this->db, $this->_request['search']['value'])
        : '';

    try {

        if (!$token_id) {
            echo json_encode([
                'draw' => $draw,
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Access Token Missing'
            ]);
            exit;
        }

        $admin_id = '';
        if ($user == 'Admin') {
            $admin = $this->checkAdmin($token_id);
            if (!$admin) {
                echo json_encode([
                    'draw' => $draw,
                    'recordsTotal' => 0,
                    'recordsFiltered' => 0,
                    'data' => [],
                    'error' => 'Access Token Invalid'
                ]);
                exit;
            }
            $admin_id = $admin['admin_id'] ?? ($admin['id'] ?? '');
        }

        $where = "r.is_active = 1 AND NOW() BETWEEN r.active_from AND r.active_till";
        if ($user == 'Admin' && $admin_id != '') {
            $where .= " AND r.admin_id = '$admin_id'";
        }

       
        $tourTypeFilter = '';
        if (!empty($search)) {
            if (preg_match('/\blocal\b/i', $search)) {
                $tourTypeFilter = " AND r.tour_type = 1";
                $search = preg_replace('/\blocal\b/i', '', $search);
            } elseif (preg_match('/\boutstation\b/i', $search)) {
                $tourTypeFilter = " AND r.tour_type = 2";
                $search = preg_replace('/\boutstation\b/i', '', $search);
            }
        }
        

        if (!empty($search)) {

            $searchWords = explode(' ', trim($search));
            $searchConditions = [];

            $columns = [
                'r.id',
                'a.corporate_name',
                'r.package_name',
                's.name',
                'c.name',
                't.name',
                'r.kms',
                'r.hours',
                'r.km_rate',
                'r.hour_rate',
                'r.base_rate',
                'r.night_rate',
                'r.modified'
            ];

            foreach ($searchWords as $word) {
                if ($word !== '') {
                    $columnConditions = [];
                    foreach ($columns as $col) {
                        $columnConditions[] = "$col LIKE '%$word%'";
                    }
                    $searchConditions[] = '(' . implode(' OR ', $columnConditions) . ')';
                }
            }

            if (!empty($searchConditions)) {
                $where .= ' AND ' . implode(' AND ', $searchConditions);
            }
        }

       
        $where .= $tourTypeFilter;

        $totalQuery = "
            SELECT COUNT(*) AS total
            FROM rates r
            WHERE r.is_active = 1 AND NOW() BETWEEN r.active_from AND r.active_till
        ";
        $recordsTotal = (int)mysqli_fetch_assoc(mysqli_query($this->db, $totalQuery))['total'];

        $filteredQuery = "
            SELECT COUNT(*) AS total
            FROM rates r
            LEFT JOIN cities c ON r.city_id = c.id
            LEFT JOIN states s ON c.state_id = s.id
            LEFT JOIN taxi_types t ON r.taxi_type_id = t.id
            LEFT JOIN admins a ON r.admin_id = a.id
            WHERE $where
        ";
        $recordsFiltered = (int)mysqli_fetch_assoc(mysqli_query($this->db, $filteredQuery))['total'];

        $limitQuery = ($is_download != '1') ? "LIMIT $start, $limit" : '';

        $query = "
            SELECT 
                r.*,
                c.name AS city_name,
                s.name AS state_name,
                t.name AS taxi_type,
                a.corporate_name
            FROM rates r
            LEFT JOIN cities c ON r.city_id = c.id
            LEFT JOIN states s ON c.state_id = s.id
            LEFT JOIN taxi_types t ON r.taxi_type_id = t.id
            LEFT JOIN admins a ON r.admin_id = a.id
            WHERE $where
            $limitQuery
        ";

        $sql = mysqli_query($this->db, $query);
        $data = [];
        while ($row = mysqli_fetch_assoc($sql)) {
            $data[] = $row;
        }

        echo json_encode([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ]);
        exit;

    } catch (Exception $e) {
        echo json_encode([
            'draw' => $draw,
            'recordsTotal' => 0,
            'recordsFiltered' => 0,
            'data' => [],
            'error' => $e->getMessage()
        ]);
        exit;
    }
}

    private function validateRCNumber()
    {
        $taxi_reg_no = strtoupper(preg_replace('/[^A-Z0-9]/', '', trim($this->_request['taxi_reg_no'])));

        if (empty($taxi_reg_no)) {
            $this->response($this->json(['success' => '0', 'error' => 'Taxi registration number is required.']), 200);
            return;
        }

        // Check cache in operator_taxis table
        $escaped_reg = mysqli_real_escape_string($this->db, $taxi_reg_no);
        $cache = mysqli_query($this->db,
            "SELECT rc_validation_status, rc_validation_response FROM operator_taxis
             WHERE REPLACE(REPLACE(REPLACE(UPPER(reg_no), ' ', ''), '-', ''), '.', '') = '$escaped_reg'
             AND rc_validation_status = '1' LIMIT 1"
        );

        if (mysqli_num_rows($cache) > 0) {
            $row = mysqli_fetch_assoc($cache);
            if ($row['rc_validation_status'] == 1) {
                $cached_response = json_decode($row['rc_validation_response'], 1);
                $vehicle_info = !empty($cached_response) ? $cached_response : array();
                $wheel_type = $this->getVehicleWheelType($vehicle_info);
          
                $this->response($this->json([
                    'success' => '1',
                    'source'  => 'cache',
                    'vehicle_info' => $vehicle_info,
                    'wheel_type' => $wheel_type
                ]), 200);
                return;
            }
        }

        // Call Attestr RC Validation API
        $attestr_url  = 'https://api.attestr.com/api/v1/public/checkx/rc';
        $attestr_token = 'Basic T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ==';

        $ch = curl_init($attestr_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['reg' => $taxi_reg_no]));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: ' . $attestr_token
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $api_response_raw = curl_exec($ch);
        $curl_error       = curl_error($ch);
        curl_close($ch);

        if ($curl_error || $api_response_raw === false) {
            $this->response($this->json([
                'success' => '0',
                'error'   => 'Could not reach RC validation service. Please try again.'
            ]), 200);
            return;
        }

        $api_response = json_decode($api_response_raw, true);
        
        $is_valid = !empty($api_response['valid']) && $api_response['valid'] === true;

        $status       = $is_valid ? '1' : '0';
        $escaped_resp = mysqli_real_escape_string($this->db, $api_response_raw);
        $now          = date('Y-m-d H:i:s');
        
                // Current date
                $today = date('Y-m-d');
                
                // ── PUC ─────────────────────────────
                $puc_valid = '0';
                if (!empty($api_response['pollutionCertificateUpto'])) {
                    
                    $puc_date_raw = $api_response['pollutionCertificateUpto']; // dd-mm-yyyy
                    $puc_date = date('Y-m-d', strtotime(str_replace('/', '-', $puc_date_raw)));
                
                    if ($puc_date >= $today) {
                        $puc_valid = '1'; // valid
                    }
                }
                
                $insurance_valid = '0';
                if (!empty($api_response['insuranceUpto'])) {
                    
                    $insurance_raw = $api_response['insuranceUpto']; // dd-mm-yyyy
                    $insurance_date = date('Y-m-d', strtotime(str_replace('/', '-', $insurance_raw)));
                
                    if ($insurance_date >= $today) {
                        $insurance_valid = '1'; // valid
                    }
                }
                        
                $rc_valid_date_raw      = !empty($api_response['registered']) ? $api_response['registered'] : '';
                $rc_valid_date = date('Y-m-d', strtotime(str_replace('/', '-', $rc_valid_date_raw)));

        // Save/update validation result in operator_taxis (only if record exists)
        mysqli_query($this->db, "UPDATE operator_taxis SET rc_validation_status = '$status', rc_validated_at = '$now', rc_validation_response = '$escaped_resp' ,
        rc_valid_date = '$rc_valid_date',puc_valid = '$puc_valid',puc_date = '$puc_date',insurance_valid = '$insurance_valid',insurance_date = '$insurance_date'
        WHERE REPLACE(REPLACE(REPLACE(UPPER(reg_no), ' ', ''), '-', ''), '.', '') = '$escaped_reg'"
        );

        if ($is_valid) {
            $vehicle_info = !empty($api_response) ? $api_response : array();
            $wheel_type = $this->getVehicleWheelType($vehicle_info);

            $this->response($this->json([
                'success'      => '1',
                'source'       => 'api',
                'vehicle_info' => $vehicle_info,
                'wheel_type'   => $wheel_type
            ]), 200);
        } else {
            $err_msg = !empty($api_response['message']) ? $api_response['message'] : 'RC not found in government records.';
            $this->response($this->json([
                'success' => '0',
                'source'  => 'api',
                'error'   => $err_msg
            ]), 200);
        }
    }

    private function getVehicleWheelType($vehicle_info)
    {
        $haystack = strtoupper(trim(
            (isset($vehicle_info['categoryDescription']) ? $vehicle_info['categoryDescription'] : '') . ' ' .
            (isset($vehicle_info['category']) ? $vehicle_info['category'] : '') . ' ' .
            (isset($vehicle_info['bodyType']) ? $vehicle_info['bodyType'] : '') . ' ' .
            (isset($vehicle_info['makerModel']) ? $vehicle_info['makerModel'] : '')
        ));

        if ($haystack !== '') {
            $twoWheelerKeywords = array('MOTOR CYCLE', 'MOTORCYCLE', 'SCOOTER', 'SCOOTY', 'MOPED', 'TWO WHEELER');
            foreach ($twoWheelerKeywords as $keyword) {
                if (strpos($haystack, $keyword) !== false) {
                    return 'Two Wheeler';
                }
            }

            $fourWheelerKeywords = array('MOTOR CAR', 'LMV', 'CAR', 'JEEP', 'SUV', 'STATION WAGON');
            foreach ($fourWheelerKeywords as $keyword) {
                if (strpos($haystack, $keyword) !== false) {
                    return 'Four Wheeler';
                }
            }
        }

        if (!empty($vehicle_info['seatingCapacity']) && (int) $vehicle_info['seatingCapacity'] >= 4) {
            return 'Four Wheeler';
        }

        return 'Unknown';
    }
    
    public function checkIsDutySlipUploaded($booking_id){
        $sql=mysqli_query($this->db,"select id from operator_self_invoices where booking_id=$booking_id");
        if (mysqli_num_rows($sql) > 0)
        return true;
        else
        return false;
    }
    
    function getOperatorNightCharge($op_pickup_time, $op_drop_time, $op_night_start_time, $op_night_end_time, $op_night_rate)
    {
    	if((strtotime($op_pickup_time) >= strtotime($op_night_start_time) && strtotime($op_pickup_time) <= strtotime($op_night_end_time)) || (strtotime($op_drop_time) >= strtotime($op_night_start_time) && strtotime($op_drop_time) <= strtotime($op_night_end_time)))
    	{
    		if($op_night_rate)
    			return floatval($op_night_rate);
    		else
    			return floatval(0);
    	}	
    	else
    		return floatval(0);
    }
    
    function getWeekDays($date1,$date2)
    {
    	$start = new DateTime($date1);
    	$end = new DateTime($date2);
    	$oneday = new DateInterval("P1D");
    
    	$days = array();
    	foreach(new DatePeriod($start, $oneday, $end->add($oneday)) as $day) {
    	    $day_num = $day->format("N"); /* 'N' number days 1 (mon) to 7 (sun) */
    	    $days[] = getWeekDay($day->format("Y-m-d"),'w');
    	}
    	return count($days);
    }

    private function updateLocalOperatorSystemInvoice($booking_id,$auth_id){
        try{
        	mysqli_begin_transaction($this->db);

    		//Create new invoice
        	$query = "SELECT b.operator_id, b.operator_package, b.operator_rate_id,r.kms,r.hours,r.km_rate,r.hour_rate,r.base_rate,r.night_rate,r.fuel_rate,r.tour_type,r.package_name,
        	oi.pickup_date,oi.pickup_time,oi.drop_date,oi.drop_time,oi.days_or_hours_done,oi.days_done,oi.hours_done,oi.kms_done,o.night_start_time,i.extras,o.tds_rate,o.gst_id,oi.extras `op_extras` from bookings `b`
        						INNER JOIN operator_rates `r` on r.id = b.operator_rate_id
        						INNER JOIN operator_invoices `oi` ON oi.booking_id=b.id
        						INNER JOIN invoice `i` ON i.booking_id=b.id
        						INNER JOIN operators `o` ON o.id=b.operator_id
        						where  b.is_deleted = 0 and b.id = '$booking_id'";
        	$sql_o = mysqli_query($this->db,$query);
        	if(mysqli_num_rows($sql_o) > 0)
        	{
            		$result_o = mysqli_fetch_array($sql_o);

        			$op_base_rate = 0;
        			$op_extra_kms_charge = 0;
        			$op_extra_fuel_charge = 0;
        			$op_extra_hours_charge = 0;
        			$op_driver = 0;
        			$op_total_ex_tax = 0;
        			$op_tax = 0;
        			$op_tds = 0;
        			$op_total = 0;
        			$op_net_payable = 0;

        			$op_allowed_km = $result_o['kms'];
        			$op_allowed_hrs = $result_o['hours'];
        			$op_rate_per_km = $result_o['km_rate'];
        			$op_rate_per_hr = $result_o['hour_rate'];
        			$op_base_rate = $result_o['base_rate'];
        			$op_night_rate = $result_o['night_rate'];
        			$op_fuel_rate = $result_o['fuel_rate'];
        			$tour_type = $result_o['tour_type'];
        			$op_pickup_time = $result_o['pickup_time'];
        			$op_drop_time = $result_o['drop_time'];
        			$op_night_start_time = $result_o['night_start_time'];
        			$op_night_end_time = $result_o['night_end_time'];
        			$extras = $result_o['extras'];
        			$op_tds_rate=$result_o['tds_rate'];
        			$op_gst_id=$result_o['gst_id'];
        			$operator_rate_id=$result_o['operator_rate_id'];
        			$package_name=$result_o['package_name'];
        			$op_pickup_date=$result_o['pickup_date'];
        			$op_drop_date=$result_o['drop_date'];
        			if(!$op_fuel_rate)
        				$op_fuel_rate = 0;
        					
        			$op_total_km = $result_o['kms_done'];
        			$op_extras=$result_o['op_extras'];
        	
            		if($op_total_km < 0)
            		{
            			$response = array('success' => "0", 'error' => "Please check operator start km and end km");
                        $this->response($this->json($response), 200);
            		}

        			$op_extra_kms = $op_total_km - $op_allowed_km;
        	
        			if((int)$op_extra_kms < 0)
        				$op_extra_kms = 0;
        				$pickup_datetime = $op_pickup_date . " " . $op_pickup_time;
                    	$drop_datetime = $op_drop_date." ".$op_drop_time;
        
                	   $hourdiff = ceil((strtotime($drop_datetime) - strtotime($pickup_datetime))/3600);
        				$op_hours_done = $hourdiff;
        			
        				$op_extra_hours = $op_hours_done - $op_allowed_hrs;
        				if($op_extra_hours < 0)
        					$op_extra_hours = 0;
        				$op_extra_kms_charge = $op_extra_kms * $op_rate_per_km;
        				$op_extra_fuel_charge = $op_extra_kms * $op_fuel_rate;
        				$op_extra_hours_charge = $op_extra_hours * $op_rate_per_hr;
        				$op_driver = $this->getOperatorNightCharge($op_pickup_time, $op_drop_time, $op_night_start_time, $op_night_end_time, $op_night_rate);
     
        				$op_total_ex_tax = $op_base_rate + $op_extra_kms_charge + $op_extra_hours_charge + $op_extra_fuel_charge + $op_driver;
        
        				$op_tax_rate = 5;
         
        				if($op_gst_id)
        				{
        					$op_tax = round(($op_total_ex_tax * $op_tax_rate)/100,2);
        				}
        				else 
        				{
        					$op_tax = floatval(0);
        				}
        				$op_tds = (($op_total_ex_tax + $op_extras) * $op_tds_rate) / 100 ;
        				$op_total = ($op_total_ex_tax + $extras + $op_tax);
        				$op_net_payable = $op_total - $op_tds;
      
        				mysqli_query($this->db, "UPDATE operator_invoices SET tour_type='$tour_type',package_name='$package_name',days_done=0,rate_id='$operator_rate_id',hour_rate='$op_rate_per_hr',km_rate='$op_rate_per_km',extra_hours='$op_extra_hours',extra_hours_charge='$op_extra_hours_charge',extra_kms='$op_extra_kms',extra_kms_charge='$op_extra_kms_charge',driver='$op_driver',allowed_hrs='$op_allowed_hrs',allowed_kms='$op_allowed_km',
        				hours_done='$op_hours_done',base_rate='$op_base_rate',total_ex_tax='$op_total_ex_tax',tax='$op_tax',fuel_allowance='$op_extra_fuel_charge',tds='$op_tds',payable_amount='$op_net_payable',sub_total='$op_total',modified_by='$auth_id',is_package_update=1
        				WHERE booking_id = '$booking_id'");

        				if(mysqli_error($this->db)){
            				mysqli_rollback($this->db); 
                			$response = array('success' => "0", 'error' => mysqli_error($this->db));
                            $this->response($this->json($response), 200);
            			}
            				
        			    if(mysqli_error($this->db))
        				{
        				    mysqli_rollback($this->db); 
        				    $response = array('success' => "09", 'error' => " operator_invoices - ". mysqli_error($this->db) );
                            $this->response($this->json($response), 200);
        				}else{
        				    mysqli_commit($this->db);
        				    $response = array('success' => "1", 'error' => "",'response'=>"Invoice updated successfully." );
                            $this->response($this->json($response), 200);
        				}
        	}
        	else
        	{
        		$response = array('success' => "0", 'error' => "Booking/Rate does not exist");
                $this->response($this->json($response), 200);
        	}
	
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function updateOutstationOperatorSystemInvoice($booking_id,$auth_id){
        try{
          
        	mysqli_begin_transaction($this->db);
        	$query = "SELECT b.operator_id, b.operator_package, b.operator_rate_id,r.kms,r.hours,r.km_rate,r.hour_rate,r.base_rate,r.night_rate,r.fuel_rate,r.package_name,r.tour_type,
        	oi.pickup_date,oi.pickup_time,oi.drop_date,oi.drop_time,oi.days_or_hours_done,oi.days_done,oi.hours_done,oi.kms_done,o.night_start_time,i.extras,o.tds_rate,o.gst_id,oi.extras `op_extras` from bookings `b`
        						INNER JOIN operator_rates `r` on r.id = b.operator_rate_id
        						INNER JOIN operator_invoices `oi` ON oi.booking_id=b.id
        						INNER JOIN invoice `i` ON i.booking_id=b.id
        						INNER JOIN operators `o` ON o.id=b.operator_id
        						where b.is_deleted = 0 and  b.id = '$booking_id'";
        						
            $sql_o = mysqli_query($this->db,$query);
        	if(mysqli_num_rows($sql_o) > 0)
        	{
            		$op_base_rate = 0;
            		$op_extra_kms_charge = 0;
            		$op_extra_fuel_charge = 0;
            		$op_extra_hours_charge = 0;
            		$op_driver = 0;
            		$op_total_ex_tax = 0;
            		$op_tax = 0;
            		$op_tds = 0;
            		$op_total = 0;
            		$op_net_payable = 0;
            	
            		$result_o = mysqli_fetch_array($sql_o,MYSQLI_ASSOC);
            		$op_pickup_date=$result_o['pickup_date'];
            		$op_drop_date=$result_o['drop_date'];
            		$tour_type=$result_o['tour_type'];
            		$op_driver_days = $this->getWeekDays($op_pickup_date,$op_drop_date);
        	
                	$days = $driver_days;
                	$op_days = $op_driver_days;
                
            		$op_allowed_km = $result_o['kms'] * $op_days;
            		$op_rate_per_km = $result_o['km_rate'];
            		$op_base_rate = $result_o['base_rate'] * $op_days;
            		$op_night_rate = $result_o['night_rate'];
            		$op_fuel_rate = $result_o['fuel_rate'];
            		$op_tds_rate=$result_o['tds_rate'];
            		if(!$op_fuel_rate)
            			$op_fuel_rate = 0;
                    $op_total_km=$result_o['kms_done'];
                    $op_gst_id=$result_o['gst_id'];
                    $extras=$result_o['extras'];
            		$op_extra_kms = $op_total_km - $op_allowed_km;
            		$operator_rate_id=$result_o['operator_rate_id'];
            		$package_name=$result_o['package_name'];
            		$op_rate_per_hr=$result_o['hour_rate'];
            		$op_extras=$result_o['op_extras'];
            		if((int)$op_extra_kms < 0)
            		$op_extra_kms = 0;
            
            		$op_extra_kms_charge = $op_extra_kms * $op_rate_per_km;
            		$op_extra_fuel_charge = $op_extra_kms * $op_fuel_rate;
            				
            		if($op_night_rate)
            			$op_driver = $op_night_rate * $op_days;
            		else
            			$op_driver = 0;
            
            		$op_total_ex_tax = $op_base_rate + $op_extra_kms_charge + $op_extra_fuel_charge + $op_driver;
            		$op_tax_rate = 5;
            				
            		if($op_gst_id)
            			{
            				$op_tax = round(($op_total_ex_tax * $op_tax_rate)/100,2);
            			}
            		else 
            			{
            				$op_tax = floatval(0);
            			}
            				
            				$op_tds = ( ($op_total_ex_tax + $op_extras) * $op_tds_rate ) / 100 ;
            				$op_total = ($op_total_ex_tax + $extras + $op_tax);
            				$op_net_payable = $op_total - $op_tds;

            				mysqli_query($this->db, "UPDATE operator_invoices SET tour_type='$tour_type',package_name='$package_name',days_or_hours_done='$op_days',days_done='$op_days',hours_done=0,rate_id='$operator_rate_id',hour_rate='$op_rate_per_hr',km_rate='$op_rate_per_km',
            				allowed_hrs=0,extra_hours='$op_extra_hours',extra_hours_charge='0',kms_done='$op_total_km',extra_kms='$op_extra_kms',extra_kms_charge='$op_extra_kms_charge',driver='$op_driver',
            				base_rate='$op_base_rate',total_ex_tax='$op_total_ex_tax',tax='$op_tax',fuel_allowance='$op_extra_fuel_charge',tds='$op_tds',payable_amount='$op_net_payable',sub_total='$op_total',allowed_kms='$op_allowed_km',modified_by='$auth_id',is_package_update=1
            				WHERE booking_id = '$booking_id'");
       
            				if(mysqli_error($this->db)){
            				    mysqli_rollback($this->db); 
                				$response = array('success' => "0", 'error' => mysqli_error($this->db));
                                $this->response($this->json($response), 200);
            				}else{
            				     mysqli_commit($this->db);
            				    	$response = array('success' => "1", 'error' => "","response"=>"Invoice Updated Successfully.");
                                $this->response($this->json($response), 200);
            				}
            			
            		
            	}
            else
        	{
        		$response = array('success' => "0", 'error' => "Booking/Rate does not exist");
                $this->response($this->json($response), 200);
        	}

        	
	
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function addTaxiSpecialBookingStatus()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';

        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (! $admin_id) {
            $response = array(
                'success' => "0",
                'error' => 'Invalid access token'
            );
            $this->response($this->json($response), 200);
        }

        $status_booking_id = isset($this->_request['status_booking_id']) ? trim($this->_request['status_booking_id']) : '';
        if ($status_booking_id === '') {
            $response = array(
                'success' => "0",
                'error' => 'Missing booking id'
            );
            $this->response($this->json($response), 200);
        }

        $is_special_booking = (isset($this->_request['is_special_booking']) && ((string) $this->_request['is_special_booking'] === '1')) ? '1' : '0';
        $special_booking_comment = isset($this->_request['special_booking_comment']) ? trim($this->_request['special_booking_comment']) : '';
        if ($is_special_booking === '0') {
            $special_booking_comment = '';
        }
        $special_booking_comment = mysqli_real_escape_string($this->db, $special_booking_comment);

        mysqli_query($this->db, "UPDATE bookings SET is_special_booking = '$is_special_booking', special_booking_comment = '$special_booking_comment' WHERE id = '$status_booking_id'");

        if (mysqli_error($this->db)) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            );
            $this->response($this->json($response), 200);
        }

        $response = array(
            'success' => "1",
            'error' => 'Special booking updated successfully'
        );
        $this->response($this->json($response), 200);

    }
    
    private function updateTaxiBookingActionTodo()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        $status_booking_id = isset($this->_request['status_booking_id']) ? intval($this->_request['status_booking_id']) : 0;
        if ($status_booking_id <= 0) {
            $this->response($this->json(array(
                'success' => "0",
                'error' => 'Missing booking id'
            )), 200);
            return;
        }

        $todo_flag_raw = null;
        if (isset($this->_request['is_action_to_be_taken'])) {
            $todo_flag_raw = (string)$this->_request['is_action_to_be_taken'];
        } 
        $is_action_to_be_taken = ($todo_flag_raw === '1') ? '1' : '0';
        $todo_action_source_raw = isset($this->_request['todo_action_source']) ? strtolower(trim((string)$this->_request['todo_action_source'])) : '';
        $todo_action_id_raw = isset($this->_request['todo_action_id']) ? trim((string)$this->_request['todo_action_id']) : '';
        $allowed_sources = array('phone', 'email', 'whatsapp', 'whatsapp_email');
        $todo_action_source = in_array($todo_action_source_raw, $allowed_sources) ? $todo_action_source_raw : '';
        if ($todo_action_source === 'whatsapp_email') {
            $todo_action_source = 'whatsapp';
        }
        $action_to_be_needed_text = '';
        if (isset($this->_request['action_to_be_taken_text'])) {
            $action_to_be_needed_text = trim($this->_request['action_to_be_taken_text']);
        }
        
        $action_to_be_needed_text_db = ($is_action_to_be_taken === '1') ? $action_to_be_needed_text : '';
        $action_to_be_needed_text_db = mysqli_real_escape_string($this->db, $action_to_be_needed_text_db);


        if ($is_action_to_be_taken === '1' && $action_to_be_needed_text_db === '') {
            $this->response($this->json(array(
                'success' => "0",
                'error' => 'Action required is mandatory'
            )), 200);
            return;
        }

        $todo_action_proof_name = '';
        if ($is_action_to_be_taken === '1') {
            if ($todo_action_source === '') {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Todo action source is mandatory'
                )), 200);
                return;
            }
            if (!isset($_FILES['todo_action_proof']) || !isset($_FILES['todo_action_proof']['tmp_name']) || $_FILES['todo_action_proof']['tmp_name'] === '') {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Proof is mandatory'
                )), 200);
                return;
            }
            if ((int)$_FILES['todo_action_proof']['error'] !== 0) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Unable to upload proof'
                )), 200);
                return;
            }

            $fileName = $_FILES['todo_action_proof']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if ($todo_action_source === 'phone') {
                $allowed_ext = array('mp3', 'wav', 'm4a', 'ogg', 'aac', 'mp4');
            } else {
                $allowed_ext = array('pdf', 'jpg', 'jpeg', 'png', 'webp');
            }
            if (!in_array($ext, $allowed_ext)) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Invalid proof format for selected source'
                )), 200);
                return;
            }

            $safeFileName = 'TAXI_TODO_' . $status_booking_id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $serviceFolder = 'taxi';
            $yearFolder = date('Y');
            $monthFolder = date('m');
            $dateFolder = date('d');
            $s3Folder = 'todo_action_proof/' . $serviceFolder . '/' . $yearFolder . '/' . $monthFolder . '/' . $dateFolder . '/';
            $s3Key = $s3Folder . $safeFileName;

            if (!class_exists('Aws\\S3\\S3Client')) {
                $autoloadPath = dirname(__DIR__, 3) . '/vendor/autoload.php';
                if (file_exists($autoloadPath)) {
                    require_once $autoloadPath;
                }
            }

            if (!class_exists('Aws\\S3\\S3Client')) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'AWS SDK not available for upload'
                )), 200);
                return;
            }

            $bucket = 'aws-taxivaxi-bucket';
            $region = defined('AMAZON_REGION') ? AMAZON_REGION : 'us-east-2';
            $version = defined('AMAZON_VERSION') ? AMAZON_VERSION : '2006-03-01';
            $key = defined('AMAZON_KEY') ? AMAZON_KEY : 'AKIAUKXYWKYTSIOD3CH4';
            $secret = defined('AMAZON_SECRET') ? AMAZON_SECRET : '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';

            try {
                $s3Client = new Aws\S3\S3Client(array(
                    'region' => $region,
                    'version' => $version,
                    'credentials' => array(
                        'key' => $key,
                        'secret' => $secret
                    )
                ));
                $source = fopen($_FILES['todo_action_proof']['tmp_name'], 'rb');
                $uploader = new Aws\S3\ObjectUploader($s3Client, $bucket, $s3Key, $source);
                $s3UploadResult = $uploader->upload();
            } catch (Exception $e) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Failed to upload proof on S3'
                )), 200);
                return;
            }

            if (!isset($s3UploadResult['@metadata']['statusCode']) || (string)$s3UploadResult['@metadata']['statusCode'] !== '200' || empty($s3UploadResult['ObjectURL'])) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Failed to upload proof on S3'
                )), 200);
                return;
            }
            $todo_action_proof_name = $s3UploadResult['ObjectURL'];
        }

        $bookingIdInt = (int)$status_booking_id;
        $hasTodoDataTable = false;
        $todoTableCheck = mysqli_query($this->db, "SHOW TABLES LIKE 'taxi_booking_todo_data'");
        if ($todoTableCheck && mysqli_num_rows($todoTableCheck) > 0) {
            $hasTodoDataTable = true;
        }

        if ($hasTodoDataTable) {
            if ($is_action_to_be_taken === '1') {
                $todo_action_source_db = mysqli_real_escape_string($this->db, $todo_action_source);
                $todo_action_proof_name_db = mysqli_real_escape_string($this->db, $todo_action_proof_name);
                $insertSql = "INSERT INTO taxi_booking_todo_data
                    (booking_id, todo_action_text, todo_action_source, todo_action_proof, todo_action_taken_by, todo_action_taken_at)
                    VALUES
                    ($bookingIdInt, '$action_to_be_needed_text_db', '$todo_action_source_db', '$todo_action_proof_name_db', '$admin_id', NOW())";
                $isInserted = mysqli_query($this->db, $insertSql);
                if (!$isInserted) {
                    $this->response($this->json(array(
                        'success' => "0",
                        'error' => 'Unable to add todo action'
                    )), 200);
                    return;
                }
            } else {
                $todoActionIdInt = (ctype_digit($todo_action_id_raw) && (int)$todo_action_id_raw > 0) ? (int)$todo_action_id_raw : 0;
                if ($todoActionIdInt > 0) {
                    $completeSql = "UPDATE taxi_booking_todo_data SET todo_action_complete_at=NOW() WHERE id=$todoActionIdInt AND booking_id=$bookingIdInt AND (todo_action_complete_at = '0000-00-00 00:00:00' OR todo_action_complete_at IS NULL)";
                } else {
                    $completeSql = "UPDATE taxi_booking_todo_data SET todo_action_complete_at=NOW() WHERE booking_id=$bookingIdInt AND (todo_action_complete_at = '0000-00-00 00:00:00' OR todo_action_complete_at IS NULL) ORDER BY todo_action_taken_at ASC LIMIT 1";
                }
                $isCompleted = mysqli_query($this->db, $completeSql);
                if (!$isCompleted) {
                    $this->response($this->json(array(
                        'success' => "0",
                        'error' => 'Unable to complete todo action'
                    )), 200);
                    return;
                }
            }
            $message = ($is_action_to_be_taken === '1') ? 'Booking moved to New Todo successfully' : 'Booking action marked complete successfully';
            $this->response($this->json(array(
                'success' => "1",
                'error' => "",
                'message' => $message
            )), 200);
            return;
        }

        $existingColumns = array();
        $columnMeta = array();
        $columnsResult = mysqli_query($this->db, "SHOW COLUMNS FROM bookings");
        if ($columnsResult) {
            while ($col = mysqli_fetch_array($columnsResult, MYSQLI_ASSOC)) {
                $existingColumns[$col['Field']] = true;
                $columnMeta[$col['Field']] = $col;
            }
        }

        $todo_action_source_to_save = $todo_action_source;
        if ($is_action_to_be_taken === '1' && isset($columnMeta['todo_action_source']) && isset($columnMeta['todo_action_source']['Type'])) {
            $sourceType = strtolower((string)$columnMeta['todo_action_source']['Type']);
            if (strpos($sourceType, "enum(") === 0) {
                $enumValues = array();
                if (preg_match_all("/'([^']*)'/", $sourceType, $matches) && isset($matches[1])) {
                    $enumValues = $matches[1];
                }
                if (!empty($enumValues)) {
                    $mappedValue = '';
                    foreach ($enumValues as $enumVal) {
                        if (strtolower($enumVal) === $todo_action_source) {
                            $mappedValue = $enumVal;
                            break;
                        }
                    }
                    if ($mappedValue === '' && $todo_action_source === 'whatsapp') {
                        foreach ($enumValues as $enumVal) {
                            if (strtolower($enumVal) === 'whatsapp_email') {
                                $mappedValue = $enumVal;
                                break;
                            }
                        }
                    }
                    if ($mappedValue === '') {
                        $this->response($this->json(array(
                            'success' => "0",
                            'error' => 'Selected source is not supported in DB enum. Please contact tech team.'
                        )), 200);
                        return;
                    }
                    $todo_action_source_to_save = $mappedValue;
                }
            }
        }

        $updates = array();
        $updates[] = "is_action_to_be_taken='$is_action_to_be_taken'";
        $updates[] = "todo_action_text='$action_to_be_needed_text_db'";
        $updates[] = "modified_by='$admin_id'";
        if ($is_action_to_be_taken === '1') {
            if (isset($existingColumns['todo_action_taken_by'])) {
                $updates[] = "todo_action_taken_by='$admin_id'";
            }
            if (isset($existingColumns['todo_action_taken_at'])) {
                $updates[] = "todo_action_taken_at=NOW()";
            }
            if (isset($existingColumns['todo_action_complete_at'])) {
                $updates[] = "todo_action_complete_at=NULL";
            }
            if (isset($existingColumns['todo_action_source'])) {
                $todo_action_source_db = mysqli_real_escape_string($this->db, $todo_action_source_to_save);
                $updates[] = "todo_action_source='$todo_action_source_db'";
            }
            if (isset($existingColumns['todo_action_proof'])) {
                $todo_action_proof_name_db = mysqli_real_escape_string($this->db, $todo_action_proof_name);
                $updates[] = "todo_action_proof='$todo_action_proof_name_db'";
            }
        } else {
            if (isset($existingColumns['todo_action_complete_at'])) {
                $updates[] = "todo_action_complete_at=NOW()";
            }
        }

        $sql = "UPDATE bookings SET " . implode(',', $updates) . " WHERE id = '$status_booking_id'";
        mysqli_query($this->db, $sql);

        if (mysqli_error($this->db)) {
            $this->response($this->json(array(
                'success' => "0",
                'error' => mysqli_error($this->db)
            )), 200);
            return;
        }

        $message = ($is_action_to_be_taken === '1') ? 'Booking moved to New Todo successfully' : 'Booking action marked complete successfully';
        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'message' => $message
        )), 200);
    }
    
    private function hasTableColumnBus($table_name, $column_name) {
        $table_name = mysqli_escape_string($this->db, $table_name);
        $column_name = mysqli_escape_string($this->db, $column_name);
        $sql = mysqli_query($this->db, "SHOW COLUMNS FROM `$table_name` LIKE '$column_name'");
        return ($sql && mysqli_num_rows($sql) > 0);
    }
    
        private function identifytaxicancelrequester($token_id)
    {
        $token_id = mysqli_real_escape_string($this->db, trim((string)$token_id));
        if ($token_id == '') {
            return false;
        }

        $sql_people = mysqli_query($this->db, "SELECT pat.people_id, p.people_name, p.admin_id from people_access_tokens `pat` inner join people `p` on p.id = pat.people_id where pat.access_token = '$token_id' LIMIT 1");
        if ($sql_people && mysqli_num_rows($sql_people) > 0) {
            $row = mysqli_fetch_array($sql_people, MYSQLI_ASSOC);
            return array('role' => 'employee', 'id' => intval($row['people_id']), 'name' => $row['people_name'], 'admin_id' => intval($row['admin_id']));
        }

        $sql_spoc = mysqli_query($this->db, "SELECT uat.user_id, u.user_name, u.admin_id from users_access_tokens `uat` inner join users `u` on u.id = uat.user_id where uat.access_token = '$token_id' LIMIT 1");
        if ($sql_spoc && mysqli_num_rows($sql_spoc) > 0) {
            $row = mysqli_fetch_array($sql_spoc, MYSQLI_ASSOC);
            return array('role' => 'spoc', 'id' => intval($row['user_id']), 'name' => $row['user_name'], 'admin_id' => intval($row['admin_id']));
        }

        $sql_admin = mysqli_query($this->db, "SELECT al.id, al.name, al.admin_id from admins_access_tokens `aat` inner join admin_logins `al` on al.id = aat.admin_id where aat.access_token = '$token_id' LIMIT 1");
        if ($sql_admin && mysqli_num_rows($sql_admin) > 0) {
            $row = mysqli_fetch_array($sql_admin, MYSQLI_ASSOC);
            return array('role' => 'admin', 'id' => intval($row['id']), 'name' => $row['name'], 'admin_id' => intval($row['admin_id']));
        }

        $sql_taxivaxi = mysqli_query($this->db, "SELECT tat.taxivaxi_admin_id, ta.username from taxivaxi_admins_access_tokens `tat` inner join taxivaxi_admins `ta` on ta.id = tat.taxivaxi_admin_id where tat.access_token = '$token_id' LIMIT 1");
        if ($sql_taxivaxi && mysqli_num_rows($sql_taxivaxi) > 0) {
            $row = mysqli_fetch_array($sql_taxivaxi, MYSQLI_ASSOC);
            return array('role' => 'taxivaxi', 'id' => intval($row['taxivaxi_admin_id']), 'name' => $row['username'], 'admin_id' => 0);
        }

        return false;
    }

    private function canraisetaxicancelrequest($booking, $requester)
    {
        if ($requester['role'] == 'taxivaxi') {
            return true;
        }
        if ($requester['role'] == 'employee') {
            if (isset($requester['admin_id']) && intval($requester['admin_id']) != intval($booking['admin_id'])) {
                return false;
            }
            $created_type = isset($booking['created_type']) ? strtolower(trim($booking['created_type'])) : '';
            if (($created_type == 'employee' || $created_type == 'employee (online)' || $created_type == 'people') && intval($booking['created_by']) == intval($requester['id'])) {
                return true;
            }
            $booking_id = intval($booking['id']);
            $people_id = intval($requester['id']);
            $sql_access = mysqli_query($this->db, "SELECT id from people_bookings where booking_id = '$booking_id' AND people_id = '$people_id' LIMIT 1");
            return ($sql_access && mysqli_num_rows($sql_access) > 0);
        }
        if ($requester['role'] == 'spoc') {
            return intval($booking['user_id']) == intval($requester['id']) || intval($booking['admin_id']) == intval($requester['admin_id']);
        }
        if ($requester['role'] == 'admin') {
            return intval($booking['admin_id']) == intval($requester['admin_id']);
        }
        return false;
    }


    private function canceltaxibookingrequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
        $reason = isset($this->_request['reason']) ? trim($this->_request['reason']) : '';
        $reason_db = mysqli_real_escape_string($this->db, $reason);

        if ($booking_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid booking ID.')), 200);
        }

        $requester = $this->identifytaxicancelrequester($token_id);
        if (!$requester) {
            $this->response($this->json(array('success' => "0", 'error' => 'Access Token Invalid')), 200);
        }

        $sql = mysqli_query($this->db, "SELECT b.*, a.corporate_name, c.name `city_name`, r.package_name `rate_name`, tt.name `taxi_type_name`, ub.user_id
                from bookings `b`
                left join admins `a` on a.id = b.admin_id
                left join cities `c` on c.id = b.city_id
                left join rates `r` on r.id = b.rate_id
                left join taxi_types `tt` on tt.id = b.taxi_type_id
                left join user_bookings `ub` on ub.booking_id = b.id
                where b.is_deleted = 0 AND b.id = '$booking_id' LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Booking not found.')), 200);
        }
        $booking = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        if (!$this->canraisetaxicancelrequest($booking, $requester)) {
            $this->response($this->json(array('success' => "0", 'error' => 'You are not authorized to raise a cancellation request for this booking.')), 200);
        }

        if ((isset($booking['status_user']) && $booking['status_user'] == '2') || (isset($booking['status_employee']) && $booking['status_employee'] == '2') || (isset($booking['status_auth1']) && $booking['status_auth1'] == '2') || (isset($booking['status_auth2']) && $booking['status_auth2'] == '2') || (isset($booking['status_auth_taxivaxi']) && $booking['status_auth_taxivaxi'] == '2')) {
            $this->response($this->json(array('success' => "0", 'error' => 'Booking is already cancelled or rejected.')), 200);
        }

        $request_created_at = date('Y-m-d H:i:s');
        $is_existing_request = false;
        $sql_dup = mysqli_query($this->db, "SELECT id, created_at from taxi_cancel_requests where booking_id = '$booking_id' AND request_status IN ('REQUESTED','PROCESSING') LIMIT 1");
        if ($sql_dup && mysqli_num_rows($sql_dup) > 0) {
            $existing_request = mysqli_fetch_array($sql_dup, MYSQLI_ASSOC);
            $request_id = intval($existing_request['id']);
            $request_created_at = !empty($existing_request['created_at']) ? $existing_request['created_at'] : $request_created_at;
            $is_existing_request = true;
            mysqli_query($this->db, "UPDATE taxi_cancel_requests SET reason = '$reason_db', updated_at = now() where id = '$request_id'");
        } else {
            $insert = mysqli_query($this->db, "INSERT INTO taxi_cancel_requests (booking_id, active_booking_id, requested_by, requested_by_role, request_status, reason, created_at, updated_at)
                    VALUES ('$booking_id', '$booking_id', '".intval($requester['id'])."', '".$requester['role']."', 'REQUESTED', '$reason_db', now(), now())");
            if (!$insert) {
                if (mysqli_errno($this->db) == 1062) {
                    $this->response($this->json(array('success' => "0", 'error' => 'Cancellation request has already been raised for this booking.')), 200);
                }
                $this->response($this->json(array('success' => "0", 'error' => 'Database failure while raising cancellation request.')), 200);
            }
            $request_id = mysqli_insert_id($this->db);
        }

        $sql_people = mysqli_query($this->db, "SELECT p.people_name, p.people_contact, p.people_email from people `p` inner join people_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' order by pb.id LIMIT 1");
        $people = ($sql_people && mysqli_num_rows($sql_people) > 0) ? mysqli_fetch_array($sql_people, MYSQLI_ASSOC) : array();

        $booking['cancel_request_time'] = $request_created_at;
        $email_content_details = $this->getEmailContentData(0, 'Taxi');
        $mail_body = taxiCancellationRequestToTaxiTeam($booking, $people, $requester, $reason, $request_id, $email_content_details);
        $subject = "Taxi Cancellation Request - Booking #".$booking['reference_no'];
        $taxi_cancel_to = "cab@cotrav.co";
        $from_name = isset($email_content_details['short_name']) && trim($email_content_details['short_name']) != '' ? $email_content_details['short_name'] : 'Cotrav';
        $from_email_id = isset($email_content_details['from_email_id']) && trim($email_content_details['from_email_id']) != '' ? $email_content_details['from_email_id'] : 'cab@cotrav.co';
        sendCotravCustomizeEmail($taxi_cancel_to, $subject, $mail_body, $from_name, $from_email_id, "", "", "", 0);
        mysqli_query($this->db, "UPDATE taxi_cancel_requests SET email_sent = 1, email_sent_at = now() where id = '$request_id'");

        $whatsapp_sent_count = 0;
        $whatsapp_failed_count = 0;
        $pickup_time = !empty($booking['pickup_datetime']) ? date('d M Y | H:i', strtotime($booking['pickup_datetime'])) : 'NA';
        $trip_type = isset($booking['tour_type']) ? trim((string)$booking['tour_type']) : '';
        if ($trip_type == '1') {
            $trip_type = 'Local';
        } elseif ($trip_type == '2') {
            $trip_type = 'Outstation';
        } elseif ($trip_type == '') {
            $trip_type = 'NA';
        }
        $whatsapp_data = array(
            isset($requester['name']) && trim($requester['name']) != '' ? $requester['name'] : 'Team',
            date('d M Y | H:i', strtotime($request_created_at)),
            $reason != '' ? $reason : 'NA',
            isset($booking['reference_no']) ? $booking['reference_no'] : $booking_id,
            isset($booking['corporate_name']) && trim($booking['corporate_name']) != '' ? $booking['corporate_name'] : 'NA',
            isset($people['people_name']) && trim($people['people_name']) != '' ? $people['people_name'] : 'NA',
            isset($booking['city_name']) && trim($booking['city_name']) != '' ? $booking['city_name'] : 'NA',
            isset($booking['pickup_location']) && trim($booking['pickup_location']) != '' ? $booking['pickup_location'] : 'NA',
            isset($booking['drop_location']) && trim($booking['drop_location']) != '' ? $booking['drop_location'] : 'NA',
            $pickup_time,
            $trip_type,
            isset($booking['rate_name']) && trim($booking['rate_name']) != '' ? $booking['rate_name'] : 'NA',
            isset($booking['taxi_type_name']) && trim($booking['taxi_type_name']) != '' ? $booking['taxi_type_name'] : 'NA'
        );
        $taxi_whatsapp_number_sources = array();
        // Production: uncomment this block to send WhatsApp to all taxi team members.
        // $sql_taxi_team = mysqli_query($this->db, "SELECT contact_no from taxivaxi_admins where has_taxi_booking_access = '1' and status=1 AND contact_no IS NOT NULL AND contact_no != ''");
        // if ($sql_taxi_team) {
        //     while ($taxi_team = mysqli_fetch_array($sql_taxi_team, MYSQLI_ASSOC)) {
        //         $taxi_whatsapp_number_sources[] = $taxi_team['contact_no'];
        //     }
        // }

        // Testing: comment this line when production taxi team block is enabled.
        // $taxi_whatsapp_number_sources = array('8999463315');
        // foreach ($taxi_whatsapp_number_sources as $contact_no) {
        //     $contact_no = preg_replace('/\D+/', '', $contact_no);
        //     if ($contact_no == '') {
        //         continue;
        //     }
            
        //     if (strlen($contact_no) == 10) {
        //         $contact_no = '91'.$contact_no;
        //     }
        //     $whatsapp_response = sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact_no, 'taxi_cancellation_request', $whatsapp_data);
        //     if (is_array($whatsapp_response) && !(isset($whatsapp_response['success']) && (string)$whatsapp_response['success'] === '0') && empty($whatsapp_response['error'])) {
        //         $whatsapp_sent_count++;
        //     } else {
        //         $whatsapp_failed_count++;
        //         error_log("Taxi cancellation WhatsApp failed booking_id=$booking_id request_id=$request_id contact=$contact_no response=".json_encode($whatsapp_response));
        //     }
        // }

        $message = $is_existing_request ? 'Cancellation request already exists. Email notification sent successfully.' : 'Cancellation request raised and email notification sent successfully.';
        $result = array('access_token' => $token_id, 'booking_id' => $booking_id, 'request_id' => $request_id, 'request_status' => 'REQUESTED', 'message' => $message, 'whatsapp_sent_count' => $whatsapp_sent_count, 'whatsapp_failed_count' => $whatsapp_failed_count);
        $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
    }


    private function gettaxicancellationrequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $page_no = isset($this->_request['page_no']) ? intval($this->_request['page_no']) : 1;
        if ($page_no <= 0) {
            $page_no = 1;
        }
        $limit_from = ($page_no - 1) * 10;
        $next_limit_from = $page_no * 10;
        $has_more_bookings = '0';

        $where = " WHERE b.is_deleted = 0
                AND IFNULL(b.status_user, '') != '2'
                AND IFNULL(b.status_employee, '') != '2'
                AND IFNULL(b.status_auth1, '') != '2'
                AND IFNULL(b.status_auth2, '') != '2'
                AND IFNULL(b.status_auth_taxivaxi, '') != '2' ";
        if (!empty($this->_request['booking_id'])) {
            $booking_id = mysqli_real_escape_string($this->db, trim($this->_request['booking_id']));
            $where .= " AND (b.id = '$booking_id' OR b.reference_no LIKE '%$booking_id%') ";
        }
        if (!empty($this->_request['request_status'])) {
            $request_status = mysqli_real_escape_string($this->db, trim($this->_request['request_status']));
            $where .= " AND tcr.request_status = '$request_status' ";
        }
        if (!empty($this->_request['date_from'])) {
            $date_from = mysqli_real_escape_string($this->db, trim($this->_request['date_from']));
            $where .= " AND tcr.created_at >= '$date_from 00:00:00' ";
        }
        if (!empty($this->_request['date_to'])) {
            $date_to = mysqli_real_escape_string($this->db, trim($this->_request['date_to']));
            $where .= " AND tcr.created_at <= '$date_to 23:59:59' ";
        }

        $base_query = "SELECT tcr.id `request_id`, tcr.booking_id, tcr.request_status, tcr.reason, tcr.created_at `requested_at`, tcr.requested_by, tcr.requested_by_role,
                    b.reference_no, b.booking_date, b.ass_code, b.reason_booking, b.pickup_location, b.drop_location, b.pickup_datetime, b.tour_type,
                    r.package_name `rate_name`, tt.name `taxi_type_name`, c.name `city_name`,
                    a.corporate_name, u.user_name `spoc_name`, u.user_contact `spoc_contact`,
                    p.people_name `passenger_name`,
                    (SELECT GROUP_CONCAT(DISTINCT CONCAT(p2.people_name, ' (', p2.people_contact, ')') ORDER BY p2.people_name SEPARATOR '<br>') from people_bookings `pb2` inner join people `p2` on p2.id = pb2.people_id where pb2.booking_id = tcr.booking_id) `passenger_details`,
                    CASE
                        WHEN tcr.requested_by_role = 'employee' THEN rp.people_name
                        WHEN tcr.requested_by_role = 'spoc' THEN ru.user_name
                        WHEN tcr.requested_by_role = 'taxivaxi' THEN ta.username
                        ELSE al.name
                    END `requested_by_name`
                from taxi_cancel_requests `tcr`
                left join bookings `b` on b.id = tcr.booking_id
                left join admins `a` on a.id = b.admin_id
                left join user_bookings `ub` on ub.booking_id = b.id
                left join users `u` on u.id = ub.user_id
                left join cities `c` on c.id = b.city_id
                left join rates `r` on r.id = b.rate_id
                left join taxi_types `tt` on tt.id = b.taxi_type_id
                left join people_bookings `pb` on pb.booking_id = tcr.booking_id AND pb.id = (SELECT pb3.id from people_bookings `pb3` where pb3.booking_id = tcr.booking_id order by pb3.id LIMIT 1)
                left join people `p` on p.id = pb.people_id
                left join people `rp` on rp.id = tcr.requested_by AND tcr.requested_by_role = 'employee'
                left join users `ru` on ru.id = tcr.requested_by AND tcr.requested_by_role = 'spoc'
                left join admin_logins `al` on al.id = tcr.requested_by AND tcr.requested_by_role = 'admin'
                left join taxivaxi_admins `ta` on ta.id = tcr.requested_by AND tcr.requested_by_role = 'taxivaxi'
                $where";

        $sql2 = mysqli_query($this->db, $base_query . " ORDER BY tcr.created_at DESC LIMIT $next_limit_from,10");
        if ($sql2 && mysqli_num_rows($sql2) > 0) {
            $has_more_bookings = '1';
        }

        $sql = mysqli_query($this->db, $base_query . " ORDER BY tcr.created_at DESC LIMIT $limit_from,10");
        if (!$sql) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }
        if ($sql && mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt['requested_by_role_label'] = ucfirst($rlt['requested_by_role']);
                $result[] = $rlt;
            }
            $result = array('access_token' => $token_id, 'has_more_bookings' => $has_more_bookings, 'CancellationRequests' => $result);
            $this->response($this->json(array('success' => "1", "error" => "", "response" => $result)), 200);
        }

        $this->response($this->json(array('success' => "0", 'error' => 'No Result Found')), 200);
    }
}

// Initiiate Library

$api = new TAXIS();

$api->processApi();

