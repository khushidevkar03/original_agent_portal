<?php

include '../sxlsx/simplexlsx.class.php';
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

function create_csv_string() 
{
	$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);

	$k=0;
	$new_entries = 0;
	$updated = 0;
	$today = date('D',time());
	$yesterday = date('Y-m-d',time()-86400);
	//echo $yesterday; die;
	$query = "SELECT b.id, b.reference_no, b.external_reference_no, b.pickup_datetime, b.pickup_location, b.drop_location, b.status_user, b.status_auth1, b.status_auth2, b.status_auth_taxivaxi, b.user_cancel_date, b.rejected_date, b.tv_accept_reject_date, b.assign_date, b.taxivaxi_comment, u.user_name, c.name `city_name`
					from bookings `b`
					left join cities `c` on b.city_id = c.id
					left join user_bookings `ub` on ub.booking_id = b.id 
					left join users `u` on ub.user_id = u.id
					where b.tour_type = 0 AND b.is_invoice = 0 AND b.status_user != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND b.pickup_datetime like '$yesterday%' order by pickup_datetime asc";
	
							
	$sql = mysqli_query($db, $query);

	if(mysqli_num_rows($sql) > 0)
	{
		$result = array();
		
		while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
		{
			$bid = $rlt['id'];
			
			$rlt2 = array();
			$booking_id = $rlt['id'];
			$rlt2['Booking ID'] = $rlt['reference_no'];
			$rlt2['CRN No.'] = $rlt['external_reference_no'];
	
			$rlt2['City'] = $rlt['city_name'];
			$rlt2['Pickup Date'] = date('Y-m-d',strtotime($rlt['pickup_datetime']));
			$rlt2['Pickup Time'] = date('H:i',strtotime($rlt['pickup_datetime']));
			$rlt2['Pickup Location'] = $rlt['pickup_location'];
			$rlt2['Drop Location'] = $rlt['drop_location'];
			$rlt2['SPOC Name'] = $rlt['user_name'];
			
			$passenger_names = '';
			$sql3            = mysqli_query($db, "SELECT p.people_name,p.people_cid from people_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

			while($rlt3 = mysqli_fetch_array($sql3,MYSQLI_ASSOC)){
				$passenger_names .= $rlt3['people_name'].", ";
			}

			$passenger_names = rtrim($passenger_names,", ");
			$rlt2['Passengers'] = $passenger_names;
			
			switch($rlt['status_auth_taxivaxi'])
			{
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
					$rlt2['TaxiVaxi Status'] = 'Rejected';
					break;
				}
				case '3':
				{
					$rlt2['TaxiVaxi Status'] = 'Assigned';
					break;
				}
			}
			
			$rlt2['Accepted By'] = 'NA';
			
			$sqla = mysqli_query($db, "SELECT ta.username `accepted_by_name` from 
					taxi_booking_accept_log `tbal`
					left join taxivaxi_admins `ta` on tbal.taxivaxi_user_id = ta.id
					WHERE tbal.booking_id = '$booking_id' ORDER BY tbal.accept_time desc LIMIT 1 ");
			
			if(mysqli_num_rows($sqla) > 0)
			{
				$rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
				$rlt2['Accepted By'] = $rlta['accepted_by_name'];
			}
			
			$rlt2['Rejected By'] = 'NA';
			
			$sqla = mysqli_query($db, "SELECT ta.username `rejected_by_name` from 
					taxi_booking_reject_log `tbal`
					left join taxivaxi_admins `ta` on tbal.taxivaxi_user_id = ta.id
					WHERE tbal.booking_id = '$booking_id' ORDER BY tbal.reject_time desc LIMIT 1 ");
			
			if(mysqli_num_rows($sqla) > 0)
			{
				$rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
				$rlt2['Rejected By'] = $rlta['rejected_by_name'];
			}
			
			$rlt2['Assigned By'] = 'NA';
			
			$sqla = mysqli_query($db, "SELECT ta.username `assigned_by_name` from 
					taxi_assign_log `tbal`
					left join taxivaxi_admins `ta` on tbal.user_id = ta.id
					WHERE tbal.booking_id = '$booking_id' ORDER BY tbal.assign_date desc LIMIT 1 ");
			
			if(mysqli_num_rows($sqla) > 0)
			{
				$rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
				$rlt2['Assigned By'] = $rlta['assigned_by_name'];
			}
							
			$rlt2['Comment'] = '';
			$rlt2['Price'] = '';
				
		
			array_push($result, $rlt2);
		}
		$data = $result;
		
		$filename = "Yesterday_Radio_Bookings.csv";
            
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

function send_csv_mail ($body, $to, $subject = 'Yesterday Radio Bookings Status', $from = 'vinod@taxivaxi.com') 
{

  $yesterday = date('d M Y',time()-86400);
  $subject = "Radio Bookings Status - $yesterday";
  // This will provide plenty adequate entropy
  $multipartSep = '-----'.md5(time()).'-----';

  // Arrays are much more readable
  $headers = array(
    "From: $from",
    "Reply-To: $from",
    "CC: ankitg@taxivaxi.com, neeraj.tayal@taxivaxi.com",
    "BCC: vinod@taxivaxi.com",
    "Content-Type: multipart/mixed; boundary=\"$multipartSep\""
  );
  
    

	$csv_string = create_csv_string($user_id);
	if($csv_string == "")
		return;
  // Make the attachment
  $attachment = chunk_split(base64_encode($csv_string)); 

  // Make the body of the message
  $body = "--$multipartSep\r\n"
        . "Content-Type: text/html; charset=ISO-8859-1; format=flowed\r\n"
        . "Content-Transfer-Encoding: 7bit\r\n"
        . "\r\n"
        . "$body\r\n"
        . "--$multipartSep\r\n"
        . "Content-Type: text/csv\r\n"
        . "Content-Transfer-Encoding: base64\r\n"
        . "Content-Disposition: attachment; filename=\"Radio_Bookings_$yesterday.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}

$body = "Dear Team,<br><br>Please find the attached list of Yesterday's Radio Bookings. Please update the price and send it to me if the booking was served.<br><br>Regards,<br><br>Vinod";
$to = "ajaychauhan@taxivaxi.com";
send_csv_mail($body,$to);



?>