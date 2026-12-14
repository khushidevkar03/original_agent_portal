<?php

trait HotelAssignmentTrait
{
    private function assignHotelBooking()
    {
    
         
       
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        
        $booking_id = $this->_request['booking_id'];
        $assigned_hotel = mysqli_escape_string($this->db, $this->_request['assigned_hotel']);
        $assigned_room_type = $this->_request['assigned_room_type'];
        $assigned_hotel_address = mysqli_escape_string($this->db, $this->_request['assigned_hotel_address']);
        $hotel_contact = mysqli_escape_string($this->db, $this->_request['hotel_contact']);
        $hotel_email = mysqli_escape_string($this->db, $this->_request['hotel_email']);
        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);
        $daily_breakfast = $this->_request['daily_breakfast'];
        $meal_plan = $this->_request['meal_plan'];
        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $seller_voucher = $this->_request['seller_voucher'];
        $payment_proof = $this->_request['payment_proof'];
        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);
        $is_prepaid_booking = $this->_request['is_prepaid_booking'];
        $agent_id = $voucher_number;
        $service_tax_paid = $this->_request['service_tax_paid'];
        $taxivaxi_comment = $this->_request['taxivaxi_comment'];
        $is_ac_room = $this->_request['is_ac_room'];
        $room_price = $this->_request['room_price'];
        $hotel_id = $this->_request['hotel_id'];
        $is_vendor_registered = $this->_request['is_vendor_registered'];
        $vendor_gst_id = $this->_request['vendor_gst_id'];
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $sac_code = $this->_request['sac_code'];

        if ($this->_request['vendor_tax_amount']) {
            $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        } else {
            $vendor_tax_amount = 0;
        }
        if ($this->_request['vendor_tax_category']) {
            $vendor_tax_category = $this->_request['vendor_tax_category'];
        } else {
            $vendor_tax_category = 'NA';
        }
        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        if ($this->_request['vendor_taxable_amount']) {
            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        } else {
            $vendor_taxable_amount = 0;
        }
        if ($this->_request['vendor_non_taxable_amount']) {
            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];
        } else {
            $vendor_non_taxable_amount = 0;
        }
        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];
        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];
        $vendor_room_nights = $this->_request['vendor_room_nights'];
        $commission_earned = $this->_request['commission_earned'];
        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $extras = $this->_request['extras'];
        $client_extras = $this->_request['client_extras'];

         $vendor_non_taxable_amount= $vendor_non_taxable_amount+floatval($extras);
        // $paid_by_taxivaxi =  $vendor_non_taxable_amount ;
        $sms_nodes = array();
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }


        $hotel_comment = $this->_request['hotel_comment'];
        try 
        {
            if($auth_id != '8' && $auth_id != '6' && $auth_id != '103' && $auth_id != '46' && $auth_id != '156' && $auth_id != '133' && $auth_id != '142')
            {
                $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");
                if (mysqli_num_rows($sqlpaymentraised) > 0) {
                    $response = array('success' => "0", 'message' => 'Booking cannot be reassigned.','error' => 'Booking cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');
                    $this->response($this->json($response), 200);
                }
            }
                 

            $status = 'Assigned';
            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
            if (mysqli_num_rows($sql) == 0) {
                $status = "TBA Assigned";
            }
            $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status
                    from hotel_invoice
                    where  booking_id = '$booking_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $invoice_status =   $result['invoice_status'];
                if($invoice_status != null && $invoice_status != 0){
                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 6 && $invoice_status != 7){
                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');
                        $this->response($this->json($response), 200);
                    }
                }
            }
            // $response = array('success' => "0", 'message' => $invoice_status);
            // $this->response($this->json($response), 200);
            $sq=mysqli_query($this->db,"SELECT id from hotel_invoice where booking_id='$booking_id'");
             if (mysqli_num_rows($sq) > 0) {
                 $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
                assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
                assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
                meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , last_assign_time=now(), 
                portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
                is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0  
                WHERE id = '$booking_id'");
             }else{
                $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
                assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
                assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
                meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 
                portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
                is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0  
                WHERE id = '$booking_id'");
             }
          
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created,i.is_billed,
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,h.hotel_google_address,
                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent,sga.email `approver1_email`,ga.email `approver2_email`
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join `groups` `g` on b.group_id = g.id
    				left join group_authenticater `ga` on ga.id = g.authenticater_id
    				left join subgroups `sg` on b.subgroup_id = sg.id
    				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                left join hotel_billing_entities hbe 
                    ON h.id = hbe.hotel_id
                AND hbe.is_deleted = 0 
                AND hbe.is_verified = 1
                AND hbe.id = (
                        SELECT MAX(id) 
                        FROM hotel_billing_entities 
                        WHERE hotel_id = h.id 
                        AND is_verified = 1 
                        AND is_deleted = 0
                    )

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details['hotel_comment'] = $hotel_comment;
                if(empty($resultb['beneficiary_name'])){ 
                    $resultb['beneficiary_name'] = 'NA';
                } else { 
                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];
                }
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } else { 
                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
                }
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } else { 
                    $resultb['bank_name'] = $resultb['bank_name'];
                }
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } else { 
                    $resultb['ifsc_code'] = $resultb['ifsc_code'];
                }
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
                } else { 
                    $resultb['upi_id'] = $resultb['upi_id'];
                }
                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
                $billing_entity  = $booking_details['billing_entity'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $assigned_room_type;
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }
                /* if($booking_details['daily_breakfast'] == '0')
                {
                $booking_details['daily_breakfast'] = "No";
                }
                else
                {
                $booking_details['daily_breakfast'] = "Yes";
                } */
                $booking_details['voucher_number'] = $voucher_number;
                $days = $booking_details['days'];
                $billing_state_id = $booking_details['billing_state_id'];
                /* To put in right Invoice bucket */
                $has_billing_spoc_auth_level = $booking_details['has_billing_spoc_auth_level'];
                $has_billing_admin_auth_level = $booking_details['has_billing_admin_auth_level'];
                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {
                    $invoice_status = 1;
                } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 2;
                } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 6;
                }
                /* End - To put in right Invoice bucket */
                $arrival_date = $resultb['arrival_datetime'];
                $departure_date = $resultb['dep_datetime'];
                $auth_accept_time = $resultb['auth_accept_time'];
                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);
                $current_time_diff = 0; // Difference in hours
                //if($admin_id == '46')  //In case of Huawei
                //{
                //    $send_email = 0;
                //    $send_sms = 1;
                //}
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
                $this->response($this->json($response),200); */
                $hotel_mgmt_fee = 0;
                if ($days > 14) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
                } elseif ($days > 7) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
                } else {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];
                }
                $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];
                $reference_no = $resultb['reference_no'];
                $location = $resultb['city'];
                $no_of_seats = $resultb['no_of_seats'];
                $days = $resultb['days'];
                $checkin_date = date('d M Y', strtotime($resultb['arrival_datetime']));
                $invoice_id = $resultb['invoice_id'];
                $is_billed = $resultb['is_billed'];
                //Create Invoice
                $bucket_price = 0;
                if ($no_of_seats == '1') {
                    $bucket_price = $resultb['price_1'];
                } elseif ($no_of_seats == '2') {
                    $bucket_price = $resultb['price_2'];
                }
                if($admin_id == '1' && $assigned_room_type != 'Bucket 5')
                    $room_price = $bucket_price * $days;
                $per_day_price = $room_price / $days;
                $room_igst = 0;
                $room_cgst = 0;
                $room_sgst = 0;
                $room_igst_rate = 0;
                $room_cgst_rate = 0;
                $room_sgst_rate = 0;
                /*if ($per_day_price >= 1000 && $per_day_price < 7500) {
                    if ($billing_state_id == '35') {
                        $room_cgst_rate = 6;
                        $room_sgst_rate = 6;
                    } else {
                        $room_igst_rate = 12;
                    }
                } elseif ($per_day_price >= 7500) {
                    if ($billing_state_id == '35') {
                        $room_cgst_rate = 9;
                        $room_sgst_rate = 9;
                    } else {
                        $room_igst_rate = 18;
                    }
                }*/
                /* elseif($per_day_price >= 7500)
                {
                if($billing_state_id == '35')
                {
                $room_cgst_rate = 14;
                $room_sgst_rate = 14;
                }
                else
                {
                $room_igst_rate = 28;
                }
                } */
                /*if ($admin_id == '46' || $admin_id == '56') { //Huawei or Kama
                    $room_cgst_rate = 9;
                    $room_sgst_rate = 9;
                    $room_igst_rate = 0;
                }*/

                                              $bookingCheck = mysqli_query($this->db, "
                                SELECT portal_id 
                                FROM wallet_passbook 
                                WHERE booking_id = '$reference_no' 
                                AND transaction_type = 'debit'
                                ORDER BY id DESC LIMIT 1
                            ");

                            $old_portal_id = 0;
                            if (mysqli_num_rows($bookingCheck) > 0) {
                                $row = mysqli_fetch_assoc($bookingCheck);
                                $old_portal_id = $row['portal_id'];
                            }


                            $netQuery = mysqli_query($this->db, "
                                SELECT 
                                    IFNULL(SUM(CASE WHEN transaction_type = 'debit' THEN amount ELSE -amount END), 0) AS net_amount
                                FROM wallet_passbook
                                WHERE booking_id = '$reference_no'
                            ");

                            $old_amount = 0;
                            if (mysqli_num_rows($netQuery) > 0) {
                                $netRow = mysqli_fetch_assoc($netQuery);
                                $old_amount = floatval($netRow['net_amount']);
                            }

                            // ========================== EXISTING LOGIC BELOW (unchanged) ==========================

                          $getPortal = mysqli_query($this->db, "
                                    SELECT p.id AS portal_id,ta.username,p.name AS portal_name,p.min_balance,p.responsible_user, ta.email, pw.wallet_balance, p.is_default
                                        FROM portals AS p 
                                      LEFT  JOIN portal_wallets AS pw ON p.id = pw.portal_id
                                      LEFT  JOIN taxivaxi_admins AS ta ON ta.id=p.responsible_user
                                        WHERE p.name = '$portal_used'
                                    ");

                                    if (mysqli_num_rows($getPortal) > 0) {

                                        $portal = mysqli_fetch_assoc($getPortal);

                                        $portal_id        = $portal['portal_id'];
                                        $current_balance  = floatval($portal['wallet_balance']);
                                        $min_balance      = floatval($portal['min_balance']);
                                        $responsible_email = $portal['email'];
                                        $is_default       = intval($portal['is_default']);

                                    
                                        if ($current_balance < $min_balance) {

                                            // $mail_body = sendLowBalanceNotificationEmail($portal);

                                            // sendEmailforaccountdetail(
                                            //     $responsible_email,
                                            //     "Portal Wallet Balance Alert",
                                            //     $mail_body
                                            // );
                                        }
                                    }


                                if ($is_default != 1) {

                                    // ðŸŸ¡ CASE 1: Different portal used, refund old and debit new
                                    if ($old_portal_id != 0 && $old_portal_id != $portal_id) {

                                        $old_is_default = 0;
                                        $oldPortalCheck = mysqli_query($this->db, "
                                            SELECT is_default FROM portals WHERE id = '$old_portal_id'
                                        ");
                                        if (mysqli_num_rows($oldPortalCheck) > 0) {
                                            $oldPortal = mysqli_fetch_assoc($oldPortalCheck);
                                            $old_is_default = intval($oldPortal['is_default']);
                                        }

                                        if ($old_is_default != 1) {
                                            $refund_remarks = mysqli_real_escape_string($this->db, "Refund due to booking reassignment");

                                            // Refund old portal
                                            mysqli_query($this->db, "
                                                UPDATE portal_wallets 
                                                SET wallet_balance = wallet_balance + $old_amount, 
                                                    modified_by = '$admin_id', 
                                                    modified_at = NOW()
                                                WHERE portal_id = '$old_portal_id'
                                            ");

                                            $refundInsert = "
                                                INSERT INTO wallet_passbook
                                                (portal_id, service_type, transaction_type, amount, balance_before, balance_after, transaction_date, booking_id, created_by, created_at, remarks)
                                                VALUES
                                                (
                                                    '$old_portal_id', 'Hotel', 'credit', '$old_amount',
                                                    (SELECT wallet_balance - $old_amount FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    (SELECT wallet_balance FROM portal_wallets WHERE portal_id='$old_portal_id'),
                                                    NOW(), '$reference_no', '$admin_id', NOW(), '$refund_remarks'
                                                )
                                            ";
                                            if (!mysqli_query($this->db, $refundInsert)) {
                                                echo "Error (refund insert): " . mysqli_error($this->db);
                                            }
                                        }

                                        // Debit new portal
                                        $debit_remarks = mysqli_real_escape_string($this->db, "Booking reassigned, debit amount");
                                        $new_balance = $current_balance - $paid_by_taxivaxi;

                                        mysqli_query($this->db, "
                                            UPDATE portal_wallets 
                                            SET wallet_balance = '$new_balance', 
                                                modified_by = '$admin_id', 
                                                modified_at = NOW()
                                            WHERE portal_id = '$portal_id'
                                        ");

                                        $debitInsert = "
                                            INSERT INTO wallet_passbook
                                            (portal_id, service_type, transaction_type, amount, balance_before, balance_after, booking_id, transaction_date, created_by, created_at, remarks)
                                            VALUES
                                            ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi', '$current_balance', '$new_balance', '$reference_no', NOW(), '$admin_id', NOW(), '$debit_remarks')
                                        ";
                                        if (!mysqli_query($this->db, $debitInsert)) {
                                            echo "Error (debit insert): " . mysqli_error($this->db);
                                        }

                                    } else {

                                
                                       $diff = $paid_by_taxivaxi - $old_amount;

                                            if ($diff != 0) {

                                          
                                                $refund_balance = $current_balance + $old_amount;
                                                $refund_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking amount change, old amount refunded"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$refund_balance',
                                                        modified_by = '$admin_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'credit', '$old_amount',
                                                    '$current_balance', '$refund_balance',
                                                    NOW(), '$reference_no', '$admin_id', NOW(), '$refund_remarks')
                                                ");

                                            
                                                $new_balance = $refund_balance - $paid_by_taxivaxi;
                                                $debit_remarks = mysqli_real_escape_string(
                                                    $this->db,
                                                    "Booking assign amount debited"
                                                );

                                                mysqli_query($this->db, "
                                                    UPDATE portal_wallets
                                                    SET wallet_balance = '$new_balance',
                                                        modified_by = '$admin_id',
                                                        modified_at = NOW()
                                                    WHERE portal_id = '$portal_id'
                                                ");

                                                mysqli_query($this->db, "
                                                    INSERT INTO wallet_passbook
                                                    (portal_id, service_type, transaction_type, amount,
                                                    balance_before, balance_after, transaction_date,
                                                    booking_id, created_by, created_at, remarks)
                                                    VALUES
                                                    ('$portal_id', 'Hotel', 'debit', '$paid_by_taxivaxi',
                                                    '$refund_balance', '$new_balance',
                                                    NOW(), '$reference_no', '$admin_id', NOW(), '$debit_remarks')
                                                ");
                                            }

                                    }
                                }

                if($admin_id != '1')
                    $room_igst_rate = 18;
                $total_ex_tax = $room_price;
                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;
                $tax_on_room = $room_cgst + $room_igst + $room_sgst;
                $total = $total_ex_tax + $tax_on_room;
                $management_fee = $hotel_mgmt_fee * $days;
                if($is_hotel_mgmt_fee_per_booking)
                    $management_fee = $hotel_mgmt_fee;
                if($admin_id == '56') //If Kama, apply 2% management fee
                {
                    $management_fee = 0.02 * $total;
                }
                if($admin_id == '580') //If Tarashna, management fee = 0 .. Lakshay mail
                {
                    $management_fee = 0;
                }
                
                $mgmt_fee_igst = 0;
                $mgmt_fee_cgst = 0;
                $mgmt_fee_sgst = 0;
                $mgmt_fee_igst_rate = 0;
                $mgmt_fee_cgst_rate = 0;
                $mgmt_fee_sgst_rate = 0;
                if ($billing_state_id == '35') {
                    $mgmt_fee_cgst_rate = 9;
                    $mgmt_fee_sgst_rate = 9;
                } else {
                    $mgmt_fee_igst_rate = 18;
                }
                $taxivaxi_tax_rate = 18;
                $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;
                $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;
                $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;
                //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;
                $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
                $sub_total = $total + $management_fee + $taxivaxi_tax_charge + $client_extras;
                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                if (mysqli_num_rows($sqlp) > 0) {
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $oes[] = $rltp;
                    }
                }
                /* else
                {
                $response = array('success' => "0", 'error' => "Passengers Not Found");
                $this->response($this->json($response),200);
                } */
                $booking_details['People'] = $oes;
                $voucher = '';
                if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher
                    if ($sms_sender_id == 'TXIVXI'){
                        $voucher_html = $this->createVoucherHTML($booking_details);
                        $file_path = $this->createPDF($booking_details, $voucher_html);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $file_path = $this->generateHotelVoucherDompdf($booking_details);
                        // $file_path = $this->createCotravPDF($booking_details, $voucher_html);
                    }
                    $voucher = $file_path;
                }
                // $response = array('success' => "0", 'error' => $voucher);
                // $this->response($this->json($response),200);
                $user_id = $booking_details['user_id'];
                
                $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
                $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
                
                $booking_details['costing_including_gst']=$total;
                $per_night_price = $paid_by_taxivaxi / $vendor_room_nights; 
                        if ($is_vendor_gst_applicable == '1') 
            			{
                            if($booking_details['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.12,2);
                                }
                            }
            				$vendor_tax_amount = $paid_by_taxivaxi - $vendor_taxable_amount;  
            				
            				$vendor_non_taxable_amount=$extras;
            			}else {
            				$vendor_taxable_amount = 0 ;
            				$vendor_tax_amount = '0.00';
            			}


            if ($is_prepaid_booking == '1') {

   
                $getpaidbytaxivaxi = mysqli_query($this->db, "
                    SELECT paid_by_taxivaxi AS old_paid_by_taxivaxi 
                    FROM hotel_invoice 
                    WHERE booking_id = '$booking_id'
                ");

                $row = mysqli_fetch_assoc($getpaidbytaxivaxi);
                $old_paid_by_taxivaxi = $row['old_paid_by_taxivaxi'] ?? 0;

            
                if ($old_paid_by_taxivaxi <= 0) {

                    $check = mysqli_query($this->db, "
                        SELECT id FROM hotel_payment_requests 
                        WHERE booking_id = '$booking_id'
                    ");

                    mysqli_query($this->db, "
                        UPDATE hotel_bookings 
                        SET is_payment_complete='1'
                        WHERE id = '$booking_id'
                    ");

                    if (mysqli_num_rows($check) > 0) {

                    
                        mysqli_query($this->db, "UPDATE hotel_payment_requests SET
                            request_taxivaxi_user_id = '$auth_id',
                            requested_date_of_payment = now(),
                            requested_amount = '$paid_by_taxivaxi',
                            voucher = '$payment_proof',
                            amount_paid = '$paid_by_taxivaxi',
                            payment_date = now(),
                            response_taxivaxi_user_id = '$auth_id',
                            responded_at = now(), 
                            requested_account_no = '$portal_used',
                            requested_beneficiary_name = '',
                            requested_bank_name = '',
                            requested_ifsc_code = '',
                            request_comment = '',
                            hotel_id = '$hotel_id',
                            upi_qr_code = '',
                            payment_link = '',
                            payment_status = 5,
                            request_type = '',
                            is_budget_approved = '2',
                            payment_request_proof = '$payment_proof'
                        WHERE booking_id = '$booking_id'");

                    } else {

                    
                        mysqli_query($this->db, "INSERT INTO hotel_payment_requests(
                            request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, 
                            voucher, amount_paid, payment_date, response_taxivaxi_user_id,
                            requested_account_no, requested_beneficiary_name, requested_bank_name, requested_ifsc_code, 
                            request_comment, hotel_id, upi_qr_code, payment_link, payment_status, request_type, 
                            is_budget_approved, payment_request_proof, responded_at
                        )
                        VALUES (
                            '$auth_id', '$booking_id', now(), '$paid_by_taxivaxi', 
                            '$payment_proof', '$paid_by_taxivaxi', now(), '$auth_id',
                            '$portal_used', '', '', '', 
                            '', '$hotel_id', 
                            '', '', 5, '', 
                            '2', '$payment_proof', now()
                        )");
                    }

                } else {

                
                    if ($old_paid_by_taxivaxi == $paid_by_taxivaxi) {

                        $check = mysqli_query($this->db, "
                            SELECT id FROM hotel_payment_requests 
                            WHERE booking_id = '$booking_id'
                        ");

                        mysqli_query($this->db, "
                            UPDATE hotel_bookings 
                            SET is_payment_complete='1'
                            WHERE id = '$booking_id'
                        ");

                        if (mysqli_num_rows($check) > 0) {

                            // UPDATE
                            mysqli_query($this->db, "UPDATE hotel_payment_requests SET
                                request_taxivaxi_user_id = '$auth_id',
                                requested_date_of_payment = now(),
                                requested_amount = '$paid_by_taxivaxi',
                                voucher = '$payment_proof',
                                amount_paid = '$paid_by_taxivaxi',
                                payment_date = now(),
                                response_taxivaxi_user_id = '$auth_id',
                                responded_at = now(), 
                                requested_account_no = '$portal_used',
                                requested_beneficiary_name = '',
                                requested_bank_name = '',
                                requested_ifsc_code = '',
                                request_comment = '',
                                hotel_id = '$hotel_id',
                                upi_qr_code = '',
                                payment_link = '',
                                payment_status = 5,
                                request_type = '',
                                is_budget_approved = '2',
                                payment_request_proof = '$payment_proof'
                            WHERE booking_id = '$booking_id'");

                        } else {

                            
                            mysqli_query($this->db, "INSERT INTO hotel_payment_requests(
                                request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, 
                                voucher, amount_paid, payment_date, response_taxivaxi_user_id,
                                requested_account_no, requested_beneficiary_name, requested_bank_name, requested_ifsc_code, 
                                request_comment, hotel_id, upi_qr_code, payment_link, payment_status, request_type, 
                                is_budget_approved, payment_request_proof, responded_at
                            )
                            VALUES (
                                '$auth_id', '$booking_id', now(), '$paid_by_taxivaxi', 
                                '$payment_proof', '$paid_by_taxivaxi', now(), '$auth_id',
                                '$portal_used', '', '', '', 
                                '', '$hotel_id', 
                                '', '', 5, '', 
                                '2', '$payment_proof', now()
                            )");
                        }

                    } else {

                        
                        mysqli_query($this->db, "
                            UPDATE hotel_bookings 
                            SET is_payment_complete = 0 
                            WHERE id = '$booking_id'
                        ");
                    }
                }
            }
                     
                if (!$invoice_id) {
                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"
                            . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "
                            . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "
                            . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "
                            . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"
                            . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "
                            . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "
                            . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "
                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable,extras,client_extras,payment_proof) VALUES "
                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable','$extras','$client_extras','$payment_proof')");
                    $invoice_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable',extras='$extras',client_extras='$client_extras'
							WHERE  id = '$invoice_id'");
                    }
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }

              


                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',
                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");
                mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
      
                if ($current_time_diff == 0) { // If fresh booking, send email
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                        $mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                    }

                    if ($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                    $raised_by=$booking_details['created_type'];
                    $booking_details['email']=$booking_details['user_email'];
                    $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Assigned', $billing_entity);
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                    $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;

                    if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                        if ($send_email == 1) {
                            if ($status == 'Assigned') 
                            {
                                if ($sms_sender_id == 'TXIVXI'){
                                    $this->sendAsyncEmail("sendEmail",$to,  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    if ($admin_id == '56') // Kama Ayurveda
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }
                                    if ($admin_id == '138') // Pragati
                                    {   $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    if ($admin_id == '56') // Kama Ayurveda
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    }
                                    if ($admin_id == '138') // Pragati
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    }
                                }
                            } 
                            else {
                                if ($sms_sender_id == 'TXIVXI'){
                                    $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                }
                            }
                        }
                    }else{
                        foreach ($oes as $oe) {
                            if ($send_email == 1) {
                                    $people_name = $oe["people_name"];
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                        
                                    }
                            }
                        }
                    }

                    
                    //Email to employee
                    foreach ($oes as $oe) {
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                        $regards = $email_content_details['regards'];
                        $support_number = $email_content_details['hotel_support_number'];
                        $people_name = $oe["people_name"];
                        if ($send_sms == 1) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $template_name = "Hotel Booking Assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                    'hotel' => substr($assigned_hotel, 0, 29),
                                    'hotel_address' => substr($assigned_hotel_address, 0, 29),
                                    'hotel_contact' => $hotel_contact,
                                    'voucher_no' => $voucher_number,
                                    'room_type' => $assigned_room_type,
                                    'checkedin_date' => $checkin_date,
                                    'number' => $taxivaxi_support_numbers
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }else if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }
                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";
                            // sendSMS($oe['people_contact'], $msg);
                            //Send WhatsApp Message
                            $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];
                            if ($sms_sender_id == 'TXIVXI'){
                                sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            }else if($sms_sender_id == 'COTRAV'){
                                if($is_whatsapp_sent){
                                    if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
                                    }else{
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);
                                    }
                                }
                            }
                            // sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            //$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);
                        }
                    }
                }
                $currentDateTime = new DateTime(); 
                $arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body1 = bookingAssignedToHotel($booking_details, $oes);
                    if ($arrivalDateTime > $currentDateTime) {
                    //sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "hotel@cotrav.co");
                    }
                }else if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                    $mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);
                    if ($arrivalDateTime > $currentDateTime) {
                    //sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);
                    }
                    if ($sms_sender_id == 'COTRAV'){
                        $refno = $booking_details['reference_no'];
                        $number =TAXIVAXI_HOTEL_NUMBER;
                        $dynamicData = [$refno,$number];
                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);
                    }
                }
                if($is_sms_sent){
                     newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully', 'invoice_id' => $invoice_id);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Assign!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function assignSBTHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $assigned_hotel = mysqli_escape_string($this->db, $this->_request['assigned_hotel']);
        $assigned_room_type = $this->_request['assigned_room_type'];
        $assigned_hotel_address = mysqli_escape_string($this->db, $this->_request['assigned_hotel_address']);
        $hotel_contact = mysqli_escape_string($this->db, $this->_request['hotel_contact']);
        $hotel_email = mysqli_escape_string($this->db, $this->_request['hotel_email']);
        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);
        $daily_breakfast = $this->_request['daily_breakfast'];
        $meal_plan = $this->_request['meal_plan'];
        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $seller_voucher = $this->_request['seller_voucher'];
        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);
        $is_prepaid_booking = $this->_request['is_prepaid_booking'];
        $agent_id = $voucher_number;
        $service_tax_paid = $this->_request['service_tax_paid'];
        $taxivaxi_comment = $this->_request['taxivaxi_comment'];
        $is_ac_room = $this->_request['is_ac_room'];
        $room_price = $this->_request['room_price'];
        $hotel_id = $this->_request['hotel_id'];
        $is_vendor_registered = $this->_request['is_vendor_registered'];
        $vendor_gst_id = $this->_request['vendor_gst_id'];
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $sac_code = $this->_request['sac_code'];
        if ($this->_request['vendor_tax_amount']) {
            $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        } else {
            $vendor_tax_amount = 0;
        }
        if ($this->_request['vendor_tax_category']) {
            $vendor_tax_category = $this->_request['vendor_tax_category'];
        } else {
            $vendor_tax_category = 'NA';
        }
        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        if ($this->_request['vendor_taxable_amount']) {
            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        } else {
            $vendor_taxable_amount = 0;
        }
        if ($this->_request['vendor_non_taxable_amount']) {
            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];
        } else {
            $vendor_non_taxable_amount = 0;
        }
        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];
        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];
        $vendor_room_nights = $this->_request['vendor_room_nights'];
        $commission_earned = $this->_request['commission_earned'];
        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;
        $sms_nodes = array();
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        $hotel_comment = $this->_request['hotel_comment'];
        try {
            if($auth_id != '8')
            {
                $sqlpaymentraised = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and payment_status in(3,4,5)");
                if (mysqli_num_rows($sqlpaymentraised) > 0) {
                    $response = array('success' => "0", 'message' => 'Payment has already been raised for the booking, and it cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.','error' => 'Payment has already been raised for the booking, and it cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');
                    $this->response($this->json($response), 200);
                }
            }
            $status = 'Assigned';
            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
            if (mysqli_num_rows($sql) == 0) {
                $status = "TBA Assigned";
            }
            $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status
                    from hotel_invoice
                    where  booking_id = '$booking_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $invoice_status =   $result['invoice_status'];
                if($invoice_status != null && $invoice_status != 0){
                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 6 && $invoice_status != 7){
                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');
                        $this->response($this->json($response), 200);
                    }
                }
            }
            // $response = array('success' => "0", 'message' => $invoice_status);
            // $this->response($this->json($response), 200);
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment' 
            WHERE id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,
                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on h.id = hbe.hotel_id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details['hotel_comment'] = $hotel_comment;
                if(empty($resultb['beneficiary_name'])){ 
                    $resultb['beneficiary_name'] = 'NA';
                } else { 
                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];
                }
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } else { 
                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
                }
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } else { 
                    $resultb['bank_name'] = $resultb['bank_name'];
                }
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } else { 
                    $resultb['ifsc_code'] = $resultb['ifsc_code'];
                }
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
                } else { 
                    $resultb['upi_id'] = $resultb['upi_id'];
                }
                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $assigned_room_type;
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }
                /* if($booking_details['daily_breakfast'] == '0')
                {
                $booking_details['daily_breakfast'] = "No";
                }
                else
                {
                $booking_details['daily_breakfast'] = "Yes";
                } */
                $booking_details['voucher_number'] = $voucher_number;
                $days = $booking_details['days'];
                $billing_state_id = $booking_details['billing_state_id'];
                /* To put in right Invoice bucket */
                $has_billing_spoc_auth_level = $booking_details['has_billing_spoc_auth_level'];
                $has_billing_admin_auth_level = $booking_details['has_billing_admin_auth_level'];
                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {
                    $invoice_status = 1;
                } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 2;
                } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 6;
                }
                /* End - To put in right Invoice bucket */
                $arrival_date = $resultb['arrival_datetime'];
                $departure_date = $resultb['dep_datetime'];
                $auth_accept_time = $resultb['auth_accept_time'];
                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);
                $current_time_diff = 0; // Difference in hours
                //if($admin_id == '46')  //In case of Huawei
                //{
                //    $send_email = 0;
                //    $send_sms = 1;
                //}
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
                $this->response($this->json($response),200); */
                $hotel_mgmt_fee = 0;
                if ($days > 14) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
                } elseif ($days > 7) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
                } else {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];
                }
                $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];
                $reference_no = $resultb['reference_no'];
                $location = $resultb['city'];
                $no_of_seats = $resultb['no_of_seats'];
                $days = $resultb['days'];
                $checkin_date = date('d M Y', strtotime($resultb['arrival_datetime']));
                $invoice_id = $resultb['invoice_id'];
                $is_billed = $resultb['is_billed'];
                //Create Invoice
                $bucket_price = 0;
                if ($no_of_seats == '1') {
                    $bucket_price = $resultb['price_1'];
                } elseif ($no_of_seats == '2') {
                    $bucket_price = $resultb['price_2'];
                }
                if($admin_id == '1' && $assigned_room_type != 'Bucket 5')
                    $room_price = $bucket_price * $days;
                $per_day_price = $room_price / $days;
                $room_igst = 0;
                $room_cgst = 0;
                $room_sgst = 0;
                $room_igst_rate = 0;
                $room_cgst_rate = 0;
                $room_sgst_rate = 0;
                
                if($admin_id != '1')
                    $room_igst_rate = 18;
                $total_ex_tax = $room_price;
                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;
                $tax_on_room = $room_cgst + $room_igst + $room_sgst;
                $total = $total_ex_tax + $tax_on_room;
                $management_fee = $hotel_mgmt_fee * $days;
                if($is_hotel_mgmt_fee_per_booking)
                    $management_fee = $hotel_mgmt_fee;
                if($admin_id == '56') //If Kama, apply 2% management fee
                {
                    $management_fee = 0.02 * $total;
                }
                $mgmt_fee_igst = 0;
                $mgmt_fee_cgst = 0;
                $mgmt_fee_sgst = 0;
                $mgmt_fee_igst_rate = 0;
                $mgmt_fee_cgst_rate = 0;
                $mgmt_fee_sgst_rate = 0;
                if ($billing_state_id == '35') {
                    $mgmt_fee_cgst_rate = 9;
                    $mgmt_fee_sgst_rate = 9;
                } else {
                    $mgmt_fee_igst_rate = 18;
                }
                $taxivaxi_tax_rate = 18;
                $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;
                $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;
                $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;
                //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;
                $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
                $sub_total = $total + $management_fee + $taxivaxi_tax_charge;
                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                if (mysqli_num_rows($sqlp) > 0) {
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $oes[] = $rltp;
                    }
                }
                /* else
                {
                $response = array('success' => "0", 'error' => "Passengers Not Found");
                $this->response($this->json($response),200);
                } */
                $booking_details['People'] = $oes;
                $voucher = '';
                if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher
                    if ($sms_sender_id == 'TXIVXI'){
                        $voucher_html = $this->createVoucherHTML($booking_details);
                        $file_path = $this->createPDF($booking_details, $voucher_html);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $voucher_html = $this->createCotravVoucherHTML($booking_details);
                        $file_path = $this->createCotravPDF($booking_details, $voucher_html);
                    }
                    $voucher = $file_path;
                }
                // $response = array('success' => "0", 'error' => $voucher);
                // $this->response($this->json($response),200);
                $booking_details['costing_including_gst']=$total;
                if (!$invoice_id) {
                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"
                            . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "
                            . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "
                            . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "
                            . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"
                            . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "
                            . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "
                            . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "
                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "
                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");
                    $invoice_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
							WHERE  id = '$invoice_id'");
                    }
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',
                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");
                mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
                if ($current_time_diff == 0) { // If fresh booking, send email
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                    }
                    if ($send_email == 1) {
                        if ($status == 'Assigned') 
                        {
                            if ($sms_sender_id == 'TXIVXI'){
                                $this->sendAsyncEmail("sendEmail",$booking_details['user_email'],  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                                if ($admin_id == '56') // Kama Ayurveda
                                {
                                    $this->sendAsyncEmail("sendEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                                }
                                if ($admin_id == '138') // Kama Ayurveda
                                {
                                    $this->sendAsyncEmail("sendEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                                }
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                if ($admin_id == '56') // Kama Ayurveda
                                {
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                }
                                if ($admin_id == '138') // Kama Ayurveda
                                {
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                }
                            }
                        } 
                        else {
                            if ($sms_sender_id == 'TXIVXI'){
                                $this->sendAsyncEmail("sendEmail",$booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['user_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                            }
                        }
                    }
                    //Email to employee
                    foreach ($oes as $oe) {
                        if ($send_email == 1) {
                                $people_name = $oe["people_name"];
                                if ($sms_sender_id == 'TXIVXI'){
                                    $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                    if($oe['people_email'] != $booking_details['user_email'])
                                    $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                    $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                                    if(empty($email_content_details['cc_emails'])){
                                        if($oe['people_email'] != $booking_details['user_email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }else{
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }
                                }
                        }
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $regards = $email_content_details['regards'];
                        $support_number = $email_content_details['hotel_support_number'];
                        if ($send_sms == 1) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $template_name = "Hotel Booking Assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                    'hotel' => substr($assigned_hotel, 0, 29),
                                    'hotel_address' => substr($assigned_hotel_address, 0, 29),
                                    'hotel_contact' => $hotel_contact,
                                    'voucher_no' => $voucher_number,
                                    'room_type' => $assigned_room_type,
                                    'checkedin_date' => $checkin_date,
                                    'number' => $taxivaxi_support_numbers
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }else if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }
                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";
                            // sendSMS($oe['people_contact'], $msg);
                            //Send WhatsApp Message
                            $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];
                            //$response = array('success' => "0", 'error' => $dynamicData);
                            //$this->response($this->json($response), 200);
                            if ($sms_sender_id == 'TXIVXI'){
                                sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            }else if($sms_sender_id == 'COTRAV'){
                                if($is_whatsapp_sent){
                                    if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
                                    }else{
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);
                                    }
                                }
                            }
                            // sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            //$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);
                        }
                    }
                }
                $currentDateTime = new DateTime(); 
                $arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 
                // if ($sms_sender_id == 'TXIVXI'){
                //     $mail_body1 = bookingAssignedToHotel($booking_details, $oes);
                //     if ($arrivalDateTime > $currentDateTime) {
                //     sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "hotel@cotrav.co");
                //     }
                // }else if ($sms_sender_id == 'COTRAV'){
                //     $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                //     $mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);
                //     if ($arrivalDateTime > $currentDateTime) {
                //     sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);
                //     }
                //     if ($sms_sender_id == 'COTRAV'){
                //         $refno = $booking_details['reference_no'];
                //         $number =TAXIVAXI_HOTEL_NUMBER;
                //         $dynamicData = [$refno,$number];
                //         sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);
                //     }
                // }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully', 'invoice_id' => $invoice_id);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Assign!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function assignHotelBookingNew()
    {
         
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->_request['booking_id'];
        $assigned_hotel = mysqli_escape_string($this->db, $this->_request['assigned_hotel']);
        $assigned_room_type = $this->_request['assigned_room_type'];
        $assigned_hotel_address = mysqli_escape_string($this->db, $this->_request['assigned_hotel_address']);
        $hotel_contact = mysqli_escape_string($this->db, $this->_request['hotel_contact']);
        $hotel_email = mysqli_escape_string($this->db, $this->_request['hotel_email']);
        $voucher_number = mysqli_escape_string($this->db, $this->_request['voucher_number']);
        $daily_breakfast = $this->_request['daily_breakfast'];
        $meal_plan = $this->_request['meal_plan'];
        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $seller_voucher = $this->_request['seller_voucher'];
        $portal_used = mysqli_escape_string($this->db, $this->_request['portal_used']);
        $is_prepaid_booking = $this->_request['is_prepaid_booking'];
        $agent_id = $voucher_number;
        $service_tax_paid = $this->_request['service_tax_paid'];
        $taxivaxi_comment = $this->_request['taxivaxi_comment'];
        $is_ac_room = $this->_request['is_ac_room'];
        $room_price = $this->_request['room_price'];
        $hotel_id = $this->_request['hotel_id'];
        $is_vendor_registered = $this->_request['is_vendor_registered'];
        $vendor_gst_id = $this->_request['vendor_gst_id'];
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $sac_code = $this->_request['sac_code'];
        if ($this->_request['vendor_tax_amount']) {
            $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        } else {
            $vendor_tax_amount = 0;
        }
        if ($this->_request['vendor_tax_category']) {
            $vendor_tax_category = $this->_request['vendor_tax_category'];
        } else {
            $vendor_tax_category = 'NA';
        }
        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        if ($this->_request['vendor_taxable_amount']) {
            $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        } else {
            $vendor_taxable_amount = 0;
        }
        if ($this->_request['vendor_non_taxable_amount']) {
            $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];
        } else {
            $vendor_non_taxable_amount = 0;
        }
        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];
        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];
        $vendor_room_nights = $this->_request['vendor_room_nights'];
        $commission_earned = $this->_request['commission_earned'];
        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];
        $send_sms = $this->_request['send_sms'];
        $send_email = $this->_request['send_email'];
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        // $paid_by_taxivaxi =  $vendor_non_taxable_amount ;

    $getassignhotelname = mysqli_query($this->db, "SELECT `hotel_name` FROM `hotels` WHERE `id` = $hotel_id");


if ($getassignhotelname && mysqli_num_rows($getassignhotelname) > 0) {
    $row = mysqli_fetch_assoc($getassignhotelname);
    $assigned_hotel = $row['hotel_name'];
}


        $sms_nodes = array();
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        $hotel_comment = $this->_request['hotel_comment'];
        try 
        {
            if($auth_id != '8' && $auth_id != '6' && $auth_id != '103' && $auth_id != '156' && $auth_id != '46')
            {
                $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");
                if (mysqli_num_rows($sqlpaymentraised) > 0) {
                    $response = array('success' => "0", 'message' => 'Booking cannot be reassigned.','error' => 'Booking cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');
                    $this->response($this->json($response), 200);
                }
            }
            $status = 'Assigned';
            $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
            if (mysqli_num_rows($sql) == 0) {
                $status = "TBA Assigned";
            }
            $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status
                    from hotel_invoice
                    where  booking_id = '$booking_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $invoice_status =   $result['invoice_status'];
                if($invoice_status != null && $invoice_status != 0){
                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 6 && $invoice_status != 7){
                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');
                        $this->response($this->json($response), 200);
                    }
                }
            }
            // $response = array('success' => "0", 'message' => $invoice_status);
            // $this->response($this->json($response), 200);
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number', 
            assigned_hotel = '$assigned_hotel',	assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact', 
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast', 
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(), 
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment', 
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment' 
            WHERE id = '$booking_id'");
          
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,
                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                left join hotel_billing_entities hbe 
    ON h.id = hbe.hotel_id
   AND hbe.is_deleted = 0 
   AND hbe.is_verified = 1
   AND hbe.id = (
        SELECT MAX(id) 
        FROM hotel_billing_entities 
        WHERE hotel_id = h.id 
          AND is_verified = 1 
          AND is_deleted = 0
    )

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details['hotel_comment'] = $hotel_comment;
                if(empty($resultb['beneficiary_name'])){ 
                    $resultb['beneficiary_name'] = 'NA';
                } else { 
                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];
                }
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } else { 
                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
                }
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } else { 
                    $resultb['bank_name'] = $resultb['bank_name'];
                }
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } else { 
                    $resultb['ifsc_code'] = $resultb['ifsc_code'];
                }
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
                } else { 
                    $resultb['upi_id'] = $resultb['upi_id'];
                }
                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $assigned_room_type;
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }
                /* if($booking_details['daily_breakfast'] == '0')
                {
                $booking_details['daily_breakfast'] = "No";
                }
                else
                {
                $booking_details['daily_breakfast'] = "Yes";
                } */
                $booking_details['voucher_number'] = $voucher_number;
                $days = $booking_details['days'];
                $billing_state_id = $booking_details['billing_state_id'];
                /* To put in right Invoice bucket */
                $has_billing_spoc_auth_level = $booking_details['has_billing_spoc_auth_level'];
                $has_billing_admin_auth_level = $booking_details['has_billing_admin_auth_level'];
                if ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '1') {
                    $invoice_status = 1;
                } elseif ($has_billing_admin_auth_level == '1' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 2;
                } elseif ($has_billing_admin_auth_level == '0' && $has_billing_spoc_auth_level == '0') {
                    $invoice_status = 6;
                }
                /* End - To put in right Invoice bucket */
                $arrival_date = $resultb['arrival_datetime'];
                $departure_date = $resultb['dep_datetime'];
                $auth_accept_time = $resultb['auth_accept_time'];
                $days_gap = (strtotime($arrival_date) - strtotime($auth_accept_time)) / (24 * 60 * 60);
                $current_time_diff = 0; // Difference in hours
                //if($admin_id == '46')  //In case of Huawei
                //{
                //    $send_email = 0;
                //    $send_sms = 1;
                //}
                if (time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
                $this->response($this->json($response),200); */
                $hotel_mgmt_fee = 0;
                if ($days > 14) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_15'];
                } elseif ($days > 7) {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_8_14'];
                } else {
                    $hotel_mgmt_fee = $resultb['hotel_mgmt_fee_0_7'];
                }
                $is_hotel_mgmt_fee_per_booking = $resultb['is_hotel_mgmt_fee_per_booking'];
                $reference_no = $resultb['reference_no'];
                $location = $resultb['city'];
                $no_of_seats = $resultb['no_of_seats'];
                $days = $resultb['days'];
                $checkin_date = date('d M Y', strtotime($resultb['arrival_datetime']));
                $invoice_id = $resultb['invoice_id'];
                $is_billed = $resultb['is_billed'];
                //Create Invoice
                $bucket_price = 0;
                if ($no_of_seats == '1') {
                    $bucket_price = $resultb['price_1'];
                } elseif ($no_of_seats == '2') {
                    $bucket_price = $resultb['price_2'];
                }
                if($admin_id == '1' && $assigned_room_type != 'Bucket 5')
                    $room_price = $bucket_price * $days;
                $per_day_price = $room_price / $days;
                $room_igst = 0;
                $room_cgst = 0;
                $room_sgst = 0;
                $room_igst_rate = 0;
                $room_cgst_rate = 0;
                $room_sgst_rate = 0;
                /*if ($per_day_price >= 1000 && $per_day_price < 7500) {
                    if ($billing_state_id == '35') {
                        $room_cgst_rate = 6;
                        $room_sgst_rate = 6;
                    } else {
                        $room_igst_rate = 12;
                    }
                } elseif ($per_day_price >= 7500) {
                    if ($billing_state_id == '35') {
                        $room_cgst_rate = 9;
                        $room_sgst_rate = 9;
                    } else {
                        $room_igst_rate = 18;
                    }
                }*/
                /* elseif($per_day_price >= 7500)
                {
                if($billing_state_id == '35')
                {
                $room_cgst_rate = 14;
                $room_sgst_rate = 14;
                }
                else
                {
                $room_igst_rate = 28;
                }
                } */
                /*if ($admin_id == '46' || $admin_id == '56') { //Huawei or Kama
                    $room_cgst_rate = 9;
                    $room_sgst_rate = 9;
                    $room_igst_rate = 0;
                }*/
                if($admin_id != '1')
                    $room_igst_rate = 18;
                $total_ex_tax = $room_price;
                $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
                $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
                $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;
                $tax_on_room = $room_cgst + $room_igst + $room_sgst;
                $total = $total_ex_tax + $tax_on_room;
                $management_fee = $hotel_mgmt_fee * $days;
                if($is_hotel_mgmt_fee_per_booking)
                    $management_fee = $hotel_mgmt_fee;
                if($admin_id == '56') //If Kama, apply 2% management fee
                {
                    $management_fee = 0.02 * $total;
                }
                $mgmt_fee_igst = 0;
                $mgmt_fee_cgst = 0;
                $mgmt_fee_sgst = 0;
                $mgmt_fee_igst_rate = 0;
                $mgmt_fee_cgst_rate = 0;
                $mgmt_fee_sgst_rate = 0;
                if ($billing_state_id == '35') {
                    $mgmt_fee_cgst_rate = 9;
                    $mgmt_fee_sgst_rate = 9;
                } else {
                    $mgmt_fee_igst_rate = 18;
                }
                $taxivaxi_tax_rate = 18;
                $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;
                $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;
                $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;
                //$taxivaxi_tax_charge = $taxivaxi_service_tax + $taxivaxi_sbc + $taxivaxi_kkc;
                $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
                $sub_total = $total + $management_fee + $taxivaxi_tax_charge;
                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                if (mysqli_num_rows($sqlp) > 0) {
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $oes[] = $rltp;
                    }
                }
                /* else
                {
                $response = array('success' => "0", 'error' => "Passengers Not Found");
                $this->response($this->json($response),200);
                } */
                $booking_details['People'] = $oes;
                $voucher = '';
                if ($status == 'Assigned') { //If not TBA Booking, Generate Voucher
                    if ($sms_sender_id == 'TXIVXI'){
                        $voucher_html = $this->createVoucherHTML($booking_details);
                        $file_path = $this->createPDF($booking_details, $voucher_html);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $voucher_html = $this->createCotravVoucherHTML($booking_details);
                        $file_path = $this->createCotravPDF($booking_details, $voucher_html);
                    }
                    $voucher = $file_path;
                }
                // $response = array('success' => "0", 'error' => $voucher);
                // $this->response($this->json($response),200);
                $booking_details['costing_including_gst']=$total;
                $per_night_price = $paid_by_taxivaxi / $vendor_room_nights; 
                        if ($is_vendor_gst_applicable == '1') 
            			{
                            if($booking_details['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.12,2);
                                }
                            }
            				$vendor_tax_amount = $paid_by_taxivaxi - $vendor_taxable_amount;  
            				
            				$vendor_non_taxable_amount=0;
            			}else {
            				$vendor_taxable_amount = 0 ;
            				$vendor_tax_amount = '0.00';
            			}
                     
                if (!$invoice_id) {
                    mysqli_query($this->db, "INSERT INTO hotel_invoice (booking_id,voucher,seller_voucher,"
                            . "total,total_ex_tax,taxivaxi_charge,taxivaxi_tax_rate, mgmt_fee_igst_rate, "
                            . "mgmt_fee_cgst_rate, mgmt_fee_sgst_rate, mgmt_fee_igst, mgmt_fee_cgst, "
                            . "mgmt_fee_sgst, room_igst_rate, room_cgst_rate, room_sgst_rate, room_igst, "
                            . "room_cgst, room_sgst, taxivaxi_tax_charge,sub_total,created_by,"
                            . "paid_by_taxivaxi,tax_on_room,status,is_vendor_registered, vendor_gst_id, "
                            . "vendor_bill_no, vendor_bill_date, sac_code, vendor_tax_amount, "
                            . "vendor_taxable_amount, vendor_non_taxable_amount, vendor_room_nights, "
                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable) VALUES "
                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable')");
                    $invoice_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
							WHERE  id = '$invoice_id'");
                    }
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                mysqli_query($this->db, "UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',
                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");
                mysqli_query($this->db, "UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'");
                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
      
                if ($current_time_diff == 0) { // If fresh booking, send email
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingAssignedSpoc($booking_details, $oes, 'spoc',$booking_details['user_name'],$email_content_details);
                    }

                    if ($sms_sender_id == 'COTRAV')
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $raised_by=$booking_details['created_type'];
                    $booking_details['email']=$booking_details['user_email'];
                    $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Assigned');
                    $to=$emailSendDetails['to'];
                    $cc_addresses = $emailSendDetails['cc_email'];
                    $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;

                    if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                        if ($send_email == 1) {
                            if ($status == 'Assigned') 
                            {
                                if ($sms_sender_id == 'TXIVXI'){
                                    $this->sendAsyncEmail("sendEmail",$to,  $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    if ($admin_id == '56') // Kama Ayurveda
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }
                                    if ($admin_id == '138') // Pragati
                                    {   $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    if ($admin_id == '56') // Kama Ayurveda
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",'sunita.kapoor@kamaayurveda.com', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    }
                                    if ($admin_id == '138') // Pragati
                                    {
                                        $cc_addresses.=",".$to;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",'sapna@pragati.group', $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                    }
                                }
                            } 
                            else {
                                if ($sms_sender_id == 'TXIVXI'){
                                    $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                }else if ($sms_sender_id == 'COTRAV'){
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                }
                            }
                        }
                    }else{
                        foreach ($oes as $oe) {
                            if ($send_email == 1) {
                                    $people_name = $oe["people_name"];
                                    if ($sms_sender_id == 'TXIVXI'){
                                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                                        $this->sendAsyncEmail("sendEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"",$file_path);
                                    }else if ($sms_sender_id == 'COTRAV'){
                                        $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"",$file_path);
                                        
                                    }
                            }
                        }
                    }

                    
                    //Email to employee
                    foreach ($oes as $oe) {
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $regards = $email_content_details['regards'];
                        $support_number = $email_content_details['hotel_support_number'];
                        if ($send_sms == 1) {
                            if ($sms_sender_id == 'TXIVXI'){
                                $template_name = "Hotel Booking Assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                    'hotel' => substr($assigned_hotel, 0, 29),
                                    'hotel_address' => substr($assigned_hotel_address, 0, 29),
                                    'hotel_contact' => $hotel_contact,
                                    'voucher_no' => $voucher_number,
                                    'room_type' => $assigned_room_type,
                                    'checkedin_date' => $checkin_date,
                                    'number' => $taxivaxi_support_numbers
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }else if ($sms_sender_id == 'COTRAV'){
                                $template_name = "booking_assigned"; 
                                $placeholders = [
                                    'name' => $people_name,
                                    'reference_no' => $reference_no,
                                ];
                                $sms_nodes[] = [
                                    'template_name' => $template_name,
                                    'contact_no' => $oe['people_contact'],
                                    'placeholders' => $placeholders
                                ];
                            }
                            // $msg = "Dear $people_name,\n\nYour Booking ID $reference_no assigned by TaxiVaxi.\n\nHotel: " . substr($assigned_hotel, 0, 29) . "\nHotel Address: " . substr($assigned_hotel_address, 0, 29) . "\nHotel Contact: $hotel_contact\nVoucher No.: $voucher_number\nRoom Type: $assigned_room_type\nCheck-In Date: $checkin_date\n\nIn case of any query, please call at " . $taxivaxi_support_numbers . ".\n\nRegards,\nTaxiVaxi";
                            // sendSMS($oe['people_contact'], $msg);
                            //Send WhatsApp Message
                            $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$taxivaxi_support_numbers"];
                            if ($sms_sender_id == 'TXIVXI'){
                                sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            }else if($sms_sender_id == 'COTRAV'){
                                if($is_whatsapp_sent){
                                    if($email_content_details['admin_id'] == "76" || $email_content_details['admin_id'] == "0"){
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
                                    }else{
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned6', $dynamicData,$voucher,$reference_no);
                                    }
                                }
                            }
                            // sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '91'.$oe['people_contact'],$reference_no);
                            //$res = sendWhatsappMessage('hotel_booking_assigned', $dynamicData, $voucher, '919881102875',$reference_no);
                        }
                    }
                }
                $currentDateTime = new DateTime(); 
                $arrivalDateTime = new DateTime($booking_details['arrival_datetime']); 
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body1 = bookingAssignedToHotel($booking_details, $oes);
                    if ($arrivalDateTime > $currentDateTime) {
                    //sendEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1, "hotel@cotrav.co");
                    }
                }else if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $mail_body1 = cbookingAssignedToHotel($booking_details, $oes,$email_content_details);
                    if ($arrivalDateTime > $currentDateTime) {
                    //sendCotravEmail($hotel_email, $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body1);
                    }
                    if ($sms_sender_id == 'COTRAV'){
                        $refno = $booking_details['reference_no'];
                        $number =TAXIVAXI_HOTEL_NUMBER;
                        $dynamicData = [$refno,$number];
                        //sendCheerioWhatsTXIVXIappMessageWithoutHeader($resultb['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);
                    }
                }
                if($is_sms_sent){
                     newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Assigned Successfully', 'invoice_id' => $invoice_id);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Assign!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

}
