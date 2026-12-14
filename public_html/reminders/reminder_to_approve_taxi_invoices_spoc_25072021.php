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
	
	


	$query = "SELECT b.id, b.reference_no as booking_id, b.duty_slip,
	b.external_reference_no,b.ass_code,b.tour_type,c.name `city_name`, r.package_name, tt.name `taxi_type`,b.taxi_reg_no,b.operator_name,b.pickup_location,b.drop_location,b.booking_date,b.pickup_datetime,b.status_user,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.tv_accept_reject_date,b.approved_date,b.rejected_date,b.user_cancel_date,b.cancel_reason,b.assign_date,ga.name `approver2_name`,sga.name `approver1_name`,b.is_invoice, sga.email `rom_email`, DATE(i.created) `invoice_created`,
	g.group_name,sg.subgroup_name,u.user_name,u.user_cid
	from user_bookings `ub` 
	left join bookings `b` on ub.booking_id = b.id 
	left join invoice `i` on i.id = b.invoice_id
	left join cities `c` on b.city_id = c.id
	left join rates `r` on b.rate_id = r.id
	left join taxi_types `tt` on tt.id = b.taxi_type_id
	left join users `u` on u.id = ub.user_id
	left join subgroups `sg` on b.subgroup_id = sg.id
	left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
	left join groups `g` on b.group_id = g.id
	left join group_authenticater `ga` on ga.id = g.authenticater_id
	where b.admin_id =1 AND i.status < 2 AND DATEDIFF(NOW(), i.created) >3 ORDER BY ub.user_id";
					
					
				
					
	$sql = mysqli_query($db, $query);

	if(mysqli_num_rows($sql) > 0)
	{
		$result = array();
		
		while($rlt = mysqli_fetch_array($sql, MYSQL_ASSOC))
		{
			$bid = $rlt['id'];
			
			$booking_datetime = $rlt['booking_date'];
			$booking_date = explode(' ',$booking_datetime)[0];
			$booking_time = explode(' ',$booking_datetime)[1];
			
			$pickup_datetime = $rlt['pickup_datetime'];
			$pickup_date = explode(' ',$pickup_datetime)[0];
			$pickup_time = explode(' ',$pickup_datetime)[1];
						
			$user_cancel_datetime = $rlt['user_cancel_date'];
			$approved_datetime = $rlt['approved_date'];
			$rejected_datetime = $rlt['rejected_date'];
			$tv_accept_reject_datetime = $rlt['tv_accept_reject_date'];
			$assign_datetime = $rlt['assign_date'];
			
			$rlt2 = array();
			$rlt2['Booking ID'] = $rlt['booking_id'];
			/*if($rlt['tour_type'] == '0')
				$rlt2['Reference No'] = $rlt['external_reference_no'];
			else
				$rlt2['Reference No'] = $rlt['reference_no'];*/
			
			$rlt2['Duty Slip'] = $rlt['duty_slip'];
			$rlt2['Assessment Code'] = $rlt['ass_code'];
			$rlt2['Group Name'] = $rlt['group_name'];
			$rlt2['Subgroup Name'] = $rlt['subgroup_name'];
			$rlt2['SPOC Name'] = $rlt['user_name'];
			
			$passengers = '';
			$sql2 = mysqli_query($db,"SELECT p.people_name from people `p` left join people_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$bid'");
						
			if(mysqli_num_rows($sql2) > 0)
			{
				//echo "Here"; die;
				while($rlt4 = mysqli_fetch_array($sql2))
				{
					
					$passengers .= $rlt4['people_name'].", ";
				}
			}
			
			$rlt2['Passengers'] = $passengers;
			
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
						
			$rlt2['City'] = $rlt['city_name'];
			$rlt2['Package Name'] = $rlt['package_name'];
			$rlt2['Taxi Type'] = $rlt['taxi_type'];
			$rlt2['Vehicle Registration No'] = $rlt['taxi_reg_no'];
			/*if($rlt['operator_name'])
				$rlt2['Operator Name'] = $rlt['operator_name'];
			else
				$rlt2['Operator Name'] = "";*/
			$rlt2['Pickup Location'] = $rlt['pickup_location'];
			if($rlt['drop_location'])
				$rlt2['Drop Location'] = $rlt['drop_location'];
			else
				$rlt2['Drop Location'] = "";
			$rlt2['Booking Date'] = $booking_date;
			$rlt2['Booking Time'] = $booking_time;
			$rlt2['Pickup Date'] = $pickup_date;
			$rlt2['Pickup Time'] = $pickup_time;
			$rlt2['Invoice Created'] = $rlt['invoice_created'];
			/*$rlt2['Is Invoice Created'] = $rlt['is_invoice'];
			$rlt2['Total Expense'] = "";
			if($rlt['is_invoice'] == '1')
			{
				$sqli = mysqli_query($db,"SELECT sub_total from invoice where booking_id = '$bid'");
				$rlti = mysqli_fetch_array($sqli,MYSQLI_ASSOC);
				$rlt2['Total Expense'] = $rlti['sub_total'];
			}*/
			
			//$rlt2['Approver1 Name'] = $rlt['approver1_name'];
			
			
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
    // "CC: vinod@novuslogic.co.in",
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


//$user_email = "vaibhav.kharat@tcs.com";
$user_email = "vinod@taxivaxi.com";
$user_name = $rlt1['user_name'];
$body = "Dear Sir,\r\n\r\nPlease note that the attached invoices are pending for approval since more than 72 hours.\r\n\r\nAs per the arrangement, the invoices should be approved or concerns should be raised before 72 hours of invoice created.\r\n\r\nIf the bookings are not approved or if the concerns are not raised before the stipulated time, all the bookings should be auto approved, but as per our discussion, we have not auto-approved the bookings.\r\n\r\nThe detail of the unapproved bookings is attached with this mail.\r\n\r\nRequest you to take appropriate action on the same.\r\n\r\nRegards,\r\nVinod";

send_csv_mail($body,$user_id,$user_email);




?>