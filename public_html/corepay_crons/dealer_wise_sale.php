<?php

include '../sxlsx/simplexlsx.class.php';
include('../sxlsx/common.php');
include('db_corepay.php');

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
	$start_date = date('Y-m-d', strtotime("2022-06-05 00:00"));
	$today = date('Y-m-d',time());
	
	$next_date = $start_date;
	$dates = array();
	while($next_date <= $today)
	{
		$dates[] = $next_date;
		$next_date = date('Y-m-d',strtotime("+1 day", strtotime($next_date)));
	}
	
	//echo $yesterday; die;
	
	$rlt2 = array();
	
	$query = "SELECT users.dealer_code, users.dealer_name, users.first_name, users.phone, users.email, users.alternate_contact_no, users.area_code, users.zone, users.asm, users.asm_contact, corporate_zones.zm_name, corporate_zones.zm_contact, corporate_zones.zm_email, address_book.entry_street_address, address_book.entry_city, address_book.entry_state, address_book.entry_postcode, count(orders.orders_id) `order_units`, users.total_points, users.total_points_before_tds, users.total_points - wallets.balance `total_points_redeemed`, wallets.balance FROM users LEFT JOIN wallets ON users.id = wallets.holder_id LEFT JOIN orders ON users.id = orders.customers_id LEFT JOIN address_book ON users.id = address_book.user_id LEFT JOIN corporate_zones ON corporate_zones.zone_name = users.zone WHERE users.id > 14 AND users.total_points > 0 GROUP BY users.id";
							
	$sql = mysqli_query($db, $query);

	if(mysqli_num_rows($sql) > 0)
	{
		$result = array();
		
		$sr_no = 1;
		while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
		{
			$product_id = $rlt['products_id'];
			
			$rlt2['Sr. No.'] = $sr_no;
			$rlt2['Dealer Code'] = $rlt['dealer_code'];
			$rlt2['Dealership Name'] = $rlt['dealer_name'];
			$rlt2['Contact Name'] = $rlt['first_name'];
			$rlt2['Contact No.'] = $rlt['phone'];
			$rlt2['Contact Email'] = $rlt['email'];
			$rlt2['Alternate Contact No.'] = $rlt['alternate_contact_no'];
			$rlt2['Area Code'] = $rlt['area_code'];
			$rlt2['Zone'] = $rlt['zone'];
			$rlt2['ASM Name'] = $rlt['asm'];
			$rlt2['ASM Contact'] = $rlt['asm_contact'];
			$rlt2['ZM Name'] = $rlt['zm_name'];
			$rlt2['ZM Contact'] = $rlt['zm_contact'];
			$rlt2['ZM Email'] = $rlt['zm_email'];
			$dealer_address = str_ireplace('<br><br>','',$rlt['entry_street_address']);
			$dealer_address = str_ireplace('<br>',', ',$dealer_address);
			$rlt2['Dealer Address'] = $dealer_address;
			$rlt2['City'] = $rlt['entry_city'];
			$rlt2['State'] = $rlt['entry_state'];
			$rlt2['Pincode'] = $rlt['entry_postcode'];
			$rlt2['Order Units'] = $rlt['order_units'];
			$rlt2['Total Points Before TDS'] = $rlt['total_points_before_tds'];
			$rlt2['Total Points'] = $rlt['total_points'];
			$rlt2['Total Points Redeemed'] = $rlt['total_points_redeemed'];
			$rlt2['Balance Points'] = $rlt['balance'];
		
			array_push($result, $rlt2);
			$sr_no++;
		}
		$data = $result;
		
		//var_dump($data); die;
		
		$today = date('d-m-Y',time());
		
		$filename = "Dealers_List_$today.csv";
            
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

function send_csv_mail ($body, $to, $today, $subject = 'Dealers List | CRD6', $from = 'Continental CRD6 <support@corepay.in>') 
{
  // This will provide plenty adequate entropy
  $multipartSep = '-----'.md5(time()).'-----';

  // Arrays are much more readable
  $headers = array(
    "From: $from",
    "Reply-To: $from",
    "CC: vinod@taxivaxi.com",
    //"BCC: vinod@taxivaxi.com",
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
        . "Content-Disposition: attachment; filename=\"Dealers_List_CRD6_$today.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}

$body = "Dear Team,<br><br>Please find the attached list of Dealers with Points Till Date.<br><br>Regards,<br><br>Vinod";
$to = "neeraj.tayal@taxivaxi.com";
$today = date('d M Y',time());
$subject = "Dealers List | CRD6 | $today";
send_csv_mail($body,$to, date('d-m-Y',time()), $subject);



?>