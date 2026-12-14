<?php

$mail_header = '<html><head><meta charset="UTF-8"><style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';
$mail_footer = '<table border="0" cellspacing="0" width="100%" bgcolor="#ededef" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;" ><tr><td>&nbsp;</td></tr><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;">Best Regards,</td></tr><!--<tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-weight:bold;font-size:17px;line-height:26px;">TaxiVaxi Team</td></tr>--><tr><td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;" ><a href="https://corporate.taxivaxi.com/" target="blank" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-decoration:none;font-size:10px;color:#000;" ><img src="https://corporate.taxivaxi.com/image/TaxiVaxi_logo.png"><br/><span>Lets go somewhere</span></a></td></tr><tr><td>&nbsp;</td></tr></table><!-- rest of footer html --></td><td></td></tr></table></body></html>';

define("MAIL_HEADER", $mail_header);
define("MAIL_FOOTER", $mail_footer);

function sendLowBalanceNotificationEmail($portal_details)
{
    $mail_body = MAIL_HEADER;

    // Assign variables safely
    $username = isset($portal_details['username']) && !empty($portal_details['username']) 
        ? htmlspecialchars($portal_details['username']) 
        : 'User';
    $min_balance = isset($portal_details['min_balance']) ? number_format($portal_details['min_balance'], 2) : 'N/A';

    // Header
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">Low Portal Wallet Balance Alert</h2>
            </td>
        </tr>
    </table>';

    // Main Message
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear ' . $username . ',</td></tr>
        <tr><td style="height:10px;"></td></tr>
        <tr>
            <td style="text-align:center;">
                This portal\'s balance has dropped below the minimum required threshold of 
                <strong>&#8377;' . $min_balance . '</strong>.
            </td>
        </tr>
        <tr><td style="text-align:center;">Please add funds to your account to continue smooth operations.</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';

    // Balance Table
    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="80%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
            <td>Portal Name</td>
            <td>Wallet Balance (&#8377;)</td>
            <td>Minimum Balance (&#8377;)</td>
        </tr>
        <tr>
            <td align="center">' . htmlspecialchars($portal_details['portal_name']) . '</td>
            <td align="center">' . number_format($portal_details['wallet_balance'], 2) . '</td>
            <td align="center">' . number_format($portal_details['min_balance'], 2) . '</td>
        </tr>
    </table>';

    $mail_body .= '<div style="height:20px;"></div>';
    $mail_body .= MAIL_FOOTER;

    return $mail_body;
}

function sendLicenseExpiryNotificationEmail($portal)
{
    $mail_body = MAIL_HEADER;

    $username = !empty($portal['username']) ? htmlspecialchars($portal['username']) : 'User';
    $expiry_date = !empty($portal['license_expiry_date']) 
        ? date('d-m-Y', strtotime($portal['license_expiry_date'])) 
        : 'N/A';
    $app_url = !empty($portal['app_url']) ? htmlspecialchars($portal['app_url']) : 'N/A';

 
    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#feba00" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr>
            <td align="center" style="padding:15px;">
                <h2 style="color:#fff;margin:0;">App License Expiry Notification</h2>
            </td>
        </tr>
    </table>';


    $mail_body .= '
    <table border="0" cellspacing="0" width="100%" bgcolor="#fff" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;">
        <tr><td style="height:15px;"></td></tr>
        <tr><td style="text-align:center;font-size:14px;">Dear ' . $username . ',</td></tr>
        <tr><td style="height:10px;"></td></tr>
        <tr>
            <td style="text-align:center;">
                This app license will expire on <strong>' . $expiry_date . '</strong>.
            </td>
        </tr>
        <tr><td style="text-align:center;"> Please renew it before the expiry date to continue using the service.</td></tr>
        <tr><td style="height:15px;"></td></tr>
    </table>';

    
    $mail_body .= '
    <table border="1" cellspacing="0" cellpadding="8" width="80%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:14px;border-collapse:collapse;margin-bottom:20px;">
        <tr style="background-color:#f2f2f2;font-weight:bold;text-align:center;">
            <td>App Name</td>
            <td>App URL</td>
            <td>License Expiry Date</td>
        </tr>
        <tr>
            <td align="center">' . htmlspecialchars($portal['portal_name']) . '</td>
            <td align="center"><a href="' . $app_url . '" target="_blank">' . $app_url . '</a></td>
            <td align="center">' . $expiry_date . '</td>
        </tr>
    </table>';

    $mail_body .= '<div style="height:20px;"></div>';
    $mail_body .= MAIL_FOOTER;

    return $mail_body;
}
?>
