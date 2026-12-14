<?php
require_once __DIR__ . '/common.php';

$logFile = '/home/taxivaxi/public_html/demo/logs/whatsapp_debug.log';
if (!is_dir(dirname($logFile))) {
    mkdir(dirname($logFile), 0777, true);
}

file_put_contents($logFile, "\n\n==== " . date('Y-m-d H:i:s') . " ====\n", FILE_APPEND);

try {
    if ($argc < 7) {
        file_put_contents($logFile, " Invalid argument count: $argc\n", FILE_APPEND);
        exit;
    }

    $function_name        = $argv[1];
    $number               = $argv[2];
    $subject              = $argv[3];
    $data                 = json_decode(base64_decode($argv[4]), true);
    $file_url             = $argv[5];
    $attachment_file_name = $argv[6];


    if ($function_name == 'sendCheerioWhatsTXIVXIappMessageWithoutHeader') {
        sendCheerioWhatsTXIVXIappMessageWithoutHeader($number, $subject, $data);
    } elseif ($function_name == 'sendCheerioWhatsTXIVXIappMessage') {
        sendCheerioWhatsTXIVXIappMessage($number, $subject, $data, $file_url, $attachment_file_name);
    }elseif ($function_name == 'sendWhatsappMessageTaxivaxiWithHeader') {
        sendWhatsappMessageTaxivaxiWithHeader($number, $subject, $data, $file_url, $attachment_file_name);
    }

 

} catch (Exception $e) {
    file_put_contents($logFile, "Exception: " . $e->getMessage() . "\n", FILE_APPEND);
    error_log("[FAIL] Background WhatsApp error for $number: " . $e->getMessage());
}
