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
        
        $client_extras_gst_rate = $this->_request['client_extras_gst_rate'];
        $client_extras_gst_amount = $this->_request['client_extras_gst_amount'];
        $client_extras_comment = $this->_request['client_extras_comment'];
        $vendor_extras_gst_rate = $this->_request['vendor_extras_gst_rate'];
        $vendor_extras_gst_amount = $this->_request['vendor_extras_gst_amount'];

         $vendor_non_taxable_amount= $vendor_non_taxable_amount+floatval($extras)+$vendor_extras_gst_amount;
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
                $checkout_date = date('d M Y', strtotime($resultb['dep_datetime']));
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
                $sub_total = $total + $management_fee + $taxivaxi_tax_charge + $client_extras + $client_extras_gst_amount;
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
            				
            				$vendor_non_taxable_amount=$extras+$vendor_extras_gst_amount;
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
                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable,extras,client_extras,payment_proof,extras_gst_amount,extras_gst,client_extras_gst_amount,client_extras_gst,extra_comment) VALUES "
                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable','$extras','$client_extras','$payment_proof','$vendor_extras_gst_amount','$vendor_extras_gst_rate','$client_extras_gst_amount','$client_extras_gst_rate','$client_extras_comment')");
                    $invoice_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable',extras='$extras',client_extras='$client_extras',extras_gst_amount='$vendor_extras_gst_amount',extras_gst='$vendor_extras_gst_rate',client_extras_gst_amount='$client_extras_gst_amount',client_extras_gst='$client_extras_gst_rate',extra_comment='$client_extras_comment'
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
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number","$regards","$checkout_date"];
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
        
        $booking_detail_result = $this->_request['booking_detail_result'];
        $cancellation_policies = $this->_request['cancellation_policies'];
        
        
        $booking_detail_result = json_encode($booking_detail_result);
        $cancellation_policies = json_encode($cancellation_policies);
        
        $booking_detail_result = mysqli_real_escape_string($this->db, $booking_detail_result);
        $cancellation_policies = mysqli_real_escape_string($this->db, $cancellation_policies);



        $EndUserIp = $this->_request['EndUserIp'];
        $TokenId = $this->_request['TokenId'];
        $BookingMode = $this->_request['BookingMode'];
        $RequestType = $this->_request['RequestType'];
        $applied_markup = $this->_request['applied_markup'];
        
        $TBO_Booking_id = $this->_request['TBO_Booking_id'];
        $tbo_reference_no = $this->_request['tbo_reference_no'];
        $confirmation_no = $this->_request['confirmation_no'];
        $booking_ref_no = $this->_request['booking_ref_no'];
        
        // var_dump($TBO_Booking_id);die;
        
        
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
                $billing_entity  = $booking_details['billing_entity'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                
                $user_id = $booking_details['user_id'];
                
                $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
                $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
                
                $booking_details['hotel_contact'] = $hotel_contact;
                $booking_details['hotel_email'] = $hotel_email;
                
                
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
                        $file_path = $this->generateHotelVoucherDompdf($booking_details);
                        // $file_path = $this->createCotravPDF($booking_details, $voucher_html);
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
                    
                    mysqli_query($this->db, "INSERT INTO hotel_sbt_booking_details (booking_id,tbo_booking_id,booking_detail_result	,"

                            . "cancellation_policies,EndUserIp,TokenId,BookingMode, RequestType) VALUES "

                            . "('$booking_id','$TBO_Booking_id','$booking_detail_result','$cancellation_policies','$EndUserIp',"

                            . "'$TokenId','$BookingMode','$RequestType')");

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
							WHERE  id = '$invoice_id'");
							
						mysqli_query($this->db, "UPDATE hotel_sbt_booking_details set tbo_booking_id='$TBO_Booking_id', booking_detail_result = '$booking_detail_result', cancellation_policies = '$cancellation_policies', EndUserIp = '$EndUserIp', TokenId = '$TokenId', BookingMode = '$BookingMode', RequestType = '$RequestType'

							WHERE  booking_id = '$booking_id'");
							
				    }
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                
                // var_dump('not');die;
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
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                                    $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                                    
                                   
                                    if(empty($email_content_details['cc_emails'])){
                                        if($oe['people_email'] != $booking_details['user_email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }else{
                                        // $oe['people_email'] = "pratiksha.choudhary@cotrav.co";
                                        //  var_dump($file_path);die;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }
                                }
                        }
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                        // $hotel_contact = "1234567890";
                                        
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
                                        
                                        // var_dump($s);die;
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
                //     $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
            if($auth_id != '8' && $auth_id != '6' && $auth_id != '103' && $auth_id != '156' && $auth_id != '46' && $auth_id != '133')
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
                        $file_path = $this->generateHotelVoucherDompdf($booking_details);
                        // $file_path = $this->createCotravPDF($booking_details, $voucher_html);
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
    
    public function generateHotelVoucherDompdf($rlt)
    {
        // $rlt = $_POST['rlt'];
        // var_dump($rlt);die;
        // ════════════════════════════════════════════════════════
        // STEP 1: ENABLE ERROR DISPLAY FOR DEBUGGING
        // ════════════════════════════════════════════════════════
        ini_set('display_errors', 1);
        error_reporting(E_ALL);
    
        // ════════════════════════════════════════════════════════
        // STEP 2: CHECK — Is Dompdf loaded?
        // ════════════════════════════════════════════════════════
        if (!class_exists('Dompdf\Dompdf')) {
            error_log('Dompdf class NOT found. Check autoload path.');
            return null;
        }
        
        $admin_id       = $rlt['admin_id'];
        $billing_entity  = $rlt['billing_entity'];
    
        // ── Theme + icon assets ────────────────────────────────
        $email_content_details = $this->getEmailContentData($admin_id, 'Hotel', $billing_entity);
        
        $company_name = $email_content_details['company_name'];
        $support_email = $email_content_details['hotel_support_email'];
        $support_no = $email_content_details['hotel_support_number'];
        
        $theme_color = $email_content_details['header_color_code'];
        // var_dump($theme_color);die;
    
        $asset_base = 'https://aws-taxivaxi-bucket.s3.us-east-2.amazonaws.com/cotravin_assets/';

        $icon_phone    = $this->dompdfSvgDataUri($asset_base . 'phone.svg', 40, 40, $theme_color);
        $icon_mail     = $this->dompdfSvgDataUri($asset_base . 'mail.svg', 40, 40, $theme_color);
        $icon_profile  = $this->dompdfSvgDataUri($asset_base . 'profile.svg', 40, 40, $theme_color);
        $icon_checkin  = $this->dompdfSvgDataUri($asset_base . 'checkIn.svg', 40, 40, $theme_color);
        $icon_checkout = $this->dompdfSvgDataUri($asset_base . 'checkOut.svg', 40, 40, $theme_color);
        $icon_meal     = $this->dompdfSvgDataUri($asset_base . 'meal.svg', 40, 40, $theme_color);
        $icon_location = $this->dompdfSvgDataUri($asset_base . 'location.svg', 40, 40, $theme_color);
        $icon_check    = $this->dompdfSvgDataUri($asset_base . 'Checkmark.svg', 35, 35, $theme_color);
    
        // ── Data ────────────────────────────────────────────────
        $booking_ref_no = $rlt['reference_no'];
        $hotel_name     = htmlspecialchars($rlt['assigned_hotel']);
        $hotel_address  = htmlspecialchars($rlt['assigned_hotel_address']);
        $room_type      = htmlspecialchars($rlt['assigned_room_type']);
        $room_occupancy = htmlspecialchars($rlt['room_occupancy']);
        $hotel_email    = !empty($rlt['hotel_email']) ? htmlspecialchars($rlt['hotel_email']) : 'NA';
        $hotel_contact  = !empty($rlt['hotel_contact']) ? htmlspecialchars($rlt['hotel_contact']) : 'NA';
        $checkin        = date('d M Y h:i A', strtotime($rlt['arrival_datetime']));
        $checkout       = date('d M Y h:i A', strtotime($rlt['dep_datetime']));
        $assign_time    = date('d M Y', strtotime($rlt['taxivaxi_assign_time']));
        $person_name    = htmlspecialchars($rlt['people_name']);
        $person_contact = htmlspecialchars($rlt['people_contact']);
        $person_email   = htmlspecialchars($rlt['people_email']);
        $meal_plan      = htmlspecialchars($rlt['meal_plan']);
        $agent_id       = htmlspecialchars($rlt['agent_id']);
        
        
    
        // optional google map link if available
        $address = !empty($rlt['hotel_google_address'])
            ? htmlspecialchars($rlt['hotel_google_address'])
            : '#';
            
        // $address = "52/8, Katraj Bypass, Wadgaon Budruk - Narhe Rd, Vishnupuram Colony, Ambegaon BK, Pune";
        $google_location_url = "https://www.google.com/maps/search/?api=1&query=" . urlencode($address);
        
        // ── Logos ───────────────────────────────────────────────
        
        // var_dump($email_content_details);die;
        $use_cotrav_logo = 0;
        $sql = mysqli_query($this->db, "SELECT use_cotrav_logo FROM admins WHERE id='$admin_id'");
        if (mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_assoc($sql);
            $use_cotrav_logo = intval($row['use_cotrav_logo']);
        }
    
        $main_entity_logo = !empty($email_content_details['main_entity_logo']) ? $email_content_details['main_entity_logo'] : '';
        $client_icon      = !empty($email_content_details['icon']) ? $email_content_details['icon'] : '';
    
        $logo_left = ($use_cotrav_logo == 1)
            ? '<img src="https://corporate.taxivaxi.com/image/cotrav_logo.png" style="height:45px;">'
            : '';
    
        $logo_right = $main_entity_logo
            ? '<img src="'.$main_entity_logo.'" style="height:45px;">'
            : '';
    
        $logo_center = $client_icon
            ? '<img src="'.$client_icon.'" style="height:45px;">'
            : '';
            
       
        $agent_html = '';
        if (!empty($agent_id)) {
            $agent_html = '<div class="pill-wrap1">
                <span class="pill1">Hotel Voucher ID: '.$agent_id.'</span>
            </div>';
        }
        
        
        $note_html = '';
        if (!empty($agent_id)) {
            $note_html = '<div class="section-heading1">
                Note : Please use your Voucher ID ('.$agent_id.') at the hotel during check-in.
            </div>';
        }
    
        // ── Guest rows ──────────────────────────────────────────
        $guest_rows = '';
        
        
        $guests =[];
        foreach($rlt['People'] as $i => $people){
            $guests[$i]['name'] = $people['people_name'];
            $guests[$i]['email'] = $people['people_email'];
            $guests[$i]['contact'] = $people['people_contact'];
            $guests[$i]['gender'] = $people['gender'];
        }
        
        
    
        foreach ($guests as $i => $guest) {
            $g_name    = htmlspecialchars($guest['name']);
            $g_email   = htmlspecialchars($guest['email']);
            $g_contact = htmlspecialchars($guest['contact']);
            $g_gender  = htmlspecialchars($guest['gender']);
            $num       = $i + 1;
    
            $guest_rows .= '
            <div style="border-top:1px solid #ede9fe; padding:5px 0 3px;">
                <div style="font-size:18px; color:#888;">Guest '.$num.'</div>
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-top:-10px !important">
                    <tr valign="top"  style="margin:0 !important">

                        <td width="50%">
                            <table cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="width:20px; padding:0px !important ;vertical-align:top;">
                                        <img src="'.$icon_profile.'" style="width:40px; margin-top:10px;padding:0px !important ;">
                                    </td>
                                    <td style="font-size:25px; padding:0px !important ; vertical-align:middle;padding:0px !important ; ">
                                        '.$g_name.' (' .$g_gender. ')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    
                        <td width="25%">
                            <table cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="width:20px;padding:0px !important ; vertical-align:top;">
                                        <img src="'.$icon_mail.'" style="width:40px; margin-top:10px;padding:0px !important ;">
                                    </td>
                                    <td style="font-size:25px; padding:0px !important ;vertical-align:middle;padding:0px !important ; ">
                                        '.$g_email.'
                                    </td>
                                </tr>
                            </table>
                        </td>
                    
                        <td width="25%">
                            <table cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td style="width:20px;padding:0px !important ; vertical-align:top;">
                                        <img src="'.$icon_phone.'" style="width:40px; margin-top:10px;padding:0px !important ;">
                                    </td>
                                    <td style="font-size:25px;padding:0px !important ;vertical-align:middle;padding:0px !important ; ">
                                        '.$g_contact.'
                                    </td>
                                </tr>
                            </table>
                        </td>
                    
                    </tr>
                </table>
            </div>';
        }
        
         
    
            
            
        // ── HTML ────────────────────────────────────────────────
        $html = '<!DOCTYPE html>
    <html>
    <head>
    <meta charset="UTF-8"/>
    <style>
    * { padding-left:3px; padding-top:3px; padding-bottom:3px; padding-right:3px; }
    body { font-family: "Poppins", sans-serif; font-size:11px; color:#111; }
    @page { size:A4; margin:10px; }
    .page-wrap { border:3px solid '.$theme_color.'; padding:40px !important; min-height:240mm; margin:28px; }
    .page-break { page-break-after:always; }
    .voucher-title { text-align:center; font-size:35px; font-weight:bold; color:'.$theme_color.'; letter-spacing:1px; margin-bottom:5px !important;margin-top:15px !important; }
    .pill-wrap { text-align:center; margin-bottom:1px; }
    .pill { display:inline-block; background:'.$theme_color.'; color:#fff; font-weight:bold; font-size:25px; padding:15px 44px; border-radius:30px; }
    .pill-wrap1 { text-align:center; margin-bottom:1px; }
    .pill1 { display:inline-block; background:#FFFFE0; color:#000; font-weight:bold; font-size:25px; padding:15px 44px; border-radius:30px; }
    .booked-on { text-align:center; font-size:25px; color:#444; margin-bottom:18px; }
    .hotel-card { margin-bottom:18px; overflow:hidden; position:relative; }
    .hotel-left { width:77.5%; padding:15px 18px; vertical-align:top; border-right:1px solid #e0dff5; }
    .hotel-right { width:22.5%; vertical-align:top; text-align:center; padding:0 !important; }
    .hotel-name { font-size:35px; font-weight:bold; color:'.$theme_color.'; margin-bottom:10px; }
    .hotel-address { height:60px;font-family: "Poppins", sans-serif;font-size:22px; color:#000;  }
    .hotel-divider { border:none; border-top:1px solid #e0dff5; }
    .contact-bold { font-size:25px; font-weight:bold; color:#111; }
    .confirmed-badge { width:88%; color:#fff; font-size:15px; padding:0 !important; text-align:center; margin-top:-18px;}
    .pin-area { width:100%;display:block;padding:12px 8px 8px; text-align:center;padding:0 !important ;font:size:25px}
    .google-loc { font-size:20px; color:'.$theme_color.'; font-weight:bold; text-decoration:none;padding:0 !important }
    .attendee-heading { font-size:15px; font-weight:bold; margin-bottom:5px; }
    .attendee-info { font-size:30px; color:#333; margin:5px !important; padding-top:5px; padding-bottom:10px; }
    .room-card { border:1.5px solid '.$theme_color.'; border-radius:10px; margin-bottom:16px; overflow:hidden; }
    .room-bar { width:7px; background:'.$theme_color.'; vertical-align:top; }
    .room-body { padding:14px 16px; vertical-align:top; }
    .room-title { font-size:30px; font-weight:bold; color:'.$theme_color.'; margin-bottom:12px; }
    .ci-bold { font-size:25px; font-weight:bold;padding:0px !important }
    .section-heading { font-size:30px; font-weight:bold; margin-bottom:10px; margin-top:30px; }
    .section-heading1 { font-size:20px; font-weight:bold;margin-bottom:10px; margin-top:30px; }
    .policy-list, .terms-list { margin:0 0 10px 18px; padding:0; }
    .policy-list li, .terms-list li { font-size:22px; color:#333; margin-bottom:4px; line-height:1.65; }
    .terms-para { font-size:22px; color:#333; line-height:1.7; margin-bottom:8px; }
    .support-row { font-size:22px; color:#333; margin-bottom:6px; }
    .icon20 { width:50px; height:50px; display:block;margin-top:15px !important }
    .icon18 { width:40px; height:40px; display:block;margin-top:5 !important; }
    .icon15 { width:15px; height:15px; display:block; }
    .icon50 { width:55%;display:block; text-align:center }
    .support-row td {
        vertical-align: middle;
    }
    </style>
    </head>
    <body>
    
    <div class="page-wrap">
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:14px;">
    <tr>
        <td width="33%" align="left" valign="middle">'.$logo_left.'</td>
        <td width="34%" align="center" valign="middle">'.$logo_center.'</td>
        <td width="33%" align="right" valign="middle">'.$logo_right.'</td>
    </tr>
    </table>
    
    <div class="voucher-title">BOOKING VOUCHER</div>
    <div class="pill-wrap"><span class="pill">Booking ID: '.$booking_ref_no.'</span></div>
    '.$agent_html.'
    <div class="booked-on">Booked on: '.$assign_time.'</div>
    
    <div class="hotel-card">
    
        <img src="https://corporate.taxivaxi.com/image/Outline_Voucher-08-023.png"
             style="position:absolute; top:0; left:0; width:99%; height:17.5%; z-index:0;">
    
        <div class="hotel_card" style="position:relative; z-index:1; padding:15px;">
            
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr valign="top">
                    <td class="hotel-left">
                        <div class="hotel-name">'.$hotel_name.'</div>
                        <hr class="hotel-divider"/>
                        <div class="hotel-address">'.$hotel_address.'</div>
                        <hr class="hotel-divider"/>
                        <table cellpadding="0" cellspacing="0" style="padding-right:0px !important;margin-top:-20px !important">
                            <tr valign="middle" style="padding-right:0px !important;">
                                <td style="padding:0px !important;">
                                   <img src="'.$icon_phone.'" style="width:40px; margin-top:10px;padding:0px !important ;">
                                </td>
                                <td class="contact-bold" style="padding-right:0px !important;">'.$hotel_contact.'</td>
                                <td style="padding-left:30px !important;">
                                    <img src="'.$icon_mail.'" class="icon20" style="padding-right:0px !important;">
                                </td>
                                <td class="contact-bold" style="padding:0px !important;">'.$hotel_email.'</td>
                            </tr>
                        </table>
                    </td>
                    <td class="hotel-right">
                        <div class="confirmed-badge">
                            <table cellpadding="0" cellspacing="0" style="margin-top:8px !important;">
                                <tr valign="middle" style="margin-top:20px !important;">
                                    <td style="padding:0px !important; ">
                                        
                                        <img src="https://corporate.taxivaxi.com/image/check_icon.svg" style="width:35px; height:35px; display:block;padding-right:0px !important;">
                                    </td>
                                    <td class="contact-bold" style="padding-right:0px !important;color:#03A339;font-size:22px"> CONFIRMED</td>
                                </tr>
                            </table>
                        </div>
                        <div class="pin-area" style="margin:15px !important">
                            <a href="'.$google_location_url.'" target="_blank" class="google-loc" style="padding-right:0px !important;">
                                <img src="'.$icon_location.'" class="icon50" style="padding-right:0px !important;"><br>
                                Google Location
                            </a>
                        </div>
                    </td>
                </tr>
            </table>
    
        </div>
    
    </div>
    
    <div class="attendee-info">
        <strong>'.$person_name.' </strong>-&nbsp;&nbsp;
        <strong> '.$person_email.'</strong>
    </div>
    
    <div class="room-card" style="margin:10px !important;">
    <table width="100%" cellpadding="0" cellspacing="0" style="margin:10px !important;">
    <tr valign="top" style="margin:10px !important;">
    <td class="room-bar" style="margin-top:10px !important;margin-bottom:10px !important;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
    <td class="room-body">
        <div class="room-title" style=" margin-bottom:5; padding:8px 0 6px; padding-top:10px;margin-top:-10px !important">
            Room '.$room_occupancy.' - '.$room_type.' ('.$meal_plan.')
        </div>
        <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #ede9fe; ">
            <tr valign="middle" >
                <td width="50%">
                    <table cellpadding="0" cellspacing="0">
                        <tr valign="middle">
                            <td style="padding:0px !important;">
                                <img src="'.$icon_checkin.'" class="icon18">
                            </td>
                            <td class="ci-bold"><strong>Check-in: '.$checkin.'</strong></td>
                        </tr>
                    </table>
                </td>
                <td width="50%">
                    <table cellpadding="0" cellspacing="0">
                        <tr valign="middle">
                            <td style="padding:0px !important;">
                                <img src="'.$icon_checkout.'" class="icon18">
                            </td>
                            <td class="ci-bold"><strong>Check-out: '.$checkout.'</strong></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        '.$guest_rows.'
    </td>
    </tr>
    </table>
    </div>
    
    <div class="section-heading">General Hotel Policy</div>
    <ul class="policy-list">
        <li>The Standard check-in time: 12:00 PM</li>
        <li>The Standard check-out time: 11:00 AM</li>
        <li>Early check-in or late check-out is subject to availability and may incur additional charges.</li>
        <li>Upon confirmation of the booking the reservation become non-refundable. Any Cancellation, amendment or no show 100% of the total booking amount shall be charged as cancellation fees.</li>
        <li>Any request for early check-in or late check-out must be confirmed directly with the hotel.</li>
        <li>All guests are required to present valid ID proof at the time of check-in.</li>
        <li>'.$company_name.' is not responsible for any changes in the hotel&#39;s check-in, check-out, or other policies.</li>
    </ul>
    </div>
    
    <div class="page-break"></div>
    
    <div class="page-wrap">
    
    <div class="section-heading">Terms &amp; Conditions</div>
    <ul class="terms-list">
        <li>Issuing a valid hotel voucher (accepted by the hotel).</li>
        <li>Offering support in case of cancellations.</li>
        <li>Providing customer support and assistance if needed.</li>
        <li>Rude behaviour from hotel staff.</li>
        <li>Service issues from the agent or hotel.</li>
    </ul>
    
    '.$note_html.'
    
    <div class="section-heading">Support team</div>
    <table cellpadding="0" cellspacing="0" class="support-row">
    <tr>
        <td >
            <img src="'.$icon_phone.'" style="padding-right:0px !important;width:50px;margin-top:10px !important">
        </td>
        <td style="font-size:25px;padding-right:0px !important;">
            '.$support_no.'
        </td>
    </tr>
    </table>
    
    <table cellpadding="0" cellspacing="0" class="support-row" style="margin-top:-30px !important">
    <tr>
        <td >
            <img src="'.$icon_mail.'" style="padding-right:0px !important;width:50px;margin-top:10px !important">
        </td>
        <td style="font-size:25px;padding-right:0px !important;">
            '.$support_email.'
        </td>
    </tr>
    </table>
    </div>
    
    </body>
    </html>';
    
        // ════════════════════════════════════════════════════════
        // DOMPDF OPTIONS
        // ════════════════════════════════════════════════════════
        $options = new \Dompdf\Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isFontSubsettingEnabled', true);
        $options->set('defaultPaperSize', 'A4');
        $options->set('dpi', 150);
    
        // ════════════════════════════════════════════════════════
        // RENDER
        // ════════════════════════════════════════════════════════
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
    
        // ════════════════════════════════════════════════════════
        // SAVE FILE
        // ════════════════════════════════════════════════════════
        $doc_root = $_SERVER['DOCUMENT_ROOT'];
        error_log('DOCUMENT_ROOT = ' . $doc_root);
    
        $output_dir = $doc_root . 'images/hotel_vouchers/';
        error_log('Output dir = ' . $output_dir);
    
        if (!is_dir($output_dir)) {
            $mkdir_result = mkdir($output_dir, 0777, true);
            error_log('mkdir result = ' . ($mkdir_result ? 'success' : 'FAILED'));
            if (!$mkdir_result) {
                error_log('Cannot create directory: ' . $output_dir);
                return null;
            }
        }
    
        if (!is_writable($output_dir)) {
            error_log('Directory NOT writable: ' . $output_dir);
            chmod($output_dir, 0777);
            if (!is_writable($output_dir)) {
                error_log('Still not writable after chmod. Trying /tmp fallback.');
                $output_dir = '/tmp/hotel_vouchers/';
                if (!is_dir($output_dir)) mkdir($output_dir, 0777, true);
            }
        }
    
        $pdf_output = $dompdf->output();
        if (empty($pdf_output)) {
            error_log('Dompdf output() returned empty! Render may have failed.');
            return null;
        }
        error_log('PDF output size = ' . strlen($pdf_output) . ' bytes');
    
        $filename      = $rlt['reference_no'] . '_' . time() . '.pdf';
        $file_path     = $output_dir . $filename;
        $bytes_written = file_put_contents($file_path, $pdf_output);
    
        error_log('file_put_contents result = ' . var_export($bytes_written, true));
        error_log('file_path = ' . $file_path);
    
        if ($bytes_written === false) {
            error_log('FAILED to write file: ' . $file_path);
            return null;
        }
    
        $base_url = $this->get_image_url();
        error_log('get_image_url() = ' . $base_url);
    
        $final_url = $base_url . 'hotel_vouchers/' . $filename;
        error_log('Final URL returned = ' . $final_url);
    
        return $final_url;
        // print_r($final_url);die;
    }
        
    private function dompdfSvgDataUri($pathOrUrl, $defaultWidth = 20, $defaultHeight = 20, $fill = null)
    {
        $svg = @file_get_contents($pathOrUrl);
    
        if ($svg === false || empty($svg)) {
            return '';
        }
    
        return $this->svgStringToDataUri($svg, $defaultWidth, $defaultHeight, $fill);
    }
    
    private function svgStringToDataUri($svg, $defaultWidth = 20, $defaultHeight = 20, $fill = null)
    {
        if (empty($svg)) {
            return '';
        }
    
        // remove xml declaration
        $svg = preg_replace('/<\?xml.*?\?>/i', '', $svg);
    
        // remove doctype
        $svg = preg_replace('/<!DOCTYPE.*?>/i', '', $svg);
    
        // remove comments
        $svg = preg_replace('/<!--.*?-->/s', '', $svg);
    
        // normalize spaces
        $svg = trim($svg);
    
        // ensure xmlns exists
        if (stripos($svg, 'xmlns=') === false) {
            $svg = preg_replace('/<svg/i', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }
    
        // add width / height if missing
        if (stripos($svg, 'width=') === false) {
            $svg = preg_replace('/<svg/i', '<svg width="'.$defaultWidth.'"', $svg, 1);
        }
    
        if (stripos($svg, 'height=') === false) {
            $svg = preg_replace('/<svg/i', '<svg height="'.$defaultHeight.'"', $svg, 1);
        }
    
        // optional fill override
        if (!empty($fill)) {
            $svg = preg_replace('/fill="[^"]*"/i', 'fill="'.$fill.'"', $svg);
            $svg = preg_replace('/stroke="[^"]*"/i', 'stroke="'.$fill.'"', $svg);
        }
    
        $base64 = base64_encode($svg);
    
        return 'data:image/svg+xml;base64,' . $base64;
    }
    
    
    private function paymentNeftIcici($amount,$bank_account_no,$bank_beneficiary_name,$bank_ifsc){
        $url = "https://banking.ctapi.in/api/v1/payments/neft";

        
        
        $payload = [
            "payload" => [
                "amount"         => $amount,
                "senderAcctNo"   => "555705000060",
                "beneAccNo"      => $bank_account_no,
                "beneName"       => $bank_beneficiary_name,
                "beneIFSC"       => $bank_ifsc,
                "narration1"     => "NEFT transaction",
                "narration2"     => "SDS",
                "crpId"          => "601624111",
                "crpUsr"         => "MANOJJET",
                "aggrId"         => "MESCOMP0579",
                "aggrName"       => "BAIINFO",
                "urn"            => "SR281232924",
                "txnType"        => "RGS",
                "WORKFLOW_REQD"  => "Y"
            ]
        ];
    
        $headers = [
            "Content-Type: application/json",
            "X-Bridge-Token: eXHkDmTOwDYmnW1IoBqZVfvZG54CziXj"
        ];
    
        $ch = curl_init();
    
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ]);
    
        $response = curl_exec($ch);
    
        if (curl_errno($ch)) {
            return [
                'success' => false,
                'message' => curl_error($ch)
            ];
        }
    
        curl_close($ch);
    
        $result = json_decode($response, true);
    
        return $result;
    }
    
    private function paymentImpsIcici($amount, $bank_account_no, $bank_beneficiary_name, $bank_ifsc,$payment_request_id)
    {
        $url = "https://banking.ctapi.in/api/v1/payments/imps";
    
        
        
        $payload = [
            "payload" => [
                "beneAccNo"      => $bank_account_no,
                "beneIFSC"       => $bank_ifsc,
                "amount"         => $amount,
                "paymentRef"     => $payment_request_id,
                "senderName"     => "BAIINFO",
                "mobile"         => "9881102875",
                "retailerCode"   => "rcode",
                "passCode"       => "523c465d8b39417e99b0024101466c26",
                "bcID"           => "IBCBAI02124"
            ]
        ];
    
        $headers = [
            "Content-Type: application/json",
            "X-Bridge-Token: eXHkDmTOwDYmnW1IoBqZVfvZG54CziXj"
        ];
    
        $ch = curl_init();
    
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ]);
    
        $response = curl_exec($ch);
    
        if (curl_errno($ch)) {
            return [
                'success' => false,
                'message' => curl_error($ch)
            ];
        }
    
        curl_close($ch);
    
        $result = json_decode($response, true);
    
        return $result;
    }
    
    private function sendurgentpaymentotp()
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        
        
    
        $payment_request_ids = isset($this->_request['payment_request_ids']) ? $this->_request['payment_request_ids'] : '';
        $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : '';
    
        if (empty($payment_request_ids) || empty($booking_ids)) {
            $response = array(
                'success' => "0",
                'error' => "Payment request ids and booking ids are required"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $payment_request_arr = explode(',', $payment_request_ids);
        $booking_arr = explode(',', $booking_ids);
    
        if (count($payment_request_arr) != count($booking_arr)) {
            $response = array(
                'success' => "0",
                'error' => "Payment request ids and booking ids count mismatch"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $adminQuery = "SELECT id, username, contact_no 
                       FROM taxivaxi_admins 
                       WHERE id = '$taxivaxi_user_id' 
                       LIMIT 1";
        
        $adminSql = mysqli_query($this->db, $adminQuery);
    
        if (!$adminSql || mysqli_num_rows($adminSql) == 0) {
            $response = array(
                'success' => "0",
                'error' => "Admin not found"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $admin = mysqli_fetch_array($adminSql, MYSQLI_ASSOC);
        $mobile = '9881102875';
        $name = 'Sir';
    
        if (empty($mobile)) {
            $response = array(
                'success' => "0",
                'error' => "Admin mobile number not found"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $otp = (string) rand(10000, 99999);
        $created_at = date('Y-m-d H:i:s');
        $expired_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
        foreach ($payment_request_arr as $index => $payment_request_id) {
            
            $payment_request_id = intval(trim($payment_request_id));
            $booking_id = intval(trim($booking_arr[$index]));
    
            if ($payment_request_id <= 0 || $booking_id <= 0) {
                continue;
            }
    
            $checkOtpSql = mysqli_query($this->db, "
                SELECT id 
                FROM hotel_urgent_imps_payment_request_otp
                WHERE payment_request_id = '$payment_request_id'
                AND booking_id = '$booking_id'
                ORDER BY id DESC
                LIMIT 1
            ");
            
            if ($checkOtpSql && mysqli_num_rows($checkOtpSql) > 0) {
            
                $otpRow = mysqli_fetch_array($checkOtpSql, MYSQLI_ASSOC);
                $otp_id = $otpRow['id'];
            
                $otpQuery = "
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp = '$otp',
                        remark = '',
                        taxivaxi_user_id = '$taxivaxi_user_id',
                        otp_attempt_count = '0',
                        otp_created_at = NOW()
                    WHERE id = '$otp_id'
                ";
            
            } else {
            
                $otpQuery = "
                    INSERT INTO hotel_urgent_imps_payment_request_otp
                    (
                        payment_request_id,
                        booking_id,
                        otp,
                        otp_approved,
                        remark,
                        taxivaxi_user_id,
                        otp_attempt_count,
                        otp_created_at
                    )
                    VALUES
                    (
                        '$payment_request_id',
                        '$booking_id',
                        '$otp',
                        '0',
                        '',
                        '$taxivaxi_user_id',
                        '0',
                        NOW()
                    )
                ";
            }
            
            mysqli_query($this->db, $otpQuery);
            
            mysqli_query($this->db, "
                UPDATE hotel_payment_requests 
                SET imps_otp = '$otp' 
                WHERE id = '$payment_request_id'
            ");
        }
        
        
        $dynamicData = [$otp,'Hotel'];
        $s = sendCheerioWhatsTXIVXIappMessageWithFooterwihtoutHeader($mobile,'hotel_payment_approve', $dynamicData,$otp,'en_US');
        
        
        $content = "Dear $name ,\n\nYour OTP for hotel payment approval is $otp . Please do not share this OTP with anyone.\n\nRegards,\nCotrav Team";
        sendSMS1($mobile, $content);
                        
        // $message = "Your OTP for Urgent IMPS Payment Approval is $otp. This OTP is valid for 10 minutes.";
    
        /*
          Replace true with your existing SMS function.
          Example:
          $sms_status = $this->sendSMS($mobile, $message);
        */
        $sms_status = true;
    
        if ($sms_status) {
            $response = array(
                'success' => "1",
                'error' => $s,
                'message' => "OTP sent successfully"
            );
        } else {
            $response = array(
                'success' => "0",
                'error' => "OTP saved but SMS not sent"
            );
        }
    
        $this->response($this->json($response), 200);
    }
    
    private function verifyurgentpaymentotp()
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
    
        $payment_request_ids = isset($this->_request['payment_request_ids']) ? $this->_request['payment_request_ids'] : '';
        $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : '';
        $otp = isset($this->_request['otp']) ? trim($this->_request['otp']) : '';
        $remark = isset($this->_request['remark']) ? mysqli_real_escape_string($this->db, $this->_request['remark']) : '';
    
        if (empty($payment_request_ids) || empty($booking_ids) || empty($otp)) {
    
            $response = array(
                'success' => "0",
                'error' => "Payment request ids, booking ids and OTP are required"
            );
    
            $this->response($this->json($response), 200);
            return;
        }
    
        $payment_request_arr = explode(',', $payment_request_ids);
        $booking_arr = explode(',', $booking_ids);
    
        if (count($payment_request_arr) != count($booking_arr)) {
    
            $response = array(
                'success' => "0",
                'error' => "Payment request ids and booking ids count mismatch"
            );
    
            $this->response($this->json($response), 200);
            return;
        }
        
        
    
        $approved_count = 0;
        $failed_requests = array();
        
        
    
        foreach ($payment_request_arr as $index => $payment_request_id) {
    
            $payment_request_id = intval(trim($payment_request_id));
            $booking_id = intval(trim($booking_arr[$index]));
    
            if ($payment_request_id <= 0 || $booking_id <= 0) {
                continue;
            }
    
            $otpQuery = "SELECT hpr.*, hi.paid_by_taxivaxi
                         FROM hotel_payment_requests hpr
                         LEFT JOIN hotel_invoice hi 
                         ON hi.booking_id = hpr.booking_id
                         WHERE hpr.id = '$payment_request_id'
                         LIMIT 1";
                         
         
    
            $otpSql = mysqli_query($this->db, $otpQuery);
    
            if (!$otpSql || mysqli_num_rows($otpSql) == 0) {
                $failed_requests[] = $payment_request_id;
                continue;
            }
    
            $rlt = mysqli_fetch_array($otpSql, MYSQLI_ASSOC);
    
            $amount = $rlt['requested_amount'];
            $bank_account_no = $rlt['requested_account_no'];
            $bank_beneficiary_name = $rlt['requested_beneficiary_name'];
            $bank_ifsc = $rlt['requested_ifsc_code'];
            $booking_id = $rlt['booking_id'];
            $paid_by_taxivaxi = $rlt['paid_by_taxivaxi'];
            
            $otpMasterQuery = "
                SELECT *
                FROM hotel_urgent_imps_payment_request_otp
                WHERE payment_request_id = '$payment_request_id'
                ORDER BY id DESC
                LIMIT 1
            ";
            
           
            
            $otpMasterSql = mysqli_query($this->db, $otpMasterQuery);
            
            if(!$otpMasterSql || mysqli_num_rows($otpMasterSql) == 0){
            
                $failed_requests[] = $payment_request_id;
                continue;
            }
            
            $otpData = mysqli_fetch_array($otpMasterSql, MYSQLI_ASSOC);
            
            $stored_otp = $otpData['otp'];
            $otp_attempt_count = intval($otpData['otp_attempt_count']);
            $otp_created_at = $otpData['otp_created_at'];
            
            
            // =============================
            // OTP Expire Check (10 mins)
            // =============================
            
            $otp_time = strtotime($otp_created_at);
            $current_time = time();
            
            if(($current_time - $otp_time) > 600){
            
                mysqli_query($this->db,"
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp_approved = 2
                    WHERE id = '".$otpData['id']."'
                ");
            
                $response = array(
                    'success' => "0",
                    'otp_expired' => "1",
                    'error' => "OTP expired. Please send OTP again."
                );
            
                $this->response($this->json($response),200);
                return;
            }
            
            
            // =============================
            // Attempt Check
            // =============================
            
            if($otp_attempt_count >= 3){
            
                mysqli_query($this->db,"
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp_approved = 0, otp_attempt_count = 0
                    WHERE id = '".$otpData['id']."'
                ");
            
                $response = array(
                    'success' => "0",
                    'attempt_failed' => "1",
                    'error' => "Maximum OTP attempts exceeded. Please send OTP again."
                );
            
                $this->response($this->json($response),200);
                return;
            }
            
            
            // =============================
            // Invalid OTP Check
            // =============================
            
            if($stored_otp != $otp){
            
                mysqli_query($this->db,"
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp_attempt_count = otp_attempt_count + 1
                    WHERE id = '".$otpData['id']."'
                ");
            
                $remaining_attempts = 3 - ($otp_attempt_count + 1);
            
                if($remaining_attempts <= 0){
            
                    mysqli_query($this->db,"
                        UPDATE hotel_urgent_imps_payment_request_otp
                        SET otp_approved = 0, otp_attempt_count = 0
                        WHERE id = '".$otpData['id']."'
                    ");
            
                    $response = array(
                        'success' => "0",
                        'attempt_failed' => "1",
                        'error' => "Maximum OTP attempts exceeded. Please send OTP again."
                    );
            
                }else{
            
                    $response = array(
                        'success' => "0",
                        'error' => "Invalid OTP. Remaining attempts: ".$remaining_attempts
                    );
                }
            
                $this->response($this->json($response),200);
                return;
            }
    
            $payment_icici = $this->paymentImpsIcici(
                $amount,
                $bank_account_no,
                $bank_beneficiary_name,
                $bank_ifsc,
                $payment_request_id
            );
            
            $icici_response = mysqli_real_escape_string(
                $this->db,
                json_encode($payment_icici)
            );       
            
            if (isset($payment_icici['data']['success']) && $payment_icici['data']['success'] && $payment_icici['data']['ActCode'] == '0') {
    
                $approved_count++;
    
                $icici_response = mysqli_real_escape_string(
                    $this->db,
                    json_encode($payment_icici)
                );
    
                $trans_ref_no = mysqli_real_escape_string(
                    $this->db,
                    isset($payment_icici['data']['TransRefNo']) ? $payment_icici['data']['TransRefNo'] : ''
                );
    
                $bank_rrn = mysqli_real_escape_string(
                    $this->db,
                    isset($payment_icici['data']['BankRRN']) ? $payment_icici['data']['BankRRN'] : ''
                );
    
                $bene_name = mysqli_real_escape_string(
                    $this->db,
                    isset($payment_icici['data']['BeneName']) ? $payment_icici['data']['BeneName'] : ''
                );
    
                $response_msg = mysqli_real_escape_string(
                    $this->db,
                    isset($payment_icici['data']['Response']) ? $payment_icici['data']['Response'] : ''
                );
                
                $payment_status = '30'; // Default Pending

                if (strtolower(trim($response_msg)) == 'transaction successful') {
                    $payment_status = '5';
                }
                
                $payment_date = ($payment_status == '5')
                ? "payment_date = date('Y-m-d H:i:s'),"
                : "";
    
                $Query = "UPDATE hotel_payment_requests
                          SET
                            icici_response   = '$icici_response',
                            icici_TransRefNo = '$trans_ref_no',
                            icici_BankRRN    = '$bank_rrn',
                            icici_BeneName   = '$bene_name',
                            icici_status     = '$response_msg',
                            payment_status   = $payment_status,
                            $payment_date
                            response_comment   = '$remark',is_imps=1
                          WHERE id = '$payment_request_id'
                          AND booking_id = '$booking_id'";
    
                mysqli_query($this->db, $Query);
                
                    
                
                mysqli_query($this->db,"
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp_approved = 1,remark='$remark',taxivaxi_user_id='$taxivaxi_user_id'
                    WHERE id = '".$otpData['id']."'
                ");
    
                $action = ($payment_status == '5')
                ? 'Approved & ICICI IMPS Payment Paid'
                : 'Approved & ICICI IMPS ' . $response_msg;
                
    
                mysqli_query(
                    $this->db,
                    "INSERT INTO hotel_payment_request_action_logs
                    (request_id, action, action_date, action_comment, user_id)
                    VALUES
                    ('$payment_request_id', $action, NOW(), '', '$taxivaxi_user_id')"
                );
    
                $sql = mysqli_query(
                    $this->db,
                    "SELECT SUM(amount_paid) as amount_paid
                     FROM hotel_payment_requests
                     WHERE booking_id='$booking_id'"
                );
    
                $payment_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
    
                $sql_tds = mysqli_query(
                    $this->db,
                    "SELECT SUM(tds_amount) as total_tds
                     FROM hotel_payment_requests
                     WHERE booking_id='$booking_id'"
                );
    
                $tds_details = mysqli_fetch_array($sql_tds, MYSQLI_ASSOC);
                
                if($payment_status == '5'){
    
                    if (
                        floatval($payment_details['amount_paid']) +
                        floatval($tds_details['total_tds']) >=
                        floatval($paid_by_taxivaxi)
                    ) {
        
                        mysqli_query(
                            $this->db,
                            "UPDATE hotel_bookings
                             SET is_payment_complete = 1
                             WHERE id='$booking_id'"
                        );
                    }
                    
                    $this->paymentrequestsDetailsmsemail($payment_request_id);
                }
                
                
    
            } else {
    
                $failed_requests[] = $payment_request_id;
                
                // $response_msg = mysqli_real_escape_string(
                //     $this->db,
                //     isset($payment_icici['data']['Response']) ? $payment_icici['data']['Response'] : ''
                // );
                
                $response_msg = mysqli_real_escape_string(
                                        $this->db,
                                        !empty($payment_icici['data']['Response'])
                                            ? $payment_icici['data']['Response']
                                            : (!empty($payment_icici['message'])
                                                ? $payment_icici['message']
                                                : '')
                                    );
    
                mysqli_query(
                    $this->db,
                    "UPDATE hotel_payment_requests
                    SET icici_response   = '$icici_response',response_comment   = '$remark',payment_status = '31',
                    icici_TransRefNo = '',
                    icici_BankRRN    = '',
                    icici_BeneName   = '',
                    icici_status     = '$response_msg',is_imps=1
                    WHERE id = '$payment_request_id'
                    AND booking_id = '$booking_id'"
                );
    
                mysqli_query(
                    $this->db,
                    "INSERT INTO hotel_payment_request_action_logs
                    (request_id, action, action_date, action_comment, user_id)
                    VALUES
                    ('$payment_request_id', 'Urgent IMPS Payment Transaction Failed', NOW(), '$response_msg', '$taxivaxi_user_id')"
                );
                
                
            }
        }
    
        if ($approved_count > 0 && count($failed_requests) == 0) {
    
            $response = array(
                'success' => "1",
                'error' => "",
                'message' => $response_msg
            );
    
        } elseif ($approved_count > 0) {
    
            $response = array(
                'success' => "1",
                'error' => $response_msg,
                'message' => "Some payments approved successfully",
                'failed_requests' => $failed_requests
            );
    
        }elseif (count($failed_requests) > 0) {
    
            $response = array(
                'success' => "1",
                'error' => $response_msg,
                'message' => $response_msg,
                'failed_requests' => $failed_requests
            );
    
        } else {
    
            $response = array(
                'success' => "0",
                'attempt' => "1",
                'error' => "Something Went Wrong"
            );
        }
    
        $this->response($this->json($response), 200);
    }
    
    private function rejecturgentpaymentrequest()
    {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
    
        $payment_request_ids = isset($this->_request['payment_request_ids']) ? $this->_request['payment_request_ids'] : '';
        $booking_ids = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : '';
        $remark = isset($this->_request['remark']) ? mysqli_real_escape_string($this->db, $this->_request['remark']) : '';
    
        if (empty($payment_request_ids) || empty($booking_ids) || empty($remark)) {
            $response = array(
                'success' => "0",
                'error' => "Payment request ids, booking ids and remark are required"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $payment_request_arr = explode(',', $payment_request_ids);
        $booking_arr = explode(',', $booking_ids);
    
        if (count($payment_request_arr) != count($booking_arr)) {
            $response = array(
                'success' => "0",
                'error' => "Payment request ids and booking ids count mismatch"
            );
            $this->response($this->json($response), 200);
            return;
        }
    
        $rejected_count = 0;
        $failed_requests = array();
    
        foreach ($payment_request_arr as $index => $payment_request_id) {
    
            $payment_request_id = intval(trim($payment_request_id));
            $booking_id = intval(trim($booking_arr[$index]));
    
            if ($payment_request_id <= 0 || $booking_id <= 0) {
                continue;
            }
    
            $updateQuery = "UPDATE hotel_payment_requests
                            SET payment_status = '4',reject_request = 1,
                            is_budget_approved = 3, payment_reject_reason = '$remark'
                            WHERE id = '$payment_request_id'
                            AND booking_id = '$booking_id'";
    
            if (mysqli_query($this->db, $updateQuery)) {
                
                mysqli_query($this->db,"
                    UPDATE hotel_urgent_imps_payment_request_otp
                    SET otp_approved = 2,remark='$remark',taxivaxi_user_id='$taxivaxi_user_id'
                    WHERE id = '".$otpData['id']."'
                ");
                
                mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs
                    (request_id, action, action_date, action_comment, user_id)
                    VALUES
                    ('$payment_request_id', 'Urgent IMPS Payment Rejected', NOW(), '$remark', '$taxivaxi_user_id')");
    
                $rejected_count++;
    
            } else {
                $failed_requests[] = $payment_request_id;
            }
        }
    
        if ($rejected_count > 0) {
            $response = array(
                'success' => "1",
                'error' => "",
                'message' => "Payment rejected successfully",
                'failed_requests' => $failed_requests
            );
        } else {
            $response = array(
                'success' => "0",
                'error' => "Payment request not rejected"
            );
        }
    
        $this->response($this->json($response), 200);
    }
    
    private function stayherehotelsbtbooking(){
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkEmployee($access_token);
        
        $booking_id = $this->_request['booking_id'];
        
        $send_sms='1';
        $send_email ='1';
        
        $sql = mysqli_query($this->db, "select a.has_auth_level,b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");
        $booking_details = array();
        $passenger_name_contact_no = '';
        $passenger_details_rows = array();
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_details_rows[] = $rlt2['people_name'] . " (" . $rlt2['people_contact'] . ")";
                $oes[] = $rlt2;
            }
        } else {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }
        $passenger_name_contact_no = implode("<br>", $passenger_details_rows);
        
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
        $ref_no = $booking_details['reference_no'];
        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
        $checkout_date = date('d M Y H:i', strtotime($booking_details['dep_datetime']));
        $booking_details['has_single_employee'] = $has_single_employee;
        $user_id=$booking_details['user_id'];
        
        $admin_id=$booking_details['admin_id'];
        
        $has_auth_level = $booking_details['has_auth_level'];
        
        $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
        $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;

        if($taxivaxi_rm_numbers=='')
        $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
        else
        $taxivaxi_support_numbers =$taxivaxi_rm_numbers;
      
        //Email to Employee
        $sms_oe = '';
    
        if($has_single_employee == '0' || empty($has_single_employee))
        {
            foreach ($oes as $oe) 
            {
                //sms to employee
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Hotel Booking Created"; 
                        $placeholders = [
                            'name' => $oe['people_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'area' => $booking_details['city'],
                            'checkedin_date' => $checkin_date,
                            'room_type' => $booking_details['room_type_name'],
                            'room_occupancy' => $booking_details['room_occupancy'],
                            'number' => $taxivaxi_rm_numbers
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                    }
                    
                }
            }
        }
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,$has_auth_level,'hotel@cotrav.co','Add-Booking');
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
        //Communication to Approvers
        $sms_approver = '';
        
        
        if ($has_auth_level == '1') 
        {
  
            if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                    
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,"", "hotel@cotrav.co", $cc_addresses,"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc_addresses,"","");
                }
            }
            
            if ($send_sms == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $template_name = "Hotel Booking For Approval"; 
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'user_name' => $booking_details['user_name'],
                        'reference_no' => $ref_no,
                        'area_type' => $booking_details['city'],
                        'area_name' => '',
                        'checkedin_date' => $checkin_date,
                        'room_type' => $booking_details['room_type_name'],
                        'room_occupancy' => $booking_details['room_occupancy'],
                        'number' => $taxivaxi_rm_numbers
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                }else if ($sms_sender_id == 'COTRAV'){
                    // var_dump($booking_details['approver1_contact']);die;
                    $template_name = "booking_to_be_approved"; 
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'reference_no' => $ref_no
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                    $placeholders = [
                        'name' => $booking_details['approver1_name'],
                        'reference_no' => $ref_no
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver1_contact'],
                        'placeholders' => $placeholders
                    ];
                    $approver1 = $booking_details['approver1_name'];
                    $approver2 = $booking_details['approver2_name'];
                    $approver1contact = $booking_details['approver1_contact'];
                    $approver2contact = $booking_details['approver2_contact'];
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $regards = $email_content_details['regards'];
                    $refno = $booking_details['reference_no'];
                    if($is_whatsapp_sent){
                        // $dynamicData2 = [$approver2,$refno,'Hotel'];
                        $dynamicData2 = [$approver2,$refno,'Hotel',$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                        if($approver2contact != $approver1contact){
                            // $dynamicData1 = [$approver1,$refno,'Hotel'];
                            $dynamicData1 = [$approver1,$refno,'Hotel',$regards];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        }
                    }
                }
            }
            // foreach ($oes as $oe) 
            // {
            //     if ($sms_sender_id == 'COTRAV'){
            //         $template_name = "booking_pending_for_approval"; 
            //         $placeholders = [
            //             'name' => $oe['people_name'],
            //             'reference_no' => $booking_details['reference_no']
            //         ];
            //         $sms_nodes[] = [
            //             'template_name' => $template_name,
            //             'contact_no' => $oe['people_contact'],
            //             'placeholders' => $placeholders
            //         ];
            //     }
            // }
            //sms to spoc
            if ($send_sms == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $template_name = "Hotel Booking Created"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                        'area' => $booking_details['city'],
                        'checkedin_date' => $checkin_date,
                        'room_type' => $booking_details['room_type_name'],
                        'room_occupancy' => $booking_details['room_occupancy'],
                        'number' => $taxivaxi_rm_numbers
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_pending_for_approval"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no']
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
            }
        }
        else
        {
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }
            }
            }else{
                foreach ($oes as $oe) 
                {
                    if ($send_email == '1') 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                               
                            }
                    }
                }
            }
           
            // if ($sms_sender_id == 'COTRAV'){
            //     $template_name = "booking_received"; 
            //     $placeholders = [
            //         'name' => $booking_details['user_name'],
            //         'reference_no' => $booking_details['reference_no']
            //     ];
            //     $sms_nodes[] = [
            //         'template_name' => $template_name,
            //         'contact_no' => $booking_details['user_contact'],
            //         'placeholders' => $placeholders
            //     ];
            // }
            if ($user_type != 'Taxivaxi')
            {
                //Send Communication to TaxiVaxi | WhatsApp
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                $spoc_name =  $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];  
                $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$to_city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                $dynamicDatawhatsapp = ['hotel',$ref_no];
                    if ($sms_sender_id == 'TXIVXI'){
                        if($admin_id != '1')
                        {
                            $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                            foreach($numbersArray as $to_number){
                                sendWhatsappMessageTaxivaxi('new_booking_agent', $dynamicDatawhatsapp, $to_number);
                            }
                        }
                    }
                // if($admin_id != '1')
                // {
                //     $to_numbers = ["918800471679"];
                //     sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                // }
            }
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['hotel',$ref_no];
                        $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                                     
                        foreach($numbersArray as $c_numbers){
                              
                           sendCheerioWhatsTXIVXIappMessageWithoutHeader($c_numbers,'accepted_msg_to_taxivaxi_agents', $dynamicData); 
                        }
                        
                    }
                }
        }
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        
        $response = array(
                'success' => "1",
                'error' => "Send Successfully"
            );
        
    
        $this->response($this->json($response), 200);

    }
    
    private function paymentNeftIciciStatus(){
        
        $token_id = $this->_request['access_token'];
        $payment_request_id = $this->_request['payment_request_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $transaction_ref_no= $this->_request['transaction_ref_no'];
        
        $url = "https://banking.ctapi.in/api/v1/status/neft-debit";

        $payload = [
            "payload" => [
                "UNIQUEID"         => $transaction_ref_no
            ]
        ];
    
        $headers = [
            "Content-Type: application/json",
            "X-Bridge-Token: eXHkDmTOwDYmnW1IoBqZVfvZG54CziXj"
        ];
    
        $ch = curl_init();
    
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ]);
    
        $response = curl_exec($ch);
    
        if (curl_errno($ch)) {
            return [
                'success' => false,
                'message' => curl_error($ch)
            ];
        }
    
        curl_close($ch);
    
        $result = json_decode($response, true);
        
        // $result = json_decode($response, true);

        $icici_response = mysqli_real_escape_string($this->db, $response);
        
        $status       = $result['data']['STATUS'] ?? '';
        $response_msg = $result['data']['RESPONSE'] ?? '';
        $utr_no       = $result['data']['UTRNUMBER'] ?? '';
        $urn          = $result['data']['URN'] ?? '';
        $uniqueid     = $result['data']['UNIQUEID'] ?? '';
        
        // echo $result;die;
        
        $payment_status = ''; // default pending
        $payment_date ='';
        
        $sqlp = mysqli_query(
                                    $this->db,
                                    "SELECT hpr.payment_status,hpr.icici_status
                                     FROM hotel_payment_requests hpr
                                     left join hotel_invoice i on hpr.booking_id = i.booking_id
                                     WHERE hpr.id='$payment_request_id'"
                                );
    
                                $payment = mysqli_fetch_array(
                                    $sqlp,
                                    MYSQLI_ASSOC
                                );
                                
                                $payment_status = $payment['payment_status'];
                                $icici_status = $payment['icici_status'];

        if ($status == 'SUCCESS') {
            $payment_status = '5'; // paid
            $payment_date = date('Y-m-d H:i:s');
        } elseif (
            $status == 'PENDING FOR APPROVAL' ||
            $status == 'PENDING'
        ) {
            $payment_status = '30'; // pending
        } elseif (
            $status == 'FAILED' ||
            $response_msg == 'FAILED'
        ) {
            $payment_status = '31'; // failed
        }else{
            $status == $icici_status;
        }
        
        if($payment_status == '5'){
                            $sqlp = mysqli_query(
                                    $this->db,
                                    "SELECT hpr.booking_id
                                     FROM hotel_payment_requests hpr
                                     left join hotel_invoice i on hpr.booking_id = i.booking_id
                                     WHERE hpr.id='$payment_request_id'"
                                );
    
                                $payment = mysqli_fetch_array(
                                    $sqlp,
                                    MYSQLI_ASSOC
                                );
                        $booking_id = floatval($payment['booking_id']);
                                
                                
                        $sql_paid = mysqli_query(
                                    $this->db,
                                    "SELECT SUM(amount_paid) as amount_paid
                                     FROM hotel_payment_requests
                                     WHERE booking_id='$booking_id'"
                                );
    
                                $payment_details = mysqli_fetch_array(
                                    $sql_paid,
                                    MYSQLI_ASSOC
                                );
    
                                $sql_tds = mysqli_query(
                                    $this->db,
                                    "SELECT SUM(tds_amount) as total_tds
                                     FROM hotel_payment_requests
                                     WHERE booking_id='$booking_id'"
                                );
    
                                $tds_details = mysqli_fetch_array(
                                    $sql_tds,
                                    MYSQLI_ASSOC
                                );
    
                                $total_paid = floatval($payment_details['amount_paid']);
                                $total_tds = floatval($tds_details['total_tds']);
                                $total_booking_amount = floatval($paid_by_taxivaxi);
                                
                                if($payment_status == '5'){
    
                                    if (
                                        ($total_paid + $total_tds) >=
                                        $total_booking_amount
                                    ) {
        
                                        $query1 = "UPDATE hotel_bookings
                                                   SET is_payment_complete = 1
                                                   WHERE id='$booking_id'";
        
                                        mysqli_query($this->db, $query1);
                                    }
                                    
                                    $this->paymentrequestsDetailsmsemail($payment_request_id);
                                }
                                
        }
        
         
        
         $query_paid2 = "UPDATE hotel_payment_requests
                                                SET
                                                    payment_date='$payment_date',
                                                    payment_status='$payment_status',
                                                    icici_status_response='$icici_response',
                                                    icici_TransRefNo='$uniqueid',
                                                    icici_BankRRN='$utr_no',
                                                    icici_status='$status'
                                                WHERE id='$payment_request_id'";
                                                
                                
    
                                mysqli_query($this->db, $query_paid2);
                                
                                 mysqli_query(
                                    $this->db,
                                    "INSERT INTO hotel_payment_request_action_logs
                                    (request_id,action,action_date,action_comment,user_id)
                                    VALUES
                                    ('$payment_request_id','Payment Status NEFT ',NOW(),'','$admin_id')"
                                );
                                
           $response = array(
                'success' => "1",
                "status" => $status,
                'message' => "Payment Status Fetched"
            );
        
    
        $this->response($this->json($response), 200);
    
        // return $result;
    }
    
    private function paymentImpsIciciStatus(){
        
        $token_id = $this->_request['access_token'];
        $payment_request_id = $this->_request['payment_request_id'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $transaction_ref_no= $this->_request['transaction_ref_no'];
        
        $url = "https://banking.ctapi.in/api/v1/status/imps";

        $payload = [
            "payload" => [
                "transRefNo"         => $transaction_ref_no
            ]
        ];
    
        $headers = [
            "Content-Type: application/json",
            "X-Bridge-Token: eXHkDmTOwDYmnW1IoBqZVfvZG54CziXj"
        ];
    
        $ch = curl_init();
    
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 60,
        ]);
    
        $response = curl_exec($ch);
    
        if (curl_errno($ch)) {
            return [
                'success' => false,
                'message' => curl_error($ch)
            ];
        }
    
        curl_close($ch);
    
        $result = json_decode($response, true);
        
        // print_r($result);die;
        
        // $result = json_decode($response, true);

        $icici_response = mysqli_real_escape_string($this->db, $response);
        
        $status       = $result['data']['STATUS'] ?? '';
        $response_msg = $result['data']['RESPONSE'] ?? '';
        $utr_no       = $result['data']['UTRNUMBER'] ?? '';
        $urn          = $result['data']['URN'] ?? '';
        $uniqueid     = $result['data']['UNIQUEID'] ?? '';
        
        // print_r($result) ;die;
        
        $payment_status = ''; // default pending
        $payment_date ='';
        
                                $sqlp = mysqli_query(
                                    $this->db,
                                    "SELECT hpr.payment_status,hpr.icici_status
                                     FROM hotel_payment_requests hpr
                                     left join hotel_invoice i on hpr.booking_id = i.booking_id
                                     WHERE hpr.id='$payment_request_id'"
                                );
    
                                $payment = mysqli_fetch_array(
                                    $sqlp,
                                    MYSQLI_ASSOC
                                );
                                
                                $payment_status = $payment['payment_status'];
                                $icici_status = $payment['icici_status'];

        if ($status == 'SUCCESS') {
            $payment_status = '5'; // paid
            $payment_date = date('Y-m-d H:i:s');
        } elseif (
            $status == 'PENDING FOR APPROVAL' ||
            $status == 'PENDING'
        ) {
            $payment_status = '30'; // pending
        } elseif (
            $status == 'FAILED' ||
            $response_msg == 'FAILED'
        ) {
            $payment_status = '31'; // failed
        }else{
            $status == $icici_status;
        }
        
        if($payment_status == '5'){
                            $sqlp = mysqli_query(
                                    $this->db,
                                    "SELECT hpr.booking_id
                                     FROM hotel_payment_requests hpr
                                     left join hotel_invoice i on hpr.booking_id = i.booking_id
                                     WHERE hpr.id='$payment_request_id'"
                                );
    
                                $payment = mysqli_fetch_array(
                                    $sqlp,
                                    MYSQLI_ASSOC
                                );
                        $booking_id = floatval($payment['booking_id']);
                                
                                
                        $sql_paid = mysqli_query(
                                    $this->db,
                                    "SELECT SUM(amount_paid) as amount_paid
                                     FROM hotel_payment_requests
                                     WHERE booking_id='$booking_id'"
                                );
    
                                $payment_details = mysqli_fetch_array(
                                    $sql_paid,
                                    MYSQLI_ASSOC
                                );
    
                                $sql_tds = mysqli_query(
                                    $this->db,
                                    "SELECT SUM(tds_amount) as total_tds
                                     FROM hotel_payment_requests
                                     WHERE booking_id='$booking_id'"
                                );
    
                                $tds_details = mysqli_fetch_array(
                                    $sql_tds,
                                    MYSQLI_ASSOC
                                );
    
                                $total_paid = floatval($payment_details['amount_paid']);
                                $total_tds = floatval($tds_details['total_tds']);
                                $total_booking_amount = floatval($paid_by_taxivaxi);
                                
                                if($payment_status == '5'){
    
                                    if (
                                        ($total_paid + $total_tds) >=
                                        $total_booking_amount
                                    ) {
        
                                        $query1 = "UPDATE hotel_bookings
                                                   SET is_payment_complete = 1
                                                   WHERE id='$booking_id'";
        
                                        mysqli_query($this->db, $query1);
                                    }
                                    
                                    $this->paymentrequestsDetailsmsemail($payment_request_id);
                                }
                                
        }
                                
         
        
         $query_paid2 = "UPDATE hotel_payment_requests
                                                SET
                                                    payment_date='$payment_date',
                                                    payment_status='$payment_status',
                                                    icici_status_response='$icici_response',
                                                    icici_TransRefNo='$uniqueid',
                                                    icici_BankRRN='$utr_no',
                                                    icici_status='$status'
                                                WHERE id='$payment_request_id'";
                                                
                                
    
                                mysqli_query($this->db, $query_paid2);
                                
                            mysqli_query(
                                    $this->db,
                                    "INSERT INTO hotel_payment_request_action_logs
                                    (request_id,action,action_date,action_comment,user_id)
                                    VALUES
                                    ('$payment_request_id','Payment Status IMPS ',NOW(),'','$admin_id')"
                                );
    
    
        // return $result;
        
        $response = array(
                'success' => "1",
                "status" => $status,
                'message' => "Payment Status Fetched"
            );
        
    
        $this->response($this->json($response), 200);
    }
    
    private function sbtHotelUpatedRazorpay(){
        $token_id = $this->_request['access_token'];
        $user = $this->_request['user'];
        
        $razorpay_payment_id = $this->_request['razorpay_payment_id'];
        $sbt_bookingid = $this->_request['sbt_bookingid'];
        
        if($user == 'employee'){
            $user_id = $this->checkPeopleAccess($token_id);
        }else{
            $user_id = $this->checkEmployee($token_id);
        }
        
        $sql = mysqli_query($this->db, "SELECT id FROM sbt_razorpay_payments WHERE id = '$razorpay_payment_id' LIMIT 1");
        
            if (mysqli_num_rows($sql) > 0) {

                if($sbt_bookingid){
                    $status = 2;
                }else{
                    $status = 4;
                }
                
                    $update = mysqli_query(
                        $this->db,
                        "UPDATE sbt_razorpay_payments 
                         SET sbt_bookingid_pnr = '$sbt_bookingid',
                             last_updated_by = '$user_id',
                             last_updated_date = NOW(),
                             status =$status
                         WHERE id = '$razorpay_payment_id'"
                    );
            
                if ($update) {
            
                    mysqli_query(
                        $this->db,
                        "INSERT INTO sbt_razorpay_payment_logs 
                         (payment_id, status, user_id, user_type)
                         VALUES 
                         ('$razorpay_payment_id',
                          'SBT BOOKING DETAILS ADDED',
                          '$user_id',
                          '$user')"
                    );
            
                    $success = array(
                        'success' => "1",
                        'message' => "Data Updated Successfully",
                        'razorpay_payment_id' => $razorpay_payment_id
                    );
            
                    $this->response($this->json($success), 200);
            
                } else {
            
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db)
                    );
            
                    $this->response($this->json($response), 200);
                }
            
            } else {
            
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found'
                );
            
                $this->response($this->json($response), 200);
            }
                            
    }
    
    

    public function addAndAssignSBTHotelBooking()
    {
        
        $request = $_POST;

        $json = json_decode(file_get_contents('php://input'), true);
        
        if (is_array($json)) {
            $request = array_merge($request, $json);
        }
        
        

        $token_id = $json['access_token'];
        
        // var_dump($token_id);die;
        //Spoc Id
        $spoc_id = $json['spoc_id'];
        $user_type = $json['user'];
        $userType = $json['user_type'];
        $meal_plan = $json['meal_plan'];  
        $admin_id = $json['admin_id'];
        $sms_nodes = array();
        $auth_id = 0;
        
        $is_token= 1;
        
        if($json['is_token']){
            $is_token = 2;
        }
        
        
        
        if($is_token == '1'){
            if ($json['user'] == 'Taxivaxi'){
                $auth_id = $this->checkTaxivaxiAdmin($token_id);
            }elseif ($json['user'] == 'Admin (online)' || $json['user'] == 'Admin'){
                $admin = $this->checkAdmin($token_id);
                $admin_id = $admin['admin_id'];
            }elseif($json['user'] == 'employee'){
                $emp_id = $this->checkPeopleAccess($token_id);
            }else{
                $spoc_id = $this->checkEmployee($token_id);
            }
        
        }
        
        
        
        $group_id = $json['group_id'];
        $subgroup_id = $json['subgroup_id'];
        //$room_type = $json['room_type'];
        //$room_type_2 = $json['room_type_2'];
        $room_type = '1';
        $room_type_2 = '2';
        $from_city = mysqli_escape_string($this->db, $json['from_city']);
        //$from_city_code = $json['from_city_code'];
        $reason_booking = mysqli_escape_string($this->db, $json['reason_booking']);
        $no_of_seats = $json['no_of_seats'];
        $to_city = mysqli_escape_string($this->db, $json['to_city']);
        $tbo_city_code = $json['city_id'];
        $arrival_datetime = $json['arrival_datetime'];
        $dep_datetime = $json['dep_datetime'];
        $arrival_details = mysqli_escape_string($this->db, $json['arrival_details']);
        $preferred_hotel = mysqli_escape_string($this->db, $json['preferred_hotel']);
        $preferred_hotel_address = mysqli_escape_string($this->db, $json['preferred_hotel_address']);
        $nearby_location = mysqli_escape_string($this->db, $json['nearby_location']);
        $ass_code = mysqli_escape_string($this->db, $json['ass_code']);
        $tr_no = mysqli_escape_string($this->db, $json['tr_no']);
        $contact_1 = $json['contact_1'];
        $daily_breakfast = "No";
        $room_occupancy = $json['room_occupancy'];
        $extra_bed = "No";
        $days = $json['days'];
        $people_id = $json['people_id'];
        $booking_date = $json['booking_date'];
        $assessment_city = mysqli_escape_string($this->db, $json['assessment_city']);
        $has_single_employee = $json['has_single_employee'];
        $booking_email = $json['booking_email'];
        $billing_entity = mysqli_escape_string($this->db, $json['billing_entity']);
        $is_cotrav_taxivaxi = $json['is_cotrav_taxivaxi'];
        $event_id = $json['event_id'];
        $event_id_sql = (string) $event_id;
        $is_personal_booking = $json['is_personal_booking'];
        $is_extra_bed = $json['is_extra_bed'];
        $is_self_parking = $json['is_self_parking'];
        $country_id = $json['country_id'];

        $is_offline = $json['is_offline'];
        $send_email = $json['send_email'];
        $send_sms = $json['send_sms'];

        $po_number_id = $json['po_number_id'];

        $hotel_id = $json['hotel_id'];
        $contractual_price = $json['contractual_price'];
        
                
                
        
        //Check Check-In Date with Current date. Difference shall be more than 96 hours (Only For TCS)
        $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);
        if ($json['user'] != 'Taxivaxi') {
            if ($hourdiff < 96 && $admin_id == '1') {
                $is_offline = 1;
                //$response = array('success' => "0", 'error' => 'Check-In Date Shall be 96 Hours from now');
                //$this->response($this->json($response),200);
            }
        }
        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);
        if ($days < 1) {
            $response = array('success' => "0", 'error' => 'Please correct Check-out date');
            $this->response($this->json($response), 200);
        }
        if ($days > 10 && $admin_id == '1') {
            $response = array('success' => "0", 'error' => 'You cannot raise request for more than 10 Nights.');
            $this->response($this->json($response), 200);
        }
        $a_id = array();
        $a_id_new = array();
        $a_id_old = array();
        $a_contact = array();
        $a_email = array();
        $a_name = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();
        $assessment_center_ids=array();
        
        
        
        $sqlcitycode = mysqli_query($this->db, "SELECT * from cities where tbo_city_code = '$tbo_city_code'  LIMIT 1");
        $rltcitycode = mysqli_fetch_array($sqlcitycode, MYSQLI_ASSOC);
        
        $city_id = $rltcitycode['id'];
        
        $TBOHotelCode = $json['TBOHotelCode'];
        
        $sqlhotelcode = mysqli_query($this->db, "SELECT * from hotels where tbo_code = '$TBOHotelCode'  LIMIT 1");
        $rlthotelcode = mysqli_fetch_array($sqlhotelcode, MYSQLI_ASSOC);
        
        $hotel_id = $rlthotelcode['id'];
        
        
        $i = 1;
        if ($has_single_employee == '1') {
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            array_push($a_id, $rltp['id']);
            array_push($a_name, $rltp['people_name']);
            array_push($a_contact, $rltp['people_contact']);
            array_push($a_email, $rltp['people_email']);
            $no_of_seats = 1;
        } 
        else {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                array_push($a_id, $json['employee_id_' . $i]);
                array_push($a_id_new, $json['new_employee_id_' . $i]);
                array_push($a_id_old, $json['old_employee_id_' . $i]);
                array_push($a_contact, $json['contact_' . $i]);
                array_push($a_name, $json['employee_name_' . $i]);
                array_push($a_age, $json['age_' . $i]);
                array_push($a_gender, $json['gender_' . $i]);
                array_push($a_id_proof_type, $json['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $json['id_proof_no_' . $i]);
                array_push($a_email, $json['employee_email_' . $i]);
                array_push($assessment_center_ids, $json['assessment_center_id_']);
            }
        }
        $existingPeopleIds = array();
        for ($i = 0; $i < $no_of_seats; $i++) {
            if (!empty($a_id[$i])) {
                $existingPeopleIds[] = (int) $a_id[$i];
            }
        }
        $existingPeopleIds = array_values(array_unique(array_filter($existingPeopleIds)));

        // if (!empty($existingPeopleIds)) {
        //     $peopleIdsIn = implode(',', $existingPeopleIds);
        //     // Check for any active booking overlap for selected passenger set in one query.
        //     $q = "SELECT b.id, b.reference_no from hotel_bookings `b` 
        //             INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id 
        //             WHERE b.admin_id = 1  
        //             AND (b.status_spoc != 2 AND b.status_auth1 != 2
        //             AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 
        //             AND (b.is_early_checkout = 1 AND b.early_checkout_datetime > '$arrival_datetime') 
        //             AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) 
        //             OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime))  
        //             AND pb.people_id IN ($peopleIdsIn) LIMIT 1";
        //     $sql = mysqli_query($this->db, $q);
        //     if (mysqli_num_rows($sql) > 0 && $user_type != 'Taxivaxi') {
        //         $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
        //         $this->response($this->json($response), 200);
        //     }
        // }
        
        if (!empty($existingPeopleIds)) {
            $peopleIdsIn = implode(',', $existingPeopleIds);
            // Check for any active booking overlap for selected passenger set in one query.
            $q = "SELECT b.id, b.reference_no from hotel_bookings b 
                INNER JOIN people_hotel_bookings pb ON b.id = pb.booking_id 
                WHERE b.admin_id = 1 
                AND (b.status_spoc != 2 AND b.status_auth1 != 2
                AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 
                
                AND (
                    b.is_early_checkout = 0 
                    OR (b.is_early_checkout = 1 AND b.early_checkout_datetime > '$arrival_datetime')
                ) 
                
                AND (
                    b.arrival_datetime < '$dep_datetime'
                    AND b.dep_datetime > '$arrival_datetime'
                )  
                
                AND pb.people_id IN ($peopleIdsIn) 
                LIMIT 1";

            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0 && $user_type != 'Taxivaxi') {
                $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                $this->response($this->json($response), 200);
            }
        }
        
        
        
        //Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];
        /* $arrival_datetime = $arrival_datetime." 12:00:00";
        $dep_datetime = $dep_datetime." 12:00:00"; */
        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code, corporate_name FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $corporate_name = $rlt_auth_check['corporate_name'];
        $sql_approval_check = mysqli_query($this->db, "SELECT has_sbt_access,is_self_approver FROM users WHERE id = '$spoc_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];
        
        $has_sbt_access = $rlt_approval_check['has_sbt_access'];
        
        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
        if ($user_type == 'Taxivaxi' || $is_offline == '1' || $user_type == 'Admin' || $user_type == 'Admin (online)') {
            $has_auth_level = '0';
            $booking_date = $json['booking_date'];
            if ($is_offline == '1' && $user_type != 'Taxivaxi' && $user_type != 'Admin' && $user_type != 'Admin (online)') {
                $booking_date = date('Y-m-d H:i', time());
            }
            $auth_accept_timing = $booking_date;
        } else {
            $booking_date = date('Y-m-d H:i', time());
        }
        
        if($user_type == 'Admin' || $user_type == 'Admin (online)'){
            $booking_date = date('Y-m-d H:i', time());
        }
        
        
        $query = '';
        $is_tba_booking = 0;
        if (count($a_id) <= 0) 
        {
            $is_tba_booking = 1;
        }
        
        
        if ($has_auth_level == '1') 
        {
            $status = 'Pending for Approval';
            if (count($a_id) <= 0) {
                $status = 'TBA Unassigned | Pending for Approval';
            }
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name,event_id,is_personal_booking,meal_plan,is_extra_bed,is_self_parking,country_id,po_number_id)
					values ('$room_type','$room_type_2','$from_city', '$from_city','$city_id',
						now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','$status','0','0','$assessment_city', '$billing_entity','$is_tba_booking', '$is_offline','$auth_id','$booking_email','$zone_name','$event_id_sql','$is_personal_booking','$meal_plan','$is_extra_bed','$is_self_parking','$country_id','$po_number_id')";
        } 
        else 
        {
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,
					created, modified,user_id,
					admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name,event_id,is_personal_booking,meal_plan,is_extra_bed,is_self_parking,country_id,po_number_id)
					values ('$room_type','$room_type_2','$from_city', '$from_city', '$city_id',
						now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_date','$assessment_city', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name','$event_id_sql','$is_personal_booking','$meal_plan','$is_extra_bed','$is_self_parking','$country_id','$po_number_id')";
        }
        
        // var_dump($query);die;
        
        
        $respondWithTransactionError = function ($errorMessage) {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => $errorMessage);
            $this->response($this->json($response), 200);
            exit;
        };

        $runQueryOrFail = function ($sql, $queryName = 'Database query') use ($respondWithTransactionError) {
            $result = mysqli_query($this->db, $sql);
            if ($result === false) {
                $respondWithTransactionError($queryName . ' failed: ' . mysqli_error($this->db));
            }
            return $result;
        };

        if (!mysqli_begin_transaction($this->db)) {
            $response = array('success' => "0", 'error' => 'Failed to initialize booking transaction');
            $this->response($this->json($response), 200);
        }

        $runQueryOrFail($query, 'INSERT hotel_bookings');
        $booking_id = mysqli_insert_id($this->db);
        
        

        if($hotel_id > 0){

            $insertQuery = "
                INSERT INTO booking_wise_contractual_hotel 
                (booking_id, hotel_id, contractual_price)
                VALUES 
                ($booking_id, $hotel_id, $contractual_price)
            ";

            $runQueryOrFail($insertQuery, 'INSERT booking_wise_contractual_hotel');

        }
        // var_dump($insertQuery);die;



        $hotel_procurement_id = 'HP' . str_pad((string)$booking_id, 6, '0', STR_PAD_LEFT);
        $reference_no = "TV" . $corporate_code . "HTL" . $booking_id;
        // $created_by = ($user_type == 'Taxivaxi') ? $auth_id : $spoc_id;
        
        $created_by = ($user_type == 'Taxivaxi') 
        ? $auth_id 
        : (($user_type == 'Admin' || $user_type == 'Admin (online)') 
            ? $admin_id 
            : $spoc_id);
        
        $created_type = mysqli_real_escape_string($this->db, $this->normalizeCreatedType($user_type));



        $getCityResult = $this->db->query("SELECT `name` FROM `cities` WHERE id = '$city_id' LIMIT 1");
        $cityName = ($getCityResult && $row = $getCityResult->fetch_assoc()) ? $row['name'] : '';

        $getRoomtypeResult = $this->db->query("SELECT `name` AS room_type_name FROM `room_types` WHERE id = '$room_type' LIMIT 1");
        $room_type_name = ($getRoomtypeResult && $row = $getRoomtypeResult->fetch_assoc()) ? $row['room_type_name'] : '';

        $occupancy_map = [1 => 'Single', 2 => 'Double', 3 => 'Triple'];

        $booking_details = [
             
            'hotel_procurement_id' => $hotel_procurement_id,
            'city_name'        => $cityName,
            'preferred_hotel' => $preferred_hotel,
            'nearby_location'     => $nearby_location,
              'arrival_datetime'     => $arrival_datetime,
                'dep_datetime'     => $dep_datetime,
                 'room_occupancy'       => $occupancy_map[$room_occupancy] ?? 'Unknown',
                 'room_type'     => $room_type_name,
      
        ];


        $hasProcurementIdColumn = $this->hasHotelBookingProcurementIdColumn();

        $updateClauses = array();
        if ($hasProcurementIdColumn) {
            $updateClauses[] = "procurement_id = '$hotel_procurement_id'";
        }
        $updateClauses[] = "reference_no = '$reference_no'";
        $updateClauses[] = "created_by = '$created_by'";
        $updateClauses[] = "created_type = '$created_type'";
        $updateClauses[] = "is_app_web = '1'";
        $updateClauses[] = "is_cotrav_taxivaxi = '$is_cotrav_taxivaxi'";
        
        //   var_dump("UPDATE hotel_bookings SET " . implode(', ', $updateClauses) . " WHERE id = '$booking_id'");die;

        $queryprocurenmentid = "UPDATE hotel_bookings SET " . implode(', ', $updateClauses) . " WHERE id = '$booking_id'";
        $runQueryOrFail($queryprocurenmentid, 'UPDATE hotel_bookings procurement/reference');

        $mail_body = sendCityandPreferedHotelForTeamAEmail($booking_details);
        
        

        $approve_email = "ashok.kadam@taxivaxi.com"; 
        // $mail_sent = sendEmailforaccountdetail(
        //     $approve_email,
        //     "Please Select Hotel For Request Id: {$hotel_procurement_id}",
        //     $mail_body
        // );
                /* for($i=0;$i<$no_of_seats;$i++)
        { */
        if ($user_type != 'Taxivaxi') {
            $peopleHotelBookingValues = array();
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $assessment_center_id = $assessment_center_ids[$i];
                $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                if ($eid != '') {
                    $peopleHotelBookingValues[] = "('$booking_id', '$eid', $assessment_center_id_sql)";
                }
            }
            if (count($peopleHotelBookingValues) > 0) {
                $insertPeopleHotelBookings = "INSERT INTO people_hotel_bookings (booking_id, people_id, assessment_center_id) VALUES " . implode(',', $peopleHotelBookingValues);
                $runQueryOrFail($insertPeopleHotelBookings, 'INSERT people_hotel_bookings');
            }
            //Update contact numbers
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $e_age = $a_age[$i];
                $e_gender = $a_gender[$i];
                $e_id_proof_type = $a_id_proof_type[$i];
                $e_id_proof_no = $a_id_proof_no[$i];
                $q = "UPDATE people set people_contact = '$econtact',age = '$e_age',gender = '$e_gender',id_proof_type = '$e_id_proof_type',id_proof_no = '$e_id_proof_no' where id = '$eid'";
                if($eid != '' && $userType != 'spoc') {
                    $runQueryOrFail($q, 'UPDATE people');
                }
            }
        } 
        else //If TaxiVaxi User
        {
            $peopleHotelBookingValues = array();
            $existingPeopleByEmail = array();
            $existingPeopleByCid = array();
            $newPassengerEmails = array();
            $newPassengerCids = array();
            $dummySeed = time();

            // Prefetch possible existing people records in one query to avoid per-passenger SELECT calls.
            for ($i = 0; $i < $no_of_seats; $i++) {
                if (!empty($a_id[$i])) {
                    continue;
                }
                $existingEmail = (string) $a_email[$i];
                if ($existingEmail !== '') {
                    $newPassengerEmails[] = mysqli_real_escape_string($this->db, $existingEmail);
                }
                if (!empty($a_id_new[$i])) {
                    $newPassengerCids[] = mysqli_real_escape_string($this->db, $a_id_new[$i]);
                } elseif (!empty($a_id_old[$i])) {
                    $newPassengerCids[] = mysqli_real_escape_string($this->db, $a_id_old[$i]);
                }
            }

            $newPassengerEmails = array_values(array_unique($newPassengerEmails));
            $newPassengerCids = array_values(array_unique($newPassengerCids));

            if (count($newPassengerEmails) > 0 || count($newPassengerCids) > 0) {
                $lookupConditions = array();
                if (count($newPassengerEmails) > 0) {
                    $lookupConditions[] = "people_email IN ('" . implode("','", $newPassengerEmails) . "')";
                }
                if (count($newPassengerCids) > 0) {
                    $lookupConditions[] = "(admin_id = '$admin_id' AND people_cid IN ('" . implode("','", $newPassengerCids) . "'))";
                }

                $existingPeopleSql = "SELECT id, people_email, people_cid FROM people WHERE " . implode(' OR ', $lookupConditions);
                $existingPeopleResult = mysqli_query($this->db, $existingPeopleSql);
                if ($existingPeopleResult) {
                    while ($existingPerson = mysqli_fetch_assoc($existingPeopleResult)) {
                        if (!empty($existingPerson['people_email']) && !isset($existingPeopleByEmail[$existingPerson['people_email']])) {
                            $existingPeopleByEmail[$existingPerson['people_email']] = $existingPerson['id'];
                        }
                        if (!empty($existingPerson['people_cid']) && !isset($existingPeopleByCid[$existingPerson['people_cid']])) {
                            $existingPeopleByCid[$existingPerson['people_cid']] = $existingPerson['id'];
                        }
                    }
                }
            }
            
             

            for ($i = 0; $i < $no_of_seats; $i++) 
            {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                $assessment_center_id = $assessment_center_ids[$i];
                $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                if ($a_id_new[$i] != '') {
                    $ecid = $a_id_new[$i];
                } 
                elseif ($a_id_old[$i] != '') 
                {
                    $ecid = $a_id_old[$i];
                } 
                else 
                {
                    $ecid = $dummySeed + $i;
                }
                if (!$eemail) {
                    $eemail = 'a' . $dummySeed . $i . "@cotrav.co";
                    $has_dummy_email = 1;
                }
                if ($a_id[$i]) //If Employee is selected from existing employee
                {
                    if ($ename != '' && $econtact != '' && $eemail != '' && $ecid != '') { //Update only if all variables are non-blank
                        $q = "UPDATE people set people_contact = '$econtact', people_name = '$ename' where id = '$eid'";
                        if($userType != 'spoc') {
                            $runQueryOrFail($q, 'UPDATE people');
                        }
                    }
                    $emp_id = $a_id[$i];
                    $assessment_center_id = $assessment_center_ids[$i];
                    $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id', $assessment_center_id_sql)";
                } 
                else //If New Employee Added
                {
                    $emp_id = 0;
                    $assessment_center_id = $assessment_center_ids[$i];
                    $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;

                    if (isset($existingPeopleByEmail[$eemail])) {
                        $emp_id = $existingPeopleByEmail[$eemail];
                    } elseif (isset($existingPeopleByCid[$ecid])) {
                        $emp_id = $existingPeopleByCid[$ecid];
                    } else {
                        $runQueryOrFail("INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)", 'INSERT people');
                        $emp_id = mysqli_insert_id($this->db);
                        $existingPeopleByEmail[$eemail] = $emp_id;
                        $existingPeopleByCid[$ecid] = $emp_id;
                    }
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id', $assessment_center_id_sql)";
                }
                $peopleHotelBookingValues[] = "('$booking_id', '$emp_id', $assessment_center_id_sql)";
                $eid = null;
            }
            if (count($peopleHotelBookingValues) > 0) {
                $insertPeopleHotelBookings = "INSERT INTO people_hotel_bookings (booking_id, people_id, assessment_center_id) VALUES " . implode(',', $peopleHotelBookingValues);
                $runQueryOrFail($insertPeopleHotelBookings, 'INSERT people_hotel_bookings');
            }
        }
        //}
        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				LEFT join users `u` on b.user_id = u.id
				LEFT join `groups` `g` on b.group_id = g.id
				LEFT join group_authenticater `ga` on ga.id = g.authenticater_id
				LEFT join subgroups `sg` on b.subgroup_id = sg.id
				LEFT join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                LEFT join admins `a` on a.id = b.admin_id
                LEFT join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");

        if ($sql === false) {
            $respondWithTransactionError('SELECT booking details failed: ' . mysqli_error($this->db));
        }
            
         
        $booking_details = array();
        $passenger_name_contact_no = '';
        $passenger_details_rows = array();
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            
            
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_details_rows[] = $rlt2['people_name'] . " (" . $rlt2['people_contact'] . ")";
                $oes[] = $rlt2;
            }
        } else {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }
        $passenger_name_contact_no = implode("<br>", $passenger_details_rows);
        $runQueryOrFail("UPDATE hotel_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'", 'UPDATE hotel_bookings passenger_details');
        /*
         * Do not send any "booking created" email/SMS here.
         * Continue directly to hotel assignment. Assignment communication is
         * sent only after the hotel, invoice and voucher are completed.
         */
        $razorpay_payment_id = $json['razorpay_payment_id'];
        $assignment_auth_id = $auth_id;

        if ((int) $assignment_auth_id <= 0) {
            $assignment_auth_id = $this->getRequestIntOrDefault('assigned_by', 0, 0);
        }

        // if ((int) $assignment_auth_id <= 0) {
        //     mysqli_rollback($this->db);
        //     $response = array(
        //         'success' => "0",
        //         'error' => 'assigned_by is required to complete hotel assignment'
        //     );
        //     $this->response($this->json($response), 200);
        // }
        
        

        return $this->completeSBTHotelAssignment(
            $booking_id,
            $assignment_auth_id,
            $razorpay_payment_id,
            $created_by,
            $user_type
        );
    }

    private function completeSBTHotelAssignment( $booking_id, $auth_id, $razorpay_payment_id, $payment_user_id, $payment_user_type )
    {
        $json = json_decode(file_get_contents('php://input'), true);
        if (!is_array($json)) {
            $json = $_POST;
        }

        $runQueryOrFail = function ($sql, $queryName = 'Database query') {
            $result = mysqli_query($this->db, $sql);
            if ($result === false) {
                throw new Exception($queryName . ' failed: ' . mysqli_error($this->db));
            }
            return $result;
        };
        
        $assigned_hotel = mysqli_escape_string($this->db, $json['assigned_hotel']);
        $assigned_room_type = $json['assigned_room_type'];
        $assigned_hotel_address = mysqli_escape_string($this->db, $json['assigned_hotel_address']);
        $hotel_contact = mysqli_escape_string($this->db, $json['hotel_contact']);
        $hotel_email = mysqli_escape_string($this->db, $json['hotel_email']);
        $voucher_number = mysqli_escape_string($this->db, $json['voucher_number']);
        
            
        $daily_breakfast = $json['daily_breakfast'];
        $meal_plan = $json['meal_plan'];
        //$paid_by_taxivaxi = $json['paid_by_taxivaxi'];
        $seller_voucher = $json['seller_voucher'];
        $portal_used = mysqli_escape_string($this->db, $json['portal_used']);
        $is_prepaid_booking = $json['is_prepaid_booking'];
        $agent_id = $voucher_number;
        $service_tax_paid = $json['service_tax_paid'];
        $taxivaxi_comment = $json['taxivaxi_comment'];
        $is_ac_room = $json['is_ac_room'];
        $room_price = $json['room_price'];
        $hotel_id = $json['hotel_id'];
        $is_vendor_registered = $json['is_vendor_registered'];
        $vendor_gst_id = $json['vendor_gst_id'];
        $vendor_bill_no = $json['vendor_bill_no'];
        $vendor_bill_date = $json['vendor_bill_date'];
        $sac_code = $json['sac_code'];
        if ($json['vendor_tax_amount']) {
            $vendor_tax_amount = $json['vendor_tax_amount'];
        } else {
            $vendor_tax_amount = 0;
        }
        if ($json['vendor_tax_category']) {
            $vendor_tax_category = $json['vendor_tax_category'];
        } else {
            $vendor_tax_category = 'NA';
        }
        $vendor_taxable_amount = $json['vendor_taxable_amount'];
        if ($json['vendor_taxable_amount']) {
            $vendor_taxable_amount = $json['vendor_taxable_amount'];
        } else {
            $vendor_taxable_amount = 0;
        }
        if ($json['vendor_non_taxable_amount']) {
            $vendor_non_taxable_amount = $json['vendor_non_taxable_amount'];
        } else {
            $vendor_non_taxable_amount = 0;
        }
        $vendor_amount_paid_to = $json['vendor_amount_paid_to'];
        $vendor_tax_paid_to = $json['vendor_tax_paid_to'];
        $vendor_room_nights = $json['vendor_room_nights'];
        $commission_earned = $json['commission_earned'];
        $vendor_invoice_comment = $json['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $json['is_vendor_gst_applicable'];
        
        $price_breakdown = $json['price_breakdown'];
        $hotel_price = $price_breakdown['hotel_price'];
        $hotel_price_gst = $price_breakdown['hotel_price_gst'];
        $management_fee = $price_breakdown['management_fee'];
        $management_fee_gst = $price_breakdown['management_fee_gst'];
        $total_amount = $price_breakdown['total_amount'];
        $razorpay_fee = $price_breakdown['razorpay_fee'];
        $razorpay_tax = $price_breakdown['razorpay_tax'];
        $total_amount_with_razorpay_charges = $price_breakdown['total_amount_with_razorpay_charges'];
        
        
        $razorpayPaymentId = $json['razorpay_payment_id'];
        
        
                $sql = mysqli_query(
                    $this->db,
                    "SELECT order_id
                     FROM sbt_razorpay_payments
                     WHERE id='$razorpayPaymentId'
                     LIMIT 1"
                );
                
                $row = mysqli_fetch_assoc($sql);
                
                $orderId = $row['order_id'];
                
                $keyId = 'rzp_test_5V2dfV0DMydP0L';
                $keySecret = 'Php0ypQ3WiiFJbByPH9urxYT';
                
                $api = new \Razorpay\Api\Api($keyId, $keySecret);
                
                // Fetch Order
                $order = $api->order->fetch($orderId);
                
                // Fetch Payments of Order
                $payments = $order->payments();
                
                $razorpayResponse = [];
                
                foreach ($payments['items'] as $payment) {
                
                    if ($payment['status'] == 'captured') {
                
                        $paymentObj = $api->payment->fetch($payment['id']);
                
                        $razorpayResponse = $paymentObj->toArray();
                
                        break;
                    
                        
                    }
                }
                
                $razorpay_fee = $razorpayResponse['fee'];
                $razorpay_tax = $razorpayResponse['tax'];
        
        
        $send_sms = $json['send_sms'];
        $send_email = $json['send_email'];
        
        $booking_detail_result = $json['booking_detail_result'];
        $cancellation_policies = $json['cancellation_policies'];
        
        
        $booking_detail_result = json_encode($booking_detail_result);
        $cancellation_policies = json_encode($cancellation_policies);
        
        $booking_detail_result = mysqli_real_escape_string($this->db, $booking_detail_result);
        $cancellation_policies = mysqli_real_escape_string($this->db, $cancellation_policies);



        $EndUserIp = $json['EndUserIp'];
        $TokenId = $json['TokenId'];
        $BookingMode = $json['BookingMode'];
        $RequestType = $json['RequestType'];
        $applied_markup = $json['applied_markup'];
        
        $TBO_Booking_id = $json['TBO_Booking_id'];
        $tbo_reference_no = $json['tbo_reference_no'];
        $confirmation_no = $json['confirmation_no'];
        $booking_ref_no = $json['booking_ref_no'];
        
        // var_dump($TBO_Booking_id);die;
        
        
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        $paid_by_taxivaxi = $vendor_taxable_amount + $vendor_non_taxable_amount + $vendor_tax_amount;
        $sms_nodes = array();
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        $hotel_comment = $json['hotel_comment'];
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
            $query = $runQueryOrFail("UPDATE hotel_bookings set voucher_number = '$voucher_number', 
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
                    left join hotel_billing_entities `hbe` on h.id = hbe.hotel_id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                if ($sqlb === false) {
                    throw new Exception('SELECT assigned booking details failed: ' . mysqli_error($this->db));
                }
                if (mysqli_num_rows($sqlb) === 0) {
                    throw new Exception('Assigned booking details not found for booking ID ' . $booking_id);
                }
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
                
                $user_id = $booking_details['user_id'];
                
                $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
                $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
                
                $booking_details['hotel_contact'] = $hotel_contact;
                $booking_details['hotel_email'] = $hotel_email;
                
                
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
                $sub_total = $total + $management_fee + $taxivaxi_tax_charge + $razorpay_fee;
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
                            . "vendor_tax_category, commission_earned, is_vendor_gst_applicable,razorpay_fee,razorpay_tax,razorpay_amount) VALUES "
                            . "('$booking_id','$voucher','$seller_voucher','$total','$total_ex_tax',"
                            . "'$management_fee','$taxivaxi_tax_rate',$mgmt_fee_igst_rate, "
                            . "$mgmt_fee_cgst_rate, $mgmt_fee_sgst_rate, $mgmt_fee_igst, $mgmt_fee_cgst, "
                            . "$mgmt_fee_sgst, $room_igst_rate, $room_cgst_rate, $room_sgst_rate, "
                            . "$room_igst, $room_cgst, $room_sgst, '$taxivaxi_tax_charge','$sub_total',"
                            . "'$auth_id','$paid_by_taxivaxi','$tax_on_room','$invoice_status',"
                            . "'$is_vendor_registered', '$vendor_gst_id', '$vendor_bill_no', "
                            . "'$vendor_bill_date', '$sac_code', '$vendor_tax_amount', "
                            . "'$vendor_taxable_amount', '$vendor_non_taxable_amount', '$vendor_room_nights',"
                            . "'$vendor_tax_category','$commission_earned','$is_vendor_gst_applicable','$razorpay_fee','$razorpay_tax','$total_amount_with_razorpay_charges')");
                    $invoice_id = mysqli_insert_id($this->db);
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                    
                    mysqli_query($this->db, "INSERT INTO hotel_sbt_booking_details (booking_id,tbo_booking_id,booking_detail_result	,"

                            . "cancellation_policies,EndUserIp,TokenId,BookingMode, RequestType) VALUES "

                            . "('$booking_id','$TBO_Booking_id','$booking_detail_result','$cancellation_policies','$EndUserIp',"

                            . "'$TokenId','$BookingMode','$RequestType')");

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable'
							WHERE  id = '$invoice_id'");
							
						mysqli_query($this->db, "UPDATE hotel_sbt_booking_details set tbo_booking_id='$TBO_Booking_id', booking_detail_result = '$booking_detail_result', cancellation_policies = '$cancellation_policies', EndUserIp = '$EndUserIp', TokenId = '$TokenId', BookingMode = '$BookingMode', RequestType = '$RequestType'

							WHERE  booking_id = '$booking_id'");
							
				    }
                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }
                
                // var_dump('not');die;
                $runQueryOrFail("UPDATE hotel_bookings set is_invoice = 1, invoice_id = '$invoice_id', status = 'Assigned and Invoice Created' where id = '$booking_id'", 'UPDATE hotel_bookings invoice link');
                mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
                comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$auth_id','$assigned_hotel',
                '$assigned_room_type','$voucher_number','$taxivaxi_comment','$total', '$daily_breakfast', '$meal_plan','$hotel_comment')");
                $runQueryOrFail("UPDATE hotel_bookings set last_assigned_by = '$auth_id' where id = '$booking_id'", 'UPDATE hotel_bookings last_assigned_by');
                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
                
                if ((int) $razorpay_payment_id > 0) {
                    $razorpay_payment_id = (int) $razorpay_payment_id;
                    $payment_user_id = (int) $payment_user_id;
                    $payment_user_type_sql = mysqli_real_escape_string(
                        $this->db,
                        (string) $payment_user_type
                    );

                    $paymentCheck = mysqli_query(
                        $this->db,
                        "SELECT id
                         FROM sbt_razorpay_payments
                         WHERE id = '$razorpay_payment_id'
                         LIMIT 1"
                    );

                    if (!$paymentCheck || mysqli_num_rows($paymentCheck) === 0) {
                        $response = array(
                            'success' => "0",
                            'error' => 'Razorpay payment record not found after hotel assignment'
                        );
                        $this->response($this->json($response), 200);
                    }

                    $paymentUpdate = mysqli_query(
                        $this->db,
                        "UPDATE sbt_razorpay_payments
                         SET booking_id = '$booking_id',
                             last_updated_by = '$payment_user_id',
                             last_updated_date = NOW(),
                             status = 3
                         WHERE id = '$razorpay_payment_id'"
                    );

                    if (!$paymentUpdate) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db)
                        );
                        $this->response($this->json($response), 200);
                    }

                    $paymentLog = mysqli_query(
                        $this->db,
                        "INSERT INTO sbt_razorpay_payment_logs
                         (payment_id, status, user_id, user_type)
                         VALUES
                         ('$razorpay_payment_id',
                          'HOTEL BOOKING CREATED AND ASSIGNED',
                          '$payment_user_id',
                          '$payment_user_type_sql')"
                    );

                    if (!$paymentLog) {
                        $response = array(
                            'success' => "0",
                            'error' => mysqli_error($this->db)
                        );
                        $this->response($this->json($response), 200);
                    }
                }
                
                
                
                if ($current_time_diff == 0) { // If fresh booking, send email
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'spoc');
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
                                    $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                                    
                                   
                                    if(empty($email_content_details['cc_emails'])){
                                        if($oe['people_email'] != $booking_details['user_email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }else{
                                        // $oe['people_email'] = "pratiksha.choudhary@cotrav.co";
                                        //  var_dump($file_path);die;
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"",$file_path);
                                    }
                                }
                        }
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                                        // $hotel_contact = "1234567890";
                                        
                                        $dynamicData = [$people_name,$reference_no,$assigned_hotel,"$assigned_hotel_address","$hotel_contact","$voucher_number","$assigned_room_type","$checkin_date","$support_number"];
                                        sendCheerioWhatsTXIVXIappMessage($oe['people_contact'],'hotel_booking_assigned5', $dynamicData,$voucher,$reference_no);
                                        
                                        // var_dump($s);die;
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
                //     $email_content_details = $this->getEmailContentData($admin_id,'Hotel', $billing_entity);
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
                /*
                 * Link Razorpay payment only after assignment, invoice,
                 * voucher and assignment communication are completed.
                 */
                
                
                if (!mysqli_commit($this->db)) {
                    throw new Exception('COMMIT failed: ' . mysqli_error($this->db));
                }

                $result = array(
                    'booking_id' => $booking_id,
                    'message' => 'Booking Created and Assigned Successfully',
                    'invoice_id' => $invoice_id,
                    'razorpay_payment_id' => ((int) $razorpay_payment_id > 0)
                        ? (int) $razorpay_payment_id
                        : null
                );
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Assign!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
    private function getRequestIntOrDefault($key, $default = 0, $min = null, $allowNull = false)
    {
        $request = $_POST;
    
        $json = json_decode(file_get_contents('php://input'), true);
        if (is_array($json)) {
            $request = array_merge($request, $json);
        }
    
        if (!isset($request[$key]) || $request[$key] === '') {
            return $allowNull ? null : (int)$default;
        }
    
        $value = (int)$request[$key];
    
        if ($min !== null && $value < $min) {
            return (int)$default;
        }
    
        return $value;
    }

    
    private function sbtHotelBook() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $usernamel = 'BAI'; 
        $passwordl = 'Bai@1234'; 
        $ClientId = 'ApiIntegrationNew';
        $data = json_decode(file_get_contents('php://input'), true);
        $Hotelcodes = $data['BookingCode'];
        $IsVoucherBooking = $data['IsVoucherBooking'];
        $GuestNationality = $data['GuestNationality'];
        $EndUserIp = $data['EndUserIp'];
        $RequestedBookingMode = $data['RequestedBookingMode'];
        $NetAmount = $data['NetAmount'];
        $HotelRoomsDetails = $data['HotelRoomsDetails'];
        
        $razorpayPaymentId = $data['razorpay_payment_id'];
        $token_id = $data['access_token'];
        $user = $data['user'];
        
        $urll = "http://Sharedapi.tektravels.com/SharedData.svc/rest/Authenticate";
        $chl = curl_init();
        curl_setopt($chl, CURLOPT_URL, $urll);
        curl_setopt($chl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($chl, CURLOPT_POST, 1);
        $datal = json_encode([
            'ClientId' => $ClientId,
            'UserName' => $usernamel,
            'Password' => "Bai@12345",
            'EndUserIp' => $EndUserIp,
        ]);
        curl_setopt($chl, CURLOPT_POSTFIELDS, $datal);
        $authl = base64_encode($usernamel . ":" . $passwordl);
        $headersl = [
            'Authorization: Basic ' . $authl, 
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-cache', 
        ];
        curl_setopt($chl, CURLOPT_HTTPHEADER, $headersl); 
        $responsel = curl_exec($chl);
        $apiResponsel = json_decode($responsel, true);
        $tokenId = $apiResponsel['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $urle = "https://HotelBE.tektravels.com/hotelservice.svc/rest/book";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $urle);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'BookingCode' => $Hotelcodes,
                'IsVoucherBooking' => $IsVoucherBooking,
                'GuestNationality' => $GuestNationality,
                'EndUserIp' => $EndUserIp,
                'RequestedBookingMode' => $RequestedBookingMode,
                'NetAmount' => $NetAmount,
                'HotelRoomsDetails' => $HotelRoomsDetails,
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Execute the cURL request
            $response = curl_exec($ch);

            if (curl_errno($ch)) {
            
                // Refund API Call
                $this->processRefund($orderId, $razorpayPaymentId, $token_id, $user);
            
                throw new Exception(curl_error($ch));
            }
            
            curl_close($ch);
            
            $apiResponse = json_decode($response, true);
            
            
            if ($apiResponse &&
                isset($apiResponse['BookResult']) &&
                $apiResponse['BookResult']['ResponseStatus'] == 1 &&
                $apiResponse['BookResult']['Status'] == 1 &&
                $apiResponse['BookResult']['Error']['ErrorCode'] == 0 &&
                strtoupper($apiResponse['BookResult']['HotelBookingStatus']) == 'CONFIRMED'
            ) {
                
                // Get Razorpay Order Id from DB
                $sql = mysqli_query(
                    $this->db,
                    "SELECT order_id
                     FROM sbt_razorpay_payments
                     WHERE id='$razorpayPaymentId'
                     LIMIT 1"
                );
                
                $BookingId = $apiResponse['BookResult']['BookingId'];
                
                $row = mysqli_fetch_assoc($sql);
                
                $orderId = $row['order_id'];
                
                $keyId = 'rzp_test_5V2dfV0DMydP0L';
                $keySecret = 'Php0ypQ3WiiFJbByPH9urxYT';
                
                $api = new \Razorpay\Api\Api($keyId, $keySecret);
                
                // Fetch Order
                $order = $api->order->fetch($orderId);
                
                // Fetch Payments of Order
                $payments = $order->payments();
                
                $razorpayResponse = [];
                
                foreach ($payments['items'] as $payment) {
                
                    if ($payment['status'] == 'captured') {
                
                        $paymentObj = $api->payment->fetch($payment['id']);
                
                        $razorpayResponse = $paymentObj->toArray();
                
                        break;
                    }
                }
                
                $update = mysqli_query(
                    $this->db,
                    "UPDATE sbt_razorpay_payments
                     SET status=4,
                         sbt_bookingid_pnr='$BookingId',
                         response='$razorpayResponse',
                         last_updated_date=NOW()
                     WHERE id='$razorpayPaymentId'"
                );
    
                if (!$update) {
                    return [
                        'success' => false,
                        'message' => mysqli_error($this->db)
                    ];
                }
    
            
                // Booking Success
                $result = $apiResponse;
                $result['enduserip'] = $EndUserIp;
                $result['tokenid'] = $tokenId;
                $result['razorpay'] = $razorpayResponse;
                
                
                
                $this->response($this->json($result), 200);
            } else {
                
                $refund = $this->processRefund(
                    $razorpayPaymentId,
                    $token_id,
                    $user
                );
                // print_r($refund);die;
                
                $this->response($this->json([
                    'success' => 0,
                    'message' => 'Hotel booking failed.',
                    'refund' => $refund,
                    'booking_response' => $apiResponse
                ]), 200);
            }
        } catch (Exception $e) {

            $refund = $this->processRefund(
                $razorpayPaymentId,
                $token_id,
                $user
            );
            
            $this->response($this->json([
                'success' => 0,
                'error' => $e->getMessage(),
                'refund' => $refund
            ]), 200);
        }
    }

    private function processRefund($razorpayPaymentId, $token_id, $user)
    {
        $maxRetry = 5;
        $attempt = 0;
    
        while ($attempt < $maxRetry) {
    
            try {
    
                $keyId = 'rzp_test_5V2dfV0DMydP0L';
                $keySecret = 'Php0ypQ3WiiFJbByPH9urxYT';
    
                
    
                if ($razorpayPaymentId <= 0) {
                    return [
                        'success' => false,
                        'message' => 'Payment record ID is required.'
                    ];
                }
    
                $sql = mysqli_query(
                    $this->db,
                    "SELECT amount,status,order_id
                     FROM sbt_razorpay_payments
                     WHERE id='$razorpayPaymentId'
                     LIMIT 1"
                );
    
                if (!$sql || mysqli_num_rows($sql) == 0) {
                    return [
                        'success' => false,
                        'message' => 'Payment record not found.'
                    ];
                }
                
                
    
                $rlt = mysqli_fetch_assoc($sql);
                
                
    
                $amount = (float)$rlt['amount'];
                $orderId = $rlt['order_id'];
                $paymentStatus = (int)$rlt['status'];
                
                if (empty($orderId)) {
                    return [
                        'success' => false,
                        'message' => 'Razorpay Order ID is required.'
                    ];
                }
                
                
    
                if ($paymentStatus == 5) {
                    return [
                        'success' => false,
                        'message' => 'Payment already refunded.'
                    ];
                }
    
                if ($amount <= 0) {
                    return [
                        'success' => false,
                        'message' => 'Invalid payment amount.'
                    ];
                }
    
                if ($user == 'employee') {
                    $user_id = $this->checkPeopleAccess($token_id);
                } else {
                    $user_id = $this->checkEmployee($token_id);
                }
                
                // return $keyId;
    
                $api = new \Razorpay\Api\Api($keyId, $keySecret);
                
                
    
                // Fetch Order
                $order = $api->order->fetch($orderId);
                
                
    
                // Fetch Order Payments
                $payments = $order->payments();
    
                $capturedPaymentId = '';
                
                
    
                foreach ($payments['items'] as $payment) {
    
                    if ($payment['status'] == 'captured') {
                        $capturedPaymentId = $payment['id'];
                        break;
                    }
                }
    
                if (empty($capturedPaymentId)) {
                    return [
                        'success' => false,
                        'message' => 'No captured payment found.'
                    ];
                }
    
                $payment = $api->payment->fetch($capturedPaymentId);
    
                if ($payment->status != 'captured') {
                    return [
                        'success' => false,
                        'message' => 'Payment status is ' . $payment->status
                    ];
                }
    
                $amountInPaise = (int) round($amount * 100);
    
                if ($amountInPaise > $payment->amount) {
                    return [
                        'success' => false,
                        'message' => 'Refund amount exceeds payment amount.'
                    ];
                }
    
                // Refund
                $refund = $api->payment
                    ->fetch($capturedPaymentId)
                    ->refund([
                        'amount' => $amountInPaise
                    ]);
    
                $refundArray = method_exists($refund, 'toArray')
                    ? $refund->toArray()
                    : [
                        'id' => $refund->id,
                        'amount' => $refund->amount,
                        'status' => $refund->status
                    ];
    
                $refundResponse = mysqli_real_escape_string(
                    $this->db,
                    json_encode($refundArray)
                );
    
                // Update Payment
                $update = mysqli_query(
                    $this->db,
                    "UPDATE sbt_razorpay_payments
                     SET razorpay_status='refunded',
                         status=5,
                         response='$refundResponse',
                         last_updated_by='$user_id',
                         last_updated_date=NOW()
                     WHERE id='$razorpayPaymentId'"
                );
    
                if (!$update) {
                    return [
                        'success' => false,
                        'message' => mysqli_error($this->db)
                    ];
                }
    
                // Insert Log
                $log = mysqli_query(
                    $this->db,
                    "INSERT INTO sbt_razorpay_payment_logs
                    (
                        payment_id,
                        status,
                        user_id,
                        user_type
                    )
                    VALUES
                    (
                        '$razorpayPaymentId',
                        'REFUNDED',
                        '$user_id',
                        '$user'
                    )"
                );
    
                if (!$log) {
                    return [
                        'success' => false,
                        'message' => mysqli_error($this->db)
                    ];
                }
    
                $refundArray['payment_record_id'] = $razorpayPaymentId;
                $refundArray['razorpay_payment_id'] = $capturedPaymentId;
    
                return [
                    'success' => true,
                    'refund' => $refundArray,
                    'message' => 'Amount refunded successfully.',
                    'attempt' => $attempt + 1
                ];
    
            } catch (Exception $e) {
    
                $attempt++;
    
                if ($attempt >= $maxRetry) {
                    return [
                        'success' => false,
                        'message' => $e->getMessage(),
                        'attempt' => $attempt
                    ];
                }
    
                sleep(2);
            }
        }
    }
            
}
