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

  

} catch (Exception $e) {
    error_log("[FAIL] Background email error for $to: " . $e->getMessage());
}

// DSC ZIP files are temporary server-side packages created only for this
// background email. Remove them after the mail function has consumed them.
if (!empty($file_path) && is_string($file_path) && is_file($file_path)) {
    $realFilePath = realpath($file_path);
    $realTempPath = realpath(sys_get_temp_dir());
    if ($realFilePath && $realTempPath
        && strpos($realFilePath, $realTempPath . DIRECTORY_SEPARATOR) === 0
        && strpos(basename($realFilePath), 'DSC_Invoices_') === 0) {
        @unlink($realFilePath);
    }
}
