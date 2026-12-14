<?php
require_once __DIR__ . '/common.php'; 


$function_name = $argv[1];
$number         = $argv[2];
$subject    = $argv[3];
$data = json_decode(base64_decode($argv[4]), true);


try {
   if($function_name == 'sendCheerioWhatsTXIVXIappMessageWithoutHeader'){
 
       sendCheerioWhatsTXIVXIappMessageWithoutHeader($number, $subject, $data);

    }
} catch (Exception $e) {
    error_log("[FAIL] Background WhatsApp error for $number: " . $e->getMessage());
}

