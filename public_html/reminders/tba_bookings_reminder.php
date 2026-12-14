<?php

include '../sxlsx/simplexlsx.class.php';
include('../sxlsx/common.php');
include('../sxlsx/db.php');

$db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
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
	
	$db = mysqli_connect(DB_SERVER,DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);

	$k=0;
	$new_entries = 0;
	$updated = 0;
	
	


				$sql         = mysqli_query($db, "SELECT b.*, c.name `city_name`, ta.username `created_by`,
rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
u.user_name, u.email `user_email`, u.user_contact,
i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,
i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.commission_earned, h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code
from hotel_bookings `b`
left join hotels `h` on b.hotel_id = h.id
left join cities `c` on b.city_id = c.id
left join users `u` on b.user_id = u.id
left join hotel_invoice `i` on b.invoice_id = i.id
left join room_types `rt` on b.room_type = rt.id
left join room_types `rt2` on b.room_type_2 = rt2.id
left join room_types `rt3` on b.assigned_room_type = rt3.name
left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
left join bills on i.bill_id = bills.id
where b.admin_id = 1 and b.no_of_seats = 0 and b.is_invoice = 1 and b.user_id = '$user_id' and b.dep_datetime > '2019-01-01'");

				if(mysqli_num_rows($sql) > 0)
				{
					$result = array();
					
					while($rlt = mysqli_fetch_array($sql, MYSQL_ASSOC))
					{
						$bid = $rlt['id'];
						
						$booking_datetime = $rlt['booking_date'];
						$booking_date = explode(' ',$booking_datetime)[0];
						$booking_time = explode(' ',$booking_datetime)[1];
						
						$arrival_datetime = $rlt['arrival_datetime'];
						$arrival_date = explode(' ',$arrival_datetime)[0];
						$arrival_time = explode(' ',$arrival_datetime)[1];
						
						$dep_datetime = $rlt['dep_datetime'];
						$dep_date = explode(' ',$dep_datetime)[0];
						$dep_time = explode(' ',$dep_datetime)[1];
						
						
						
						$rlt2 = array();
						$rlt2['Booking ID'] = $rlt['reference_no'];
						
						$rlt2['Assessment Code'] = $rlt['ass_code'];
						
						$rlt2['SPOC Name'] = $rlt['user_name'];
						
						$passengers = '';
						
						
						$rlt2['Passengers'] = $passengers;
						
						
						
						$rlt2['City'] = $rlt['city_name'];
						
						$rlt2['Booking Date'] = $booking_date;
						$rlt2['Booking Time'] = $booking_time;
						$rlt2['Check-IN Date'] = $arrival_date;
						$rlt2['Check-IN Time'] = $arrival_time;
						$rlt2['Check-OUT Date'] = $dep_date;
						$rlt2['Check-OUT Time'] = $dep_time;
						
						
						
						array_push($result, $rlt2);
					}
					$data = $result;
					
					$filename = "Hotel_TBA_Bookings.csv";
            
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

}

function send_csv_mail ($body, $user_id, $to, $subject = 'Reminder to Add OEs', $from = 'corporate@taxivaxi.com') 
{

  // This will provide plenty adequate entropy
  $multipartSep = '-----'.md5(time()).'-----';

  // Arrays are much more readable
  $headers = array(
    "From: $from",
    "Reply-To: $from",
    "CC: rajesh.sharma1@tcs.com,vaibhav.kharat@tcs.com",
    "BCC: vinod@taxivaxi.com",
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
        . "Content-Disposition: attachment; filename=\"TBA_Bookings_Pending.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}


//$array = array(array(1,2,3,4,5,6,7), array(1,2,3,4,5,6,7), array(1,2,3,4,5,6,7));
$sql1 = mysqli_query($db,"SELECT * from users where admin_id = 1");
while($rlt1 = mysqli_fetch_array($sql1, MYSQL_ASSOC))
{
	$user_id = $rlt1['id'];
	$user_email = $rlt1['email'];
	//$user_email = "vinod@taxivaxi.in";
	$user_name = $rlt1['user_name'];
	$body = "Dear $user_name,\r\n\r\nPlease add OEs for attached Booking IDs.\r\n\r\nThe detail of the TBA bookings is attached with this mail.\r\n\r\nRegards,\r\nTaxiVaxi";
	send_csv_mail($body,$user_id,$user_email);
}




?>