<?php
ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
error_reporting(E_ERROR | E_PARSE);
//error_reporting(E_ALL);
require_once('../tcpdf/tcpdf.php');
include "../common.php";
include "../mail_templates.php";
require_once("../db.php");
include "../GCM.php";
require_once("../Rest.inc.php");
require_once('../phpMailer/class.phpmailer.php');

define("BASE_URL_IMG","https://corporate.taxivaxi.com/");
define("BASE_URL","https://corporate.taxivaxi.com/");
define("TAXIVAXI_NUMBER", "9560073077, 8130374111, 9990045953");  //Vinod Singh, Ankit
define("TAXIVAXI_RADIO_NUMBER", "8010807606, 9971994364");  //Bakhtiyar, Shadab
define("TAXIVAXI_LOC_OT_NUMBER", "9560073077, 8130374111, 9990045953");  //Vinod Singh, Ankit
define("TAXIVAXI_BUS_TRN_NUMBER", "9004850047, 9971994364");  //Jana, Shadab
define("TAXIVAXI_EMAIL", "corporate.oe@taxivaxi.com");
define("TAXIVAXI_TAXI_EMAILS", "vinod.singh@taxivaxi.in,ankitg@taxivaxi.com");
define("TAXIVAXI_BUS_TRAIN_EMAILS", "shadab.mirza@taxivaxi.in,jana.shinde@taxivaxi.in");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/sendSMS");

class API extends REST
{
	public $data = "";

	private $db = NULL;

	// Helper Functions
	public function __construct()
	{
		parent::__construct();				// Init parent contructor
		$this->dbConnect();					// Initiate Database connection
	}

	public function __destruct()
	{
		$this->dbClose();					// Initiate Database connection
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
		$this->response('',404); // If the method not exist with in this class, response would be "Page not found".
	}

	function getData($query)
	{
		$result = mysqli_query($this->db, $query);
		$data   = array();
		foreach($result as $row )
		{
			$data[] = $row ;
		}

		return $data;
	}

	// Taxi Accounts APIs
	private function taxiAccountsBookings()
	{
		$token_id = $this->_request['access_token'];
		// $admin = $this->checkTaxivaxiAdmin($token_id);
		$type_id  = $this->_request['type_id'];

		try
		{
			switch($type_id){
				case '0':	// No Action
				{
					$query = "SELECT b.*, tt.name `co_taxi_type_name`,
					r.package_name `comp_package_name`, i.hours_done, i.kms_done
					from bookings `b`
					left join rates `r` on b.rate_id = r.id
					left join invoice `i` on b.invoice_id = i.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					where ( (b.status_auth_taxivaxi = 2 AND b.is_assign = 1) OR b.status_auth_taxivaxi = 1 OR b.status_auth_taxivaxi = 3) and b.is_invoice = 0
					and (b.tour_type = 1 OR b.tour_type = 2)
					order by b.id desc";
					break;
				}
				case '1': //No Action : Advance request
				{
					$query = "SELECT DISTINCT booking_id from operator_payments_taxis_advance where amount_paid is NULL AND booking_id NOT IN (select booking_id from operator_self_invoices)";
					break;
				}
				case '2': // Unverified
				{
					$query = "SELECT DISTINCT booking_id from operator_self_invoices where status=0 and created>='2017-06-15' ";
					break;
				}
				case '3':	// Verified
				{
					$query = "SELECT b.*, tt.name `co_taxi_type_name`,
					osi.bill_amount `op_bill_amount`, osi.adjustment_amount `op_adjustment_amount`, osi.basic_service_tax `op_basic_service_tax`, osi.kkc `op_kkc`,	osi.sbc `op_sbc`, osi.igst `op_igst`, osi.cgst `op_cgst`, osi.sgst `op_sgst`,
					osi.tds `op_tds`, osi.package_name `op_package_name`, osi.amount_payable `op_amount_payable`,
					r.package_name `comp_package_name`, i.hours_done, i.kms_done
					from bookings `b`
					left join operator_self_invoices `osi` on b.id = osi.booking_id
					left join rates `r` on b.rate_id = r.id
					left join invoice `i` on b.invoice_id = i.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					where b.id IN (SELECT DISTINCT booking_id from operator_self_invoices where status=1) and b.is_op_payment_partial=0 and b.is_op_payment_complete=0";
					break;
				}
				case '4':	// Partial Payments : Requested
				case '5':	// Partial Payments : Paid
				case '6':	// Complete Payments
				{
					$query = "SELECT DISTINCT opt.booking_ids, opt.bill_number, opt.operator_id
					FROM operator_payments_taxis `opt`";
					break;
				}
				default:
				$query = "";
			}

			$sql = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					if($type_id == '0')
					{
						// No Action
						$booking_id = $rlt['id'];

						$advance    = 0;
						if($rlt['is_op_payment_advance'] == '1')
						{
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
						}
						$rlt['total_advance_paid'] = $advance;

						$request_date = '';
						$sql2         = mysqli_query($this->db,"SELECT created `rdop` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id order by id desc LIMIT 1 ");
						$rlt2         = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$request_date = $rlt2['rdop'];
						$rlt['adva_request_date'] = $request_date;

						array_push($result, $rlt);
					}

					if($type_id == '1')
					{
						// No Action: Advance Request
						$booking_id = $rlt['booking_id'];

						$sql2       = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`,
							r.package_name `comp_package_name`, i.hours_done, i.kms_done
							from bookings `b`
							left join rates `r` on b.rate_id = r.id
							left join invoice `i` on b.invoice_id = i.id
							left join taxi_types `tt` on b.taxi_type_id = tt.id
							where b.id='$booking_id'");
						$rlt        = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$advance    = 0;
						if($rlt['is_op_payment_advance'] == '1')
						{
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
						}
						$rlt['total_advance_paid'] = $advance;

						$advance_requested = 0;
						$sql2              = mysqli_query($this->db,"SELECT SUM(`requested_amount`) `requested_amount` FROM operator_payments_taxis_advance WHERE booking_id='$booking_id' and (amount_paid IS NULL)");
						$rlt2              = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$advance_requested = $rlt2['requested_amount'];
						$rlt['advance_requested'] = $advance_requested;

						$request_date = '';
						$sql2         = mysqli_query($this->db,"SELECT created `rdop` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id order by id desc LIMIT 1 ");
						$rlt2         = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$request_date = $rlt2['rdop'];
						$rlt['adva_request_date'] = $request_date;

						array_push($result, $rlt);
					}

					if($type_id == '2')
					{
						// Unverified
						$booking_id = $rlt['booking_id'];

						$sql2       = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`,
							osi.bill_amount `op_bill_amount`, osi.adjustment_level_2 `op_adjustment_amount`, osi.basic_service_tax `op_basic_service_tax`, osi.kkc `op_kkc`, osi.sbc `op_sbc`, osi.igst `op_igst`, osi.cgst `op_cgst`, osi.sgst `op_sgst`,
							osi.tds `op_tds`, osi.package_name `op_package_name`, osi.amount_payable_level_2 `op_amount_payable`,
							osi.system_operator_amount_ex_tax, osi.system_operator_amount_extras, osi.system_operator_amount_tax, osi.system_operator_amount_tds, osi.system_operator_amount,
							r.package_name `comp_package_name`, i.hours_done, i.kms_done
							from bookings `b`
							left join operator_self_invoices `osi` on b.id = osi.booking_id
							left join rates `r` on b.rate_id = r.id
							left join invoice `i` on b.invoice_id = i.id
							left join taxi_types `tt` on b.taxi_type_id = tt.id
							where b.id='$booking_id'");
						$rlt        = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$advance    = 0;
						if($rlt['is_op_payment_advance'] == '1')
						{
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
						}
						$rlt['total_advance_paid'] = $advance;

						$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count` from taxivaxi_taxi_booking_comments where booking_id='$booking_id' and taxivaxi_user_id='7' ");
						$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
						$rlt['ankit_comments_count'] = $rlt3['count'];

						array_push($result, $rlt);
					}

					if($type_id == '3') // Verified
					{
						$booking_id = $rlt['id'];

						/*$sql2 = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`,
						osi.bill_amount `op_bill_amount`, osi.adjustment_amount `op_adjustment_amount`, osi.basic_service_tax `op_basic_service_tax`, osi.kkc `op_kkc`,	osi.sbc `op_sbc`, osi.igst `op_igst`, osi.cgst `op_cgst`, osi.sgst `op_sgst`,
						osi.tds `op_tds`, osi.package_name `op_package_name`, osi.amount_payable `op_amount_payable`,
						r.package_name `comp_package_name`, i.hours_done, i.kms_done
						from bookings `b`
						left join operator_self_invoices `osi` on b.id = osi.booking_id
						left join rates `r` on b.rate_id = r.id
						left join invoice `i` on b.invoice_id = i.id
						left join taxi_types `tt` on b.taxi_type_id = tt.id
						where b.id='$booking_id' and b.is_op_payment_partial=0 and b.is_op_payment_complete=0");*/
						//$rlt = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$advance    = 0;
						if($rlt['is_op_payment_advance'] == '1')
						{
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
						}
						$rlt['total_advance_paid'] = $advance;

						$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count` from taxivaxi_taxi_booking_comments where booking_id='$booking_id' and taxivaxi_user_id='7' ");
						$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
						$rlt['ankit_comments_count'] = $rlt3['count'];

						array_push($result, $rlt);
					}

					if($type_id == '4' || $type_id == '5' || $type_id == '6') // Partial and Complete Payments
					{
						$is_payment_complete = 0;
						
						$booking_ids         = $rlt['booking_ids'];
						
						$res_comp = mysqli_query($this->db,"SELECT id from operator_payments_taxis where booking_ids = '$booking_ids' and is_complete = 1");
						
						if(mysqli_num_rows($res_comp) > 0)
							$is_payment_complete = 1;
							
						$booking_id          = explode(",", $booking_ids)[0];
						//$booking_ids = str_ireplace(',',', ',$booking_ids);
						$bill_number         = $rlt['bill_number'];
						$operator_id         = $rlt['operator_id'];

						$sql2                = mysqli_query($this->db,"SELECT operator_name FROM operators WHERE id=$operator_id");
						$rlt2                = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$operator_name       = $rlt2['operator_name'];
						$rlt['operator_name'] = $operator_name;

						$sql2               = mysqli_query($this->db,"SELECT operator_bill_date FROM operator_self_invoices WHERE booking_id='$booking_id' and bill_number='$bill_number' LIMIT 1");
						$rlt2               = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$operator_bill_date = $rlt2['operator_bill_date'];
						$rlt['operator_bill_date'] = $operator_bill_date;

						$sql2                = mysqli_query($this->db,"SELECT payment_date FROM operator_payments_taxis WHERE operator_id='$operator_id' and bill_number='$bill_number' and booking_ids='$booking_ids' order by id desc LIMIT 1");
						$rlt2                = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$latest_payment_date = $rlt2['payment_date'];
						$rlt['latest_payment_date'] = $latest_payment_date;

						$sql2           = mysqli_query($this->db,"SELECT SUM(`bill_amount`) `bill_amount`,
							SUM(igst) `igst`, SUM(cgst) `cgst`, SUM(sgst) `sgst`,
							SUM(`basic_service_tax`) `basic_service_tax`, SUM(`kkc`) `kkc`, SUM(`sbc`) `sbc`, SUM(`adjustment_amount`) `adjustment_amount`,
							SUM(`tds`) `tds`, SUM(`amount_payable`) `amount_payable`, SUM(`system_operator_amount`) `amount_payable_system`
							FROM operator_self_invoices WHERE booking_id IN ($booking_ids)");
						$rlt2           = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$amount_payable = $rlt2['amount_payable'];
						if($amount_payable){
							$rlt['total_bill_amount'] = $rlt2['bill_amount'];
							$rlt['total_basic_service_tax'] = $rlt2['basic_service_tax'];
							$rlt['total_kkc'] = $rlt2['kkc'];
							$rlt['total_sbc'] = $rlt2['sbc'];
							$rlt['total_igst'] = $rlt2['igst'];
							$rlt['total_sgst'] = $rlt2['sgst'];
							$rlt['total_cgst'] = $rlt2['cgst'];
							$rlt['total_adjustment_amount'] = $rlt2['adjustment_amount'];
							$rlt['total_tds'] = $rlt2['tds'];
							$rlt['total_amount_payable'] = $rlt2['amount_payable'];
							$rlt['total_amount_payable_system'] = $rlt2['amount_payable_system'];
						}
						else
						{
							$rlt['total_bill_amount'] = 0;
							$rlt['total_basic_service_tax'] = 0;
							$rlt['total_kkc'] = 0;
							$rlt['total_sbc'] = 0;
							$rlt['total_adjustment_amount'] = 0;
							$rlt['total_tds'] = 0;
							$rlt['total_amount_payable'] = 0;
							$rlt['total_amount_payable_system'] = 0;
						}

						$advance = 0;
						$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id IN ($booking_ids)");
						$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$advance = $rlt2['amount_paid'];
						if($advance)
						$rlt['total_advance_paid'] = $advance;
						else
						$rlt['total_advance_paid'] = 0;

						$partial = 0;
						$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis WHERE operator_id='$operator_id' and bill_number='$bill_number'");
						$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$partial = $rlt2['amount_paid'];
						if($partial)
						$rlt['total_partial_paid'] = $partial;
						else
						$rlt['total_partial_paid'] = 0;

						//$balance = floatval($rlt['total_amount_payable']) - (floatval($rlt['total_advance_paid']) + floatval($rlt['total_partial_paid']));
						$balance = $rlt['total_amount_payable'] - ($advance + $partial);
						// $balance = $rlt['total_amount_payable'] - ($rlt['total_advance_paid'] + $rlt['total_partial_paid']);

						$sql3    = mysqli_query($this->db,"SELECT created from operator_payments_taxis where booking_ids='$booking_ids' and amount_paid IS NULL order by id desc limit 1 ");
						$rlt3    = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
						$rlt['req_date'] = $rlt3['created'];

						if($type_id == '4') //Partial:Requested
						{
							if(floor($balance) > 0 && $is_payment_complete == 0){
								$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count`, SUM(requested_amount) `requested_requested_amount`, SUM(amount_paid) `total_amount_paid` from operator_payments_taxis where booking_ids='$booking_ids'");
								$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
								if(intval($rlt3['count']) > 0)
								{
									$rlt['requested_requested_amount'] = $rlt3['requested_requested_amount'];
									array_push($result, $rlt);
								}
							}
						}

						/*if($type_id == '5') //Partial:Paid
						{
						if(floor($balance) > 0) {
						$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count` from operator_payments_taxis where booking_ids='$booking_ids' and amount_paid IS NULL ");
						$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
						if(intval($rlt3['count']) == 0)
						array_push($result, $rlt);
						}
						}*/

						if($type_id == '6')
						{
							if(floor($balance) <= 0 || $is_payment_complete == 1)
							array_push($result, $rlt);
						}
					}
				}
				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => 'No Result Found');
				$this->response($this->json($response),200);
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function downloadTaxiPaymentDetails()
	{
		$token_id = $this->_request['access_token'];
		$admin_id = $this->checkTaxivaxiAdmin($token_id);
		$type_id  = $this->_request['type'];

		//-------//

		try
		{
			switch($type_id){
				case '0':	// No Action
				{
					$query = "SELECT b.reference_no `Booking Id`, c.name `City`, b.tour_type `Tour Type`, tt.name `Car Type`, b.pickup_datetime `Pickup Datetime`,
					r.package_name `Company Package`, o.operator_name `Operator Name`, b.operator_package `Operator Package`,
					b.city_id, b.taxi_type_id, b.operator_id
					from bookings `b`
					left join rates `r` on b.rate_id = r.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					left join cities `c` on b.city_id=c.id
					left join operators `o` on b.operator_id = o.id
					where ( (b.status_auth_taxivaxi = 2 AND b.is_assign = 1) OR b.status_auth_taxivaxi = 1 OR b.status_auth_taxivaxi = 3) and b.is_invoice = 0
					and (b.tour_type = 1 OR b.tour_type = 2)
					order by b.id desc";
					break;
				}
				case '1': //No Action : Advance request
				{
					$query = "SELECT DISTINCT booking_id from operator_payments_taxis_advance where amount_paid IS NULL";
					break;
				}
				case '2': // Unverified
				{
					$query = "SELECT DISTINCT booking_id from operator_self_invoices where status=0 and created>='2017-06-15' ";
					break;
				}
				case '3':	// Verified
				{
					$query = "SELECT DISTINCT booking_id from operator_self_invoices where status=1";
					break;
				}
				case '4':	// Partial Payments : Requested
				case '5':	// Partial Payments : Paid
				case '6':	// Complete Payments
				{
					$query = "SELECT DISTINCT opt.booking_ids, opt.bill_number, opt.operator_id
					FROM operator_payments_taxis `opt`";
					break;
				}
				default:
				$query = "";
			}

			$sql = mysqli_query($this->db,$query);

			if(mysqli_num_rows($sql) > 0){
				$result = array();
				while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
					if($type_id == '0')
					{
						// No Action
						$city_id          = $rlt['city_id'];
						$taxi_type_id     = $rlt['taxi_type_id'];
						$tour_type        = $rlt['Tour Type'];
						$operator_id      = $rlt['operator_id'];
						$operator_package = $rlt['Operator Package'];

						$sql2             = mysqli_query($this->db,"SELECT * from operator_rates
							WHERE city_id='$city_id' and taxi_type_id='$taxi_type_id' and tour_type='$tour_type' and operator_id='$operator_id' and package_name='$operator_package' ");
						$rlt2             = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$rlt['Base Rate'] = $rlt2['base_rate'];
						$rlt['Kms Included'] = $rlt2['kms'];
						$rlt['Hours Included'] = $rlt2['hours'];
						$rlt['Exta Km Rate'] = $rlt2['km_rate'];
						$rlt['Extra Hour Rate'] = $rlt2['hour_rate'];
						$rlt['Driver Allowance'] = $rlt2['night_rate'];
						$rlt['Fuel Rate'] = $rlt2['fuel_rate'];

						if($rlt['Tour Type'] == '1')
						$rlt['Tour Type'] = 'Local';
						else
						$rlt['Tour Type'] = 'Outstation';

						unset($rlt['city_id']);
						unset($rlt['taxi_type_id']);
						unset($rlt['operator_id']);
						array_push($result, $rlt);
					}

					if($type_id == '1')
					{
						// No Action: Advance Request
						$booking_id = $rlt['booking_id'];

						$sql2       = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`,
							r.package_name `comp_package_name`, i.hours_done, i.kms_done
							from bookings `b`
							left join rates `r` on b.rate_id = r.id
							left join invoice `i` on b.invoice_id = i.id
							left join taxi_types `tt` on b.taxi_type_id = tt.id
							where b.id='$booking_id'");
						$rlt        = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$advance    = 0;
						if($rlt['is_op_payment_advance'] == '1')
						{
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id=$booking_id");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
						}
						$rlt['total_advance_paid'] = $advance;

						$advance_requested = 0;
						$sql2              = mysqli_query($this->db,"SELECT SUM(`requested_amount`) `requested_amount` FROM operator_payments_taxis_advance WHERE booking_id='$booking_id' and (amount_paid IS NULL)");
						$rlt2              = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$advance_requested = $rlt2['requested_amount'];
						$rlt['advance_requested'] = $advance_requested;

						array_push($result, $rlt);
					}

					if($type_id == '2')
					{
						// Unverified
						$booking_id               = $rlt['booking_id'];

						$sql2                     = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`, o.operator_name,
							r.package_name `comp_package_name`,
							c.name `city`
							from bookings `b`
							left join rates `r` on b.rate_id = r.id
							left join taxi_types `tt` on b.taxi_type_id = tt.id
							left join cities `c` on b.city_id = c.id
							left join operators `o` on b.operator_id = o.id
							where b.id='$booking_id'");
						$booking_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$sql2                     = mysqli_query($this->db,"SELECT * from invoice where booking_id='$booking_id'");
						$invoice_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$sql2                     = mysqli_query($this->db,"SELECT * from operator_self_invoices where booking_id='$booking_id'");
						$operator_invoice_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$output                   = array();
						$output['Booking Id'] = $booking_details['reference_no'];
						$output['City'] = $booking_details['city'];
						$output['Taxi Type'] = $booking_details['co_taxi_type_name'];
						$output['Start Date'] = $invoice_details['pickup_date'];
						$output['Start Time'] = $invoice_details['pickup_time'];
						$output['Drop Date'] = $invoice_details['drop_date'];
						$output['Drop Time'] = $invoice_details['drop_time'];
						$output['Start Kms'] = $invoice_details['start_km'];
						$output['End Kms'] = $invoice_details['end_km'];

						$output['Operator Name'] = $booking_details['operator_name'];
						$output['Operator Bill Number'] = $booking_details['op_bill_number'];
						if($booking_details['op_bill_number'] == '')
						$output['Operator Bill date'] = '';
						else
						$output['Operator Bill date'] = $operator_invoice_details['operator_bill_date'];
						$output['Operator Package'] = $operator_invoice_details['package_name'];

						$output['Base Package Charge'] = $operator_invoice_details['recorded_base_package'];
						$output['Extra Kms Charge'] = $operator_invoice_details['recorded_extra_kms_charge'];
						$output['Extra Hour Charge'] = $operator_invoice_details['recorded_extra_hours_charge'];
						$output['Driver Allowance'] = $operator_invoice_details['recorded_driver_allowance'];
						$output['Fuel Allowance'] = $operator_invoice_details['recorded_fuel_charge'];
						$output['Others'] = $invoice_details['extras'];
						$output['Sub Total'] = $operator_invoice_details['bill_amount'];	// Equal to bill_amount in DB
						/*$output['Basic Service Tax'] = $operator_invoice_details['basic_service_tax'];
						$output['KKC'] = $operator_invoice_details['kkc'];
						$output['SBC'] = $operator_invoice_details['sbc'];*/
						$output['IGST'] = $operator_invoice_details['igst'];
						$output['CGST'] = $operator_invoice_details['cgst'];
						$output['SGST'] = $operator_invoice_details['sgst'];
						//$output['Total Bill Amount'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']);

						$output['Total Bill Amount'] = ($operator_invoice_details['igst'] + $operator_invoice_details['cgst'] + $operator_invoice_details['sgst'] + $operator_invoice_details['bill_amount']);
						

						$output['Comment Level 1'] = $operator_invoice_details['comment_level_1'];
						$output['Adjustment Level 1'] = $operator_invoice_details['adjustment_level_1'];
						$output['Comment Level 2'] = $operator_invoice_details['comment_level_2'];
						$output['Adjustment Level 2'] = $operator_invoice_details['adjustment_level_2'];
						// $output['Final Amount Level 2'] = $operator_invoice_details['amount_payable_level_2'];
						$output['Manual TDS'] = $operator_invoice_details['tds'];
						//$output['Final Amount Level 2(After TAX and TDS)'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']) - ($operator_invoice_details['adjustment_level_2'] + $operator_invoice_details['tds']) ;
						$output['Final Amount Level 2(After TAX and TDS)'] = ($operator_invoice_details['sgst'] + $operator_invoice_details['cgst'] + $operator_invoice_details['igst'] + $operator_invoice_details['bill_amount']) - ($operator_invoice_details['adjustment_level_2'] + $operator_invoice_details['tds']) ;


						$output['Duty Slip Received'] = $booking_details['is_op_slip_provided'];
						$output['Bill Received'] = $booking_details['is_op_bill_provided'];

						$output[''] = '';

						$output['System City'] = $booking_details['city'];
						$output['System Operator Package Name'] = $operator_invoice_details['package_name'];
						$output['System Operator Base Fare'] = $operator_invoice_details['system_operator_amount_base'];
						$output['System Extra Kms Charge'] = $operator_invoice_details['system_operator_amount_extra_kms'];
						$output['System Extra Hour Charge'] = $operator_invoice_details['system_operator_amount_extra_hours'];
						$output['System Driver Allowance'] = $operator_invoice_details['system_operator_amount_driver_allowance'];
						$output['System Fuel Allowance'] = $operator_invoice_details['system_operator_amount_fuel_allowance'];
						$output['System Others'] = $operator_invoice_details['system_operator_amount_extras'];
						$output['System Operator Sub Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'];
						$output['System TAX'] = $operator_invoice_details['system_operator_amount_tax'];
						$output['System Operator Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'] + $operator_invoice_details['system_operator_amount_tax'];
						$output['System TDS'] = $operator_invoice_details['system_operator_amount_tds'];
						$output['System Payable Amount'] = $operator_invoice_details['system_operator_amount'];

						$output['Client Base Fare'] = $invoice_details['base_rate'];
						$output['Client Extra Kms Charge Total'] = $invoice_details['extra_kms_charge'];
						$output['Client Extra Hour Charge Total'] = $invoice_details['extra_hours_charge'];
						$output['Client Driver Allowance'] = $invoice_details['driver'];
						$output['Client Others'] = $invoice_details['extras'];
						$output['Client Amount Total'] = $invoice_details['total_ex_tax'];
						$output['Client TAX'] = $invoice_details['tax'];
						$output['Client Amount'] = $invoice_details['total'];

						array_push($result, $output);
					}

					if($type_id == '3')
					{
						// Verified
						$booking_id               = $rlt['booking_id'];

						$sql2                     = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`, o.operator_name,
							r.package_name `comp_package_name`,
							c.name `city`
							from bookings `b`
							left join rates `r` on b.rate_id = r.id
							left join taxi_types `tt` on b.taxi_type_id = tt.id
							left join cities `c` on b.city_id = c.id
							left join operators `o` on b.operator_id = o.id
							where b.id='$booking_id'");
						$booking_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$sql2                     = mysqli_query($this->db,"SELECT * from invoice where booking_id='$booking_id'");
						$invoice_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

						$sql2                     = mysqli_query($this->db,"SELECT * from operator_self_invoices where booking_id='$booking_id'");
						$operator_invoice_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						
						$sql2                     = mysqli_query($this->db,"SELECT sum(amount_paid) `advance_paid` from operator_payments_taxis_advance where booking_id='$booking_id'");
						$operator_advance_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
						$advance_paid = $operator_advance_details['advance_paid'];
						
						if(!$advance_paid)
							$advance_paid = 0;
						
						
						$output                   = array();
						$output['Booking Id'] = $booking_details['reference_no'];
						$output['City'] = $booking_details['city'];
						$output['Taxi Type'] = $booking_details['co_taxi_type_name'];
						$output['Start Date'] = $invoice_details['pickup_date'];
						$output['Start Time'] = $invoice_details['pickup_time'];
						$output['Drop Date'] = $invoice_details['drop_date'];
						$output['Drop Time'] = $invoice_details['drop_time'];
						$output['Start Kms'] = $invoice_details['start_km'];
						$output['End Kms'] = $invoice_details['end_km'];

						$output['Operator Name'] = $booking_details['operator_name'];
						$output['Operator Bill Number'] = $booking_details['op_bill_number'];
						if($booking_details['op_bill_number'] == '')
						$output['Operator Bill date'] = '';
						else
						$output['Operator Bill date'] = $operator_invoice_details['operator_bill_date'];
						$output['Operator Package'] = $operator_invoice_details['package_name'];

						$output['Base Package Charge'] = $operator_invoice_details['recorded_base_package'];
						$output['Extra Kms Charge'] = $operator_invoice_details['recorded_extra_kms_charge'];
						$output['Extra Hour Charge'] = $operator_invoice_details['recorded_extra_hours_charge'];
						$output['Driver Allowance'] = $operator_invoice_details['recorded_driver_allowance'];
						$output['Fuel Allowance'] = $operator_invoice_details['recorded_fuel_charge'];
						$output['Others'] = $invoice_details['extras'];
						$output['Sub Total'] = $operator_invoice_details['bill_amount'];	// Equal to bill_amount in DB
						/*$output['Basic Service Tax'] = $operator_invoice_details['basic_service_tax'];
						$output['KKC'] = $operator_invoice_details['kkc'];
						$output['SBC'] = $operator_invoice_details['sbc'];*/
						$output['IGST'] = $operator_invoice_details['igst'];
						$output['CGST'] = $operator_invoice_details['cgst'];
						$output['SGST'] = $operator_invoice_details['sgst'];
						//$output['Total Bill Amount'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']);
						
						$output['Total Bill Amount'] = ($operator_invoice_details['cgst'] + $operator_invoice_details['sgst'] + $operator_invoice_details['igst'] + $operator_invoice_details['bill_amount']);
						$output['Advance Paid'] = $advance_paid;

						$output['Comment Level 1'] = $operator_invoice_details['comment_level_1'];
						$output['Adjustment Level 1'] = $operator_invoice_details['adjustment_level_1'];
						$output['Comment Level 2'] = $operator_invoice_details['comment_level_2'];
						$output['Adjustment Level 2'] = $operator_invoice_details['adjustment_level_2'];
						$output['Comment Level 3'] = $operator_invoice_details['taxivaxi_comment'];
						$output['Adjustment Level 3'] = $operator_invoice_details['adjustment_amount'];
						// $output['Final Amount Level 3'] = $operator_invoice_details['amount_payable'];
						$output['Manual TDS'] = $operator_invoice_details['tds'];
						//$output['Final Amount Level 3(After TAX and TDS)'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']) - ($operator_invoice_details['adjustment_amount'] + $operator_invoice_details['tds']) ;
						$output['Final Amount Level 3(After TAX and TDS)'] = ($operator_invoice_details['sgst'] + $operator_invoice_details['cgst'] + $operator_invoice_details['igst'] + $operator_invoice_details['bill_amount']) - ($operator_invoice_details['adjustment_amount'] + $operator_invoice_details['tds']) ;

						$output['Duty Slip Received'] = $booking_details['is_op_slip_provided'];
						$output['Bill Received'] = $booking_details['is_op_bill_provided'];

						$output[''] = '';

						$output['System City'] = $booking_details['city'];
						$output['System Operator Package Name'] = $operator_invoice_details['package_name'];
						$output['System Operator Base Fare'] = $operator_invoice_details['system_operator_amount_base'];
						$output['System Extra Kms Charge'] = $operator_invoice_details['system_operator_amount_extra_kms'];
						$output['System Extra Hour Charge'] = $operator_invoice_details['system_operator_amount_extra_hours'];
						$output['System Driver Allowance'] = $operator_invoice_details['system_operator_amount_driver_allowance'];
						$output['System Fuel Allowance'] = $operator_invoice_details['system_operator_amount_fuel_allowance'];
						$output['System Others'] = $operator_invoice_details['system_operator_amount_extras'];
						$output['System Operator Sub Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'];
						$output['System TAX'] = $operator_invoice_details['system_operator_amount_tax'];
						$output['System Operator Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'] + $operator_invoice_details['system_operator_amount_tax'];
						$output['System TDS'] = $operator_invoice_details['system_operator_amount_tds'];
						$output['System Payable Amount'] = $operator_invoice_details['system_operator_amount'];

						$output['Client Base Fare'] = $invoice_details['base_rate'];
						$output['Client Extra Kms Charge Total'] = $invoice_details['extra_kms_charge'];
						$output['Client Extra Hour Charge Total'] = $invoice_details['extra_hours_charge'];
						$output['Client Driver Allowance'] = $invoice_details['driver'];
						$output['Client Others'] = $invoice_details['extras'];
						$output['Client Amount Total'] = $invoice_details['total_ex_tax'];
						$output['Client TAX'] = $invoice_details['tax'];
						$output['Client Amount'] = $invoice_details['total'];

						array_push($result, $output);
					}

					if($type_id == '4' || $type_id == '5' || $type_id == '6')
					{
						// Partial and Complete Payments
						$booking_ids          = $rlt['booking_ids'];
						$bill_number          = $rlt['bill_number'];
						$operator_id          = $rlt['operator_id'];
						$booking_exploded_ids = preg_replace('/\s+/', '', explode(",", $booking_ids));

						foreach($booking_exploded_ids as $key => $value)
						{
							$booking_id               = $value;

							$sql2                     = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`, o.operator_name,
								r.package_name `comp_package_name`,
								c.name `city`
								from bookings `b`
								left join rates `r` on b.rate_id = r.id
								left join taxi_types `tt` on b.taxi_type_id = tt.id
								left join cities `c` on b.city_id = c.id
								left join operators `o` on b.operator_id = o.id
								where b.id='$booking_id'");
							$booking_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$is_op_payment_complete = $booking_details['is_op_payment_complete'];
							
							if($type_id == '4' && $is_op_payment_complete == '1')
								continue;

							$sql2                     = mysqli_query($this->db,"SELECT * from invoice where booking_id='$booking_id'");
							$invoice_details          = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

							$sql2                     = mysqli_query($this->db,"SELECT * from operator_self_invoices where booking_id='$booking_id'");
							$operator_invoice_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);

							$output                   = array();
							$output['Booking Id'] = $booking_details['reference_no'];
							$output['City'] = $booking_details['city'];
							$output['Taxi Type'] = $booking_details['co_taxi_type_name'];
							$output['Start Date'] = $invoice_details['pickup_date'];
							$output['Start Time'] = $invoice_details['pickup_time'];
							$output['Drop Date'] = $invoice_details['drop_date'];
							$output['Drop Time'] = $invoice_details['drop_time'];
							$output['Start Kms'] = $invoice_details['start_km'];
							$output['End Kms'] = $invoice_details['end_km'];

							$output['Operator Name'] = $booking_details['operator_name'];
							$output['Operator Bill Number'] = $booking_details['op_bill_number'];
							if($booking_details['op_bill_number'] == '')
							$output['Operator Bill date'] = '';
							else
							$output['Operator Bill date'] = $operator_invoice_details['operator_bill_date'];
							$output['Operator Package'] = $operator_invoice_details['package_name'];

							$output['Base Package Charge'] = $operator_invoice_details['recorded_base_package'];
							$output['Extra Kms Charge'] = $operator_invoice_details['recorded_extra_kms_charge'];
							$output['Extra Hour Charge'] = $operator_invoice_details['recorded_extra_hours_charge'];
							$output['Driver Allowance'] = $operator_invoice_details['recorded_driver_allowance'];
							$output['Fuel Allowance'] = $operator_invoice_details['recorded_fuel_charge'];
							$output['Others'] = $invoice_details['extras'];
							$output['Sub Total'] = $operator_invoice_details['bill_amount'];	// Equal to bill_amount in DB
							/*$output['Basic Service Tax'] = $operator_invoice_details['basic_service_tax'];
							$output['KKC'] = $operator_invoice_details['kkc'];
							$output['SBC'] = $operator_invoice_details['sbc'];*/
							$output['IGST'] = $operator_invoice_details['igst'];
							$output['CGST'] = $operator_invoice_details['cgst'];
							$output['SGST'] = $operator_invoice_details['sgst'];
							$output['Total Bill Amount'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']);

							$output['Comment Level 1'] = $operator_invoice_details['comment_level_1'];
							$output['Adjustment Level 1'] = $operator_invoice_details['adjustment_level_1'];
							$output['Comment Level 2'] = $operator_invoice_details['comment_level_2'];
							$output['Adjustment Level 2'] = $operator_invoice_details['adjustment_level_2'];
							$output['Comment Level 3'] = $operator_invoice_details['taxivaxi_comment'];
							$output['Adjustment Level 3'] = $operator_invoice_details['adjustment_amount'];
							// $output['Final Amount Level 3'] = $operator_invoice_details['amount_payable'];
							$output['Manual TDS'] = $operator_invoice_details['tds'];
							$output['Final Amount Level 3(After TAX and TDS)'] = ($operator_invoice_details['sbc'] + $operator_invoice_details['kkc'] + $operator_invoice_details['basic_service_tax'] + $operator_invoice_details['bill_amount']) - ($operator_invoice_details['adjustment_amount'] + $operator_invoice_details['tds']) ;

							$output['Duty Slip Received'] = $booking_details['is_op_slip_provided'];
							$output['Bill Received'] = $booking_details['is_op_bill_provided'];

							$output[''] = '';

							$output['System City'] = $booking_details['city'];
							$output['System Operator Package Name'] = $operator_invoice_details['package_name'];
							$output['System Operator Base Fare'] = $operator_invoice_details['system_operator_amount_base'];
							$output['System Extra Kms Charge'] = $operator_invoice_details['system_operator_amount_extra_kms'];
							$output['System Extra Hour Charge'] = $operator_invoice_details['system_operator_amount_extra_hours'];
							$output['System Driver Allowance'] = $operator_invoice_details['system_operator_amount_driver_allowance'];
							$output['System Fuel Allowance'] = $operator_invoice_details['system_operator_amount_fuel_allowance'];
							$output['System Others'] = $operator_invoice_details['system_operator_amount_extras'];
							$output['System Operator Sub Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'];
							$output['System TAX'] = $operator_invoice_details['system_operator_amount_tax'];
							$output['System Operator Total'] = $operator_invoice_details['system_operator_amount_ex_tax'] + $operator_invoice_details['system_operator_amount_extras'] + $operator_invoice_details['system_operator_amount_tax'];
							$output['System TDS'] = $operator_invoice_details['system_operator_amount_tds'];
							$output['System Payable Amount'] = $operator_invoice_details['system_operator_amount'];

							$output['Client Base Fare'] = $invoice_details['base_rate'];
							$output['Client Extra Kms Charge Total'] = $invoice_details['extra_kms_charge'];
							$output['Client Extra Hour Charge Total'] = $invoice_details['extra_hours_charge'];
							$output['Client Driver Allowance'] = $invoice_details['driver'];
							$output['Client Others'] = $invoice_details['extras'];
							$output['Client Amount Total'] = $invoice_details['total_ex_tax'];
							$output['Client TAX'] = $invoice_details['tax'];
							$output['Client Amount'] = $invoice_details['total'];

							//-------//

							$sql2           = mysqli_query($this->db,"SELECT SUM(`bill_amount`) `bill_amount`,
								SUM(`basic_service_tax`) `basic_service_tax`, SUM(`kkc`) `kkc`, SUM(`sbc`) `sbc`,SUM(`igst`) `igst`,SUM(`cgst`) `cgst`, SUM(`sgst`) `sgst`,  SUM(`adjustment_amount`) `adjustment_amount`,
								SUM(`tds`) `tds`, SUM(`amount_payable`) `amount_payable`
								FROM operator_self_invoices WHERE booking_id IN ($booking_ids)");
							$rlt2           = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$amount_payable = $rlt2['amount_payable'];
							if($amount_payable)
							{
								$rlt['total_bill_amount'] = $rlt2['bill_amount'];
								$rlt['total_basic_service_tax'] = $rlt2['basic_service_tax'];
								$rlt['total_kkc'] = $rlt2['kkc'];
								$rlt['total_sbc'] = $rlt2['sbc'];
								$rlt['total_igst'] = $rlt2['igst'];
								$rlt['total_sgst'] = $rlt2['sgst'];
								$rlt['total_cgst'] = $rlt2['cgst'];
								$rlt['total_adjustment_amount'] = $rlt2['adjustment_amount'];
								$rlt['total_tds'] = $rlt2['tds'];
								$rlt['total_amount_payable'] = $rlt2['amount_payable'];
							}
							else
							{
								$rlt['total_bill_amount'] = 0;
								$rlt['total_basic_service_tax'] = 0;
								$rlt['total_kkc'] = 0;
								$rlt['total_sbc'] = 0;
								$rlt['total_igst'] = 0;
								$rlt['total_sgst'] = 0;
								$rlt['total_cgst'] = 0;
								$rlt['total_adjustment_amount'] = 0;
								$rlt['total_tds'] = 0;
								$rlt['total_amount_payable'] = 0;
							}

							$advance = 0;
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id IN ($booking_ids)");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$advance = $rlt2['amount_paid'];
							if($advance)
							$rlt['total_advance_paid'] = $advance;
							else
							$rlt['total_advance_paid'] = 0;

							$partial = 0;
							$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis WHERE operator_id='$operator_id' and bill_number='$bill_number'");
							$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
							$partial = $rlt2['amount_paid'];
							if($partial)
							$rlt['total_partial_paid'] = $partial;
							else
							$rlt['total_partial_paid'] = 0;

							$output['Amount Payable'] = $operator_invoice_details['amount_payable'];
							$output['Total Advance Paid'] = round(floatval($rlt['total_advance_paid']), 2);
							$output['Total Amount Paid'] = round(floatval($rlt['total_advance_paid']) + floatval($rlt['total_partial_paid']), 2);

							$balance = floatval($rlt['total_amount_payable']) - (floatval($rlt['total_advance_paid']) + floatval($rlt['total_partial_paid']));


							if($type_id == '4')
							{
								//Partial:Requested
								if($balance > 0)
								{
									$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count`, SUM(requested_amount) `requested_requested_amount` from operator_payments_taxis where booking_ids='$booking_ids' and amount_paid IS NULL ");
									$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
									if(intval($rlt3['count']) > 0)
									{
										array_push($result, $output);
									}
								}
							}

							if($type_id == '5')
							{
								//Partial:Paid
								if($balance > 0)
								{
									$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count` from operator_payments_taxis where booking_ids='$booking_ids' and amount_paid IS NULL ");
									$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
									if(intval($rlt3['count']) == 0)
									array_push($result, $output);
								}
							}

							if($type_id == '6')
							{
								if($balance <= 0)
								array_push($result, $output);
							}
						}
					}
				}
				$result = array('access_token'=> $token_id,'Bookings'    =>$result);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => 'No Result Found');
				$this->response($this->json($response),200);
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}

		//-------//

		// try
		// {
		// 	$sql = mysqli_query($this->db, "SELECT * FROM operators");
		//
		// 	if(mysqli_num_rows($sql) > 0)
		// 	{
		// 		$result = array();
		// 		while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
		// 		{
		// 			array_push($result, $rlt);
		// 		}
		// 		$result = array('access_token' => $token_id,'Operators'=>$result);
		// 		$success = array('success' => "1", "error" => "","response"=> $result);
		// 		$this->response($this->json($success), 200);
		// 	}
		// 	else
		// 	{
		// 		$response = array('success' => "0", 'error' => 'No Result Found');
		// 		$this->response($this->json($response),200);
		// 	}
		// }
		// catch (Exception $e)
		// {
		// 	$response = array('success' => "0", 'error' => $e->getMessage());
		// 	$this->response($this->json($response),200);
		// }
	}

	private function fetchVerifiedBookingsOperators()
	{
		$token_id = $this->_request['access_token'];
		$admin_id = $this->checkTaxivaxiAdmin($token_id);

		$sql      = mysqli_query($this->db,"SELECT b.operator_id, b.op_bill_number, o.operator_name from (bookings `b` inner join operator_self_invoices `i` on b.id=i.booking_id) left join operators `o` on b.operator_id=o.id where i.status=1 and b.is_op_payment_partial=0 and b.is_op_payment_complete=0 group by b.operator_id, b.op_bill_number order by o.operator_name asc");

		if(mysqli_num_rows($sql) > 0){
			$result = array();
			while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
				array_push($result, $rlt);
			}
			$result = array('access_token'=> $token_id,'Operators'   =>$result);
			$success = array('success' => "1","error"   => "","response"=> $result);
			$this->response($this->json($success), 200);
		}
		else
		{
			$response = array('success'=> "0",'error'  => 'No Result Found');
			$this->response($this->json($response),200);
		}
	}

	private function verifyPayment()
	{
		$token_id   = $this->_request['access_token'];
		$admin_id   = $this->checkTaxivaxiAdmin($token_id);

		$booking_id = $this->_request['booking_id'];
		$comment    = $this->_request['comment'];
		$adjustment = $this->_request['adjustment'];
		$comment_by = "Ankit";

		$query      = "SELECT * from operator_self_invoices where booking_id = '$booking_id';";
		$sql        = mysqli_query($this->db,$query);

		if(mysqli_num_rows($sql) > 0){
			$rlt               = mysqli_fetch_array($sql);
			$bill_amount       = floatval($rlt['bill_amount']);
			$basic_service_tax = floatval($rlt['basic_service_tax']);
			$sbc               = floatval($rlt['sbc']);
			$kkc               = floatval($rlt['kkc']);
			$igst              = floatval($rlt['igst']);
			$cgst              = floatval($rlt['cgst']);
			$sgst              = floatval($rlt['sgst']);
			$tds               = floatval($rlt['tds']);

			if(!$comment)
			$comment = '';

			if(!$adjustment)
			$adjustment     = 0;

			//$amount_payable = (string)(($bill_amount + $basic_service_tax + $sbc + $kkc) - ($tds + floatval($adjustment)) );
			$amount_payable = (string)(($bill_amount + $igst + $cgst + $sgst) - ($tds + floatval($adjustment)) );

			mysqli_query($this->db,"UPDATE operator_self_invoices set status = '1', taxivaxi_comment = '$comment', taxivaxi_comment_by = '$comment_by', adjustment_amount = '$adjustment', amount_payable = '$amount_payable' WHERE booking_id = '$booking_id'");

			$success = array('success' => "1","error"   => "","response"=> "Verified Successfully!!");
			$this->response($this->json($success), 200);
		}
		else
		{
			$response = array('success'=> "0",'error'  => 'No Result Found');
			$this->response($this->json($response),200);
		}
	}

	private function updateBillNumber()
	{
		$token_id   = $this->_request['access_token'];
		$admin_id   = $this->checkTaxivaxiAdmin($token_id);

		$booking_id = $this->_request['booking_id'];
		$bill_number= $this->_request['bill_number'];

		$query      = "SELECT * from bookings where id = '$booking_id';";
		$sql        = mysqli_query($this->db,$query);

		if(mysqli_num_rows($sql) > 0){
			mysqli_query($this->db,"UPDATE bookings set op_bill_number = '$bill_number' WHERE id = '$booking_id'");
			mysqli_query($this->db,"UPDATE operator_self_invoices set bill_number = '$bill_number' WHERE booking_id = '$booking_id'");
			$success = array('success' => "1","error"   => "","response"=> "Updated Successfully!!");
			$this->response($this->json($success), 200);
		}
		else
		{
			$response = array('success'=> "0",'error'  => 'No Result Found');
			$this->response($this->json($response),200);
		}
	}

	//-----//

	private function initiateAdvancePaymentRequest()
	{
		$token_id                  = $this->_request['access_token'];
		$auth_id                   = $this->checkTaxivaxiAdmin($token_id);

		$booking_id                = $this->_request['booking_id'];
		$operator_id               = $this->_request['operator_id'];
		$booking_refno             = $this->_request['booking_refno'];
		$taxivaxi_user_id          = $this->_request['taxivaxi_user_id'];
		$taxivaxi_username         = $this->_request['taxivaxi_username'];
		$requested_date_of_payment = $this->_request['requested_date_of_payment'];
		$requested_amount          = $this->_request['requested_amount'];
		$requested_account_no      = $this->_request['requested_account_no'];
		$request_comment           = $this->_request['request_comment'];

		if(!$booking_id){
			$response = array('success'=> "0",'error'  => 'Booking ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			//Insert
			mysqli_query($this->db, "INSERT INTO operator_payments_taxis_advance(request_taxivaxi_user_id, booking_id, operator_id, requested_date_of_payment, requested_amount, requested_account_no, request_comment)
				VALUES ('$auth_id', '$booking_id', '$operator_id', '$requested_date_of_payment','$requested_amount','$requested_account_no','$request_comment')");
			$p_r_id = (string)mysqli_insert_id($this->db);

			// $sql = mysqli_query($this->db,"SELECT b.*, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1 from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id = b.id left join room_types `rt3` on b.assigned_room_type = rt3.name where b.id = '$booking_id' ");
			// $booking_details = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			// $reference_no = $booking_details['reference_no'];
			// $hotel_name = $booking_details['assigned_hotel'];
			// $city = $booking_details['city'];
			//
			// $sql = mysqli_query($this->db,"SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
			// $payment_records = array();
			// if(mysqli_num_rows($sql) > 0)
			// {
			// 	while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
			// 	{
			// 		$payment_records[] = $rlt;
			// 	}
			// }
			//
			// $sql = mysqli_query($this->db,"SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id = t.id where h.id = '$p_r_id' ");
			// $current_payment_record = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			//
			// $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
			// sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body, ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);

			$result = array('booking_id'=> $booking_id,'message'   => 'Payment request initiated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function processAdvancePaymentRequest()
	{
		$token_id         = $this->_request['access_token'];
		$auth_id          = $this->checkTaxivaxiAdmin($token_id);

		$booking_id       = $this->_request['booking_id'];
		$payment_req_id   = $this->_request['payment_req_id'];
		$amount_paid      = $this->_request['amount_paid'];
		$payment_date     = $this->_request['payment_date'];
		$response_comment = $this->_request['response_comment'];
		$comment_count    = $this->_request['comment_count'];

		if(!$payment_req_id){
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			// Update
			if($response_comment)
			{
				if($comment_count == '1')
				$query = "UPDATE operator_payments_taxis_advance set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '2')
				$query = "UPDATE operator_payments_taxis_advance set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '3')
				$query = "UPDATE operator_payments_taxis_advance set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '4')
				$query = "UPDATE operator_payments_taxis_advance set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '5')
				$query = "UPDATE operator_payments_taxis_advance set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
			}
			else
			$query = "UPDATE operator_payments_taxis_advance set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);

			mysqli_query($this->db, "UPDATE bookings SET is_op_payment_advance=1 where id='$booking_id'");

			$result= array('booking_id'=> $booking_id,'message'   => 'Payment request updated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function addAdvancePaymentVoucher()
	{
		$token_id       = $this->_request['access_token'];
		$admin_id       = $this->checkTaxivaxiAdmin($token_id);

		// Request Parameters
		$payment_req_id = $this->_request['payment_req_id'];
		$voucher        = $this->_request['voucher'];

		try
		{
			$query   = "update operator_payments_taxis_advance set voucher = '$voucher' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);

			$success = array('success'=> "1",'message'=> "Taxi Voucher Added Successfully!!!",'error'  => "");
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function addAdvanceResponseCommentPaymentRequest()
	{
		$token_id         = $this->_request['access_token'];
		$auth_id          = $this->checkTaxivaxiAdmin($token_id);

		$payment_req_id   = $this->_request['payment_req_id'];
		$response_comment = $this->_request['response_comment'];
		$comment_count    = $this->_request['comment_count'];

		if(!$payment_req_id){
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			// Update
			if($comment_count == '1')
			$query = "UPDATE operator_payments_taxis_advance set response_comment = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '2')
			$query = "UPDATE operator_payments_taxis_advance set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '3')
			$query = "UPDATE operator_payments_taxis_advance set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '4')
			$query = "UPDATE operator_payments_taxis_advance set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '5')
			$query = "UPDATE operator_payments_taxis_advance set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);

			$result= array('response_comment'=> $response_comment,'message'         => 'Payment request updated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function deleteAdvancePaymentRequest()
	{
		$token_id       = $this->_request['access_token'];
		$auth_id        = $this->checkTaxivaxiAdmin($token_id);

		$payment_req_id = $this->_request['payment_req_id'];

		if(!$payment_req_id){
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			mysqli_query($this->db,"DELETE from operator_payments_taxis_advance where id = '$payment_req_id'");

			$result = array('message'=> 'Request Deleted Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function taxisAdvanceDetails()
	{
		$token_id   = $this->_request['access_token'];
		// $admin_id = $this->checkTaxivaxiAdmin($token_id);
		$booking_id = $this->_request['booking_id'];

		try
		{
			$sql          = mysqli_query($this->db, "SELECT b.*
				from bookings `b`
				where b.id='$booking_id'");

			$final_result = array();
			if(mysqli_num_rows($sql) > 0){
				$result = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$final_result['Details'] = $result;

				$query2 = "SELECT op.*, a.username FROM operator_payments_taxis_advance `op` left join taxivaxi_admins `a` on op.request_taxivaxi_user_id=a.id WHERE booking_id = '$booking_id' ";
				$sql2   = mysqli_query($this->db,$query2);
				$result2= array();
				if(mysqli_num_rows($sql2) > 0){
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
						array_push($result2, $rlt2);
					}
				}
				$final_result['Advance'] = $result2;

				$result = array('access_token'=> $token_id,'Booking'     =>$final_result);
				$success = array('success' => "1","error"   => "","response"=> $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => "No such Booking Found");
				$this->response($this->json($response),200);
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	//-----//

	private function initiatePartialPaymentRequest()
	{
		$token_id                  = $this->_request['access_token'];
		$admin_id                  = $this->checkTaxivaxiAdmin($token_id);

		$booking_ids               = $this->_request['booking_ids'];
		$operator_id               = $this->_request['operator_id'];
		$bill_number               = $this->_request['bill_number'];
		$requested_amount          = $this->_request['requested_amount'];
		$requested_account_no      = $this->_request['requested_account_no'];
		$request_comment           = $this->_request['request_comment'];
		$requested_date_of_payment = $this->_request['requested_date_of_payment'];

		$check_first_payment       = $this->_request['check_first_payment'];
		if($check_first_payment == '1')
		{
			$sql3 = mysqli_query($this->db,"SELECT COUNT(*) `count` from operator_payments_taxis where operator_id='$operator_id' and bill_number='$bill_number' ");
			$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
			$c    = $rlt3['count'];

			if($c > 0)
			{
				$response = array('success'=> "0",'error'  => "Bill for this operator already raised");
				$this->response($this->json($response),200);
			}
		}

		try
		{

			// $booking_ids = '';
			// $sql2 = mysqli_query($this->db,"SELECT id from bookings
			// 	where operator_id = '$operator_id' and op_bill_number = '$bill_number' ");
			// 	$result_bookings = array();
			// if(mysqli_num_rows($sql2) > 0) {
			// 	while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
			// 		$booking_ids = $booking_ids . $rlt2['id'] . ",";
			// 	}
			// }
			//
			// $booking_ids = rtrim($booking_ids, ",");

			//Insert Assign Log
			mysqli_query($this->db, "INSERT INTO operator_payments_taxis(booking_ids,operator_id,bill_number,requested_amount,requested_account_no,request_comment,requested_date_of_payment,request_taxivaxi_user_id,created)
				VALUES ('$booking_ids','$operator_id','$bill_number','$requested_amount','$requested_account_no','$request_comment','$requested_date_of_payment','$admin_id',now())");

			$query   = "UPDATE operator_self_invoices set status=4 where booking_id IN ($booking_ids) ";
			mysqli_query($this->db, $query);

			$success = array('success'    => "1","error"      => "","response"   =>'Partial/Complete payment recorded successfully!!','booking_ids'=> $booking_ids);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function processPartialPaymentRequest()
	{
		$token_id         = $this->_request['access_token'];
		$auth_id          = $this->checkTaxivaxiAdmin($token_id);

		$booking_ids      = $this->_request['booking_ids'];
		$payment_req_id   = $this->_request['payment_req_id'];
		$amount_paid      = $this->_request['amount_paid'];
		$tds_paid         = $this->_request['tds_paid'];
		$payment_date     = $this->_request['payment_date'];
		$response_comment = $this->_request['response_comment'];
		$comment_count    = $this->_request['comment_count'];

		if(!$payment_req_id)
		{
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			// Update
			if($response_comment)
			{
				if($comment_count == '1')
				$query = "UPDATE operator_payments_taxis set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '2')
				$query = "UPDATE operator_payments_taxis set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '3')
				$query = "UPDATE operator_payments_taxis set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '4')
				$query = "UPDATE operator_payments_taxis set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				else
				if($comment_count == '5')
				$query = "UPDATE operator_payments_taxis set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
			}
			else
				$query          = "UPDATE operator_payments_taxis set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', tds_paid = '$tds_paid', payment_date='$payment_date' where id = '$payment_req_id'";
				
			mysqli_query($this->db, $query);

			$sql2           = mysqli_query($this->db,"SELECT SUM(`bill_amount`) `bill_amount`,
				SUM(`igst`) `igst`, SUM(`sgst`) `sgst`, SUM(`cgst`) `cgst`,
				SUM(`basic_service_tax`) `basic_service_tax`, SUM(`kkc`) `kkc`, SUM(`sbc`) `sbc`, SUM(`adjustment_amount`) `adjustment_amount`,
				SUM(`tds`) `tds`, SUM(`amount_payable`) `amount_payable`
				FROM operator_self_invoices WHERE booking_id IN ($booking_ids)");
			$rlt2           = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
			$amount_payable = $rlt2['amount_payable'];
			if(!$amount_payable)
			$amount_payable = 0;

			$advance        = 0;
			$sql2           = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id IN ($booking_ids)");
			$rlt2           = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
			$advance        = $rlt2['amount_paid'];
			if(!$advance)
			$advance = 0;

			$partial = 0;
			$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis WHERE booking_ids='$booking_ids'");
			$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
			$partial = $rlt2['amount_paid'];
			if(!$partial)
			$partial = 0;

			$balance = floatval($amount_payable) - (floatval($advance) + floatval($partial));

			if($balance <= 0)
			{
				mysqli_query($this->db, "UPDATE bookings SET is_op_payment_complete=1 where id IN ($booking_ids)");
				mysqli_query($this->db, "UPDATE operator_self_invoices SET status=3 where booking_id IN ($booking_ids)");
			}
			else
			{
				mysqli_query($this->db, "UPDATE bookings SET is_op_payment_partial=1 where id IN ($booking_ids)");
				mysqli_query($this->db, "UPDATE operator_self_invoices SET status=2 where booking_id IN ($booking_ids)");
			}

			$result = array('booking_id'=> $booking_id,'message'   => 'Payment request updated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function addPartialPaymentVoucher()
	{
		$token_id       = $this->_request['access_token'];
		$admin_id       = $this->checkTaxivaxiAdmin($token_id);

		// Request Parameters
		$payment_req_id = $this->_request['payment_req_id'];
		$voucher        = $this->_request['voucher'];

		try
		{
			$query   = "update operator_payments_taxis set voucher = '$voucher' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);

			$success = array('success'=> "1",'message'=> "Taxi Voucher Added Successfully!!!",'error'  => "");
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function addPartialResponseCommentPaymentRequest()
	{
		$token_id         = $this->_request['access_token'];
		$auth_id          = $this->checkTaxivaxiAdmin($token_id);

		$payment_req_id   = $this->_request['payment_req_id'];
		$response_comment = $this->_request['response_comment'];
		$comment_count    = $this->_request['comment_count'];

		if(!$payment_req_id){
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			// Update
			if($comment_count == '1')
			$query = "UPDATE operator_payments_taxis set response_comment = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '2')
			$query = "UPDATE operator_payments_taxis set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '3')
			$query = "UPDATE operator_payments_taxis set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '4')
			$query = "UPDATE operator_payments_taxis set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
			else
			if($comment_count == '5')
			$query = "UPDATE operator_payments_taxis set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
			mysqli_query($this->db, $query);

			$result= array('response_comment'=> $response_comment,'message'         => 'Payment request updated Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function deletePartialPaymentRequest()
	{
		$token_id       = $this->_request['access_token'];
		$auth_id        = $this->checkTaxivaxiAdmin($token_id);

		$payment_req_id = $this->_request['payment_req_id'];

		if(!$payment_req_id){
			$response = array('success'=> "0",'error'  => 'Payment ID Not Passed');
			$this->response($this->json($response),200);
		}
		try
		{
			mysqli_query($this->db,"DELETE from operator_payments_taxis where id = '$payment_req_id'");

			$result = array('message'=> 'Request Deleted Successfully');
			$success = array('success' => "1","error"   => "","response"=>$result);
			$this->response($this->json($success), 200);
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	private function taxisPartialCompleteDetails()
	{
		$token_id    = $this->_request['access_token'];
		$admin_id    = $this->checkTaxivaxiAdmin($token_id);
		$operator_id = $this->_request['operator_id'];
		$bill_number = $this->_request['bill_number'];

		try
		{
			$sql = mysqli_query($this->db, "SELECT DISTINCT opt.id, opt.booking_ids, opt.bill_number, opt.operator_id
				FROM operator_payments_taxis `opt`
				where opt.bill_number='$bill_number' and opt.operator_id='$operator_id' LIMIT 1");

			if(mysqli_num_rows($sql) > 0){
				$result      = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$booking_ids = $result['booking_ids'];
				$req_id      = $result['id'];

				$sql2        = mysqli_query($this->db,"SELECT * FROM operators WHERE id=$operator_id");
				$rlt2        = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$result['Operator'] = $rlt2;

				$sql2           = mysqli_query($this->db,"SELECT SUM(`bill_amount`) `bill_amount`,
					SUM(`basic_service_tax`) `basic_service_tax`, SUM(`kkc`) `kkc`, SUM(`sbc`) `sbc`, SUM(`adjustment_amount`) `adjustment_amount`, SUM(igst) `igst`, SUM(cgst) `cgst`, SUM(sgst) `sgst`,
					SUM(`tds`) `tds`, SUM(`amount_payable`) `amount_payable`
					FROM operator_self_invoices WHERE booking_id IN ($booking_ids)");
				$rlt2           = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$amount_payable = $rlt2['amount_payable'];
				if($amount_payable)
				{
					$result['total_bill_amount'] = $rlt2['bill_amount'];
					$result['total_basic_service_tax'] = $rlt2['basic_service_tax'];
					$result['total_kkc'] = $rlt2['kkc'];
					$result['total_sbc'] = $rlt2['sbc'];
					$result['total_igst'] = $rlt2['igst'];
					$result['total_sgst'] = $rlt2['sgst'];
					$result['total_cgst'] = $rlt2['cgst'];
					$result['total_adjustment_amount'] = $rlt2['adjustment_amount'];
					$result['total_tds'] = $rlt2['tds'];
					$result['total_amount_payable'] = $rlt2['amount_payable'];
				}
				else
				{
					$result['total_bill_amount'] = 0;
					$result['total_basic_service_tax'] = 0;
					$result['total_kkc'] = 0;
					$result['total_sbc'] = 0;
					$result['total_adjustment_amount'] = 0;
					$result['total_tds'] = 0;
					$result['total_amount_payable'] = 0;
				}

				$advance = 0;
				$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis_advance WHERE booking_id IN ($booking_ids)");
				$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$advance = $rlt2['amount_paid'];
				if($advance)
				$result['total_advance_paid'] = $advance;
				else
				$result['total_advance_paid'] = 0;

				$partial = 0;
				$sql2    = mysqli_query($this->db,"SELECT SUM(`amount_paid`) `amount_paid` FROM operator_payments_taxis WHERE operator_id='$operator_id' and bill_number='$bill_number'");
				$rlt2    = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
				$partial = $rlt2['amount_paid'];
				if($partial)
				$result['total_partial_paid'] = $partial;
				else
				$result['total_partial_paid'] = 0;

				$sql2            = mysqli_query($this->db,"SELECT b.*, tt.name `co_taxi_type_name`,
					osi.bill_amount `op_bill_amount`, osi.adjustment_amount `op_adjustment_amount`, osi.basic_service_tax `op_basic_service_tax`, osi.kkc `op_kkc`, osi.sbc `op_sbc`, osi.igst `op_igst`, osi.cgst `op_cgst`, osi.sgst `op_sgst`,
					osi.tds `op_tds`, osi.package_name `op_package_name`, osi.amount_payable `op_amount_payable`,
					osi.system_operator_amount_ex_tax, osi.system_operator_amount_extras, osi.system_operator_amount_tax ,osi.system_operator_amount_tds ,osi.system_operator_amount , osi.operator_bill_date,
					r.package_name `comp_package_name`,
					i.hours_done, i.kms_done, i.total_ex_tax
					from bookings `b`
					left join operator_self_invoices `osi` on b.id = osi.booking_id
					left join rates `r` on b.rate_id = r.id
					left join invoice `i` on b.invoice_id = i.id
					left join taxi_types `tt` on b.taxi_type_id = tt.id
					where b.id IN ($booking_ids)");
				$result_bookings = array();
				if(mysqli_num_rows($sql2) > 0){
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
						array_push($result_bookings, $rlt2);
					}
				}
				$result['Bookings'] = $result_bookings;

				$sql2             = mysqli_query($this->db,"SELECT op.*,a.username from operator_payments_taxis_advance `op` left join taxivaxi_admins `a` on op.request_taxivaxi_user_id=a.id where booking_id in ($booking_ids)");
				$advance_payments = array();
				if(mysqli_num_rows($sql2) > 0){
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
						array_push($advance_payments, $rlt2);
					}
				}
				$result['advancePayments'] = $advance_payments;

				$result['tds_paid'] = $rlt2['tds_paid'];
				
				$sql2             = mysqli_query($this->db,"SELECT op.*,a.username from operator_payments_taxis `op` left join taxivaxi_admins `a` on op.request_taxivaxi_user_id=a.id where booking_ids = '$booking_ids'");
				$partial_payments = array();
				if(mysqli_num_rows($sql2) > 0){
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC))
					{
						if((float)$rlt2['tds_paid'] > 0)
							$result['tds_paid'] = $rlt2['tds_paid'];
						array_push($partial_payments, $rlt2);
					}
				}
				$result['partialPayments'] = $partial_payments;

				$sql2    = mysqli_query($this->db,"SELECT * from operator_payments_taxis where id = '$req_id'");
				$current = array();
				if(mysqli_num_rows($sql2) > 0){
					while($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)){
						array_push($current, $rlt2);
					}
				}
				$result['Current'] = $current;

				$result = array('access_token'=> $token_id,'Details'     =>$result);
				$success = array('booking_ids'=> $booking_ids,'success'    => "1","error"      => "","response"   => $result);
				$this->response($this->json($success), 200);
			}
			else
			{
				$response = array('success'=> "0",'error'  => "No such Booking Found");
				$this->response($this->json($response),200);
			}
		}
		catch(Exception $e){
			$response = array('success'=> "0",'error'  => $e->getMessage());
			$this->response($this->json($response),200);
		}
	}

	//-----//

	// Helper Functions
	private function getCityId($city_name)
	{
		$sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
		if(mysqli_num_rows($sql) > 0)
		{
			$res     = mysqli_fetch_array($sql,MYSQLI_ASSOC);
			$city_id = $res['id'];
			return $city_id;
		}
		return 0;
	}

	public function checkTaxivaxiAdmin($token_id)
	{
		// Cross validation if the request method is POST else it will return "Not Acceptable" status
		if($this->get_request_method() != "POST")
		{
			$response = array('success'=> "0",'error'  => "Method Not Acceptable");
			$this->response($this->json($response),406);
		}

		if(empty($token_id))
		{
			$response = array('success'=> "0",'error'  => "Access Token Empty");
			$this->response($this->json($response),200);
		}
		else
		{
			$sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
			if(mysqli_num_rows($sql) > 0)
			{
				$user    = mysqli_fetch_array($sql,MYSQLI_ASSOC);
				$user_id = $user['taxivaxi_admin_id'];
				return $user_id;
			}
			else
			{
				$response = array('success'=> "0",'error'  => "Access Token Invalid");
				$this->response($this->json($response),200);
			}
		}
	}

	public function save_image($base64_string, $image_ext, $folder_name, $image_name = NULL)
	{
		$output_path = getcwd();
		$pos         = strrpos($output_path, "/api");
		$output_path = substr($output_path,0,$pos + 1);
		if($image_name)
		$img_name = $image_name . "." . $image_ext;
		else
		$img_name    = time() . "." . $image_ext;
		$output_path = "/home2/taxvaxin/public_html/business/images/".$folder_name."/".$img_name;
		//$output_path .= "images / ".$folder_name." / ".$img_name;
		$output      = base64_to_image($base64_string,$output_path);
		return $img_name; //return image name to save in database
	}

	private function randomPassword()
	{
		$alphabet = "abcdefghijklmnopqrstuwxyzABCDEFGHIJKLMNOPQRSTUWXYZ0123456789";
		$pass     = array(); //remember to declare $pass as an array
		$alphaLength = strlen($alphabet) - 1; //put the length - 1 in cache
		for($i = 0; $i < 8; $i++)
		{
			$n = rand(0, $alphaLength);
			$pass[] = $alphabet[$n];
		}
		return implode($pass); //turn the array into a string
	}

	private function getDistance()
	{
		$pickup_location = $this->_request['pickup_location'];
		$garage_location = $this->_request['garage_location'];

		$pickup_location = str_replace(' ','%20',$pickup_location);
		$garage_location = str_replace(' ','%20',$garage_location);

		$garage_distance = distance($pickup_location,$garage_location);

		$this->sendSuccessResponse('data',array('pickup_location'=> $pickup_location,'garage_location'=> $garage_location,'garage_distance'=> $garage_distance),"Garage Distance Found","NA");
	}

	private function sendErrorResponse($error_msg)
	{
		$response = array('success'=> "0",'error'  => $error_msg);
		$this->response($this->json($response),200);
	}

	private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)
	{
		if($resultArrLabel != '')
		$result = array('access_token'   => $access_token,"$resultArrLabel"=> $resultArr,'message'        => $success_msg);
		else

		$result = array('access_token'=> $access_token,'message'     => $success_msg);
		$success = array('success' => "1","error"   => "","response"=> $result);
		$this->response($this->json($success), 200);
	}

	private function sendMultipleRequestCurl($nodes)
	{
		$curl_arr = array();
		$master     = curl_multi_init();
		$node_count = count($nodes);

		for($i = 0; $i < $node_count; $i++)
		{
			$url = $nodes[$i];
			$curl_arr[$i] = curl_init($url);
			curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
			//curl_setopt($curl_arr[$i], CURLOPT_POST,1);
			curl_multi_add_handle($master, $curl_arr[$i]);
		}

		do
		{
			curl_multi_exec($master,$running);
		} while($running > 0);
	}

	private function sendSMS()
	{
		$msg        = $this->_request['msg'];
		$contact_no = $this->_request['contact_no'];
		sendESMS($contact_no, $msg);
	}

	private function clean($string)
	{
		$string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.
		$string = preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.

		return preg_replace('/-+/', '-', $string); // Replaces multiple hyphens with single one.
	}

	private function json($data)
	{
		if(is_array($data))
		{
			return json_encode($data);
		}
	}
}

// Initiiate Library
$api = new API;
$api->processApi();

?>
