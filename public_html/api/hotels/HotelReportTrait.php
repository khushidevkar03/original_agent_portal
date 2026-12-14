<?php

trait HotelReportTrait
{
    // private function getAdminHotelBookingReport()
    // {
    //     $token_id = $this->_request['access_token'];
    //     $admin = $this->checkAdmin($token_id);
    //     $admin_id = $admin['admin_id'];
    //     $is_invoice = $this->_request['is_invoice'];
    //     $invoice_status = $this->_request['invoice_status'];
    //     $group_id = $this->_request['group_id'];
    //     $subgroup_id = $this->_request['subgroup_id'];
    //     $spoc_id = $this->_request['spoc_id'];
    //     $from_date = $this->_request['from_date'];
    //     $to_date = $this->_request['to_date'];
    //     if ($to_date) {
    //         $to_date = $to_date . " 23:59:59";
    //     }
    //     $date_type = $this->_request['date_type'];
    //     $ass_code = $this->_request['ass_code'];
    //     try {
    //         $query = "SELECT b.id, b.billing_entity, b.tr_no, b.zone_name,c.name `city_name`,b.created_type,
				// 	b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city, b.tba_update_date,
				// 	b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time, b.auth_reject_reason, b.taxivaxi_reject_reason, b.is_tba_booking, b.is_offline, b.daily_breakfast, b.is_ac_room,
				// 	rt.name `room_type_name`, rt2.name `room_type_name2`,
				// 	b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.hotel_contact, b.room_occupancy,g.group_name,ga.name `approver2_name`,
				// 	sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total_ex_tax,i.total,i.tax_on_room,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, i.taxivaxi_tax_rate, i.created `invoice_created`, i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst,i.is_cancelled, i.cancellation_charge,
				// 	bill.bill_reference_no,GROUP_CONCAT(DISTINCT p.people_name ORDER BY p.people_name SEPARATOR ', '
    //             ) AS passenger_names,GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS passenger_contacts,GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_cid, ')') 
    //          ORDER BY p.people_name SEPARATOR ', ') AS passenger_details

				// 	from hotel_bookings `b`
				// 	left join room_types `rt` on b.room_type = rt.id
				// 	left join room_types `rt2` on b.room_type_2 = rt2.id
				// 	INNER join users `u` on u.id = b.user_id
				// 	INNER join `groups` `g` on b.group_id = g.id
				// 	INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				// 	INNER join subgroups `sg` on b.subgroup_id = sg.id
				// 	INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
				// 	left join hotel_invoice i on i.booking_id = b.id
				// 	left join bills `bill` on i.bill_id = bill.id
				// 	left join hotels `h` on h.id = b.hotel_id
				// 	left join cities `c` on c.id = h.city_id
    //                 LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id 
    //                 LEFT JOIN people AS p ON pb.people_id = p.id
				// 	where b.admin_id = '$admin_id' and b.is_deleted = 0 ";
    //         if ($from_date && $to_date) {
    //             if ($date_type == "booking_date") {
    //                 $query .= " and b.booking_date between '$from_date' and '$to_date'";
    //             } else {
    //                 $query .= " and b.arrival_datetime between '$from_date' and '$to_date'";
    //             }
    //         } elseif ($from_date) {
    //             if ($date_type == "booking_date") {
    //                 $query .= " and b.booking_date between '$from_date' and now()";
    //             } else {
    //                 $query .= " and b.arrival_datetime between '$from_date' and now()";
    //             }
    //         }
    //         if ($ass_code) {
    //             $query .= " AND b.ass_code LIKE '%$ass_code%'";
    //         }
    //         if ($is_invoice == '1') {
    //             if ($invoice_status == '3' || $invoice_status == '7') {
    //                 $query .= " and b.is_invoice = 1 and i.status IN (3,7)";
    //             } else {
    //                 $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
    //             }
    //         }
    //         $query .= "  GROUP BY b.id order by b.id asc";
    //         // echo $query; die;
    //         //$response = array('success' => "0", 'error' => $query);
    //         //$this->response($this->json($response),200);
    //         $sql = mysqli_query($this->db, $query);
    //         if (mysqli_num_rows($sql) > 0) {
    //             $result = array();
    //             while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
    //                 $rlt2 = array();
    //                 if($admin_id == '76' || $admin_id == '89'){
    //                     $rlt2['Booking ID'] = '';
    //                     $rlt2['Billing Entity'] = '';
    //                     $rlt2['Booking Status'] = '';
    //                     $rlt2['Booking Date'] = '';
    //                     $rlt2['Project Code'] = '';
    //                     $rlt2['City'] = '';
    //                     $rlt2['SPOC Name'] = '';
    //                     $rlt2['Hotel Name'] = '';
    //                     $rlt2['Check IN Date'] = '';
    //                     $rlt2['Check IN Time'] = '';
    //                     $rlt2['Check OUT Date'] = '';
    //                     $rlt2['Check OUT Time'] = '';
    //                     $rlt2['Nights'] = '';
    //                     $rlt2['Per Night Price'] = '';
    //                     $rlt2['Sub Total Amount'] = '';
    //                     $rlt2['Cancellation Charge'] = '';
    //                     $rlt2['Management Fee'] = '';
    //                     $rlt2['Base Amount: Hotel Amount + Management Fee'] = '';
    //                     $rlt2['GST @ 18%'] = '';
    //                     $rlt2['Total Amount'] = '';
    //                     $rlt2['Remark'] = '';
    //                     $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['booking_id']);
    //                     $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);
    //                     if($rlt['booking_status'] == "Pending for Approval" || $rlt['booking_status'] == "TBA Unassigned | Pending for Approval" || $rlt['booking_status'] == "Requested Bucket Approved" || $rlt['booking_status'] == "Pending for Bucket Approval") {
    //                         $rlt2['Booking Status'] = "Pending from Client";
    //                     }else if($rlt['booking_status'] == "Approved" || $rlt['booking_status'] == "TBA | Approved" || $rlt['booking_status'] == "Accepted By TaxiVaxi" || $rlt['booking_status'] == "Accepted By Vendor"){
    //                         $rlt2['Booking Status'] = "Pending from Vendor";
    //                     }else if($rlt['booking_status'] == "Rejected By Approver" || $rlt['booking_status'] == "Cancelled By Employee" || $rlt['booking_status'] == "Cancelled By SPOC" || $rlt['booking_status'] == "Rejected By Approver 1" || $rlt['booking_status'] == "Rejected By Approver 2"){
    //                         $rlt2['Booking Status'] = "Cancelled by Client";
    //                     }else if($rlt['booking_status'] == "Rejected By TaxiVaxi" || $rlt['booking_status'] == "Rejected By Vendor"){
    //                         $rlt2['Booking Status'] = "Cancelled by Vendor";
    //                     }else if($rlt['booking_status'] == "Invoice Cancelled"){
    //                         $rlt2['Booking Status'] = "Invoice Cancelled";
    //                     }else{
    //                         $rlt2['Booking Status'] = "Assigned";
    //                     }
    //                     $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
    //                     $rlt2['Project Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
    //                     $rlt2['City'] = mysqli_escape_string($this->db, $rlt['city_name']);;
    //                     $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);;
    //                     $booking_id = $rlt['id'];
    //                     // $passenger_names = '';
    //                     // $passenger_contact = '';
    //                     // $sql3 = mysqli_query($this->db, "SELECT p.people_name,p.people_contact from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
    //                     // while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
    //                     //     $passenger_names .= $rlt3['people_name'] . ", ";
    //                     //     $passenger_contact .= $rlt3['people_contact'] . ", ";
    //                     // }
    //                     // $passenger_names = rtrim($passenger_names, ", ");
    //                     // $passenger_contact = rtrim($passenger_contact, ", ");
    //                     $rlt2['Passenger Names'] = mysqli_escape_string($this->db, $rlt['passenger_names']);
    //                     $rlt2['Passenger Contacts'] = mysqli_escape_string($this->db, $rlt['passenger_contacts']);
    //                     $rlt2['Hotel Name'] = mysqli_escape_string($this->db, $rlt['assigned_hotel']);
    //                     $rlt2['Check IN Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[0]);
    //                     $rlt2['Check IN Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[1]);
    //                     $rlt2['Check OUT Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[0]);
    //                     $rlt2['Check OUT Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[1]);
    //                     if($rlt['created_type'] =='spoc' || $rlt['created_type'] =='Spoc (online)' || $rlt['created_type'] =='spoc'){
    //                         $rlt2['Created By'] =$rlt['user_name'];
    //                     }elseif ($rlt['created_type'] =='Employee (online)' || $rlt['created_type'] =='Employee' || $rlt['created_type'] =='employee') {
    //                         $rlt2['Created By'] =$passenger_names;
    //                     }elseif($rlt['created_type']=='Taxivaxi'){
    //                         $rlt2['Created By'] ='Taxivaxi Agent';
    //                     }elseif($rlt['created_type'] =='Employee (online)'){
    //                         $rlt2['Created By'] ='Cotrav Agent';
    //                     }
    //                     $rlt2['Nights'] = mysqli_escape_string($this->db, $rlt['days']);
    //                     $rlt2['Per Night Price'] = $rlt['total_ex_tax'] / $rlt['days'];
    //                     if($rlt['is_cancelled'] == '1'){
    //                         $rlt2['Sub Total Amount'] = '';
    //                         $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
    //                         $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
    //                         $rlt2['Base Amount: Hotel Amount + Management Fee'] = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
    //                         $base_amount = $rlt['cancellation_charge'] + $rlt['taxivaxi_charge'];
    //                         $gst = $base_amount * (18/100);
    //                         $rlt2['GST @ 18%'] = $gst;
    //                         $rlt2['Total Amount'] = $base_amount + $gst;
    //                     }else{
    //                         $rlt2['Sub Total Amount'] = $rlt['total_ex_tax'];
    //                         $rlt2['Cancellation Charge'] = '';
    //                         $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
    //                         $rlt2['Base Amount: Hotel Amount + Management Fee'] = $rlt['total_ex_tax'] + $rlt['taxivaxi_charge'];
    //                         $base_amount = $rlt['total_ex_tax'] + $rlt['taxivaxi_charge'];
    //                         $gst = $base_amount * (18/100);
    //                         $rlt2['GST @ 18%'] = $gst;
    //                         $rlt2['Total Amount'] = $base_amount + $gst;
    //                     }
    //                     $rlt2['Remark'] = '';
    //                     array_push($result, $rlt2);
    //                 }else{
    //                     $rlt2['Booking ID'] = '';
    //                     $rlt2['Billing Entity'] = mysqli_escape_string($this->db, $rlt['billing_entity']);
    //                     $rlt2['Travel request Code'] = mysqli_escape_string($rlt['tr_no']);
    //                     $rlt2['Assessment Code'] = '';
    //                     $rlt2['Assessment City'] = '';
    //                     $rlt2['Zone'] = '';
    //                     $rlt2['Group Name'] = '';
    //                     $rlt2['Subgroup Name'] = '';
    //                     $rlt2['From City'] = '';
    //                     $rlt2['To City'] = '';
    //                     $rlt2['SPOC Name'] = '';
    //                     $rlt2['Booking Date'] = '';
    //                     $rlt2['Booking Time'] = '';
    //                     //$rlt2['SPOC Status'] = '';
    //                     $rlt2['Approver Name'] = '';
    //                     $rlt2['Approved Date'] = '';
    //                     $rlt2['Approved Time'] = '';
    //                     //$rlt2['Approver Status'] = '';
    //                     $rlt2['TBA Update Date'] = '';
    //                     $rlt2['TBA Update Time'] = '';
    //                     /* $rlt2['Higher Bucket Requested'] = '';
    //                     $rlt2['Reason for Higher Bucket'] = '';
    //                     $rlt2['Bucket Request Date'] = '';
    //                     $rlt2['Bucket Request Time'] = '';
    //                     $rlt2['Bucket Approved Date'] = '';
    //                     $rlt2['Bucket Approved Time'] = ''; */
    //                     $rlt2['Preferred Hotel'] = '';
    //                     $rlt2['Assigned Hotel'] = '';
    //                     $rlt2['Assigned Hotel Address'] = '';
    //                     $rlt2['Hotel Contact'] = '';
    //                     $rlt2['Assign Date'] = '';
    //                     $rlt2['Assign Time'] = '';
    //                     //$rlt2['TaxiVaxi Status'] = '';
    //                     $rlt2['Employees Name'] = '';
    //                     $rlt2['No. of Persons'] = '';
    //                     $rlt2['Check IN Date'] = '';
    //                     $rlt2['Check IN Time'] = '';
    //                     $rlt2['Check OUT Date'] = '';
    //                     $rlt2['Check OUT Time'] = '';
    //                     $rlt2['Booking Reason'] = '';
    //                     $rlt2['Rejected By'] = '';
    //                     $rlt2['Reject Reason'] = '';
    //                     $rlt2['Reject Date'] = '';
    //                     $rlt2['Reject Time'] = '';
    //                     $rlt2['Current Booking Status'] = '';
    //                     $rlt2['No. of Nights'] = '';
    //                     $rlt2['Room Type'] = '';
    //                     $rlt2['Room Occupancy'] = '';
    //                     $rlt2['Per Night Price'] = '';
    //                     $rlt2['Total Room Price'] = '';
    //                     //$rlt2['Tax % On Room'] = '';
    //                     $rlt2['Tax On Room'] = '';
    //                     $rlt2['Cancellation Charge'] = '';
    //                     $rlt2['Management Fee'] = '';
    //                     $rlt2['Service Tax (On Mgmt. Fee)'] = '';
    //                     $rlt2['Sub Total'] = '';
    //                     $rlt2['Is Auto Approved'] = '';
    //                     $rlt2['Bill ID'] = '';
    //                     $rlt2['Is TBA Booking'] = '';
    //                     $rlt2['Is Offline Booking'] = '';
    //                     $rlt2['Daily Breakfast'] = mysqli_escape_string($this->db, $rlt['daily_breakfast']);
    //                     $rlt2['Is Room AC'] = 'No';
    //                     if ($rlt['is_ac_room'] == '1') {
    //                         $rlt2['Is Room AC'] = 'Yes';
    //                     }
    //                     $rlt2['Booking ID'] = mysqli_escape_string($this->db, $rlt['booking_id']);
    //                     $rlt2['Assessment Code'] = mysqli_escape_string($this->db, $rlt['assessment_code']);
    //                     $rlt2['From City'] = mysqli_escape_string($this->db, $rlt['from_city']);
    //                     $rlt2['Assessment City'] = mysqli_escape_string($this->db, $rlt['assessment_city']);
    //                     $rlt2['To City'] = mysqli_escape_string($this->db, $rlt['city']);
    //                     $rlt2['Booking Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[0]);
    //                     $rlt2['Booking Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['booking_datetime'])[1]);
    //                     $rlt2['Check IN Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[0]);
    //                     $rlt2['Check IN Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['arrival_datetime'])[1]);
    //                     $rlt2['Check OUT Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[0]);
    //                     $rlt2['Check OUT Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['dep_datetime'])[1]);
    //                     $rlt2['TBA Update Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[0]);
    //                     $rlt2['TBA Update Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['tba_update_date'])[1]);
    //                     $rlt2['No. of Nights'] = mysqli_escape_string($this->db, $rlt['days']);
    //                     $rlt2['Current Booking Status'] = mysqli_escape_string($this->db, $rlt['booking_status']);
    //                     /* switch ($rlt['status_spoc']) {
    //                     case '1': {
    //                     $rlt2['SPOC Status'] = 'Active';
    //                     break;
    //                     }
    //                     case '2': {
    //                     $rlt2['SPOC Status'] = 'Cancelled';
    //                     break;
    //                     }
    //                     } */
    //                     /* switch ($rlt['status_auth_taxivaxi']) {
    //                     case '0': {
    //                     $rlt2['TaxiVaxi Status'] = 'No Action';
    //                     break;
    //                     }
    //                     case '1': {
    //                     $rlt2['TaxiVaxi Status'] = 'Accepted';
    //                     break;
    //                     }
    //                     case '2': {
    //                     $rlt2['TaxiVaxi Status'] = 'Cancelled';
    //                     break;
    //                     }
    //                     case '3': {
    //                     $rlt2['TaxiVaxi Status'] = 'Assigned';
    //                     break;
    //                     }
    //                     case '4': {
    //                     $rlt2['TaxiVaxi Status'] = 'Higher Bucket Requested';
    //                     break;
    //                     }
    //                     } */
    //                     /* if(strtotime($rlt['invoice_created']) < strtotime('2017-07-01'))
    //                     {
    //                     $rlt2['Tax % On Room'] = $rlt['service_tax_rate'] + $rlt['sbc_rate'] + $rlt['kkc_rate'];
    //                     }
    //                     else
    //                     {
    //                     $rlt2['Tax % On Room'] = $rlt['room_igst_rate'] + $rlt['room_sgst_rate'] + $rlt['room_cgst_rate'];
    //                     } */
    //                     if ($rlt['is_tba_booking'] == '1') {
    //                         $rlt2['Is TBA Booking'] = 'Yes';
    //                     } else {
    //                         $rlt2['Is TBA Booking'] = 'No';
    //                     }
    //                     if ($rlt['is_offline'] == '1') {
    //                         $rlt2['Is Offline Booking'] = 'Yes';
    //                     } else {
    //                         $rlt2['Is Offline Booking'] = 'No';
    //                     }
    //                     if ($rlt['room_occupancy'] == 'Single') {
    //                         $rlt2['No. of Persons'] = '1';
    //                     } else {
    //                         $rlt2['No. of Persons'] = '2';
    //                     }
    //                     $booking_id = $rlt['id'];

    //                     $rlt2['Employees Name'] = mysqli_escape_string($this->db, $rlt['passenger_details']);
    //                     if($rlt['created_type'] =='spoc' || $rlt['created_type'] =='Spoc (online)' || $rlt['created_type'] =='spoc'){
    //                         $rlt2['Created By'] =$rlt['user_name'];
    //                     }elseif ($rlt['created_type'] =='Employee (online)' || $rlt['created_type'] =='Employee' || $rlt['created_type'] =='employee') {
    //                         $rlt2['Created By'] =$rlt['passenger_details'];
    //                     }elseif($rlt['created_type']=='Taxivaxi'){
    //                         $rlt2['Created By'] ='Taxivaxi Agent';
    //                     }elseif($rlt['created_type'] =='Employee (online)'){
    //                         $rlt2['Created By'] ='Cotrav Agent';
    //                     }

    //                     $rlt2['Approved Date'] = "";
    //                     $rlt2['Approved Time'] = "";
    //                     $rlt2['Reject Date'] = "";
    //                     $rlt2['Reject Time'] = "";
    //                     $rlt2['Approved By'] = "";
    //                     if ($rlt['auth_accept_time']) {
    //                         $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
    //                         $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
    //                         if($rlt['status_auth1'] =='1'){
    //                             $rlt2['Approved By'] =$rlt['subgroup_name'];
    //                         }elseif ($rlt['status_auth2'] =='1') {
    //                             $rlt2['Approved By'] =$rlt['group_name'];
    //                         }
    //                     }
    //                     if ($rlt['auth_reject_time']) {
    //                         $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
    //                         $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
    //                     }
    //                     if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
    //                         if ($rlt['status_auth1'] == '2') {
    //                             $rlt2['Rejected By'] = $rlt['approver1_name'];
    //                         } else {
    //                             $rlt2['Rejected By'] = $rlt['approver2_name'];
    //                         }
    //                         $rlt2['Reject Reason'] = $rlt['auth_reject_reason'];
    //                     } elseif ($rlt['status_auth_taxivaxi'] == '2') {
    //                         $rlt2['Rejected By'] = "TaxiVaxi";
    //                         $rlt2['Reject Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[0]);
    //                         $rlt2['Reject Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['taxivaxi_reject_time'])[1]);
    //                         $rlt2['Reject Reason'] = mysqli_escape_string($this->db, $rlt['taxivaxi_reject_reason']);
    //                     }
    //                     /* if ($rlt['status_auth1'] == '0' && $rlt['status_auth2'] == '0') {
    //                     $rlt2['Approver Status'] = 'No Action';
    //                     } elseif ($rlt['status_auth1'] == '4' || $rlt['status_auth2'] == '4') {
    //                     $rlt2['Approver Status'] = 'Pending Bucket Approval';
    //                     } */
    //                     if ($rlt['status_auth1'] == '1' || $rlt['status_auth2'] == '1') {
    //                         //$rlt2['Approver Status'] = 'Approved';
    //                         if ($rlt['status_auth1'] == '1') {
    //                             $rlt2['Approver Name'] = $rlt['approver1_name'];
    //                         } else {
    //                             $rlt2['Approver Name'] = $rlt['approver2_name'];
    //                         }
    //                     }
    //                     /* if ($rlt['status_auth1'] == '2' || $rlt['status_auth2'] == '2') {
    //                     $rlt2['Approver Status'] = 'Cancelled';
    //                     } */
    //                     $rlt2['Assign Date'] = "";
    //                     $rlt2['Assign Time'] = "";
    //                     if ($rlt['taxivaxi_assign_time']) {
    //                         $rlt2['Assign Date'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[0]);
    //                         $rlt2['Assign Time'] = mysqli_escape_string($this->db, explode(' ', $rlt['invoice_created'])[1]);
    //                     }
    //                     $rlt2['Zone'] = mysqli_escape_string($this->db, $rlt['zone_name']);
    //                     $rlt2['Group Name'] = mysqli_escape_string($this->db, $rlt['group_name']);
    //                     $rlt2['Subgroup Name'] = mysqli_escape_string($this->db, $rlt['subgroup_name']);
    //                     $rlt2['SPOC Name'] = mysqli_escape_string($this->db, $rlt['user_name']);
    //                     //$rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name']."/".$rlt['room_type_name2'];
    //                     $rlt2['Booking Reason'] = mysqli_escape_string($this->db, $rlt['reason_booking']);
    //                     /* $rlt2['Higher Bucket Requested'] = $rlt['new_bucket_requested'];
    //                     $rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];
    //                     $rlt2['Bucket Request Date'] = "";
    //                     $rlt2['Bucket Request Time'] = "";
    //                     if($rlt['request_bucket_time'])
    //                     {
    //                     $rlt2['Bucket Request Date'] = explode(' ',$rlt['request_bucket_time'])[0];
    //                     $rlt2['Bucket Request Time'] = explode(' ',$rlt['request_bucket_time'])[1];
    //                     }
    //                     $rlt2['Bucket Approved Date'] = "";
    //                     $rlt2['Bucket Approved Time'] = "";
    //                     if($rlt['bucket_approved_time'])
    //                     {
    //                     $rlt2['Bucket Approved Date'] = explode(' ',$rlt['bucket_approved_time'])[0];
    //                     $rlt2['Bucket Approved Time'] = explode(' ',$rlt['bucket_approved_time'])[1];
    //                     } */
    //                     //$rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];
    //                     $rlt2['Room Type'] = mysqli_escape_string($this->db, $rlt['assigned_room_type']);
    //                     $rlt2['Room Occupancy'] = mysqli_escape_string($this->db, $rlt['room_occupancy']);
    //                     $rlt2['Preferred Hotel'] = mysqli_escape_string($this->db, $rlt['preferred_hotel']);
    //                     $rlt2['Assigned Hotel'] = mysqli_escape_string($this->db, $rlt['assigned_hotel']);
    //                     $rlt2['Assigned Hotel Address'] = mysqli_escape_string($this->db, $rlt['assigned_hotel_address']);
    //                     $rlt2['Hotel Contact'] = mysqli_escape_string($this->db, $rlt['hotel_contact']);
    //                     $rlt2['Per Night Price'] = $rlt['total_ex_tax'] / $rlt['days'];
    //                     $rlt2['Total Room Price'] = $rlt['total_ex_tax'];
    //                     $rlt2['Tax On Room'] = $rlt['tax_on_room'];
    //                     $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
    //                     $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
    //                     $rlt2['Service Tax (On Mgmt. Fee)'] = $rlt['taxivaxi_tax_charge'];
    //                     $rlt2['Sub Total'] = $rlt['sub_total'];
    //                     $rlt2['Is Auto Approved'] = 'NA';
    //                     if ($rlt['is_auto_cleared_by_spoc'] == '1') {
    //                         $rlt2['Is Auto Approved'] = 'Yes';
    //                     } elseif ($rlt['is_auto_cleared_by_spoc'] == '0') {
    //                         $rlt2['Is Auto Approved'] = 'No';
    //                     }
    //                     $rlt2['Bill ID'] = $rlt['bill_reference_no'];
    //                     array_push($result, $rlt2);
    //                 }
    //             }
    //             $result = array('access_token' => $token_id, 'Bookings' => $result);
    //             $success = array('success' => "1", "error" => "", "response" => $result);
    //             $this->response($this->json($success), 200);
    //         } else {
    //             $response = array('success' => "0", 'error' => 'No Result Found');
    //             $this->response($this->json($response), 200);
    //         }
    //     } catch (Exception $e) {
    //         $response = array('success' => "0", 'error' => $e->getMessage());
    //         $this->response($this->json($response), 200);
    //     }
    // }
    
    private function getAdminHotelBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
    
        $is_invoice     = isset($this->_request['is_invoice']) ? $this->_request['is_invoice'] : '';
        $invoice_status = isset($this->_request['invoice_status']) ? $this->_request['invoice_status'] : '';
        $group_id       = isset($this->_request['group_id']) ? $this->_request['group_id'] : '';
        $subgroup_id    = isset($this->_request['subgroup_id']) ? $this->_request['subgroup_id'] : '';
        $spoc_id        = isset($this->_request['spoc_id']) ? $this->_request['spoc_id'] : '';
        $from_date      = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
        $to_date        = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
        $date_type      = isset($this->_request['date_type']) ? $this->_request['date_type'] : '';
        $ass_code       = isset($this->_request['ass_code']) ? $this->_request['ass_code'] : '';
    
        /*
         * OPTIONAL PAGINATION
         *
         * Agar frontend page/limit bhejega:
         * page = 1
         * limit = 1000
         *
         * To pagination lagegi.
         *
         * Agar nahi bhejega to purane API ki tarah
         * saare records return honge.
         */
        $page = isset($this->_request['page']) ? (int)$this->_request['page'] : 0;
        $limit = isset($this->_request['limit']) ? (int)$this->_request['limit'] : 0;
    
        if ($page < 0) {
            $page = 0;
        }
    
        if ($limit < 0) {
            $limit = 0;
        }
    
        try {
    
            /*
             * IMPORTANT
             * Database connection UTF-8 me rakho.
             */
            mysqli_set_charset($this->db, 'utf8mb4');
    
            if ($to_date) {
                $to_date .= " 23:59:59";
            }
    
            /*
             * Escape only values jo SQL query me ja rahe hain.
             *
             * Response ke fields par mysqli_escape_string()
             * use nahi karna hai.
             */
            $admin_id_sql = mysqli_real_escape_string($this->db, $admin_id);
            $from_date_sql = mysqli_real_escape_string($this->db, $from_date);
            $to_date_sql = mysqli_real_escape_string($this->db, $to_date);
            $ass_code_sql = mysqli_real_escape_string($this->db, $ass_code);
            $invoice_status_sql = mysqli_real_escape_string($this->db, $invoice_status);
            $group_id_sql = mysqli_real_escape_string($this->db, $group_id);
            $subgroup_id_sql = mysqli_real_escape_string($this->db, $subgroup_id);
            $spoc_id_sql = mysqli_real_escape_string($this->db, $spoc_id);
    
            /*
             * Passenger information pehle booking-wise aggregate kar rahe hain.
             *
             * Isse main query me people_hotel_bookings ki wajah se
             * multiple duplicate booking rows create nahi hongi.
             */
            $query = "
                SELECT
                    b.id,
                    b.billing_entity,
                    b.tr_no,
                    b.zone_name,
                    c.name AS city_name,
                    b.created_type,
    
                    b.reference_no AS booking_id,
                    b.reason_booking,
                    b.from_city,
                    b.city,
                    b.booking_date AS booking_datetime,
                    b.ass_code AS assessment_code,
                    b.status AS booking_status,
                    b.assessment_city,
                    b.tba_update_date,
    
                    b.new_bucket_requested,
                    b.reason_bucket_approval,
                    b.request_bucket_time,
                    b.bucket_approved_time,
    
                    b.auth_reject_reason,
                    b.taxivaxi_reject_reason,
    
                    b.is_tba_booking,
                    b.is_offline,
                    b.daily_breakfast,
                    b.is_ac_room,
    
                    rt.name AS room_type_name,
                    rt2.name AS room_type_name2,
    
                    b.status_spoc,
                    b.status_employee,
                    b.status_auth1,
                    b.status_auth2,
                    b.status_auth_taxivaxi,
    
                    b.auth_accept_time,
                    b.auth_reject_time,
                    b.spoc_cancel_date,
                    b.employee_cancel_date,
    
                    b.taxivaxi_accept_time,
                    b.taxivaxi_reject_time,
                    b.taxivaxi_assign_time,
    
                    b.arrival_datetime,
                    b.dep_datetime,
                    b.days,
    
                    b.assigned_room_type,
                    b.preferred_hotel,
                    b.assigned_hotel,
                    b.assigned_hotel_address,
                    b.hotel_contact,
                    b.room_occupancy,
    
                    g.group_name,
                    ga.name AS approver2_name,
    
                    sg.subgroup_name,
                    sga.name AS approver1_name,
    
                    u.user_name,
                    u.user_cid,
    
                    i.total_ex_tax,
                    i.total,
                    i.tax_on_room,
                    i.service_tax_rate,
                    i.sbc_rate,
                    i.kkc_rate,
                    i.taxivaxi_charge,
                    i.taxivaxi_tax_charge,
                    i.sub_total,
                    i.is_auto_cleared_by_spoc,
                    i.taxivaxi_tax_rate,
    
                    i.created AS invoice_created,
    
                    i.room_igst_rate,
                    i.room_cgst_rate,
                    i.room_sgst_rate,
    
                    i.mgmt_fee_igst_rate,
                    i.mgmt_fee_cgst_rate,
                    i.mgmt_fee_sgst_rate,
    
                    i.mgmt_fee_igst,
                    i.mgmt_fee_cgst,
                    i.mgmt_fee_sgst,
    
                    i.is_cancelled,
                    i.cancellation_charge,
    
                    bill.bill_reference_no,
    
                    passenger.passenger_names,
                    passenger.passenger_contacts,
                    passenger.passenger_details
    
                FROM hotel_bookings AS b
    
                LEFT JOIN room_types AS rt
                    ON b.room_type = rt.id
    
                LEFT JOIN room_types AS rt2
                    ON b.room_type_2 = rt2.id
    
                INNER JOIN users AS u
                    ON u.id = b.user_id
    
                INNER JOIN `groups` AS g
                    ON b.group_id = g.id
    
                INNER JOIN group_authenticater AS ga
                    ON ga.id = g.authenticater_id
    
                INNER JOIN subgroups AS sg
                    ON b.subgroup_id = sg.id
    
                INNER JOIN subgroup_authenticater AS sga
                    ON sga.id = sg.authenticater_id
    
                LEFT JOIN hotel_invoice AS i
                    ON i.booking_id = b.id
    
                LEFT JOIN bills AS bill
                    ON i.bill_id = bill.id
    
                LEFT JOIN hotels AS h
                    ON h.id = b.hotel_id
    
                LEFT JOIN cities AS c
                    ON c.id = h.city_id
    
    
                /* Passenger data booking-wise */
                LEFT JOIN (
    
                    SELECT
                        pb.booking_id,
    
                        GROUP_CONCAT(
                            DISTINCT p.people_name
                            ORDER BY p.people_name
                            SEPARATOR ', '
                        ) AS passenger_names,
    
                        GROUP_CONCAT(
                            DISTINCT p.people_contact
                            ORDER BY p.people_name
                            SEPARATOR ', '
                        ) AS passenger_contacts,
    
                        GROUP_CONCAT(
                            DISTINCT CONCAT(
                                p.people_name,
                                ' (',
                                p.people_cid,
                                ')'
                            )
                            ORDER BY p.people_name
                            SEPARATOR ', '
                        ) AS passenger_details
    
                    FROM people_hotel_bookings AS pb
    
                    LEFT JOIN people AS p
                        ON p.id = pb.people_id
    
                    GROUP BY pb.booking_id
    
                ) AS passenger
                    ON passenger.booking_id = b.id
    
    
                WHERE
                    b.admin_id = '$admin_id_sql'
                    AND b.is_deleted = 0
            ";
    
            /*
             * DATE FILTER
             */
            if ($from_date && $to_date) {
    
                if ($date_type == "booking_date") {
    
                    $query .= "
                        AND b.booking_date
                        BETWEEN '$from_date_sql' AND '$to_date_sql'
                    ";
    
                } else {
    
                    $query .= "
                        AND b.arrival_datetime
                        BETWEEN '$from_date_sql' AND '$to_date_sql'
                    ";
                }
    
            } elseif ($from_date) {
    
                if ($date_type == "booking_date") {
    
                    $query .= "
                        AND b.booking_date
                        BETWEEN '$from_date_sql' AND NOW()
                    ";
    
                } else {
    
                    $query .= "
                        AND b.arrival_datetime
                        BETWEEN '$from_date_sql' AND NOW()
                    ";
                }
            }
    
    
            /*
             * ASSESSMENT CODE FILTER
             */
            if ($ass_code) {
    
                $query .= "
                    AND b.ass_code LIKE '%$ass_code_sql%'
                ";
            }
    
    
            /*
             * GROUP FILTER
             *
             * Aap variables already receive kar rahe the,
             * isliye filters bhi yahan properly use kar diye.
             */
            if ($group_id) {
    
                $query .= "
                    AND b.group_id = '$group_id_sql'
                ";
            }
    
    
            /*
             * SUB GROUP FILTER
             */
            if ($subgroup_id) {
    
                $query .= "
                    AND b.subgroup_id = '$subgroup_id_sql'
                ";
            }
    
    
            /*
             * SPOC FILTER
             *
             * b.user_id SPOC id hai agar aapke system me
             * spoc_id ka mapping user_id se hai.
             */
            if ($spoc_id) {
    
                $query .= "
                    AND b.user_id = '$spoc_id_sql'
                ";
            }
    
    
            /*
             * INVOICE FILTER
             */
            if ($is_invoice == '1') {
    
                if ($invoice_status == '3' || $invoice_status == '7') {
    
                    $query .= "
                        AND b.is_invoice = 1
                        AND i.status IN (3,7)
                    ";
    
                } else {
    
                    $query .= "
                        AND b.is_invoice = 1
                        AND i.status = '$invoice_status_sql'
                    ";
                }
            }
    
    
            /*
             * Passenger data already subquery me GROUP BY hua hai,
             * isliye yahan GROUP BY b.id ki zarurat nahi.
             */
            $query .= "
                ORDER BY b.id ASC
            ";
    
    
            /*
             * OPTIONAL PAGINATION
             */
            if ($page > 0 && $limit > 0) {
    
                /*
                 * Safety limit
                 */
                if ($limit > 5000) {
                    $limit = 5000;
                }
    
                $offset = ($page - 1) * $limit;
    
                $query .= "
                    LIMIT $limit OFFSET $offset
                ";
            }
    
    
            /*
             * EXECUTE QUERY
             */
            $sql = mysqli_query($this->db, $query);
    
            if (!$sql) {
    
                throw new Exception(
                    'MySQL Error: ' . mysqli_error($this->db)
                );
            }
    
    
            if (mysqli_num_rows($sql) > 0) {
    
                $result = array();
    
    
                /*
                 * Helper for date/time.
                 *
                 * explode baar-baar manually karne ki
                 * zarurat nahi.
                 */
                $getDate = function ($value) {
    
                    if (!$value) {
                        return '';
                    }
    
                    $parts = explode(' ', $value);
    
                    return isset($parts[0]) ? $parts[0] : '';
                };
    
    
                $getTime = function ($value) {
    
                    if (!$value) {
                        return '';
                    }
    
                    $parts = explode(' ', $value);
    
                    return isset($parts[1]) ? $parts[1] : '';
                };
    
    
                while ($rlt = mysqli_fetch_assoc($sql)) {
    
                    /*
                     * -----------------------------------------
                     * SPECIAL REPORT
                     * ADMIN 76 / 89
                     * -----------------------------------------
                     */
                    if ($admin_id == '76' || $admin_id == '89') {
    
                        $rlt2 = array();
    
                        $rlt2['Booking ID'] =
                            $rlt['booking_id'];
    
                        $rlt2['Billing Entity'] =
                            $rlt['billing_entity'];
    
    
                        /*
                         * BOOKING STATUS
                         */
                        if (
                            $rlt['booking_status'] == "Pending for Approval" ||
                            $rlt['booking_status'] == "TBA Unassigned | Pending for Approval" ||
                            $rlt['booking_status'] == "Requested Bucket Approved" ||
                            $rlt['booking_status'] == "Pending for Bucket Approval"
                        ) {
    
                            $rlt2['Booking Status'] =
                                "Pending from Client";
    
                        } elseif (
                            $rlt['booking_status'] == "Approved" ||
                            $rlt['booking_status'] == "TBA | Approved" ||
                            $rlt['booking_status'] == "Accepted By TaxiVaxi" ||
                            $rlt['booking_status'] == "Accepted By Vendor"
                        ) {
    
                            $rlt2['Booking Status'] =
                                "Pending from Vendor";
    
                        } elseif (
                            $rlt['booking_status'] == "Rejected By Approver" ||
                            $rlt['booking_status'] == "Cancelled By Employee" ||
                            $rlt['booking_status'] == "Cancelled By SPOC" ||
                            $rlt['booking_status'] == "Rejected By Approver 1" ||
                            $rlt['booking_status'] == "Rejected By Approver 2"
                        ) {
    
                            $rlt2['Booking Status'] =
                                "Cancelled by Client";
    
                        } elseif (
                            $rlt['booking_status'] == "Rejected By TaxiVaxi" ||
                            $rlt['booking_status'] == "Rejected By Vendor"
                        ) {
    
                            $rlt2['Booking Status'] =
                                "Cancelled by Vendor";
    
                        } elseif (
                            $rlt['booking_status'] == "Invoice Cancelled"
                        ) {
    
                            $rlt2['Booking Status'] =
                                "Invoice Cancelled";
    
                        } else {
    
                            $rlt2['Booking Status'] =
                                "Assigned";
                        }
    
    
                        $rlt2['Booking Date'] =
                            $getDate($rlt['booking_datetime']);
    
                        $rlt2['Project Code'] =
                            $rlt['assessment_code'];
    
                        $rlt2['City'] =
                            $rlt['city_name'];
    
                        $rlt2['SPOC Name'] =
                            $rlt['user_name'];
    
                        $rlt2['Passenger Names'] =
                            $rlt['passenger_names'];
    
                        $rlt2['Passenger Contacts'] =
                            $rlt['passenger_contacts'];
    
                        $rlt2['Hotel Name'] =
                            $rlt['assigned_hotel'];
    
                        $rlt2['Check IN Date'] =
                            $getDate($rlt['arrival_datetime']);
    
                        $rlt2['Check IN Time'] =
                            $getTime($rlt['arrival_datetime']);
    
                        $rlt2['Check OUT Date'] =
                            $getDate($rlt['dep_datetime']);
    
                        $rlt2['Check OUT Time'] =
                            $getTime($rlt['dep_datetime']);
    
    
                        /*
                         * CREATED BY
                         */
                        $rlt2['Created By'] = '';
    
                        if (
                            $rlt['created_type'] == 'spoc' ||
                            $rlt['created_type'] == 'Spoc (online)'
                        ) {
    
                            $rlt2['Created By'] =
                                $rlt['user_name'];
    
                        } elseif (
                            $rlt['created_type'] == 'Employee (online)' ||
                            $rlt['created_type'] == 'Employee' ||
                            $rlt['created_type'] == 'employee'
                        ) {
    
                            /*
                             * Purane code me $passenger_names
                             * undefined tha.
                             *
                             * Ab query ka passenger_names use kar rahe hain.
                             */
                            $rlt2['Created By'] =
                                $rlt['passenger_names'];
    
                        } elseif (
                            $rlt['created_type'] == 'Taxivaxi'
                        ) {
    
                            $rlt2['Created By'] =
                                'Taxivaxi Agent';
    
                        } elseif (
                            $rlt['created_type'] == 'Cotrav'
                        ) {
    
                            $rlt2['Created By'] =
                                'Cotrav Agent';
                        }
    
    
                        $rlt2['Nights'] =
                            $rlt['days'];
    
    
                        /*
                         * DIVISION BY ZERO PROTECTION
                         */
                        if (
                            !empty($rlt['days']) &&
                            (float)$rlt['days'] > 0
                        ) {
    
                            $rlt2['Per Night Price'] =
                                (float)$rlt['total_ex_tax'] /
                                (float)$rlt['days'];
    
                        } else {
    
                            $rlt2['Per Night Price'] = 0;
                        }
    
    
                        /*
                         * CANCELLED INVOICE
                         */
                        if ($rlt['is_cancelled'] == '1') {
    
                            $rlt2['Sub Total Amount'] = '';
    
                            $rlt2['Cancellation Charge'] =
                                $rlt['cancellation_charge'];
    
                            $rlt2['Management Fee'] =
                                $rlt['taxivaxi_charge'];
    
                            $base_amount =
                                (float)$rlt['cancellation_charge'] +
                                (float)$rlt['taxivaxi_charge'];
    
                        } else {
    
                            $rlt2['Sub Total Amount'] =
                                $rlt['total_ex_tax'];
    
                            $rlt2['Cancellation Charge'] = '';
    
                            $rlt2['Management Fee'] =
                                $rlt['taxivaxi_charge'];
    
                            $base_amount =
                                (float)$rlt['total_ex_tax'] +
                                (float)$rlt['taxivaxi_charge'];
                        }
    
    
                        $rlt2['Base Amount: Hotel Amount + Management Fee'] =
                            $base_amount;
    
                        $gst = $base_amount * 0.18;
    
                        $rlt2['GST @ 18%'] =
                            $gst;
    
                        $rlt2['Total Amount'] =
                            $base_amount + $gst;
    
                        $rlt2['Remark'] = '';
    
    
                        $result[] = $rlt2;
    
                        continue;
                    }
    
    
                    /*
                     * -----------------------------------------
                     * NORMAL HOTEL REPORT
                     * -----------------------------------------
                     */
    
                    $rlt2 = array();
    
                    $rlt2['Booking ID'] =
                        $rlt['booking_id'];
    
                    $rlt2['Billing Entity'] =
                        $rlt['billing_entity'];
    
                    $rlt2['Travel request Code'] =
                        $rlt['tr_no'];
    
                    $rlt2['Assessment Code'] =
                        $rlt['assessment_code'];
    
                    $rlt2['Assessment City'] =
                        $rlt['assessment_city'];
    
                    $rlt2['Zone'] =
                        $rlt['zone_name'];
    
                    $rlt2['Group Name'] =
                        $rlt['group_name'];
    
                    $rlt2['Subgroup Name'] =
                        $rlt['subgroup_name'];
    
                    $rlt2['From City'] =
                        $rlt['from_city'];
    
                    $rlt2['To City'] =
                        $rlt['city'];
    
                    $rlt2['SPOC Name'] =
                        $rlt['user_name'];
    
    
                    /*
                     * BOOKING DATE / TIME
                     */
                    $rlt2['Booking Date'] =
                        $getDate($rlt['booking_datetime']);
    
                    $rlt2['Booking Time'] =
                        $getTime($rlt['booking_datetime']);
    
    
                    /*
                     * APPROVAL DETAILS
                     */
                    $rlt2['Approver Name'] = '';
                    $rlt2['Approved By'] = '';
                    $rlt2['Approved Date'] = '';
                    $rlt2['Approved Time'] = '';
    
                    if ($rlt['auth_accept_time']) {
    
                        $rlt2['Approved Date'] =
                            $getDate($rlt['auth_accept_time']);
    
                        $rlt2['Approved Time'] =
                            $getTime($rlt['auth_accept_time']);
    
                        if ($rlt['status_auth1'] == '1') {
    
                            $rlt2['Approved By'] =
                                $rlt['subgroup_name'];
    
                            $rlt2['Approver Name'] =
                                $rlt['approver1_name'];
    
                        } elseif ($rlt['status_auth2'] == '1') {
    
                            $rlt2['Approved By'] =
                                $rlt['group_name'];
    
                            $rlt2['Approver Name'] =
                                $rlt['approver2_name'];
                        }
                    }
    
    
                    /*
                     * TBA
                     */
                    $rlt2['TBA Update Date'] =
                        $getDate($rlt['tba_update_date']);
    
                    $rlt2['TBA Update Time'] =
                        $getTime($rlt['tba_update_date']);
    
    
                    /*
                     * HOTEL
                     */
                    $rlt2['Preferred Hotel'] =
                        $rlt['preferred_hotel'];
    
                    $rlt2['Assigned Hotel'] =
                        $rlt['assigned_hotel'];
    
                    $rlt2['Assigned Hotel Address'] =
                        $rlt['assigned_hotel_address'];
    
                    $rlt2['Hotel Contact'] =
                        $rlt['hotel_contact'];
    
    
                    /*
                     * ASSIGN DATE
                     */
                    $rlt2['Assign Date'] = '';
                    $rlt2['Assign Time'] = '';
    
                    if ($rlt['taxivaxi_assign_time']) {
    
                        /*
                         * Aapke purane code me condition
                         * taxivaxi_assign_time par thi lekin
                         * value invoice_created ki li ja rahi thi.
                         *
                         * Same behaviour preserve kiya hai.
                         */
                        $rlt2['Assign Date'] =
                            $getDate($rlt['invoice_created']);
    
                        $rlt2['Assign Time'] =
                            $getTime($rlt['invoice_created']);
                    }
    
    
                    /*
                     * PASSENGERS
                     */
                    $rlt2['Employees Name'] =
                        $rlt['passenger_details'];
    
                    $rlt2['No. of Persons'] =
                        ($rlt['room_occupancy'] == 'Single')
                        ? '1'
                        : '2';
    
    
                    /*
                     * CREATED BY
                     */
                    $rlt2['Created By'] = '';
    
                    if (
                        $rlt['created_type'] == 'spoc' ||
                        $rlt['created_type'] == 'Spoc (online)'
                    ) {
    
                        $rlt2['Created By'] =
                            $rlt['user_name'];
    
                    } elseif (
                        $rlt['created_type'] == 'Employee (online)' ||
                        $rlt['created_type'] == 'Employee' ||
                        $rlt['created_type'] == 'employee'
                    ) {
    
                        $rlt2['Created By'] =
                            $rlt['passenger_details'];
    
                    } elseif (
                        $rlt['created_type'] == 'Taxivaxi'
                    ) {
    
                        $rlt2['Created By'] =
                            'Taxivaxi Agent';
    
                    } elseif (
                        $rlt['created_type'] == 'Cotrav'
                    ) {
    
                        $rlt2['Created By'] =
                            'Cotrav Agent';
                    }
    
    
                    /*
                     * CHECK-IN / CHECK-OUT
                     */
                    $rlt2['Check IN Date'] =
                        $getDate($rlt['arrival_datetime']);
    
                    $rlt2['Check IN Time'] =
                        $getTime($rlt['arrival_datetime']);
    
                    $rlt2['Check OUT Date'] =
                        $getDate($rlt['dep_datetime']);
    
                    $rlt2['Check OUT Time'] =
                        $getTime($rlt['dep_datetime']);
    
    
                    /*
                     * BOOKING REASON
                     */
                    $rlt2['Booking Reason'] =
                        $rlt['reason_booking'];
    
    
                    /*
                     * REJECTION
                     */
                    $rlt2['Rejected By'] = '';
                    $rlt2['Reject Reason'] = '';
                    $rlt2['Reject Date'] = '';
                    $rlt2['Reject Time'] = '';
    
                    if ($rlt['auth_reject_time']) {
    
                        $rlt2['Reject Date'] =
                            $getDate($rlt['auth_reject_time']);
    
                        $rlt2['Reject Time'] =
                            $getTime($rlt['auth_reject_time']);
                    }
    
    
                    if (
                        $rlt['status_auth1'] == '2' ||
                        $rlt['status_auth2'] == '2'
                    ) {
    
                        if ($rlt['status_auth1'] == '2') {
    
                            $rlt2['Rejected By'] =
                                $rlt['approver1_name'];
    
                        } else {
    
                            $rlt2['Rejected By'] =
                                $rlt['approver2_name'];
                        }
    
                        $rlt2['Reject Reason'] =
                            $rlt['auth_reject_reason'];
    
                    } elseif (
                        $rlt['status_auth_taxivaxi'] == '2'
                    ) {
    
                        $rlt2['Rejected By'] =
                            'TaxiVaxi';
    
                        $rlt2['Reject Date'] =
                            $getDate($rlt['taxivaxi_reject_time']);
    
                        $rlt2['Reject Time'] =
                            $getTime($rlt['taxivaxi_reject_time']);
    
                        $rlt2['Reject Reason'] =
                            $rlt['taxivaxi_reject_reason'];
                    }
    
    
                    /*
                     * CURRENT STATUS
                     */
                    $rlt2['Current Booking Status'] =
                        $rlt['booking_status'];
    
    
                    /*
                     * ROOM INFO
                     */
                    $rlt2['No. of Nights'] =
                        $rlt['days'];
    
                    $rlt2['Room Type'] =
                        $rlt['assigned_room_type'];
    
                    $rlt2['Room Occupancy'] =
                        $rlt['room_occupancy'];
    
    
                    /*
                     * PRICING
                     */
                    if (
                        !empty($rlt['days']) &&
                        (float)$rlt['days'] > 0
                    ) {
    
                        $rlt2['Per Night Price'] =
                            (float)$rlt['total_ex_tax'] /
                            (float)$rlt['days'];
    
                    } else {
    
                        $rlt2['Per Night Price'] = 0;
                    }
    
    
                    $rlt2['Total Room Price'] =
                        $rlt['total_ex_tax'];
    
                    $rlt2['Tax On Room'] =
                        $rlt['tax_on_room'];
    
                    $rlt2['Cancellation Charge'] =
                        $rlt['cancellation_charge'];
    
                    $rlt2['Management Fee'] =
                        $rlt['taxivaxi_charge'];
    
                    $rlt2['Service Tax (On Mgmt. Fee)'] =
                        $rlt['taxivaxi_tax_charge'];
    
                    $rlt2['Sub Total'] =
                        $rlt['sub_total'];
    
    
                    /*
                     * AUTO APPROVED
                     */
                    $rlt2['Is Auto Approved'] = 'NA';
    
                    if ($rlt['is_auto_cleared_by_spoc'] == '1') {
    
                        $rlt2['Is Auto Approved'] = 'Yes';
    
                    } elseif (
                        $rlt['is_auto_cleared_by_spoc'] == '0'
                    ) {
    
                        $rlt2['Is Auto Approved'] = 'No';
                    }
    
    
                    /*
                     * BILL
                     */
                    $rlt2['Bill ID'] =
                        $rlt['bill_reference_no'];
    
    
                    /*
                     * TBA / OFFLINE
                     */
                    $rlt2['Is TBA Booking'] =
                        ($rlt['is_tba_booking'] == '1')
                        ? 'Yes'
                        : 'No';
    
                    $rlt2['Is Offline Booking'] =
                        ($rlt['is_offline'] == '1')
                        ? 'Yes'
                        : 'No';
    
    
                    /*
                     * BREAKFAST
                     */
                    $rlt2['Daily Breakfast'] =
                        $rlt['daily_breakfast'];
    
    
                    /*
                     * AC ROOM
                     */
                    $rlt2['Is Room AC'] =
                        ($rlt['is_ac_room'] == '1')
                        ? 'Yes'
                        : 'No';
    
    
                    $result[] = $rlt2;
                }
    
    
                /*
                 * FINAL RESPONSE
                 */
                $response_result = array(
                    'access_token' => $token_id,
                    'Bookings' => $result
                );
    
    
                /*
                 * Pagination info only when pagination used
                 */
                if ($page > 0 && $limit > 0) {
    
                    $response_result['page'] = $page;
                    $response_result['limit'] = $limit;
                    $response_result['returned_records'] = count($result);
                }
    
    
                $success = array(
                    'success' => "1",
                    'error' => "",
                    'response' => $response_result
                );
    
    
                /*
                 * IMPORTANT:
                 *
                 * JSON_INVALID_UTF8_SUBSTITUTE ki wajah se
                 * agar database me purana invalid UTF-8 character
                 * ho to poori API fail nahi hogi.
                 */
                $json = json_encode(
                    $success,
                    JSON_UNESCAPED_UNICODE |
                    JSON_INVALID_UTF8_SUBSTITUTE
                );
    
    
                if ($json === false) {
    
                    throw new Exception(
                        'JSON Error: ' . json_last_error_msg()
                    );
                }
    
    
                $this->response($json, 200);
    
    
            } else {
    
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found'
                );
    
    
                $json = json_encode(
                    $response,
                    JSON_UNESCAPED_UNICODE |
                    JSON_INVALID_UTF8_SUBSTITUTE
                );
    
    
                $this->response($json, 200);
            }
    
    
        } catch (Exception $e) {
    
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
    
    
            $json = json_encode(
                $response,
                JSON_UNESCAPED_UNICODE |
                JSON_INVALID_UTF8_SUBSTITUTE
            );
    
    
            $this->response($json, 200);
        }
    }

    private function getVendorInvoiceReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'] . " 23:59:59";
        $hotel_id = $this->_request['hotel_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $admin_id = $this->_request['admin_id'];
        $date_type = $this->_request['date_type'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }
        /* if(strtotime($from_date) < strtotime('2017-10-01'))
        {
        $response = array('success' => "0", 'error' => 'Report Available Only After 1st Oct 2017. Please contact Admin for previous dates report.');
        $this->response($this->json($response),200);
        } */
        $query = "SELECT b.id,taa.username `assigned_by`,b.hotel_type, b.booking_email, b.auth_accept_time, b.checkout_acknowledge_mail, b.reference_no, b.ass_code, b.tr_no, b.city, b.tba_update_date, b.taxivaxi_assign_time, "
            . "b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.portal_used, b.assigned_hotel_address, b.hotel_contact, b.assigned_room_type, "
            . "b.room_occupancy, b.days, b.voucher_number, b.agent_id, b.daily_breakfast, b.is_ac_room, b.booking_date, u.user_name, i.vendor_gst_id, "
            . "i.vendor_bill_no, i.vendor_bill_date, i.is_vendor_gst_applicable, i.vendor_tax_amount,i.vendor_taxable_amount, i.vendor_non_taxable_amount, "
            . "i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.total_ex_tax, i.total, i.tax_on_room, i.taxivaxi_charge, "
            . "i.taxivaxi_tax_charge, i.paid_by_taxivaxi, i.created `invoice_created`, i.seller_voucher, i.hotel_voucher, i.commission_earned, i.sub_total, "
            . "bills.bill_reference_no, bills.created_at `bill_date`, b.billing_entity, a.corporate_name, "
            . "i.is_cancelled, i.cancellation_charge, i.cancellation_paid_by_taxivaxi, i.cancellation_fee_igst, "
            . "b.status `booking_status`, tac.username `created_by`, b.is_prepaid_booking,b.last_reject_date as reject_time,b.last_reject_reason as reject_reason  "
            . "FROM hotel_bookings `b` "
            . "INNER JOIN admins `a` ON b.admin_id = a.id "
            . "LEFT JOIN hotel_invoice `i` on b.id = i.booking_id "
            . "LEFT JOIN taxivaxi_admins `tac` ON tac.id = b.taxivaxi_user_id "
            . "LEFT JOIN taxivaxi_admins `taa` ON b.last_assigned_by = taa.id "
            . "INNER JOIN users `u` on b.user_id = u.id "
            . "LEFT JOIN bills on bills.id = i.bill_id "
            . "WHERE b.status_auth_taxivaxi != 2  and b.is_deleted = 0 AND i.status != 8";
        if ($date_type == 'booking_date') {
            $query .= " AND b.booking_date between '$from_date' and '$to_date'";
        } elseif ($date_type == 'checkin_date') {
            $query .= " AND b.arrival_datetime between '$from_date' and '$to_date'";
        } else {
            $query .= " AND b.dep_datetime between '$from_date' and '$to_date'";
        }
        if ($hotel_id != 'all') {
            $query .= " AND b.hotel_id = '$hotel_id'";
        }
        if ($admin_id != 'all') {
            $query .= " AND b.admin_id = '$admin_id'";
        }
        $query .= " ORDER BY b.id";
        //$response = array('success' => "0", 'error' => $query);
        //$this->response($this->json($response), 200);
        $sql = mysqli_query($this->db, $query);
        $result = array();
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $booking_id = $rlt['id'];
            $rlt2['Booking ID'] = $rlt['reference_no'];
            $rlt2['Client Name'] = $rlt['corporate_name'];
            $rlt2['Billing Entity'] = $rlt['billing_entity'];
            $rlt2['Booking Status'] = $rlt['booking_status'];
            if($rlt['is_cancelled'] == '1')
                $rlt2['Booking Status'] = 'Invoice Cancelled';
            if($rlt['created_by'])
                $rlt2['Created By'] = $rlt['created_by'];
            else
                $rlt2['Created By'] = 'SPOC';
            if($rlt['assigned_by'])
                $rlt2['Assigned By'] = $rlt['assigned_by'];
            else
                $rlt2['Assigned By'] = '';
            //$rlt2['TaxiVaxi SPOC'] = $rlt['assigned_by'];
            $rlt2['Booking Date'] = explode(' ', $rlt['auth_accept_time'])[0];
            $rlt2['Booking Time'] = explode(' ', $rlt['auth_accept_time'])[1];
            $rlt2['TBA Update Date'] = explode(' ', $rlt['tba_update_date'])[0];
            $rlt2['TBA Update  Time'] = explode(' ', $rlt['tba_update_date'])[1];
            $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
            $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
            $rlt2['Project Code'] = $rlt['ass_code'];
            $rlt2['BTA Code'] = $rlt['tr_no'];
            $rlt2['Booking Email'] = $rlt['booking_email'];
            $rlt2['Checkout Acknowledge Email'] = $rlt['checkout_acknowledge_mail'];
            $rlt2['City'] = $rlt['city'];
            $rlt2['SPOC Name'] = $rlt['user_name'];
            $rlt2['Passenger IDs'] = '';
            $rlt2['Passenger Names'] = '';
            $rlt2['Passenger Emails'] = '';
            $rlt2['Passenger Contacts'] = '';
            $rlt2['Hotel Name'] = $rlt['assigned_hotel'];
            $rlt2['Hotel Contact'] = " ".$rlt['hotel_contact'];
            $rlt2['Hotel Address'] = $rlt['assigned_hotel_address'];
            $rlt2['Hotel Type'] = $rlt['hotel_type'];
            $rlt2['Room Type'] = $rlt['assigned_room_type'];
            $rlt2['Room Occupancy'] = $rlt['room_occupancy'];
            $rlt2['Daily Breakfast'] = $rlt['daily_breakfast'];
            $rlt2['Is AC Room'] = 'No';
            if ($rlt['is_ac_room'] == '1') {
                $rlt2['Is AC Room'] = 'Yes';
            }
            $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
            $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];
            $rlt2['Check-Out Date'] = explode(' ', $rlt['dep_datetime'])[0];
            $rlt2['Check-Out Time'] = explode(' ', $rlt['dep_datetime'])[1];
            $rlt2['Nights'] = $rlt['days'];
            $rlt2['Portal Used'] = $rlt['portal_used'];
            $rlt2['Voucher No.'] = $rlt['voucher_number'];
            $rlt2['Agent Booking ID'] = $rlt['agent_id'];
            $rlt2['Cancellation Date'] = $rlt['reject_time'];
            $rlt2['Cancellation Reason'] = $rlt['reject_reason'];
            $rlt2['Per Night Price'] = round($rlt['total_ex_tax'] / $rlt['days'], 2);
            $rlt2['Room Price'] = $rlt['total_ex_tax'];
            $rlt2['Tax On Room Price'] = $rlt['tax_on_room'];
            $rlt2['Total Room Price'] = $rlt['total'];
            $rlt2['Cancellation Charge'] = '';
            if ($rlt['is_cancelled'] == '1') {
                $rlt2['Cancellation Charge'] = $rlt['cancellation_charge'];
            }
            $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
            $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
            $rlt2['Total Client Price'] = $rlt['sub_total'];
            $rlt2['Vendor Per Night Price'] = round($rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'], 2);
            $rlt2['Vendor Room Nights'] = $rlt['vendor_room_nights'];
            $rlt2['Total Vendor Amount'] = $rlt['paid_by_taxivaxi'];
            $rlt2['Total Amount Paid'] = '0';
            $rlt2['Balance Amount'] = $rlt['paid_by_taxivaxi'];
            $rlt2['Is Prepaid'] = $rlt['is_prepaid_booking'] ? 'Yes': 'No';
            /*$rlt2['Vendor Taxable Amount'] = '';
            $rlt2['Vendor Non Taxable Amount'] = ''; //From 19-02-2018 15:00
            $rlt2['Vendor GST Amount'] = '';*/
            $rlt2['Is Vendor GST Applicable'] = 'No';
            if ($rlt['is_vendor_gst_applicable'] == '1') {
                $rlt2['Is Vendor GST Applicable'] = 'Yes';
            }
            $rlt2['Taxable Amount'] = '0.00';
            $rlt2['GST Amount'] = '0.00';
            if ($rlt['is_vendor_gst_applicable'] == '1') 
            {
                if($rlt['dep_datetime'] >= '2025-09-22'){
                    if($rlt2['Vendor Per Night Price'] > 7875){
                        $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                    }else{
                        $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                    }
                 }else{
                    if($rlt2['Vendor Per Night Price'] > 8400){
                        $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                    }else{
                        $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                    }
                 }
                $rlt2['Taxable Amount'] = $taxable_amount;  
                $rlt2['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            }
            else
            {
                $rlt2['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
                $rlt2['GST Amount'] = '0.00';
            }
            $rlt2['Commission Earned'] = $rlt['commission_earned'];
            $amount_paid = '';
            $payment_date = '';
            $payment_receipt = '';
            $total_amount_paid = 0;
            $query_p = "SELECT amount_paid, payment_date, voucher from hotel_payment_requests WHERE booking_id = '$booking_id'";     
            $sql_p = mysqli_query($this->db, $query_p);
            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                $amount_paid .= $rlt_p['amount_paid'] . ", ";
                $total_amount_paid += $rlt_p['amount_paid'];
                $payment_date .= $rlt_p['payment_date'] . ", ";
                $payment_receipt .= $rlt_p['voucher']. ", ";
            }
            $rlt2['Total Amount Paid'] = round($total_amount_paid,2);
            $rlt2['Balance Amount'] = round($rlt['paid_by_taxivaxi'] - $total_amount_paid,2);
            if($rlt['is_prepaid_booking'] == '1')
            {
                $rlt2['Total Amount Paid'] = number_format($rlt['paid_by_taxivaxi'],2);
                $rlt2['Balance Amount'] = number_format(0,2);
            }
            $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");
            $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");
            $rlt2['Payment Receipts'] = rtrim($payment_receipt,", ");
            /*$rlt2['Vendor Amount Paid To'] = $rlt['vendor_amount_paid_to'];
            $rlt2['Vendor GST Paid To'] = $rlt['vendor_tax_paid_to'];
            $rlt2['Vendor Bill Date'] = date('d-m-Y', strtotime($rlt['vendor_bill_date']));
            $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
            $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
            $rlt2['HSN/SAC Code'] = $rlt['sac_code'];*/
            $rlt2['Invoice Created'] = $rlt['invoice_created'];
            $rlt2['Bill ID'] = $rlt['bill_reference_no'];
            $rlt2['Bill Date'] = date('d-m-Y', strtotime($rlt['bill_date']));
            $sql_p = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
            if (mysqli_num_rows($sql_p) > 0) 
            {
                while($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))
                {
                    $rlt2['Passenger IDs'] .= $rlt_p['people_cid'].", ";
                    $rlt2['Passenger Names'] .= $rlt_p['people_name'].", ";
                    $rlt2['Passenger Emails'] .= $rlt_p['people_email'].", ";
                    $rlt2['Passenger Contacts'] .= $rlt_p['people_contact'].", ";
                }
            }
            $rlt2['Passenger IDs'] = rtrim($rlt2['Passenger IDs'], ', ');
            $rlt2['Passenger Names'] = rtrim($rlt2['Passenger Names'], ', ');
            $rlt2['Passenger Emails'] = rtrim($rlt2['Passenger Emails'], ', ');
            $rlt2['Passenger Contacts'] = rtrim($rlt2['Passenger Contacts'], ', ');
            array_push($result, $rlt2);
        }
        try {
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'BillData' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getSpocHotelBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);
        $is_invoice = $this->_request['is_invoice'];
        $invoice_status = $this->_request['invoice_status'];
        $group_id = $this->_request['group_id'];
        $subgroup_id = $this->_request['subgroup_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        if ($to_date) {
            $to_date = $to_date . " 23:59:59";
        }
        $date_type = $this->_request['date_type'];
        try {
            $query = "SELECT b.id,
					b.reference_no as booking_id,b.reason_booking,b.from_city,b.city,b.booking_date `booking_datetime`,b.ass_code `assessment_code`,b.status `booking_status`,b.assessment_city,
					b.new_bucket_requested, b.reason_bucket_approval, b.request_bucket_time, b.bucket_approved_time,
					rt.name `room_type_name`, rt2.name `room_type_name2`,
					b.status_spoc,b.status_employee,b.status_auth1,b.status_auth2,b.status_auth_taxivaxi,b.auth_accept_time,b.auth_reject_time,b.spoc_cancel_date,b.employee_cancel_date,b.taxivaxi_accept_time,b.taxivaxi_reject_time,b.taxivaxi_assign_time,b.arrival_datetime,b.dep_datetime,b.days,b.assigned_room_type,b.preferred_hotel,b.assigned_hotel,b.assigned_hotel_address,b.room_occupancy,g.group_name,g.zone_name,ga.name `approver2_name`,
					sg.subgroup_name,sga.name `approver1_name`,u.user_name,u.user_cid,i.total,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total,i.is_auto_cleared_by_spoc, bill.bill_reference_no
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					left join room_types `rt2` on b.room_type_2 = rt2.id
					INNER join users `u` on u.id = b.user_id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
					left join hotel_invoice i on i.booking_id = b.id
					left join bills `bill` on i.bill_id = bill.id
					where b.user_id = '$spoc_id' and b.is_deleted = 0 ";
            if ($from_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.booking_date between '$from_date' and now()";
                } else {
                    $query .= " and b.arrival_datetime between '$from_date' and now()";
                }
            }
            if ($from_date && $to_date) {
                if ($date_type == "booking_date") {
                    $query .= " and b.booking_date between '$from_date' and '$to_date'";
                } else {
                    $query .= " and b.arrival_datetime between '$from_date' and '$to_date'";
                }
            }
            if ($is_invoice) {
                $query .= " and b.is_invoice = 1 and i.status = '$invoice_status'";
            }
            $query .= " order by b.id asc";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt2 = array();
                    $rlt2['Booking ID'] = $rlt['booking_id'];
                    $rlt2['Assessment Code'] = $rlt['assessment_code'];
                    $rlt2['Assessment City'] = $rlt['assessment_city'];
                    $rlt2['Booking Remarks'] = $rlt['reason_booking'];
                    $rlt2['From City'] = $rlt['from_city'];
                    $rlt2['Booking City/Area'] = $rlt['city'];
                    $rlt2['Booking Date'] = explode(' ', $rlt['booking_datetime'])[0];
                    $rlt2['Booking Time'] = explode(' ', $rlt['booking_datetime'])[1];
                    $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                    $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];
                    $rlt2['Check OUT Date'] = explode(' ', $rlt['dep_datetime'])[0];
                    $rlt2['Check OUT Time'] = explode(' ', $rlt['dep_datetime'])[1];
                    $rlt2['No. of Nights'] = $rlt['days'];
                    $rlt2['Booking Status'] = $rlt['booking_status'];
                    $rlt2['SPOC Cancel Date'] = "";
                    $rlt2['SPOC Cancel Time'] = "";
                    if ($rlt['spoc_cancel_date']) {
                        $rlt2['SPOC Cancel Date'] = explode(' ', $rlt['spoc_cancel_date'])[0];
                        $rlt2['SPOC Cancel Time'] = explode(' ', $rlt['spoc_cancel_date'])[1];
                    }
                    $rlt2['Employee Cancel Date'] = "";
                    $rlt2['Employee Cancel Time'] = "";
                    if ($rlt['employee_cancel_date']) {
                        $rlt2['Employee Cancel Date'] = explode(' ', $rlt['employee_cancel_date'])[0];
                        $rlt2['Employee Cancel Time'] = explode(' ', $rlt['employee_cancel_date'])[1];
                    }
                    $rlt2['Approver1 Name'] = $rlt['approver1_name'];
                    $rlt2['Approver2 Name'] = $rlt['approver2_name'];
                    $rlt2['Approved Date'] = "";
                    $rlt2['Approved Time'] = "";
                    $rlt2['Reject Date'] = "";
                    $rlt2['Reject Time'] = "";
                    if ($rlt['auth_accept_time']) {
                        $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                        $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                    }
                    if ($rlt['auth_reject_time']) {
                        $rlt2['Reject Date'] = explode(' ', $rlt['auth_reject_time'])[0];
                        $rlt2['Reject Time'] = explode(' ', $rlt['auth_reject_time'])[1];
                    }
                    $rlt2['Assign Date'] = "";
                    $rlt2['Assign Time'] = "";
                    if ($rlt['taxivaxi_assign_time']) {
                        $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                        $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                    }
                    $rlt2['Zone'] = $rlt['zone_name'];
                    $rlt2['Group Name'] = $rlt['group_name'];
                    $rlt2['Subgroup Name'] = $rlt['subgroup_name'];
                    $rlt2['SPOC Name'] = $rlt['user_name'];
                    $booking_id = $rlt['id'];
                    $passenger_names = '';
                    $sql3 = mysqli_query($this->db, "SELECT p.people_name from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $passenger_names .= $rlt3['people_name'] . ", ";
                    }
                    $passenger_names = rtrim($passenger_names, ", ");
                    $rlt2['Passengers'] = $passenger_names;
                    $rlt2['Room Requested (By SPOC)'] = $rlt['room_type_name'] . "/" . $rlt['room_type_name2'];
                    $rlt2['Higher Bucket Requested (By TaxiVaxi)'] = $rlt['new_bucket_requested'];
                    $rlt2['Reason for Higher Bucket'] = $rlt['reason_bucket_approval'];
                    $rlt2['SPOC Comment'] = $rlt['reason_booking'];
                    $rlt2['Bucket Request Date'] = "";
                    $rlt2['Bucket Request Time'] = "";
                    if ($rlt['request_bucket_time']) {
                        $rlt2['Bucket Request Date'] = explode(' ', $rlt['request_bucket_time'])[0];
                        $rlt2['Bucket Request Time'] = explode(' ', $rlt['request_bucket_time'])[1];
                    }
                    $rlt2['Bucket Approved Date'] = "";
                    $rlt2['Bucket Approved Time'] = "";
                    if ($rlt['bucket_approved_time']) {
                        $rlt2['Bucket Approved Date'] = explode(' ', $rlt['bucket_approved_time'])[0];
                        $rlt2['Bucket Approved Time'] = explode(' ', $rlt['bucket_approved_time'])[1];
                    }
                    //$rlt2['Bucket Approved Time'] = $rlt['bucket_approved_time'];
                    $rlt2['Room Type Allocated'] = $rlt['assigned_room_type'];
                    $rlt2['Room Occupancy'] = $rlt['room_occupancy'];
                    $rlt2['Preferred Hotel'] = $rlt['preferred_hotel'];
                    $rlt2['Assigned Hotel'] = $rlt['assigned_hotel'];
                    $rlt2['Assigned Hotel Address'] = $rlt['assigned_hotel_address'];
                    array_push($result, $rlt2);
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function downloadHotelBookingReport()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_type = $this->_request['booking_type'];
        $filter_by = $this->_request['filter_by'];
        $download_from_date = $this->_request['download_from_date'];
        $download_to_date = $this->_request['download_to_date'];
        $booking_company_id = $this->_request['booking_company_id'];
        $booking_status = $this->_request['booking_status'];
        $invoice_id = $this->_request['invoice_id'];
        $assessment_code = $this->_request['assessment_code'];
        $download_from_date = explode(' ', $download_from_date)[0];
        $download_to_date = explode(' ', $download_to_date)[0];
        $download_from_date = $download_from_date . " 00:00";
        $download_to_date = $download_to_date . " 23:59";
        if (empty($booking_type)) {
            $booking_type = "1";
        }
        if (empty($invoice_id)) {
            switch ($booking_type) {
                case '1': //Active (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.ass_code != 'UPPOCONRCT270119'  and b.is_deleted = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
                case '10': //Active (Unassigned) - UP Police
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.ass_code = 'UPPOCONRCT270119'  and b.is_deleted = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
                case '4': //Archived Assigned
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1  and b.is_deleted = 0 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 ";
                        break;
                    }
                case '3': //Archived Unassigned
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1  and b.is_deleted = 0 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  ";
                        break;
                    }
                case '5': //Cancelled /Rejected
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        left JOIN cities `c` ON b.city_id=c.id 
                        left JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2  and b.is_deleted = 0  ";
                        break;
                    }
                case '2': //Active (Assigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1  and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3  and b.is_deleted = 0 and b.dep_datetime > NOW() ";
                        break;
                    }
                case '6': // Today's Check-ins
                    {
                        $cur_date = date('Y-m-d');
                        $next_date = date('Y-m-d', strtotime(' +1 day'));
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
            where b.arrival_datetime>='$cur_date'  and b.is_deleted = 0 and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2) ";
                        break;
                    }
                case '7': // Today's Check-outs
                    {
                        $cur_date = date('Y-m-d');
                        $next_date = date('Y-m-d', strtotime(' +1 day'));
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
            where b.dep_datetime>='$cur_date'  and b.is_deleted = 0 and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)";
                        break;
                    }
                case '8': //TBA (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.no_of_seats = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '9': //TBA (Assigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.no_of_seats = 0  and b.is_deleted = 0 ";
                        break;
                    }
                case '1-0': //Active TBA Pending (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,s.name `state`
                            from hotel_bookings `b`
                            LEFT JOIN cities `c` ON b.city_id=c.id 
                            LEFT JOIN states `s` ON c.state_id=s.id
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            left join users `u` on b.user_id = u.id
                            left join `groups` `g` on b.group_id = g.id
                            left join admins `a` on g.admin_id = a.id 
                            LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.is_tba_booking=1 and b.no_of_seats= 0 and b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '1-1': //Active TBA Updated(Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,s.name `state`
                                from hotel_bookings `b`
                                LEFT JOIN cities `c` ON b.city_id=c.id 
                                LEFT JOIN states `s` ON c.state_id=s.id
                                left join room_types `rt` on b.room_type = rt.id
                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id 
                                LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '1-2': //Active NON TCS (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,s.name `state`
                                    from hotel_bookings `b`
                                    LEFT JOIN cities `c` ON b.city_id=c.id 
                                    LEFT JOIN states `s` ON c.state_id=s.id
                                    left join room_types `rt` on b.room_type = rt.id
                                    left join room_types `rt2` on b.room_type_2 = rt2.id
                                    left join users `u` on b.user_id = u.id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join admins `a` on g.admin_id = a.id
                                    LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.admin_id!=1 AND b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '1-3': //Active ALL Bookings(Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                        u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,s.name `state`
                                        from hotel_bookings `b`
                                        LEFT JOIN cities `c` ON b.city_id=c.id 
                                        LEFT JOIN states `s` ON c.state_id=s.id
                                        left join room_types `rt` on b.room_type = rt.id
                                        left join room_types `rt2` on b.room_type_2 = rt2.id
                                        left join users `u` on b.user_id = u.id
                                        left join `groups` `g` on b.group_id = g.id
                                        left join admins `a` on g.admin_id = a.id
                                        LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '1-4': //Active TCS Non TBA (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,s.name `state`
                                    from hotel_bookings `b`
                                    LEFT JOIN cities `c` ON b.city_id=c.id 
                                    LEFT JOIN states `s` ON c.state_id=s.id
                                    left join room_types `rt` on b.room_type = rt.id
                                    left join room_types `rt2` on b.room_type_2 = rt2.id
                                    left join users `u` on b.user_id = u.id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join admins `a` on g.admin_id = a.id
                                    LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0 where b.admin_id=1 AND b.no_of_seats > 0 AND b.ass_code != 'UPPOCONRCT270119' and b.ass_code != 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)  and b.is_deleted = 0 ";
                        break;
                    }
                case '3-0': //TBA Pendin
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
                            from hotel_bookings `b`
                            LEFT JOIN cities `c` ON b.city_id=c.id 
                            LEFT JOIN states `s` ON c.state_id=s.id
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            left join users `u` on b.user_id = u.id
                            left join `groups` `g` on b.group_id = g.id
                            left join admins `a` on g.admin_id = a.id where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and b.ass_code != 'Tango April 2023' and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  and b.is_deleted = 0  ";
                        break;
                    }
                case '3-1': //TBA Updated
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
                                from hotel_bookings `b`
                                LEFT JOIN cities `c` ON b.city_id=c.id 
                                LEFT JOIN states `s` ON c.state_id=s.id
                                left join room_types `rt` on b.room_type = rt.id
                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime   and b.is_deleted = 0 ";
                        break;
                    }
                case '3-2': //Non TCS
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
                                    from hotel_bookings `b`
                                    LEFT JOIN cities `c` ON b.city_id=c.id 
                                    LEFT JOIN states `s` ON c.state_id=s.id
                                    left join room_types `rt` on b.room_type = rt.id
                                    left join room_types `rt2` on b.room_type_2 = rt2.id
                                    left join users `u` on b.user_id = u.id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join admins `a` on g.admin_id = a.id where b.admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' AND b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime  and b.is_deleted = 0  ";
                        break;
                    }
                case '3-3': //All Bookings
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,s.name `state`
                            from hotel_bookings `b`
                            LEFT JOIN cities `c` ON b.city_id=c.id 
                            LEFT JOIN states `s` ON c.state_id=s.id
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            left join users `u` on b.user_id = u.id
                            left join `groups` `g` on b.group_id = g.id
                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                            left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime and b.is_deleted = 0 ";
                        break;
                    }
            }
        } else {
            if ($booking_type != '3' || $booking_type != '3-0' || $booking_type != '3-1' || $booking_type != '3-2' || $booking_type != '3-3') { //This can be 3 or 7
                $query = "SELECT
						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.created_at `bill_date`,
						u.user_cid, u.user_name `spoc_name`, u.user_contact,
						a.corporate_code, a.corporate_name,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						INNER join admins `a` on b.admin_id=a.id
						where b.is_invoice = 1  and b.is_deleted = 0 and i.status = '$booking_type'";
            } else {
                $query = "SELECT
						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.created_at `bill_date`,
						u.user_cid, u.user_name `spoc_name`, u.user_contact,
						a.corporate_code, a.corporate_name,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						INNER join admins `a` on b.admin_id=a.id
						left join bills `bl` on i.bill_id = bl.id
						where b.is_invoice = 1  and b.is_deleted = 0 and (i.status =3 or i.status=7)";
            }
        }
        if ($booking_status == '') {
                    $query = "SELECT
						b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
						i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`, i.total, i.tax_on_room, i.taxivaxi_charge, i.taxivaxi_tax_charge,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi, bl.bill_reference_no, bl.created_at `bill_date`,
						u.user_cid, u.user_name `spoc_name`, u.user_contact,
						a.corporate_code, a.corporate_name,s.name `state`
						from hotel_bookings `b`
                        LEFT JOIN cities `c` ON b.city_id=c.id 
                        LEFT JOIN states `s` ON c.state_id=s.id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join subgroups `sg` on b.subgroup_id = sg.id
						INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
						INNER join `groups` `g` on b.group_id = g.id
						INNER join group_authenticater `ga` on g.authenticater_id = ga.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills `bl` on i.bill_id = bl.id
						INNER join admins `a` on b.admin_id=a.id
						where b.status_spoc = 1  and b.is_deleted = 0 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,3,4) ";
        }
        // if service type = 0 means Booking Date else Service date
        if ($filter_by == '') {
            $query .= "";
        } elseif ($filter_by == '0') {
            if ($download_from_date == $download_to_date) {
            } else {
                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
            }
        } elseif ($filter_by == '0' && $booking_type == '2' || $booking_type == '3' || $booking_type == '4') {
            if ($download_from_date == $download_to_date) {
            } else {
                $query .= " AND b.arrival_datetime between '$download_from_date' and '$download_to_date'";
            }
        } else {
            if ($download_from_date == $download_to_date) {
            } else {
                $query .= " AND b.booking_date between '$download_from_date' and '$download_to_date'";
            }
        }
        if (!empty($booking_company_id)) {
            $query .= " AND b.admin_id = '$booking_company_id'";
        }
        if ($assessment_code != "") {
            $query .= " AND b.ass_code LIKE '%$assessment_code%'";
        }
        $query .= " GROUP BY b.id order by b.arrival_datetime asc";
        $sql = mysqli_query($this->db, $query);

        //  $success = array('success' => "1", "error" => "", "response" => $query);
        //         $this->response($this->json($success), 200);
        try {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {

                $rlt2 = array();
                $booking_id = $rlt['id'];
               
                $rlt2['Booking ID'] = $rlt['reference_no'];
                $rlt2['Company Name'] = $rlt['corporate_name'];
                $rlt2['Billing Entity'] = $rlt['billing_entity'];
                $rlt2['Booking Date'] = explode(' ', $rlt['booking_date'])[0];
                $rlt2['Booking Time'] = explode(' ', $rlt['booking_date'])[1];
                 if ($rlt['auth_accept_time']) {
                    $rlt2['Approved Date'] = explode(' ', $rlt['auth_accept_time'])[0];
                    $rlt2['Approved Time'] = explode(' ', $rlt['auth_accept_time'])[1];
                }
                $rlt2['Assign Date'] = explode(' ', $rlt['taxivaxi_assign_time'])[0];
                $rlt2['Assign Time'] = explode(' ', $rlt['taxivaxi_assign_time'])[1];
                $rlt2['TBA Update Date'] = explode(' ', $rlt['tba_update_date'])[0];
                $rlt2['TBA Update Time'] = explode(' ', $rlt['tba_update_date'])[0];
                $rlt2['Project Code'] = $rlt['ass_code'];
                $rlt2['BTA Code'] = $rlt['tr_no'];
                $rlt2['Booking Email'] = $rlt['booking_email'];
                $rlt2['Checkout Acknowledge Email'] = $rlt['checkout_acknowledge_mail'];
                $rlt2['City'] = $rlt['city'];
                $rlt2['State'] = $rlt['state'];
                $rlt2['Nearby Location'] = $rlt['nearby_location'];
            if(($booking_type == '1-0' || $booking_type == '1-1' || $booking_type == '1-2' || $booking_type == '1-3' || $booking_type == '1-4') && $rlt['admin_id']==1) {
                    $previousBookedHotel = $this->getPreviousBookedHotelsForDownloadReport($booking_id, $rlt['city_id'], $rlt['admin_id']);
                    $rlt2['Previous Booking Id'] = $previousBookedHotel['reference_no'];
                    $rlt2['Previous Hotel Name'] = $previousBookedHotel['hotel_name'];
                    $rlt2['Previous Hotel Contact'] = $previousBookedHotel['hotel_contact'];
                    $rlt2['Previous Hotel GST Applicable'] = $previousBookedHotel['gst_status'];
                    $rlt2['Previous Hotel Bucket'] = $previousBookedHotel['bucket'];
                    $rlt2['Previous Hotel Booking Date'] = $previousBookedHotel['booking_date'];
                }
                $rlt2['SPOC Name'] = $rlt['spoc_name'];
                $rlt2['Passenger ID'] = '';
                $rlt2['Passenger Name'] = '';
                $rlt2['Passenger Email'] = '';
                $rlt2['Passenger Contact'] = '';
                $rlt2['Hotel Name'] = $rlt['assigned_hotel'];
                $rlt2['Hotel Contact'] = $rlt['hotel_contact'];
                $rlt2['Hotel Address'] = $rlt['assigned_hotel_address'];
                $rlt2['Room Type'] = $rlt['assigned_room_type'];
                $rlt2['Room Occupancy'] = $rlt['room_occupancy'];
                $rlt2['Daily Breakfast'] = $rlt['daily_breakfast'];
                $rlt2['Is AC Room'] = 'No';
                if ($rlt['is_ac_room'] == '1') {
                    $rlt2['Is AC Room'] = 'Yes';
                }
                if (empty($rlt['arrival_datetime'])) {
                    $rlt2['Check IN Date'] = "";
                } else {
                    $rlt2['Check IN Date'] = explode(' ', $rlt['arrival_datetime'])[0];
                }
                if (empty($rlt['arrival_datetime'])) {
                    $rlt2['Check IN Time'] = "";
                } else {
                    $rlt2['Check IN Time'] = explode(' ', $rlt['arrival_datetime'])[1];
                }
                if (empty($rlt['dep_datetime'])) {
                    $rlt2['Check-Out Date'] = "";
                    $rlt2['Check-Out Time'] = ""; // Set 'Check-Out Time' to empty
                } else {
                    $rlt2['Check-Out Date'] = explode(' ', $rlt['dep_datetime'])[0];
                    $rlt2['Check-Out Time'] = explode(' ', $rlt['dep_datetime'])[1];
                }
                $rlt2['TAT'] = '';
                if($rlt['auth_accept_time'] != NULL && $rlt['auth_accept_time'] != '0000-00-00 00:00:00')
                    {
                        if($rlt['tba_update_date'] != NULL && ($rlt['auth_accept_time'] > $rlt['tba_update_date']))
                        {
                            $start = new DateTime($rlt['auth_accept_time']);
                            $end = new DateTime($rlt['arrival_datetime']);
                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                        elseif($rlt['tba_update_date'] == NULL)
                        {
                            $start = new DateTime($rlt['auth_accept_time']);
                            $end = new DateTime($rlt['arrival_datetime']);
                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                        elseif($rlt['tba_update_date'] > $rlt['auth_accept_time'])
                        {
                            $start = new DateTime($rlt['tba_update_date']);
                            $end = new DateTime($rlt['arrival_datetime']);
                            $interval = $start->diff($end);
                            $hours = $interval->days * 24 + $interval->h; // includes minutes as fraction
                            $rlt2['TAT'] = $hours;
                        }
                }
                $rlt2['Nights'] = $rlt['days'];
                $rlt2['Portal Used'] = $rlt['portal_used'];
                $rlt2['Voucher No.'] = $rlt['voucher_number'];
                $rlt2['Agent Booking ID'] = $rlt['agent_id'];
                // $rlt2['Room Price'] = $rlt['total'];
                // $rlt2['Tax On Room Price'] = $rlt['tax_on_room'];
                // $rlt2['Management Fee'] = $rlt['taxivaxi_charge'];
                // $rlt2['Tax On Management Fee'] = $rlt['taxivaxi_tax_charge'];
                // $rlt2['Total Client Price'] = $rlt['bill_amount'];
                // $rlt2['Vendor Room Nights'] = $rlt['vendor_room_nights'];
                // $rlt2['Vendor Taxable Amount'] = $rlt['vendor_taxable_amount'];
                // $rlt2['Vendor Non Taxable Amount'] = $rlt['vendor_non_taxable_amount']; //From 19-02-2018 15:00
                // $rlt2['Vendor GST Amount'] = $rlt['vendor_tax_amount'];
                // $rlt2['Total Paid By TaxiVaxi'] = $rlt['paid_by_taxivaxi'];
                // $rlt2['Commission Earned'] = $rlt['commission_earned'];
                $amount_paid = '';
                $payment_date = '';
                $sql_p = mysqli_query($this->db, "SELECT amount_paid, payment_date from hotel_payment_requests WHERE booking_id = '$booking_id'");
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $amount_paid .= $rlt_p['amount_paid'] . ", ";
                    $payment_date .= $rlt_p['payment_date'] . ", ";
                }
                // $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");
                // $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");
                $rlt2['Vendor Amount Paid To'] = $rlt['vendor_amount_paid_to'];
                $rlt2['Vendor GST Paid To'] = $rlt['vendor_tax_paid_to'];
                if (empty($rlt['vendor_bill_date'])) {
                    $rlt2['Vendor Bill Date'] = "";
                } else {
                    $rlt2['Vendor Bill Date'] = date('d-m-Y', strtotime($rlt['vendor_bill_date']));
                }
                $rlt2['Vendor Bill No.'] = $rlt['vendor_bill_no'];
                $rlt2['Vendor GSTIN'] = $rlt['vendor_gst_id'];
                $rlt2['HSN/SAC Code'] = $rlt['sac_code'];
                $rlt2['Invoice Created'] = $rlt['invoice_created'];
                $rlt2['Bill ID'] = $rlt['bill_reference_no'];
                $rlt2['Bill Date'] = date('d-m-Y', strtotime($rlt['bill_date']));
                
                if($booking_type == '1-0' || $booking_type == '1-1' || $booking_type == '1-2' || $booking_type == '1-4' || $booking_type == '1-3') {
                    $rlt2['RM Details'] = $rlt['spoc_rm'];  
                }
                $people_cids = "";
                $people_names = "";
                $people_emails = "";
                $people_contacts = "";
                $sql_p = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_hotel_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                if(mysqli_num_rows($sql_p) > 0) {
                    while( $rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC))
                    {
                        $people_cids .= $rlt_p['people_cid'].", ";
                        $people_names .= $rlt_p['people_name'].", ";
                        $people_emails .= $rlt_p['people_email'].", ";
                        $people_contacts .= $rlt_p['people_contact'].", ";
                    } 
                }
                $rlt2['Passenger ID'] = rtrim($people_cids,", ");
                $rlt2['Passenger Name'] = rtrim($people_names,", ");
                $rlt2['Passenger Email'] = rtrim($people_emails,", ");
                $rlt2['Passenger Contact'] = rtrim($people_contacts,", ");
                if($booking_type=='1'){
                if($rlt['is_offline']==1)
                $rlt2['Is Offline'] = 'Offline';
                else
                $rlt2['Is Offline'] = '';
                }
                array_push($result, $rlt2);
            }
            if (count($result) > 0) {
                $result = array('access_token' => $token_id, 'ReportData' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    
    private function viewHotelBookingTicket()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            
            $sq = mysqli_query($this->db, "SELECT b.* from hotel_bookings b WHERE b.id = '$booking_id' and b.is_deleted = 0 ");
            if (mysqli_num_rows($sq) > 0) {
                $res = mysqli_fetch_array($sq, MYSQLI_ASSOC);
                $ref_no = $res['reference_no'];
                $url = "https://corporate.taxivaxi.com/sxlsx/create_ofb_hotel_vouchers.php?is_booking_email=1&bids=" . $ref_no;
                file_get_contents($url);
                
            }
            
          $sql = mysqli_query($this->db, "SELECT b.*,i.vendor_gst_bill_voucher,ta.username `created_by`, a.send_checkout_mail,a.corporate_name,a.is_self_payment,
            rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, 
            rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
            u.user_name, u.email `user_email`, u.user_contact, hbe.upi_qr_code,
            i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,
            i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,
            i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, 
            i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, 
            i.is_vendor_registered, i.vendor_gst_id, i.voucher,i.hotel_voucher, i.vendor_bill_no, 
            i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
            i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, 
            i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,  
            i.is_vendor_gst_applicable, i.cancellation_fee_igst,
            i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,
            i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.cancellation_paid_by_taxivaxi,
            i.commission_earned, hbe.beneficiary_name, hbe.beneficiary_account_no, hbe.bank_name, hbe.ifsc_code,
            h.hotel_name,h.is_verified,h.hotel_email `assign_hotel_email`,h.hotel_google_address,h.hotel_address,h.hotel_contact `assign_hotel_contact`,
            h.reception_number `assign_reception_number`,
            sga.contact_no `approver1_contact`,sga.name `approver1_name`,  
            sga.email `approver1_email`, sga.cid `approver1_cid`,
            ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`,
            s.name as state_name,c.tbo_city_code,c.name as city_name,
            cta.username AS cancelled_name_taxivaxi,e.event_code,e.event_name,ct.country_code,ct.country_name,i.extras,i.client_extras,i.ofb_hotel_voucher,i.paid_by_taxivaxi,
                (
                    SELECT ROUND(COALESCE(SUM(
                        CASE 
                            WHEN b2.is_payment_complete = 1
                                AND b2.is_early_checkout = 1 
                                AND b2.early_checkout_datetime IS NOT NULL
                            THEN 
                                (
                                    GREATEST(b2.days - IFNULL(hi2.vendor_room_nights, 0), 0)
                                    *
                                    (
                                        CASE 
                                            WHEN b2.days > 0 
                                            THEN hi2.paid_by_taxivaxi / b2.days
                                            ELSE 0
                                        END
                                    )
                                )
                            ELSE 0
                        END
                    ), 0), 0)
                    FROM hotel_bookings b2
                    LEFT JOIN hotel_invoice hi2 ON hi2.booking_id = b2.id
                    WHERE b2.hotel_id = b.hotel_id
                    AND b2.arrival_datetime >= '2025-10-01'
                ) AS outstanding_amount
                
            FROM hotel_bookings `b`
            LEFT JOIN hotels `h` on b.hotel_id = h.id
            LEFT JOIN users `u` on b.user_id = u.id
            LEFT JOIN hotel_invoice `i` on b.invoice_id = i.id
            LEFT JOIN room_types `rt` on b.room_type = rt.id
            LEFT JOIN room_types `rt2` on b.room_type_2 = rt2.id
            LEFT JOIN room_types `rt3` on b.assigned_room_type = rt3.name
            LEFT JOIN taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
            LEFT JOIN admins `a` on b.admin_id = a.id
            LEFT JOIN bills on i.bill_id = bills.id
            LEFT JOIN events `e` ON b.event_id = e.id
            LEFT JOIN (
                SELECT hotel_id,
                    beneficiary_name,
                    upi_qr_code,
                    beneficiary_account_no,
                    bank_name,
                    ifsc_code
                FROM (
                    SELECT hbe.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY hotel_id
                            ORDER BY CASE WHEN is_approved = 1 THEN id ELSE 0 END DESC, id DESC
                        ) AS rn,
                        MAX(is_approved) OVER (PARTITION BY hotel_id) AS max_approved
                    FROM hotel_billing_entities hbe
                ) t
                WHERE rn = 1 AND max_approved = 1
            ) hbe ON h.id = hbe.hotel_id

            INNER JOIN `groups` `g` on b.group_id = g.id
            INNER JOIN group_authenticater `ga` on ga.id = g.authenticater_id
            INNER JOIN subgroups `sg` on b.subgroup_id = sg.id
            INNER JOIN subgroup_authenticater `sga` on sga.id = sg.authenticater_id
            LEFT JOIN cities `c` ON c.id = b.city_id
            LEFT JOIN states `s` ON s.id = c.state_id
            LEFT JOIN countries `ct` on b.country_id = ct.id
            LEFT JOIN taxivaxi_admins `cta` ON b.last_rejected_by = cta.id
            WHERE b.id = '$booking_id' and b.is_deleted = 0 ");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Pending SPOC Approval';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Pending Admin Approval';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Comment By Client';
                        break;
                    case '4':
                        $result['invoice_status_str'] = 'Billed';
                        break;
                    case '5':
                        $result['invoice_status_str'] = 'Paid';
                        break;
                    case '6':
                        $result['invoice_status_str'] = 'Cleared for Billing';
                        break;
                    case '7':
                        $result['invoice_status_str'] = 'Invoice Rejected By Client';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Not to be Billed';
                        break;
                    case '9':
                        $result['invoice_status_str'] = 'Pending for Billing Approval';
                        break;
                    case '10':
                        $result['invoice_status_str'] = 'Proforma Invoice Generated';
                        break;
                }
                //Booking Category
                $status_auth_taxivaxi = $result['status_auth_taxivaxi'];
                $status_taxivaxi = $result['status_auth_taxivaxi'];
                $status_spoc = $result['status_spoc'];
                $status_employee = $result['status_employee'];
                $status_taxivaxi_color = 'blue';
                $booking_category = '';
                $status_auth1 = $result['status_auth1'];
                $status_auth2 = $result['status_auth2'];
                $status_company = '';
                $status_company_color = 'blue';
                $result['booking_type'] = '';
                $result['booking_category'] = $booking_category;
                if ($status_spoc == '2') {
                    $status_company = 'Cancelled | SPOC';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                }elseif ($status_employee == '2') {
                    $status_company = 'Cancelled | Employee';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                    $status_company = 'Pending | Approver';
                    $status_company_color = 'orange';
                } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                    $status_company = 'Rejected | Approver';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } else {
                    $status_company = 'Approved';
                    $status_company_color = 'green';
                }
                switch ($status_taxivaxi) {
                    case '0':{
                            $status_taxivaxi = 'Pending';
                            $status_taxivaxi_color = 'orange';
                            break;
                        }
                    case '1':{
                            $status_taxivaxi = 'Accepted';
                            $status_taxivaxi_color = 'blue';
                            break;
                        }
                    case '2':{
                            $status_taxivaxi = 'Rejected';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    case '3':{
                            $status_taxivaxi = 'Assigned';
                            $status_taxivaxi_color = 'green';
                            break;
                        }
                    case '4':{
                        $status_taxivaxi = 'Higher Bucket Requested';
                        $status_taxivaxi_color = 'red';
                        break;
                    }
                }
                $checkin_datetime = $result['arrival_datetime'];
                if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                    $result['booking_type'] = 'rejected';
                    $booking_category = "Cancelled Booking";
                } elseif ($result['is_invoice'] == '1') {
                    switch ($result['invoice_status']) {
                        case '1':
                            $booking_category = "Unbilled Invoices";
                            break;
                        case '2':
                            $booking_category = "Cleared By SPOC";
                            break;
                        case '3':
                            $booking_category = "Correction Needed";
                            break;
                        case '4':
                            $booking_category = "Billed Invoices";
                            break;
                        case '5':
                            $booking_category = "Paid Invoices";
                            break;
                        case '6':
                            $booking_category = "Cleared for Billing";
                            break;
                        case '7':
                            $booking_category = "Correction Needed";
                            break;
                    }
                } elseif (time() < (strtotime($checkin_datetime) + 86400)) {
                    if ($status_taxivaxi == 'Assigned') {
                        $booking_category = "Active Assigned";
                    } else {
                        $booking_category = "Active Unassigned";
                    }
                } else {
                    $booking_category = "Archived Unassigned";
                    if ($status_auth_taxivaxi == '4') {
                        $booking_category = "Active Unassigned";
                    }
                }
                $result['status_company'] = $status_company;
                $result['status_company_color'] = $status_company_color;
                $result['status_taxivaxi'] = $status_taxivaxi;
                $result['status_taxivaxi_color'] = $status_taxivaxi_color;
                $result['booking_category'] = $booking_category;
                $no_of_seats = $result['no_of_seats'];
                if ($result['is_invoice'] == '1') {
                    $days = $result['days'];
                    $total_ex_tax = $result['total_ex_tax'];
                    $result['bucket_price'] = number_format(round($total_ex_tax / $days, 2), 2, '.', '');
                } else {
                    if ($no_of_seats == '1') {
                        $result['bucket_price'] = $result['price_1'];
                    }
                    if ($no_of_seats == '2') {
                        $result['bucket_price'] = $result['price_2'];
                    }
                }
                $sqlfeedback = mysqli_query($this->db, "SELECT *
					from feedback_types
					where  service_id = 0 OR service_id = 18");
				$resultfeedback = array();
				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                    array_push($resultfeedback, $rltfeedabck);
                }
				$result['Feedback_type'] = $resultfeedback;
                $sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
            		CASE
                        WHEN tsf.user_type = 'employee' THEN p.people_name
                            ELSE u.user_name
                        END AS user_name,
                        (SELECT AVG(rating) FROM hotel_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from hotel_services_feedback `tsf`
					left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                    where booking_id = '$booking_id'");
				$resultfeedbackd = array();
				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {
                    array_push($resultfeedbackd, $rltfeedabckd);
                }
				$result['Feedback_details'] = $resultfeedbackd;
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email,
							d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id
							LEFT JOIN designations d ON d.id = p.designation
							LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
							where pb.booking_id = '$booking_id'
							group by p.id");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $meal = $rlt2['hotel_meal_plan'];
                        $meal_values = explode(',', $meal);
                        $meal_names = array();
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        $rlt2['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        $tier = $rlt2['hotel_tier'];
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt2['hotel_eligibility_tier'] = $tier_name;
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;
                $taxivaxi_comment = '';
                $result['assigned_by'] = 'NA';
                $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by`, hal.assign_date from
							hotel_assign_log `hal`
							left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id
							where hal.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    if ($rlt2['comment'] == '') {
                        $rlt2['comment'] = 'NA';
                    }
                    $taxivaxi_comment .= $rlt2['comment_by'] . ": " . $rlt2['comment'] . "<br>";
                    $result['assigned_by'] = $rlt2['comment_by'];
                    $result['assign_date'] = $rlt2['assign_date'];
                }
                $result['taxivaxi_comment'] = $taxivaxi_comment;
                $taxivaxi_external_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							hotel_comments_for_admin `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_external_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_external_comments'] = $taxivaxi_external_comment;
                $taxivaxi_internal_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							taxivaxi_hotel_booking_comments `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_internal_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_internal_comments'] = $taxivaxi_internal_comment;
                $checkout_mail_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_checkout_mail_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $checkout_mail_log[] = $rlt2;
                }
                $result['checkout_mail_log'] = $checkout_mail_log;
                $payment_confirmation_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_payment_confirmation_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $payment_confirmation_log[] = $rlt2;
                }
                $result['payment_confirmation_log'] = $payment_confirmation_log;
                $payment_request_log = array();
                $sqlhpr = mysqli_query($this->db, "SELECT hpr.voucher,hpr.amount_paid from
							hotel_payment_requests `hpr`
							where hpr.booking_id = '$booking_id' and hpr.payment_status =5 and hpr.is_request_bounce = 0 AND hpr.is_deleted = 0 and hpr.reject_request = 0");
                while ($rlthpr = mysqli_fetch_assoc($sqlhpr)) {
                    array_push($payment_request_log,$rlthpr);
                }
                $result['payment_request_log'] = $payment_request_log;
                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
        private function getPreviousBookedHotelsForDownloadReport($booking_id, $city_id, $admin_id)
    {
        $booking_id = (int)$booking_id;
        $city_id = (int)$city_id;
        $admin_id = (int)$admin_id;
        $empty_previous_hotel = array(
            'reference_no' => '',
            'hotel_name' => '',
            'hotel_contact' => '',
            'gst_status' => '',
            'bucket' => '',
            'booking_date' => ''
        );

        if ($booking_id <= 0 || $city_id <= 0 || $admin_id <= 0) {
            return $empty_previous_hotel;
        }

        $query = "SELECT hb2.reference_no, hb2.created `booking_date`, h.hotel_name, h.hotel_contact,
                    COALESCE(NULLIF(hb2.assigned_room_type, ''), NULLIF(hb2.new_bucket_requested, 'NA'), rt.name, rt2.name, 'NA') AS bucket,
                    CASE WHEN hi2.is_vendor_gst_applicable = 1 THEN 'Yes' ELSE 'No' END AS gst_status
                FROM hotel_bookings hb2
                INNER JOIN (
                    SELECT hotel_id, MAX(created) `latest_created`
                    FROM hotel_bookings
                    WHERE city_id = '$city_id'
                    AND admin_id = '$admin_id'
                    AND id != '$booking_id'
                    AND hotel_id != ''
                    AND hotel_id IS NOT NULL
                    AND is_deleted = 0
                    GROUP BY hotel_id
                ) latest_hotel_booking ON latest_hotel_booking.hotel_id = hb2.hotel_id AND latest_hotel_booking.latest_created = hb2.created
                INNER JOIN hotels h ON hb2.hotel_id = h.id
                LEFT JOIN hotel_invoice hi2 ON hb2.id = hi2.booking_id
                LEFT JOIN room_types rt ON hb2.room_type = rt.id
                LEFT JOIN room_types rt2 ON hb2.room_type_2 = rt2.id
                WHERE hb2.city_id = '$city_id'
                AND hb2.admin_id = '$admin_id'
                AND hb2.id != '$booking_id'
                AND hb2.is_deleted = 0
                GROUP BY hb2.hotel_id
                ORDER BY latest_hotel_booking.latest_created DESC
                LIMIT 1";
        $sql = mysqli_query($this->db, $query);
        if (!$sql) {
            return $empty_previous_hotel;
        }

        if (mysqli_num_rows($sql) == 0) {
            return $empty_previous_hotel;
        }

        $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        if (!empty($row['booking_date']) && $row['booking_date'] != '0000-00-00 00:00:00') {
            $row['booking_date'] = date('d M Y - H:i', strtotime($row['booking_date']));
        } else {
            $row['booking_date'] = '';
        }

        return array_merge($empty_previous_hotel, $row);
    }
    

}
