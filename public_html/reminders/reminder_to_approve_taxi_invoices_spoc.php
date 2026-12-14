<?php

include('../sxlsx/simplexlsx.class.php');
include('../sxlsx/common.php');
include('../sxlsx/db.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

function dbConnect()
{
	$this->db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
	if($this->db)
		mysqli_select_db($this->db,DB);
}
		
function dbClose()
{
	mysqli_close($this->db);
}

function create_csv_string($user_id) 
{
	
	$from_date = $_GET['fd'];
	$to_date = $_GET['td'];
	$tour_type = $_GET['tour_type'];
	$op_name = $_GET['op_name'];
	$ass_code = $_GET['ass_code'];
	$invoiced = $_GET['invoiced'];
	$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);

	$k=0;
	$new_entries = 0;
	$updated = 0;
	
	


	$query = "SELECT b.assessment_city, b.id, b.driver_name, b.driver_contact, b.taxi_reg_no, b.operator_name, b.billing_entity, b.zone_name, b.reason_booking, b.duty_slip, 
			b.reference_no as booking_id,b.ass_code,b.no_of_seats,b.tour_type,c.name `city`,tt.name `taxi_type`,r.package_name,r.base_rate `rate_base_rate`, r.night_rate `rate_night_rate`, b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.taxivaxi_comment, b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,b.is_invoice,ga.name `approver2_name`,sga.name `approver1_name`,
			g.group_name,sg.subgroup_name,u.user_name,u.user_cid,
			i.pickup_date, i.pickup_time, i.drop_date, i.drop_time, i.hours_done,i.allowed_hrs,i.extra_hours,i.hour_rate,i.extra_hours_charge,i.start_km,i.end_km,i.kms_done,i.allowed_kms,i.extra_kms,i.km_rate,i.extra_kms_charge,i.extras,i.driver,i.base_rate,i.tax,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc,bill.bill_reference_no, DATE(bill.created_at) `bill_date`, DATE(i.created) `invoice_created`, DATE(i.spoc_accept_time) `spoc_accept_time`
			from user_bookings `ub`
			left join bookings `b` on ub.booking_id = b.id
			left join cities `c` on b.city_id = c.id
			left join taxi_types `tt` on b.taxi_type_id = tt.id
			left join rates `r` on b.rate_id = r.id
			left join users `u` on u.id = ub.user_id
			left join subgroups `sg` on b.subgroup_id = sg.id
			left join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
			left join groups `g` on b.group_id = g.id
			left join group_authenticater `ga` on g.authenticater_id = ga.id
			inner join invoice `i` on i.booking_id = b.id
			left join bills `bill` on i.bill_id = bill.id
	where b.admin_id =1 AND i.status < 2 AND DATEDIFF(NOW(), i.created) >3 ORDER BY ub.user_id";
					
					
				
					
	$sql = mysqli_query($db, $query);

	if(mysqli_num_rows($sql) > 0)
	{
		$result = array();
		
		while($rlt = mysqli_fetch_array($sql, MYSQL_ASSOC))
		{
			if($rlt['status_auth_taxivaxi'] == '0' || $rlt['status_auth_taxivaxi'] == '1')
                		continue;
                	if($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0')
                		continue;
                    $rlt2 = array();
                    $rlt2['Booking ID'] = '';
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
                    // $rlt2['Operator Name'] = $rlt['operator_name'];
                    $rlt2['No. Of Seats'] = '';
                    $rlt2['TaxiVaxi Status'] = '';
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
                    $rlt2['Current Booking Status'] = '';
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
                    $rlt2['Invoice Created'] = $rlt['invoice_created'];

                    $booking_id = $rlt['id'];

                    $passenger_names = '';
                    $sql3 = mysqli_query($db, "SELECT p.people_name,p.people_cid from people_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . " (" . $rlt3['people_cid'] . ")" . ", ";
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
                    
                    
                    if($rlt2['Approver Status'] != 'Approved')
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

                    if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2' || $rlt['status_user'] == '2' || $rlt['status_auth_taxivaxi'] == '2')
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
                    $rlt2['Hours Done'] = "";
                    $rlt2['Allowed Hours'] = "";
                    $rlt2['Extra Hours'] = "";
                    $rlt2['Rate per Hour'] = "";
                    $rlt2['Extra Hour Charge'] = "";
                    $rlt2['Kms Done'] = "";
                    $rlt2['Allowed Kms'] = "";
                    $rlt2['Extra Kms'] = "";
                    $rlt2['Rate Per Km'] = "";
                    $rlt2['Extra Km Charge'] = "";
                    $rlt2['Driver/Night Charge'] = "";
                    $rlt2['Base Price'] = "";
                    $rlt2['Reimbursement Tax'] = "";
                    $rlt2['Extras'] = "";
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

			
			array_push($result, $rlt2);
		}
		$data = $result;
		
		if($from_date && $to_date)
			$filename = "Booking_".$from_date."_".$to_date.".csv";
		elseif($ass_code)
			$filename = "Booking_".$ass_code.".csv";
		else
			$filename = "Bookings_".$tour_type.".csv";

         /* header("Content-Disposition: attachment; filename=\"$filename\"");
		  header("Content-Type: text/csv");*/

		  //$out = fopen("php://output", 'w');
		  $out = fopen('php://temp', 'w+');

		  $flag = false;
		 
	      if (!$fp = fopen('php://temp', 'w+')) return FALSE;

		  // Loop data and write to file pointer
		  //foreach ($data as $line) fputcsv($fp, $line);
		  foreach($data as $row) 
		  {
		    if(!$flag) {
		      // display field/column names as first row
		      fputcsv($fp, array_keys($row), ',', '"');
		      $flag = true;
		    }
		    //array_walk($row, 'cleanData');
		    fputcsv($fp, array_values($row), ',', '"');
		  }

		  // Place stream pointer at beginning
		  rewind($fp);

		  // Return the data
		  return stream_get_contents($fp);
		} 
	else
	{
		return "";
	}
			
	
		  // Open temp file pointer
		  /*if (!$fp = fopen('php://temp', 'w+')) return FALSE;

		  // Loop data and write to file pointer
		  foreach ($data as $line) fputcsv($fp, $line);

		  // Place stream pointer at beginning
		  rewind($fp);*/

		  // Return the data
		  //return stream_get_contents($out);

}

function send_csv_mail ($body, $user_id, $to, $subject = 'REMINDER - Past Overdue for Approval', $from = 'vinod@taxivaxi.com') 
{

  // This will provide plenty adequate entropy
  $multipartSep = '-----'.md5(time()).'-----';

  // Arrays are much more readable
  $headers = array(
    "From: $from",
    "Reply-To: $from",
    "CC: vinod@novuslogic.co.in",
    "Content-Type: multipart/mixed; boundary=\"$multipartSep\""
  );
  
  //"CC: vaibhav.kharat@tcs.com,rajesh.sharma1@tcs.com",
    

	$csv_string = create_csv_string($user_id);
	if($csv_string == "")
		return;
  // Make the attachment
  $attachment = chunk_split(base64_encode($csv_string)); 

  // Make the body of the message
  $body = "--$multipartSep\r\n"
        . "Content-Type: text/plain; charset=ISO-8859-1; format=flowed\r\n"
        . "Content-Transfer-Encoding: 7bit\r\n"
        . "\r\n"
        . "$body\r\n"
        . "--$multipartSep\r\n"
        . "Content-Type: text/csv\r\n"
        . "Content-Transfer-Encoding: base64\r\n"
        . "Content-Disposition: attachment; filename=\"Invoices_Pending.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}


$user_email = "vaibhav.kharat@tcs.com";
//$user_email = "vinod@taxivaxi.com";
$user_name = $rlt1['user_name'];
$body = "Dear Sir,\r\n\r\nPlease note that the attached invoices are pending for approval since more than 72 hours.\r\n\r\nAs per the arrangement, the invoices should be approved or concerns should be raised before 72 hours of invoice created.\r\n\r\nIf the bookings are not approved or if the concerns are not raised before the stipulated time, all the bookings should be auto approved, but as per our discussion, we have not auto-approved the bookings.\r\n\r\nThe detail of the unapproved bookings is attached with this mail.\r\n\r\nRequest you to take appropriate action on the same.\r\n\r\nRegards,\r\nVinod";

send_csv_mail($body,$user_id,$user_email);




?>