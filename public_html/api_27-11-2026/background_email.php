<?php
require_once __DIR__ . '/phpMailer/PHPMailer.php';
require_once __DIR__ . '/phpMailer/SMTP.php';
require_once __DIR__ . '/phpMailer/Exception.php';
require_once __DIR__ . '/common.php'; // Contains sendCotravEmail()

use PHPMailer\PHPMailer\PHPMailer;

// Check CLI args
if ($argc !== 5) {
    error_log("Invalid args to background_email.php");
    exit(1);
}

$to = $argv[1];
$subject = $argv[2];
$body = base64_decode($argv[3]);
$from = $argv[4];

try {
    // This function already uses PHPMailer and error handling
    sendCotravEmail($to, $subject, $body, $from);
    sendCotravCustomizeEmail($to, $subject, $body, $from_name,$short_name,$from,$cc);
    error_log("[OK] Background email sent to: $to");
} catch (Exception $e) {
    error_log("[FAIL] Background email error for $to: " . $e->getMessage());
}
