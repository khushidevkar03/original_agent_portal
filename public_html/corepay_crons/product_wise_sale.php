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
	
	$rlt2 =  array();
	$rlt2['Sr. No.'] = '';
	$rlt2['Product Code'] = '';
	$rlt2['Brand Name'] = '';
	$rlt2['Product Name'] = '';
	$rlt2['Description'] = '';
	$rlt2['Category'] = '';
	$rlt2['CRD Points'] = '';
	
	foreach($dates as $date)
	{
		$rlt2[$date] = '';
	}
	
	$rlt2['Total Product Sale'] = '';
	$rlt2['Total Amount'] = '';
	//var_dump($rlt2); die;
	
	
	$query = "SELECT cd.categories_name `category_name`, p.* from products `p` INNER JOIN products_to_categories `pc` ON p.products_id = pc.products_id INNER JOIN categories_description `cd` ON pc.categories_id = cd.categories_id WHERE 1";
							
	$sql = mysqli_query($db, $query);

	if(mysqli_num_rows($sql) > 0)
	{
		$result = array();
		
		$sr_no = 1;
		while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC))
		{
			$product_id = $rlt['products_id'];
			
			$rlt2['Sr. No.'] = $sr_no;
			$rlt2['Product Code'] = $rlt['product_code'];
			$rlt2['Brand Name'] = $rlt['brand_name'];
			$rlt2['Product Name'] = $rlt['product_name'];
			$rlt2['Description'] = $rlt['product_name'];
			$rlt2['Category'] = $rlt['category_name'];
			$rlt2['CRD Points'] = $rlt['products_price'];
			
			$total_product_sale = 0;
			foreach($dates as $date)
			{
				$product_count = 0;
				//echo $product_id."<br>";
				//echo $date; die;
			
				$query3 =  "SELECT products.products_price, count(orders.orders_id) `product_count` FROM products INNER JOIN orders_products ON orders_products.products_id = products.products_id INNER JOIN orders ON orders_products.orders_id = orders.orders_id WHERE DATE(orders.date_purchased) = '$date' AND products.products_id = '$product_id'";
				$sql3 = mysqli_query($db, $query3);
				$rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC);
				$product_count = $rlt3['product_count'];
	
				$rlt2[$date] = $product_count;
				$total_product_sale += $product_count;
			}
			
			$rlt2['Total Product Sale'] = $total_product_sale;
			$rlt2['Total Amount'] = $total_product_sale * $rlt['products_price'];
		
			array_push($result, $rlt2);
			$sr_no++;
		}
		$data = $result;
		
		//var_dump($data); die;
		
		$filename = "Confirmed_Product_Wise_Sale_$today.csv";
            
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

function send_csv_mail ($body, $to, $subject = 'Product Wise Sale | CRD6', $from = 'Continental CRD6 <support@corepay.in>') 
{
  //$subject = "Product Wise Sale | CRD6 | ";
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
        . "Content-Disposition: attachment; filename=\"Product_Wise_Sale_CRD6.csv\"\r\n"
        . "\r\n"
        . "$attachment\r\n"
        . "--$multipartSep--";

   // Send the email, return the result
   return @mail($to, $subject, $body, implode("\r\n", $headers)); 

}

$body = "Dear Team,<br><br>Please find the attached list of Total Product Wise Sale Till Now.<br><br>Regards,<br><br>Vinod";
$to = "neeraj.tayal@taxivaxi.com";
$today = date('d M Y',time());
$subject = "Product Wise Sale | CRD6 | $today";
send_csv_mail($body,$to, $subject);



?>