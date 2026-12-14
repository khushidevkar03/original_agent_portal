<?php
require '../../vendor/autoload.php'; // Needed only if you're using Composer

use SendGrid\Mail\Mail;

$apiKey = 'SG.QaTtgYuhQpqp0hA_zFuEdw.xpAgWBRA7dEeuS0IEsRqgFu3SqoqqSdKrEuSYvK9udY';

$toEmail = 'sonali.magar@taxivaxi.com';
$toName = 'Sonali';
$subject = 'SendGrid Test Email';
$htmlContent = '<strong>Hello Sonali</strong><br>This is a test email sent using SendGrid via PHP.';

$email = new Mail();
$email->setFrom("sonali.magar@taxivaxi.com", "Sonali");
$email->setSubject($subject);
$email->addTo($toEmail, $toName);
$email->addContent("text/plain", strip_tags($htmlContent));
$email->addContent("text/html", $htmlContent);

$sendgrid = new \SendGrid($apiKey);

try {
    $response = $sendgrid->send($email);
    $status = $response->statusCode();
    $headers = $response->headers();
    $body = $response->body();

    // Print everything on screen
    echo "✅ Email send attempt finished\n";
    echo "Status Code: $status\n";
    echo "Response Body: $body\n";

    // Also log to file
    file_put_contents('sendgrid_debug.log', print_r([
        'status' => $status,
        'headers' => $headers,
        'body' => $body
    ], true), FILE_APPEND);

} catch (Exception $e) {
    echo "❌ SendGrid Error: " . $e->getMessage() . "\n";
    file_put_contents('sendgrid_debug.log', 'SendGrid Exception: ' . $e->getMessage(), FILE_APPEND);
}
