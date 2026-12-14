<?php

include '../sxlsx/simplexlsx.class.php';
include('../sxlsx/common.php');
include('../sxlsx/db.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

function dbConnect()
{
	$this->db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	if($this->db)
		mysqli_select_db($this->db,DB);
}
		
function dbClose()
{
	mysqli_close($this->db);
}

function create_csv_string($user_id) 
{
	$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);
	
			$query = "SELECT b.*, rt.name `request_type_name`, g.zone_name, u.user_name, u.user_contact, 
			p.people_name `employee_name`, p.people_cid employee_cid, p.people_contact `employee_contact`, p.people_email `employee_email`, p.visa_expiry_date emp_visa_expiry_date, 
			c.name `city`, fs.status `frro_status_string`
                        from frro_bookings `b`
                        left join cities `c` ON b.city_id = c.id
                        left join frro_request_types `rt` ON rt.id = b.request_type
                        left join frro_status `fs` ON fs.id = b.frro_status
                        left join people_frro_bookings `pb` ON pb.booking_id = b.id
                        left join people `p` ON pb.people_id = p.id
                        left join users `u` on b.user_id = u.id
                        left join subgroups `sg` on b.subgroup_id = sg.id
                        left join groups `g` on b.group_id = g.id
				where b.user_id = '$user_id' and b.frro_status between 3 and 14";
					
			$sql = mysqli_query($db, $query);
					
			$i = 1;
            if (mysqli_num_rows($sql) > 0) 
            {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $rlt2 = array();
                    $rlt2['Sr. No'] = $i;
                    $rlt2['Request ID'] = $rlt['reference_no'];
                    $rlt2['Initiation Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Location'] = $rlt['city'];
                    $rlt2['Emp ID'] = $rlt['employee_cid'];
                    $rlt2['Employee Name'] = $rlt['employee_name'];
                    $rlt2['Employee Contact'] = $rlt['employee_contact'];
                    $rlt2['Employee Email'] = $rlt['employee_email'];
                    $rlt2['Service Name'] = $rlt['request_type_name'];
                    
                    $check_date = date('Y-m-d', strtotime('0000-00-00'));
                    $send_date = date("Y-m-d", strtotime($rlt['emp_visa_expiry_date']));
                    if($check_date == $send_date)
                        $rlt2['VISA Exp Date'] = 'NA';
                    else
                        $rlt2['VISA Exp Date'] = explode(' ', $rlt['emp_visa_expiry_date'])[0];
                    
                    $send_date1 = date("Y-m-d", strtotime($rlt['complete_documents_received_on']));
                    if($check_date == $send_date1)
                        $rlt2['Complete Documents Received on'] = 'NA';
                    else
                        $rlt2['Complete Documents Received on'] = explode(' ', $rlt['complete_documents_received_on'])[0];
                    
                    $send_date2 = date("Y-m-d", strtotime($rlt['drafs_shared_on']));
                    if($check_date == $send_date2)
                        $rlt2['Drafs Shared on'] = 'NA';
                    else
                        $rlt2['Drafs Shared on'] = explode(' ', $rlt['drafs_shared_on'])[0];
                    
                    $send_date3 = date("Y-m-d", strtotime($rlt['letters_received_on']));
                    if($check_date == $send_date3)
                        $rlt2['Letters Received on'] = 'NA';
                    else
                        $rlt2['Letters Received on'] = explode(' ', $rlt['letters_received_on'])[0];

                    $send_date4 = date("Y-m-d", strtotime($rlt['submission_date']));
                    if($check_date == $send_date4)
                        $rlt2['Submission Date'] = 'NA';
                    else
                        $rlt2['Submission Date'] = explode(' ', $rlt['submission_date'])[0];
                    
                    $send_date5 = date("Y-m-d", strtotime($rlt['expected_date_of_completion']));
                    if($check_date == $send_date5)
                        $rlt2['Expected Date of Completion'] = 'NA';
                    else
                        $rlt2['Expected Date of Completion'] = explode(' ', $rlt['expected_date_of_completion'])[0];
                    
                    $send_date6 = date("Y-m-d", strtotime($rlt['additional_document_req']));
                    if($check_date == $send_date6)
                        $rlt2['Additional Document Request'] = 'NA';
                    else
                        $rlt2['Additional Document Request'] = explode(' ', $rlt['additional_document_req'])[0];
                    
                    $send_date7 = date("Y-m-d", strtotime($rlt['payment_request']));
                    if($check_date == $send_date7)
                        $rlt2['Payment Request'] = 'NA';
                    else
                        $rlt2['Payment Request'] = explode(' ', $rlt['payment_request'])[0];
                    
                    
                    
                    
                    $rlt2['FRRO Status'] = $rlt['frro_status_string'];
                    $rlt2['Remarks'] = "NA";
                    $rlt2['Remarks in Details'] = "NA";

                    array_push($result, $rlt2);
                    $i++;
                }
                
                $data = $result;
                
				$filename = "FRRO_Pending_Requests_".$rlt2['Emp ID'].".csv";
        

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

function send_csv_mail ($body, $user_id, $to, $subject = 'FRRO Pending Application Status', $from = 'corporate@taxivaxi.com') 
{

  // This will provide plenty adequate entropy
  $multipartSep = '-----'.md5(time()).'-----';

  // Arrays are much more readable
  $headers = array(
    "From: $from",
    "Reply-To: $from",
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
        . "Content-Disposition: attachment; filename=\"FRRO_Pending_Applications.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}

//$array = array(array(1,2,3,4,5,6,7), array(1,2,3,4,5,6,7), array(1,2,3,4,5,6,7));
$sql1 = mysqli_query($db,"SELECT * from users where admin_id = 71 and status = 1");
while($rlt1 = mysqli_fetch_array($sql1, MYSQL_ASSOC))
{
	$user_id = $rlt1['id'];
	//$user_email = $rlt1['email'];
	$user_email = "vinod@taxivaxi.in";
	$user_name = $rlt1['user_name'];
	$body = "Dear $user_name,\r\n\r\nPlease find the current status of your FRRO applications attached.\r\n\r\nRegards,\r\nTaxiVaxi";
	send_csv_mail($body,$user_id,$user_email);
}




?>