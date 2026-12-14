<?php
include('db.php');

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

$hostname = '{imap.gmail.com:993/imap/ssl}INBOX'; 
$username = 'sonali.magar@taxivaxi.com'; 
$password = 'ldqj jptr potn rcle'; 

// Open IMAP connection
$inbox = imap_open($hostname, $username, $password) or die('Cannot connect to mailbox: ' . imap_last_error());

$emails = imap_search($inbox, 'UNSEEN'); // Search ALL email.

if ($emails) {
    // rsort($emails); 

    foreach ($emails as $email_number) {
        $email_uid = imap_uid($inbox, $email_number);

        $overview = imap_fetch_overview($inbox, $email_number, 0);
        $message = imap_fetchbody($inbox, $email_number, 1);
        $Subject=$overview[0]->subject;
        if (stripos($Subject, 'New Flight Booking') !== false) {
        $from_mail=$overview[0]->from;
        $clean_message =cleanEmailBody($message);
        $email_body = nl2br($clean_message);
        mysqli_query($db,"INSERT INTO flight_booking_request(email_content,from_email,status,email_id) VALUES('$email_body','$from_mail','New','$email_uid')");
        echo "Email Inserted.";
    }
    }
} else {
    echo "No emails found.";
}

function cleanEmailBody($email_body) {
    $email_body = preg_replace('/(\r?\n)+>.*(\r?\n)+/s', '', $email_body);
    $email_body = preg_replace('/On\s.*wrote:.*/s', '', $email_body);
    $email_body = str_replace('*', '', $email_body);

    $email_body = trim($email_body);
    return $email_body;
}

// Close the connection
imap_close($inbox);
?>
