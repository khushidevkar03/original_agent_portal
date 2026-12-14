<?php
// error_reporting(E_ALL);

// ini_set('display_errors', '1');
require_once __DIR__ . '/phpMailer/PHPMailer.php';
require_once __DIR__ . '/phpMailer/SMTP.php';
require_once __DIR__ . '/phpMailer/Exception.php';
require_once __DIR__ . '/common.php';

use PHPMailer\PHPMailer\PHPMailer;


$function_name = $argv[1];
$to         = $argv[2];
$subject    = $argv[3];
$body       = base64_decode($argv[4]);
$from_name = $argv[5];
$from       = base64_decode($argv[6]);
$cc         = $argv[7];
$bcc        = $argv[8];
$file_path  = $argv[9];

try {
  if($function_name == 'sendCotravCustomizeEmail'){
    sendCotravCustomizeEmail($to, $subject, $body,$from_name,$from,$cc,$bcc,$file_path);
  }elseif($function_name=='sendEmail'){
    sendEmail($to,$subject,$body,$from,$cc,$bcc,$file_path);
  } elseif($function_name=='sendCotravEmail'){
     sendCotravEmail($to,$subject,$body,$from,$cc,$bcc,$file_path);
  } elseif($function_name=='sendConceptSwiftMail_New'){
    sendConceptSwiftMail_New($email_id,$subject,$body, $from, $cc,$bcc,$file_path);
  } 
  
//   elseif($function_name=='sendCustomizeCotravSwiftMail'){
//      sendCustomizeCotravSwiftMail($email_id,$subject,$body,$from_name,$from,$cc,$bcc,$file_path);
//   } elseif($function_name=='sendSwiftMail_New'){
//      sendSwiftMail_New($email_id,$subject,$body, $from, $cc,$bcc,$file_path);
//   }   elseif($function_name=='sendSwiftMail'){
//       sendSwiftMail($email_id,$subject,$body,$cc,$bcc,$file_path,$from);
//   } elseif($function_name=='sendCustomizeCotravSwiftMail_New'){
//     sendCustomizeCotravSwiftMail_New($email_id,$subject,$body, $from_name,$from, $cc,$bcc,$file_path);
//   }elseif($function_name=='sendCotravSwiftMail_New'){
//     sendCotravSwiftMail_New($email_id,$subject,$body, $from, $cc,$bcc,$file_path);
//   } elseif($function_name=='sendAccountCotravSwiftMail'){
//     sendAccountCotravSwiftMail($email_id,$subject,$body,$cc,$bcc,$file_path);
//   }elseif($function_name=='sendCotravSwiftMail'){
//     sendCotravSwiftMail($email_id,$subject,$body,$cc,$bcc,$file_path,$from);
//   } 
  

} catch (Exception $e) {
    error_log("[FAIL] Background email error for $to: " . $e->getMessage());
}
