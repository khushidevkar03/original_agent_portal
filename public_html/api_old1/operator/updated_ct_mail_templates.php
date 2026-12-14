<?php

$CT_MAIL_HEADER = '<html><head>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
</head>
<style>body,td{font-family: "Trebuchet MS", Helvetica, sans-serif;}</style></head><body><table border="0" cellspacing="0" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;margin: 0 auto;width: auto;" ><tr><td></td><td width="600">';

define("CT_MAIL_HEADER" , $CT_MAIL_HEADER);

function editedOperatorAccountDetailsApprovalEmailBody($beneficiary_name,$beneficiary_account_no,$bank_name,$ifsc_code,$is_varified,$operator_name,$cancelled_cheque,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['taxi_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Operator Account Details Pending For Approval.</td>
						</tr>
					
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">Sir</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that edited account details is pending approval. <br/>The details of the edited account details are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;"> Bank Account Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
                        <table border="0" cellspacing="0" width="100%"	 >
                                <tr>
                                        <td>&nbsp;</td>
                                </tr>
                        </table>
                        
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$beneficiary_name.'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Account No.:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$beneficiary_account_no.'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bank Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_name.'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">IFSC Code:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$ifsc_code.'</td>
                                </tr>
                        </table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">
								Please review and approve the account details on the portal.</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function approvalSuccessOperatorBankAccountSendEmail($op_details,$edited_by_name,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['taxi_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Operator Account Details Approved Successfully.</td>
						</tr>
					
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">'.$edited_by_name.'</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that the edited account details have been successfully approved. <br/>The details of the account details are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;"> Bank Account Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
                        <table border="0" cellspacing="0" width="100%"	 >
                                <tr>
                                        <td>&nbsp;</td>
                                </tr>
                        </table>
                        
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$op_details['beneficiary_name'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Account No.:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$op_details['beneficiary_account_no'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bank Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$op_details['bank_name'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">IFSC Code:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$op_details['ifsc_code'].'</td>
                                </tr>
                        </table>
												
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function addOperatorAccountDetailsApprovalEmailBody($bank_details,$email_content_details)
{
	$footer = footer($email_content_details);
	$mail_body = CT_MAIL_HEADER;
	$mail_body .= '<table border="0" cellspacing="0" width="100%" bgcolor="'.$email_content_details['header_color_code'].'" style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
						<tr>
							<td width="auto" align="center" >
								<img style="font-family:Trebuchet MS, Helvetica, sans-serif;width: 100%;max-width:70%;height: auto;" src="'.$email_content_details['taxi_icon'].'" />
							</td>
						</tr>
						<tr>
							<td align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;color:#fff;font-size:20px;font-weight:bold;">Operator Account Details Pending For Approval.</td>
						</tr>
					
					</table>
				
					
						<table border="0" cellspacing="0" width="100%" bgcolor="#fff"  style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;">
							<tr>
								<td>&nbsp;</td>
							</tr>
						
							<tr>
								<td style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;font-size:16px;">Dear <span style="font-family:Trebuchet MS, Helvetica, sans-serif;color:'.$email_content_details['header_color_code'].';font-weight:bold;">Sir</span></td>
							</tr>
					
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
				
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">This is to inform you that new added account details is pending approval. <br/>The details of the added account details are mentioned below:</span></td>
							</tr>
							
						</table>
					
						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>
					
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="35%"><hr></td>
								<td width="auto" style="font-family:Trebuchet MS, Helvetica, sans-serif;text-align:center;color:'.$email_content_details['header_color_code'].';font-weight:bold;font-size:16px;text-transform:uppercase;"> Bank Account Details</td>
								<td width="35%"><hr></td>
							</tr>
						</table>
					
                        <table border="0" cellspacing="0" width="100%"	 >
                                <tr>
                                        <td>&nbsp;</td>
                                </tr>
                        </table>
                        
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Operator Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_details['operator_name'].'</td>
                                </tr>
                        </table>
                        
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_details['beneficiary_name'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Beneficiary Account No.:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_details['beneficiary_account_no'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">Bank Name:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_details['bank_name'].'</td>
                                </tr>
                        </table>
                        <table border="0" cellspacing="0" width="100%" style="font-family:Trebuchet MS, Helvetica, sans-serif;padding-bottom:5px;font-size:14px;" >
                                <tr>
                                        <td width="10%" >&nbsp;</td><td width="34%" valign="top" style="font-family:Trebuchet MS, Helvetica, sans-serif;">IFSC Code:</td>
                                        <td width="10%">&nbsp;</td>
                                        <td valign="bottom" style="font-family:Trebuchet MS, Helvetica, sans-serif;">'.$bank_details['ifsc_code'].'</td>
                                </tr>
                        </table>
												
						<table border="0" cellspacing="0" width="100%"	style="font-family:Trebuchet MS, Helvetica, sans-serif;font-size:12px;" >
							<tr>
								<td width="100%" align="center" style="font-family:Trebuchet MS, Helvetica, sans-serif;">
								Please review and approve the account details on the portal.</td>
							</tr>
						</table>

						<table border="0" cellspacing="0" width="100%"	 >
							<tr>
								<td>&nbsp;</td>
							</tr>
						</table>';
	$mail_body .= $footer;
	return $mail_body;
}

function operatorVerifyLinkShare($operator_name,$link,$email_content_details)
{
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
	<html>
	<head>
	<title></title>
	<meta name="" content="">
	</head>
	<body style="font-family: Arial;font-size:12px">
		<div>
			Dear '.$operator_name.',<br><br>To complete your vendor registration, please verify your email address and mobile number by clicking the link below:<br><br>
			<a href="'.$link.'"> Click Here </a><br>';

           
			$mail_body = $mail_body.'<br>This verification step is required to activate your vendor account and proceed further.<br><br>Thank you for your cooperation.<br><br>Best regards,<br>Cotrav Team
		</div>
		
	</body>
	</html>';
	
	return $mail_body;
}

function rejectUsageByCotravToVendor($operator_name,$booking_id,$reason)
{
	$mail_body = '<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN">
    <html>
    <head>
    <title></title>
    <meta name="" content="">
    </head>
    <body style="font-family: Arial;font-size:12px">
        <div>
            Dear '.$operator_name.',<br><br>

            This is to inform you that the usage details submitted for Booking ID <b>'.$booking_id.'</b> have been <b>rejected by Cotrav</b> due to the following reason:<br><br>

            <b>'.$reason.'</b><br><br>

            Kindly review the above reason and make the necessary corrections. You are requested to update and resubmit the usage details at the earliest for further processing.<br><br>

            If you require any further clarification, please feel free to contact our support team.<br><br>

            Thank you for your cooperation.<br><br>

            Best regards,<br>
            Cotrav Team
        </div>
    </body>
    </html>';
    
    return $mail_body;
}
?>