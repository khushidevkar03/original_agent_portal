<?php

        $html = '<!DOCTYPE html>
		<html>
		<head>
			<title>Local Invoice</title>
		</head>
		<body style="font-family: Arial;">
			<div style="font-size:9px;">
				<table border="0" cellspacing="0" cellpadding="0">
					<tbody>
						<tr>
							<td colspan="4">
								<img src="https://corporate.taxivaxi.com/image/cotrav_main_header.png">
							</td>
						</tr>
					</tbody>
				</table>
				<div style="border-left: 1px solid #444;border-right: 1px solid #444;border-bottom: 1px solid #444;">
					<table border="1" width="100%" cellspacing="0" cellpadding="3" style="border-left: 0px solid #fff;border-right: 0px solid #fff;">
						<tbody>
							<tr align="center">
								<td colspan="4">
									<p style="font-size: 14px;font-weight: 600;text-transform: uppercase;margin: 3px 0;">INVOICE</p>
								</td>
							</tr>
							<tr>
								<td width="50%" style="border-right: 1px solid #444;">
									<table width="100%" style="">
										<tbody>
											<tr>
												<th align="left" width="40%;">BILLED BY : </th>
												<td width="60%;">BAI Infosolutions Private Limited<br>
													1/1075/1/2 GF 4, Mehrauli<br>
													New Delhi 110030<br>
													India
												</td>
											</tr>
											<tr>
												<th align="left" width="40%;">BILL DATE : </th>
												<td width="60%;">' . date('d-m-Y', strtotime($rlt['bill_date'])) . '</td>
											</tr>
											<tr>
												<th align="left" width="40%;">BILL NUMBER : </th>
												<td width="60%;">' . $rlt['bill_reference_no'] . '</td>
											</tr>
											<tr>
												<th align="left" width="40%;">GSTIN : </th>
												<td width="60%;">07AAGCB3556P1Z7</td>
											</tr>
											<tr>
												<th align="left" width="40%;">Pan Number : </th>
												<td>AAGCB3556P</td>
											</tr>
											<tr>
												<th align="left" width="40%;">CIN Number : </th>
												<td width="60%;">U72200DL2015PTC283027</td>
											</tr>
										</tbody>
									</table>
								</td>
								<td width="50%">
									<table width="100%" style="">
										<tbody>
											<tr>
												<th align="left" width="40%;">BILL TO : </th>
												<td width="60%;">' . $rlt['billing_entity'] . '<br>
												' . $rlt['billing_address'] . '
												</td>
											</tr>
											<tr>
												<th align="left" width="40%;">GSTIN : </th>
												<td width="60%;">' . $rlt['gst_id'] . '
												</td>
											</tr>
											<tr>
												<th align="left" width="40%;">Booked By : </th>
												<td width="60%;">' . $rlt['user_name'] . ' | ' . $rlt['user_contact'] . '</td>
											</tr>
											<tr>
												<th align="left" width="40%;">HSN/SAC Code : </th>
												<td width="60%;">998559</td>
											</tr>
										</tbody>
									</table>
								</td>
							</tr>
							<tr align="center">
								<td colspan="2">
									<p style="margin: 3px 0;">USAGE TYPE: <b>Hotel</b></p>
								</td>
							</tr>
							<tr align="center">
								<td colspan="2">
									<p style="margin: 3px 0;">BOOKING ID: <b>' . $rlt['reference_no'] . '</b></p>
								</td>
							</tr>
						</tbody>
					</table>
					<div>
						<table border="0" style="" cellpadding="0" cellspacing="0">
							<tbody>
								<tr>
									<td width="50%" style="">
										<table width="100%" style="padding-left:5px;">
											<tbody>
												<!--<tr>
													<th align="left" width="50%;">Booking Date | Time</th>
													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['booking_date'])) . '</td>
												</tr>-->
												<tr>
													<th align="left" width="50%;">Check-In Date | Time</th>
													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['arrival_datetime'])) . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Check-Out Date | Time</th>
													<td width="50%;">' . date('d-m-Y | H:i', strtotime($rlt['dep_datetime'])) . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">City</th>
													<td width="50%;">' . $rlt['city'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">No. Of Nights</th>
													<td width="50%;">' . $rlt['days'] . '</td>
												</tr>
											</tbody>
										</table>
									</td>
									<td width="50%">
										<table width="100%" style="">
											<tbody>
												<tr>
													<th align="left" width="50%;">Hotel Name</th>
													<td width="50%;">' . $rlt['assigned_hotel'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Room Type</th>
													<td width="50%;">' . $rlt['assigned_room_type'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Guest Name</th>
													<td>' . $rlt['people_name'] . '</td>
												</tr>
												<tr>
													<th align="left" width="50%;">Guest Contact</th>
													<td width="50%;">' . $rlt['people_contact'] . '</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
					<div style="margin: 1% 0;">
						<table border="0">
							<tbody>
								<tr>
									<td width="50%" style="">
										<table width="100%" style="padding-left:5px;">
											<tbody>
												<tr>
													<th align="left" width="60%;">&nbsp;</th>
													<td width="40%;">&nbsp;</td>
												</tr>
												<tr>
													<th align="left" width="60%;">&nbsp;</th>
													<td width="40%;">&nbsp;</td>
												</tr>
												<tr>
													<th align="left" width="60%;">&nbsp;</th>
													<td width="40%;">&nbsp;</td>
												</tr>
												<tr>
													<th align="left" width="60%;">&nbsp;</th>
													<td width="40%;">&nbsp;</td>
												</tr>
											</tbody>
										</table>
									</td>
									<td width="50%">
										<table width="100%" style="">
											<tbody>
												<tr>
													<th align="left" width="70%;">&nbsp;</th>
													<td width="30%;">&nbsp;</td>
												</tr>
												<tr>
													<th align="left" width="70%;">&nbsp;</th>
													<td width="30%;">&nbsp;</td>
												</tr>
												<tr>
													<th align="left" width="70%;">&nbsp;</th>
													<td width="30%;">&nbsp;</td>
												</tr>
											</tbody>
										</table>
									</td>
								</tr>
							</tbody>
						</table>
					</div>
					<div>
						<table border="0" style="padding-left:5px;">
							<tr></tr>
							<tr>
								<th align="left">Tarrif (Per Night) [In INR]</th>
								<td>' . $rlt['per_night_price'] . '</td>
							</tr>
							<tr>
								<th align="left">No. Of Nights</th>
								<td>' . $rlt['days'] . '</td>
							</tr>
							<tr>
								<th align="left">Total Room Price [In INR]</th>
								<td>' . number_format(round($rlt['total_ex_tax'], 2), 2, '.', ',') . '</td>
							</tr>' . $rlt['gst_html'] . $rlt['mgmt_fee_html'] . '
							<tr>
								<th align="left" style="font-size: 11px;"><b>TOTAL</b></th>
								<td style="font-size: 11px;"><b>INR ' . number_format(round($rlt['sub_total'], 2), 2, '.', ',') . '</b></td>
							</tr>
						</table>
					</div>
				</div>
				<div style="">
					<table border="0" cellpadding="2" cellspacing="0" width="100%" style="">
						<tr>
							<td style="border: 1px solid #444;">For BAI Infosolutions Private Ltd</td>
						</tr>
						<tr>
							<td style="height: 40px;border-left:1px solid #444;border-right:1px solid #444;"></td>
						</tr>
						<tr>
							<td style="border-bottom: 1px solid #444;border-left:1px solid #444;border-right:1px solid #444;">Authorized Signatory</td>
						</tr>
					</table>
				</div>
			</div>
		</body>
		</html>';
        return $html;
