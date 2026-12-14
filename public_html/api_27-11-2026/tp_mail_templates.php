<?php
define('TV_BASE_URL','http://travelparo.com/'); 

$header = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
  <html xmlns:v="urn:schemas-microsoft-com:vml">
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width; initial-scale=1.0; maximum-scale=1.0;" />
    <meta name="viewport" content="width=600,initial-scale = 2.3,user-scalable=no">
    <link href="https://fonts.googleapis.com/css?family=Work+Sans:300,400,500,600,700" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Quicksand:300,400,700" rel="stylesheet">
    <title>TravelParo - Booking Confirmed</title>
    <style type="text/css">
        body {
            width: 100%;
            background-color: #ffffff;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
            mso-margin-top-alt: 0px;
            mso-margin-bottom-alt: 0px;
            mso-padding-alt: 0px 0px 0px 0px;
        }
        p,
        h1,
        h2,
        h3,
        h4 {
            margin-top: 0;
            margin-bottom: 0;
            padding-top: 0;
            padding-bottom: 0;
        }
        span.preheader {
            display: none;
            font-size: 1px;
        }
        html {
            width: 100%;
        }
        table {
            font-size: 14px;
            border: 0;
        }
        @media only screen and (max-width: 640px) {
            .main-header {
                font-size: 20px !important;
            }
            .main-section-header {
                font-size: 28px !important;
            }
            .show {
                display: block !important;
            }
            .hide {
                display: none !important;
            }
            .align-center {
                text-align: center !important;
            }
            .no-bg {
                background: none !important;
            }
            .main-image img {
                width: 440px !important;
                height: auto !important;
            }
            .divider img {
                width: 440px !important;
            }
            .container590 {
                width: 440px !important;
            }
            .container580 {
                width: 400px !important;
            }
            .main-button {
                width: 220px !important;
            }
            .section-img img {
                width: 320px !important;
                height: auto !important;
            }
            .team-img img {
                width: 100% !important;
                height: auto !important;
            }
        }
        @media only screen and (max-width: 479px) {
            .main-header {
                font-size: 18px !important;
            }
            .main-section-header {
                font-size: 26px !important;
            }
            .divider img {
                width: 280px !important;
            }
            .container590 {
                width: 280px !important;
            }
            .container590 {
                width: 280px !important;
            }
            .container580 {
                width: 260px !important;
            }
            .section-img img {
                width: 280px !important;
                height: auto !important;
            }
        }
    </style>
</head>';
$footer = '';

//---//
// -----------------------End Operator/Driver Emails-SMSs----------------------- //
// -----------------------Start User Emails-SMSs----------------------- //
// 10 Donee
//function assign_UserMail($user,$fare,$payment,$taxi,$booking,$rms,$booking_id) {
function tp_taxiBookingAssigned($booking_details, $user_details, $employee_details, $oes, $to, $oe_name = '') 
{
  $mailBody = '<body class="respond" leftmargin="0" topmargin="0" marginwidth="0" marginheight="0">
      <table style="display:none!important;">
      </table>
      <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff">
          <tr>
              <td align="center">
                  <table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
                      <tr>
                          <td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td>
                      </tr>
                      <tr>
                          <td align="center">
                              <table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
                              </table>
                          </td>
                      </tr>
                      <tr>
                          <td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td>
                      </tr>
                  </table>
              </td>
          </tr>
      </table>
      <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff" class="bg_color">
          <tr>
              <td align="center">
                  <table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590">
                      <tr>
                          <td align="center" class="section-img">
                              <a href="/" style=" border-style: none !important; display: block; border: 0 !important;"><img src="'.TV_BASE_URL.'email_images/tp-email-head.png" style="display: block; width: 590px;" width="590" border="0" alt="TravelParo Email" /></a>
                          </td>
                      </tr>
                      <tr>
                          <td height="20" style="font-size: 20px; line-height: 20px;">&nbsp;</td>
                      </tr>
                      <tr>
                          <td align="center" style="color: #343434; font-size: 24px; font-family: Quicksand, Calibri, sans-serif; font-weight:700;letter-spacing: 3px; line-height: 35px;" class="main-header">
                              <div style="line-height: 35px">
                                  Dive into the world of <span style="color: #8aba56;">Travel</span>
                              </div>
                          </td>
                      </tr>
                      <tr>
                          <td height="10" style="font-size: 10px; line-height: 10px;">&nbsp;</td>
                      </tr>
                      <tr>
                          <td align="center">
                              <table border="0" width="40" align="center" cellpadding="0" cellspacing="0" bgcolor="eeeeee">
                                  <tr>
                                      <td height="2" style="font-size: 2px; line-height: 2px;">&nbsp;</td>
                                  </tr>
                              </table>
                          </td>
                      </tr>
                      <tr>
                          <td height="20" style="font-size: 20px; line-height: 20px;">&nbsp;</td>
                      </tr>
                      <tr>
                          <td align="left">
                              <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                  <tr>
                                      <td align="center" style="color: #888888; font-size: 16px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <p style="line-height: 24px; margin-bottom:15px;text-align: left;">
                                              Hi ';
                                              if($to == 'spoc')
													$mailBody .= $booking_details['name'];
											  else
													$mailBody .= $oe_name;
											$mailBody.= ',
                                          </p>
                                          <p style="line-height: 24px;margin-bottom:15px;text-align: left;">
                                              For the booking ID: '.$booking_details["reference_no"].', the driver and vehicle details has been assigned. Please find the details below:
                                          </p>
                                      </td>
                                  </tr>
                              </table>
                          </td>
                      </tr>
                      <tr>
                          <td height="15" style="font-size: 22px; line-height: 15px;">&nbsp;</td>
                      </tr>
                      <tr style="font-family: \'Work Sans\', Calibri, sans-serif;">
                          <td style="font-family: \'Work Sans\', Calibri, sans-serif !important;text-align:center;color:#8aba56;font-weight:bold;font-size:18px;text-transform:uppercase;width: 100%;">Trip Details</td>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Booking ID:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["reference_no"].'</td>
                              </tr>
                          </table>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Booking Date and Time:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.date("d-m-Y H:i", strtotime($booking_details["booking_date"])).'</td>
                              </tr>
                          </table>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Pickup Date and Time:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.date("d-m-Y H:i", strtotime($booking_details["pickup_datetime"])).'</td>
                              </tr>
                          </table>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Pickup Location:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["pickup_location"].'</td>
                              </tr>
                          </table>
                      </tr>';
                      if($booking_details["tour_type"] != "Local") {
                        $mailBody = $mailBody . '<tr>
                            <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                    <td width="10%" >&nbsp;</td>
                                    <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Travel To:</td>
                                    <td width="5%">&nbsp;</td>
                                    <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">';
                                      if($booking_details["tour_type"] == "1")
                                        $mailBody = $mailBody . 'Local Travel';
                                      else {
                                   		$mailBody .= $booking_details['drop_location'];
                                      }
                                    $mailBody = $mailBody . '</td>
                                </tr>
                            </table>
                        </tr>';
                      }
                      $mailBody = $mailBody . '<tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Vehicle Type:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["taxi_type_name"].'</td>
                              </tr>
                          </table>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                              <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                  <td width="10%" >&nbsp;</td>
                                  <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Package Selected:</td>
                                  <td width="5%">&nbsp;</td>
                                  <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">';
                                   $mailBody .= $booking_details['package'];
                                  $mailBody = $mailBody . '</td>
                              </tr>
                              <tr>
                                  <td height="25" style="font-size: 25px; line-height: 22px;">&nbsp;</td>
                              </tr>
                          </table>
                      </tr>
                      <tr>
                          <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                            <tr style="font-family: \'Work Sans\', Calibri, sans-serif;">
                                <td style="font-family: \'Work Sans\', Calibri, sans-serif !important;text-align:center;color:#8aba56;font-weight:bold;font-size:18px;text-transform:uppercase;width: 100%;">Vehicle Details</td>
                            </tr>
                              <tr>
                                  <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                      <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <td width="10%" >&nbsp;</td>
                                          <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Vehicle Type:</td>
                                          <td width="5%">&nbsp;</td>
                                          <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["taxi_type_name"].'</td>
                                      </tr>
                                  </table>
                              </tr>
                              <tr>
                                  <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                      <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <td width="10%" >&nbsp;</td>
                                          <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Vehicle Model:</td>
                                          <td width="5%">&nbsp;</td>
                                          <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details['taxi_model_name'].'</td>
                                      </tr>
                                  </table>
                              </tr>
                              <tr>
                                  <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                      <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <td width="10%" >&nbsp;</td>
                                          <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Vehicle Registration Number:</td>
                                          <td width="5%">&nbsp;</td>
                                          <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["taxi_reg_no"].'</td>
                                      </tr>
                                  </table>
                              </tr>
                              <tr>
                                  <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                      <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <td width="10%" >&nbsp;</td>
                                          <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Driver Name:</td>
                                          <td width="5%">&nbsp;</td>
                                          <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["driver_name"].'</td>
                                      </tr>
                                  </table>
                              </tr>
                              <tr>
                                  <table border="0" width="590" align="center" cellpadding="0" cellspacing="0" class="container590">
                                      <tr style="color: #777; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 24px;">
                                          <td width="10%" >&nbsp;</td>
                                          <td width="38%" valign="top" style="text-align: right;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">Driver Contact No:</td>
                                          <td width="5%">&nbsp;</td>
                                          <td valign="bottom" style="text-align: left;color: #777 !important; font-size: 14px !important; line-height: 24px !important;">'.$booking_details["driver_contact"].'</td>
                                      </tr>
                                      <tr>
                                          <td height="25" style="font-size: 22px; line-height: 25px;">&nbsp;</td>
                                      </tr>
                                  </table>
                              </tr>
                          </table>
                      </tr>
                  </table>
              </td>
          </tr>
      </table>
      <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff">
          <tr>
              <td align="center" class="divider">
                  <img height="1" width="590" border="0" style="display: block; width: 590px; height: 1px;" src="http://i.imgur.com/S6VbJRx.png" alt="" />
              </td>
          </tr>
          <tr>
              <td height="40" style="font-size: 40px; line-height: 40px;">&nbsp;</td>
          </tr>
      </table>
      <table border="0" width="100%" cellpadding="0" cellspacing="0" bgcolor="ffffff" class="bg_color">
          <tr>
              <td align="center">
                  <table border="0" align="center" width="590" cellpadding="0" cellspacing="0" class="container590 bg_color">
                      <tr>
                          <td>
                              <table border="0" width="300" align="left" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;" class="container590">
                                  <tr>
                                      <td align="left">
                                          <a href="/" style="display: block; border-style: none !important; border: 0 !important;"><img width="180" border="0" style="display: block; width: 180px;" src="'.TV_BASE_URL.'email_images/logo.png" alt="" /></a>
                                      </td>
                                  </tr>
                                  <tr>
                                      <td height="25" style="font-size: 25px; line-height: 25px;">&nbsp;</td>
                                  </tr>
                                  <tr>
                                      <td align="left" style="color: #888888; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; line-height: 23px;" class="text_color">
                                          <div style="color: #333333; font-size: 14px; font-family: \'Work Sans\', Calibri, sans-serif; font-weight: 600; mso-line-height-rule: exactly; line-height: 23px;">
                                              Email us: <br/>
                                              <a href="mailto:" style="color: #777; font-size: 14px; font-family: \'Hind Siliguri\', Calibri, Sans-serif; font-weight: 400;">support@travelparo.com</a><br>
                                              <span style="font-size: 12px;color: #777;font-weight: normal;">011 39586564 / 022 33604860</span>
                                          </div>
                                      </td>
                                  </tr>
                              </table>
                              <table border="0" width="2" align="left" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;" class="container590">
                                  <tr>
                                      <td width="2" height="10" style="font-size: 10px; line-height: 10px;"></td>
                                  </tr>
                              </table>
                              <table border="0" width="200" align="right" cellpadding="0" cellspacing="0" style="border-collapse:collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;" class="container590">
                                  <tr>
                                      <td class="hide" height="45" style="font-size: 45px; line-height: 45px;">&nbsp;</td>
                                  </tr>
                                  <tr>
                                      <td height="15" style="font-size: 15px; line-height: 15px;">&nbsp;</td>
                                  </tr>
                                  <tr>
                                      <td>
                                          <table border="0" align="right" cellpadding="0" cellspacing="0">
                                              <tr>
                                                  <td>
                                                      <a href="https://facebook.com/travelparo" target="_blank" style="display: block; border-style: none !important; border: 0 !important;"><img width="24" border="0" style="display: block;" src="'.TV_BASE_URL.'email_images/tp-email-social-1.png" alt=""></a>
                                                  </td>
                                                  <td>&nbsp;&nbsp;&nbsp;&nbsp;</td>
                                                  <td>
                                                      <a href="https://instagram.com/travelparo" target="_blank" style="display: block; border-style: none !important; border: 0 !important;"><img width="24" border="0" style="display: block;" src="'.TV_BASE_URL.'email_images/tp-email-social-2.png" alt=""></a>
                                                  </td>
                                                  <td>&nbsp;&nbsp;&nbsp;&nbsp;</td>
                                                  <td>
                                                      <a href="https://twitter.com/travelparo" target="_blank" style="display: block; border-style: none !important; border: 0 !important;"><img width="24" border="0" style="display: block;" src="'.TV_BASE_URL.'email_images/tp-email-social-3.png" alt=""></a>
                                                  </td>
                                                  <td>&nbsp;&nbsp;&nbsp;&nbsp;</td>
                                                  <td>
                                                      <a href="https://linkedin.com/travelparo" target="_blank" style="display: block; border-style: none !important; border: 0 !important;"><img width="24" border="0" style="display: block;" src="'.TV_BASE_URL.'email_images/tp-email-social-4.png" alt=""></a>
                                                  </td>
                                                  <td>&nbsp;&nbsp;&nbsp;&nbsp;</td>
                                              </tr>
                                          </table>
                                      </td>
                                  </tr>
                              </table>
                          </td>
                      </tr>
                  </table>
              </td>
          </tr>
          <tr>
              <td height="60" style="font-size: 60px; line-height: 60px;">&nbsp;</td>
          </tr>
      </table>
  </body>
  </html>';
  return $mailBody;
}

// -----------------------End User Emails-SMSs----------------------- //
