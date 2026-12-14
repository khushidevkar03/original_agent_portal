<?php

trait HotelAssignmentTrait
{
    private function isHotelAssignmentSuperAdmin($admin_id)
    {
        $admin_id = (int)$admin_id;
        $sql = mysqli_query($this->db, "SELECT is_super_admin FROM taxivaxi_admins WHERE id = '$admin_id' LIMIT 1");
        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            return ((int)$row['is_super_admin'] === 1);
        }

        return false;
    }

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
        $force_send_after_checkin = isset($this->_request['force_send_after_checkin']) ? $this->_request['force_send_after_checkin'] : '0';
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
            if(!$this->isHotelAssignmentSuperAdmin($auth_id) && $auth_id != '8' && $auth_id != '6' && $auth_id != '103' && $auth_id != '46' && $auth_id != '156' && $auth_id != '133' && $auth_id != '142')
            {
                $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id'  and is_deleted = 0  and status_auth_taxivaxi = '3'");
                if (mysqli_num_rows($sqlpaymentraised) > 0) {
                    if (!$this->hasApprovedHotelReassignRequest($booking_id, $auth_id)) {
                        $response = array('success' => "0", 'message' => 'Booking cannot be reassigned.','error' => 'Booking cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');
                        $this->response($this->json($response), 200);
                    }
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
                assigned_hotel = '$assigned_hotel',    assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',
                assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast',
                meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , last_assign_time=now(),
                portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment',
                is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0
                WHERE id = '$booking_id'");
             }else{
                $query = mysqli_query($this->db, "UPDATE hotel_bookings set voucher_number = '$voucher_number',
                assigned_hotel = '$assigned_hotel',    assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',
                assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast',
                meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(),
                portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment',
                is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment',is_budget_approved=0
                WHERE id = '$booking_id'");
             }

            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, IFNULL(bs.country_id, NULLIF(b.country_id, 0)) `booking_country_id`, bct.country_name `booking_country_name`, a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15, a.hotel_mgmt_fee_0_7_international,
                    a.hotel_mgmt_fee_8_14_international, a.hotel_mgmt_fee_15_international,a.is_hotel_mgmt_fee_per_booking,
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
                    left join cities `bc` on b.city_id = bc.id
                    left join states `bs` on bc.state_id = bs.id
                    left join countries `bct` on IFNULL(bs.country_id, NULLIF(b.country_id, 0)) = bct.id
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
                    where  b.id = '$booking_id'  and b.is_deleted = 0 LIMIT 1");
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
                if ($force_send_after_checkin != '1' && time() > (strtotime($arrival_date) + 86400)) {
                    $current_time_diff = 1;
                    $send_email = 0;
                    $send_sms = 0;
                }
                /* $response = array('success' => "0", 'error' => 'Time: '.$current_time_diff);
                $this->response($this->json($response),200); */
                $hotel_mgmt_fee = $this->getHotelMgmtFeeForDays($resultb, $days);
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
                $this->markHotelReassignRequestUsed($booking_id, $auth_id);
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
            assigned_hotel = '$assigned_hotel',    assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast',
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(),
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment',
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment'
            WHERE id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, IFNULL(bs.country_id, NULLIF(b.country_id, 0)) `booking_country_id`, bct.country_name `booking_country_name`, a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15, a.hotel_mgmt_fee_0_7_international,
                    a.hotel_mgmt_fee_8_14_international, a.hotel_mgmt_fee_15_international,a.is_hotel_mgmt_fee_per_booking,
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
                    left join cities `bc` on b.city_id = bc.id
                    left join states `bs` on bc.state_id = bs.id
                    left join countries `bct` on IFNULL(bs.country_id, NULLIF(b.country_id, 0)) = bct.id
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on h.id = hbe.hotel_id
                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' and b.is_deleted = 0 LIMIT 1");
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
                $hotel_mgmt_fee = $this->getHotelMgmtFeeForDays($resultb, $days);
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

                    mysqli_query($this->db, "INSERT INTO hotel_sbt_booking_details (booking_id,tbo_booking_id,booking_detail_result    ,"

                            . "cancellation_policies,EndUserIp,TokenId,BookingMode, RequestType) VALUES "

                            . "('$booking_id','$TBO_Booking_id','$booking_detail_result','$cancellation_policies','$EndUserIp',"

                            . "'$TokenId','$BookingMode','$RequestType')");

                    if (mysqli_error($this->db)) {

                        $response = array('success' => "0", 'error' => mysqli_error($this->db));

                        $this->response($this->json($response), 200);

                    }
                } else {
                    if (!$is_billed) {
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable',modified_by='$auth_id'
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

                if (strtolower(trim($response_msg)) == 'transaction successfully') {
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
                where b.id = '$booking_id'  and b.is_deleted = 0 ");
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
        
        //demo
        // $usernamel = 'BAI'; 
        // $passwordl = 'Bai@1234'; 
        // $ClientId = 'ApiIntegrationNew';
        // $data = json_decode(file_get_contents('php://input'), true);
        // $Hotelcodes = $data['BookingCode'];
        // $IsVoucherBooking = $data['IsVoucherBooking'];
        // $GuestNationality = $data['GuestNationality'];
        // $EndUserIp = $data['EndUserIp'];
        // $RequestedBookingMode = $data['RequestedBookingMode'];
        // $NetAmount = $data['NetAmount'];
        // $HotelRoomsDetails = $data['HotelRoomsDetails'];
        
         // $urll = "http://Sharedapi.tektravels.com/SharedData.svc/rest/Authenticate"; 
         
         //live
         //enduserip = 195.250.21.6;
        
        $usernamel = 'DELB007'; 
        $passwordl = 'Del@api#007@b'; 
        $ClientId = 'tboprod';
        $data = json_decode(file_get_contents('php://input'), true);
        $Hotelcodes = $data['BookingCode'];
        $IsVoucherBooking = $data['IsVoucherBooking'];
        $GuestNationality = $data['GuestNationality'];
        $EndUserIp = '195.250.21.6';
        $RequestedBookingMode = $data['RequestedBookingMode'];
        $NetAmount = $data['NetAmount'];
        $HotelRoomsDetails = $data['HotelRoomsDetails'];
        
       
        
        $urll = "https://api.travelboutiqueonline.com/SharedAPI/SharedData.svc/rest/Authenticate";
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
        // $username = 'BAI'; 
        // $password = 'Bai@12345'; 
        
        $username = 'DELB007'; 
        $password = 'Del@api#007@b'; 


        try {
            // $urle = "https://HotelBE.tektravels.com/hotelservice.svc/rest/book";
            
            $urle = "https://hotelbooking.travelboutiqueonline.com/HotelAPI_V10/HotelService.svc/rest/book";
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
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            if ($apiResponse) {
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $result['enduserip'] = $EndUserIp;
                    $result['tokenid'] = $tokenId;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    
    
        private function isHotelReassignApprover($admin_id)
    {
        return in_array((int)$admin_id, array(46, 289));
    }

    private function hasApprovedHotelReassignRequest($booking_id, $admin_id)
    {
        $booking_id = (int)$booking_id;
        $admin_id = (int)$admin_id;
        $sql = mysqli_query($this->db, "SELECT id FROM hotel_reassign_requests
            WHERE booking_id = '$booking_id'
              AND requested_by = '$admin_id'
              AND request_status = 'APPROVED'
              AND used_at IS NULL
            ORDER BY id DESC LIMIT 1");
        return ($sql && mysqli_num_rows($sql) > 0);
    }

    private function markHotelReassignRequestUsed($booking_id, $admin_id)
    {
        $booking_id = (int)$booking_id;
        $admin_id = (int)$admin_id;
        mysqli_query($this->db, "UPDATE hotel_reassign_requests
            SET used_at = now(), updated_at = now()
            WHERE booking_id = '$booking_id'
              AND requested_by = '$admin_id'
              AND request_status = 'APPROVED'
              AND used_at IS NULL
            ORDER BY id DESC LIMIT 1");
    }

    private function createHotelReassignRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = isset($this->_request['booking_id']) ? (int)$this->_request['booking_id'] : 0;
        $reason = isset($this->_request['reason']) ? trim((string)$this->_request['reason']) : '';
        $supporting_document = isset($this->_request['supporting_document']) ? trim((string)$this->_request['supporting_document']) : '';
        $allowed_update_fields = array(
            'hotel_id', 'assigned_room_type', 'per_day_room_price', 'client_extras',
            'meal_plan', 'assigned_hotel_address', 'hotel_contact', 'hotel_email',
            'hotel_google_address', 'hotel_reception_number', 'voucher_number', 'portal_used',
            'payment_proof', 'commission_earned', 'taxivaxi_comment', 'hotel_comment',
            'vendor_bill_no', 'vendor_bill_date', 'sac_code', 'vendor_room_nights',
            'vendor_per_night_price', 'extras', 'vendor_non_taxable_amount', 'vendor_taxable_amount',
            'vendor_tax_amount', 'vendor_tax_category', 'vendor_amount_paid_to', 'vendor_tax_paid_to',
            'hotel_voucher', 'ota_voucher'
        );
        $requested_update_fields = isset($this->_request['update_fields']) ? $this->_request['update_fields'] : array();
        if (!is_array($requested_update_fields)) {
            $requested_update_fields = explode(',', (string)$requested_update_fields);
        }
        $update_fields = array_values(array_intersect(
            $allowed_update_fields,
            array_values(array_filter(array_unique(array_map('trim', $requested_update_fields))))
        ));
        $update_field_labels = array(
            'hotel_id' => 'Hotel', 'assigned_room_type' => 'Room Type',
            'per_day_room_price' => 'Per Night Price', 'client_extras' => 'Extras',
            'meal_plan' => 'Meal Plan', 'assigned_hotel_address' => 'Hotel Address',
            'hotel_contact' => 'Hotel Contact', 'hotel_email' => 'Hotel Email',
            'hotel_google_address' => 'Hotel Google Address',
            'hotel_reception_number' => 'Hotel Reception Number',
            'voucher_number' => 'Voucher Number', 'portal_used' => 'Portal Used',
            'payment_proof' => 'Payment Proof', 'commission_earned' => 'Commission Earned',
            'taxivaxi_comment' => 'Comment (If Any)',
            'hotel_comment' => 'Comment for Hotel (If Any)',
            'vendor_bill_no' => 'Vendor Bill No.', 'vendor_bill_date' => 'Vendor Bill Date',
            'sac_code' => 'SAC Code', 'vendor_room_nights' => 'Vendor Room Nights',
            'vendor_per_night_price' => 'Vendor Per Night Price', 'extras' => 'Vendor Extras',
            'vendor_non_taxable_amount' => 'Vendor Non Taxable Amount',
            'vendor_taxable_amount' => 'Vendor Taxable Amount',
            'vendor_tax_amount' => 'Vendor Tax Amount', 'vendor_tax_category' => 'Vendor Tax Category',
            'vendor_amount_paid_to' => 'Vendor Amount Paid To',
            'vendor_tax_paid_to' => 'Vendor Tax Paid To',
            'hotel_voucher' => 'Hotel Voucher', 'ota_voucher' => 'OTA Voucher'
        );

        if ($booking_id <= 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid booking ID.')), 200);
        }
        if ($reason === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Please enter reassign reason.')), 200);
        }
        if ($supporting_document === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Please upload supporting document.')), 200);
        }
        if (empty($update_fields)) {
            $this->response($this->json(array('success' => "0", 'error' => 'Please select at least one field to update.')), 200);
        }
        if ($this->isHotelReassignApprover($auth_id)) {
            $this->response($this->json(array('success' => "0", 'error' => 'Approver can reassign booking directly.')), 200);
        }

        $booking_sql = mysqli_query($this->db, "SELECT id, reference_no, status_auth_taxivaxi FROM hotel_bookings WHERE id = '$booking_id' LIMIT 1");
        if (!$booking_sql || mysqli_num_rows($booking_sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Hotel booking not found.')), 200);
        }

        $existing_sql = mysqli_query($this->db, "SELECT id, request_status FROM hotel_reassign_requests
            WHERE booking_id = '$booking_id'
              AND requested_by = '".(int)$auth_id."'
              AND request_status IN ('PENDING','APPROVED')
              AND used_at IS NULL
            ORDER BY id DESC LIMIT 1");
        if ($existing_sql && mysqli_num_rows($existing_sql) > 0) {
            $existing = mysqli_fetch_array($existing_sql, MYSQLI_ASSOC);
            $message = ($existing['request_status'] === 'APPROVED') ? 'Reassign request already approved. Assign button is enabled for you.' : 'Reassign request already pending for approval.';
            $this->response($this->json(array(
                'success' => "1",
                'error' => "",
                'response' => array('request_id' => $existing['id'], 'request_status' => $existing['request_status'], 'message' => $message)
            )), 200);
        }

        $reason_db = mysqli_real_escape_string($this->db, $reason);
        $supporting_document_db = mysqli_real_escape_string($this->db, $supporting_document);
        $update_fields_db = mysqli_real_escape_string($this->db, implode(',', $update_fields));
        $insert = mysqli_query($this->db, "INSERT INTO hotel_reassign_requests
            (booking_id, requested_by, requested_to, reason, supporting_document, update_fields, request_status, created_at, updated_at)
            VALUES ('$booking_id', '".(int)$auth_id."', 103, '$reason_db', '$supporting_document_db', '$update_fields_db', 'PENDING', now(), now())");
        if (!$insert) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $request_id = mysqli_insert_id($this->db);
        $tracking_status = mysqli_real_escape_string($this->db, "Reassign approval requested: ".$reason);
        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$tracking_status','$booking_id','".(int)$auth_id."',NOW())");

        $requester_name = 'Taxivaxi #'.(int)$auth_id;
        $requester_sql = mysqli_query($this->db, "SELECT username FROM taxivaxi_admins WHERE id = '".(int)$auth_id."' LIMIT 1");
        if ($requester_sql && mysqli_num_rows($requester_sql) > 0) {
            $requester = mysqli_fetch_array($requester_sql, MYSQLI_ASSOC);
            if (!empty($requester['username'])) {
                $requester_name = $requester['username'];
            }
        }

        $booking_details_sql = mysqli_query($this->db, "SELECT b.reference_no, b.city, b.nearby_location, b.assigned_hotel, b.arrival_datetime, b.dep_datetime,
                    b.room_occupancy, b.no_of_seats, b.passenger_details, a.corporate_name
            FROM hotel_bookings `b`
            LEFT JOIN admins `a` ON a.id = b.admin_id
            WHERE b.id = '$booking_id'
            LIMIT 1");
        $booking = ($booking_details_sql && mysqli_num_rows($booking_details_sql) > 0) ? mysqli_fetch_array($booking_details_sql, MYSQLI_ASSOC) : array('reference_no' => $booking_id);
        $selected_field_labels = array();
        foreach ($update_fields as $update_field) {
            $selected_field_labels[] = isset($update_field_labels[$update_field]) ? $update_field_labels[$update_field] : $update_field;
        }
        $booking['reassign_update_fields_label'] = implode(', ', $selected_field_labels);
        $booking['reassign_supporting_document'] = $supporting_document;

        $email_content_details = $this->getEmailContentData(0, 'Hotel');
        $mail_body = hotelReassignRequestToApprover($booking, array('name' => $requester_name), $reason, $request_id, $email_content_details);
        $subject = (isset($booking['reference_no']) ? $booking['reference_no'] : $booking_id).' | Hotel Reassign Approval Request';
        $from_name = isset($email_content_details['short_name']) && trim($email_content_details['short_name']) != '' ? $email_content_details['short_name'] : 'Cotrav';
        $from_email_id = isset($email_content_details['from_email_id']) && trim($email_content_details['from_email_id']) != '' ? $email_content_details['from_email_id'] : 'hotel@cotrav.co';
        $this->sendAsyncEmail("sendCotravCustomizeEmail", 'parmod.yadav@cotrav.co', $subject, $mail_body, $from_name, $from_email_id, "", "", "");

        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'request_id' => $request_id,
                'request_status' => 'PENDING',
                'message' => 'Hotel reassign request sent to Pramod sir for approval.'
            )
        )), 200);
    }

    private function approveHotelReassignRequest()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $request_id = isset($this->_request['request_id']) ? (int)$this->_request['request_id'] : 0;
        $action_type = isset($this->_request['action_type']) ? strtolower(trim((string)$this->_request['action_type'])) : 'approve';
        $rejection_reason = isset($this->_request['rejection_reason']) ? trim((string)$this->_request['rejection_reason']) : '';

        if ($request_id <= 0 || !in_array($action_type, array('approve', 'reject'))) {
            $this->response($this->json(array('success' => "0", 'error' => 'Invalid reassign request.')), 200);
        }
        if ($action_type === 'reject' && $rejection_reason === '') {
            $this->response($this->json(array('success' => "0", 'error' => 'Please enter rejection reason.')), 200);
        }

        $sql = mysqli_query($this->db, "SELECT * FROM hotel_reassign_requests WHERE id = '$request_id' AND request_status = 'PENDING' LIMIT 1");
        if (!$sql || mysqli_num_rows($sql) == 0) {
            $this->response($this->json(array('success' => "0", 'error' => 'Pending reassign request not found.')), 200);
        }
        $request = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $new_status = ($action_type === 'approve') ? 'APPROVED' : 'REJECTED';
        $rejection_reason_db = mysqli_real_escape_string($this->db, $rejection_reason);

        $updated = mysqli_query($this->db, "UPDATE hotel_reassign_requests
            SET request_status = '$new_status', rejection_reason = ".($action_type === 'reject' ? "'$rejection_reason_db'" : "NULL").",
                approved_by = '".(int)$auth_id."', approved_at = now(), updated_at = now()
            WHERE id = '$request_id'");
        if (!$updated) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $tracking_message = ($action_type === 'approve') ? 'Reassign request approved.' : 'Reassign request rejected. Reason: '.$rejection_reason;
        $tracking_status = mysqli_real_escape_string($this->db, $tracking_message);
        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$tracking_status','".(int)$request['booking_id']."','".(int)$auth_id."',NOW())");

        if ($action_type === 'reject') {
            $email_sql = mysqli_query($this->db, "SELECT requester.username `requested_by_name`, requester.email `requested_by_email`,
                    approver.username `rejected_by_name`, b.reference_no, b.city, b.assigned_hotel,
                    b.arrival_datetime, b.dep_datetime, a.corporate_name
                FROM hotel_reassign_requests `hrr`
                LEFT JOIN taxivaxi_admins `requester` ON requester.id = hrr.requested_by
                LEFT JOIN taxivaxi_admins `approver` ON approver.id = '".(int)$auth_id."'
                LEFT JOIN hotel_bookings `b` ON b.id = hrr.booking_id
                LEFT JOIN admins `a` ON a.id = b.admin_id
                WHERE hrr.id = '$request_id' LIMIT 1");
            if ($email_sql && mysqli_num_rows($email_sql) > 0) {
                $email_details = mysqli_fetch_array($email_sql, MYSQLI_ASSOC);
                if (!empty($email_details['requested_by_email']) && filter_var($email_details['requested_by_email'], FILTER_VALIDATE_EMAIL)) {
                    $email_content_details = $this->getEmailContentData(0, 'Hotel');
                    $mail_body = hotelReassignRequestRejected($email_details, $rejection_reason, $request_id, $email_content_details);
                    $subject = $email_details['reference_no'].' | Hotel Reassign Request Rejected';
                    $from_name = !empty($email_content_details['short_name']) ? $email_content_details['short_name'] : 'Cotrav';
                    $from_email_id = !empty($email_content_details['from_email_id']) ? $email_content_details['from_email_id'] : 'hotel@cotrav.co';
                    $this->sendAsyncEmail("sendCotravCustomizeEmail", $email_details['requested_by_email'], $subject, $mail_body, $from_name, $from_email_id, "", "", "");
                }
            }
        }

        $message = ($action_type === 'approve') ? 'Reassign request approved. Assign button is enabled for requested user.' : 'Reassign request rejected.';
        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array('request_id' => $request_id, 'request_status' => $new_status, 'message' => $message)
        )), 200);
    }

    private function getHotelReassignRequests()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $page_no = isset($this->_request['page_no']) ? (int)$this->_request['page_no'] : 1;
        if ($page_no <= 0) {
            $page_no = 1;
        }
        $limit_from = ($page_no - 1) * 20;
        $next_limit_from = $page_no * 20;
        $has_more_bookings = '0';

        $where = " WHERE 1=1 ";
        if (!empty($this->_request['booking_id'])) {
            $booking_id = mysqli_real_escape_string($this->db, trim((string)$this->_request['booking_id']));
            $where .= " AND (b.id = '$booking_id' OR b.reference_no LIKE '%$booking_id%') ";
        }
        if (isset($this->_request['request_status']) && trim((string)$this->_request['request_status']) !== '') {
            $request_status = mysqli_real_escape_string($this->db, strtoupper(trim((string)$this->_request['request_status'])));
            $where .= " AND hrr.request_status = '$request_status' ";
        } else {
            $where .= " AND hrr.request_status = 'PENDING' ";
        }
        if (!empty($this->_request['date_from'])) {
            $date_from = mysqli_real_escape_string($this->db, trim((string)$this->_request['date_from']));
            $where .= " AND hrr.created_at >= '$date_from 00:00:00' ";
        }
        if (!empty($this->_request['date_to'])) {
            $date_to = mysqli_real_escape_string($this->db, trim((string)$this->_request['date_to']));
            $where .= " AND hrr.created_at <= '$date_to 23:59:59' ";
        }

        $base_query = "SELECT hrr.id `request_id`, hrr.booking_id, hrr.reason, hrr.supporting_document, hrr.update_fields, hrr.rejection_reason, hrr.request_status, hrr.created_at `requested_at`,
                    hrr.requested_by, hrr.requested_to, hrr.approved_by, hrr.approved_at, hrr.used_at,
                    requester.username `requested_by_name`, requester.email `requested_by_email`,
                    approver.username `approved_by_name`,
                    b.reference_no, b.booking_date, b.auth_accept_time, b.ass_code, b.nearby_location,
                    b.city, b.assigned_hotel, b.preferred_hotel, b.arrival_datetime, b.dep_datetime,
                    b.days, b.room_occupancy, b.no_of_seats, b.status_auth_taxivaxi, b.status, b.passenger_details,
                    a.corporate_name, u.user_name `spoc_name`, u.user_contact `spoc_contact`,
                    GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR '<br>') `people_details`
                FROM hotel_reassign_requests `hrr`
                LEFT JOIN hotel_bookings `b` ON b.id = hrr.booking_id
                LEFT JOIN admins `a` ON a.id = b.admin_id
                LEFT JOIN users `u` ON u.id = b.user_id
                LEFT JOIN people_hotel_bookings `phb` ON phb.booking_id = hrr.booking_id
                LEFT JOIN people `p` ON p.id = phb.people_id
                LEFT JOIN taxivaxi_admins `requester` ON requester.id = hrr.requested_by
                LEFT JOIN taxivaxi_admins `approver` ON approver.id = hrr.approved_by
                $where
                GROUP BY hrr.id";

        $sql2 = mysqli_query($this->db, $base_query . " ORDER BY hrr.created_at DESC LIMIT $next_limit_from,20");
        if ($sql2 && mysqli_num_rows($sql2) > 0) {
            $has_more_bookings = '1';
        }

        $sql = mysqli_query($this->db, $base_query . " ORDER BY hrr.created_at DESC LIMIT $limit_from,20");
        if (!$sql) {
            $this->response($this->json(array('success' => "0", 'error' => mysqli_error($this->db))), 200);
        }

        $requests = array();
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            if (empty($row['passenger_details']) && !empty($row['people_details'])) {
                $row['passenger_details'] = $row['people_details'];
            }
            $requests[] = $row;
        }

        if (empty($requests)) {
            $this->response($this->json(array('success' => "0", 'error' => 'No Result Found')), 200);
        }

        $this->response($this->json(array(
            'success' => "1",
            'error' => "",
            'response' => array(
                'access_token' => $token_id,
                'has_more_bookings' => $has_more_bookings,
                'ReassignRequests' => $requests
            )
        )), 200);
    }
    
    private function exportHotelPaymentReport()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $this->checkTaxivaxiAdmin($token_id);
        $from_date = isset($this->_request['from_date']) ? trim($this->_request['from_date']) : '';
        $to_date = isset($this->_request['to_date']) ? trim($this->_request['to_date']) : '';

        try {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date) ||
                !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date) ||
                $from_date > $to_date) {
                throw new Exception('Valid From Date and To Date are required.');
            }

            $safe_from_date = mysqli_real_escape_string($this->db, $from_date);
            $safe_to_date = mysqli_real_escape_string($this->db, $to_date);
            $query = "SELECT hb.reference_no,hb.assigned_hotel,COALESCE(hbe.gst_id,'') hotel_gstin,
                    hb.city,hb.portal_used,hb.arrival_datetime,hb.dep_datetime,
                    COALESCE(hi.vendor_room_nights,hb.days,0) vendor_nights,
                    COALESCE(hi.paid_by_taxivaxi,0) total_amount,
                    COALESCE(hi.is_vendor_gst_applicable,0) is_vendor_gst_applicable,
                    COALESCE(payments.total_amount_raised,0) total_amount_raised,
                    COALESCE(payments.total_amount_paid,0) total_amount_paid,
                    COALESCE(payments.total_tds,0) total_tds,payments.payment_request_date,
                    CASE WHEN payments.is_imps=1 THEN 'IMPS' WHEN payments.is_neft=1 THEN 'NEFT'
                         ELSE COALESCE(NULLIF(hb.payment_mode,''),payments.request_type,'') END payment_mode,
                    payments.payment_date
                FROM hotel_bookings hb
                INNER JOIN hotel_invoice hi ON hi.booking_id=hb.id
                INNER JOIN (
                    SELECT booking_id,SUM(COALESCE(requested_amount,0)) total_amount_raised,
                        SUM(COALESCE(amount_paid,0)) total_amount_paid,SUM(COALESCE(tds_amount,0)) total_tds,
                        MIN(requested_date_of_payment) payment_request_date,MAX(payment_date) payment_date,
                        MAX(request_type) request_type,MAX(is_imps) is_imps,MAX(is_neft) is_neft
                    FROM hotel_payment_requests
                    WHERE payment_status=5 AND is_request_bounce=0
                    GROUP BY booking_id
                ) payments ON payments.booking_id=hb.id
                INNER JOIN hotel_payment_requests date_payment ON date_payment.booking_id=hb.id
                    AND date_payment.payment_status=5 AND date_payment.is_request_bounce=0
                    AND DATE(date_payment.payment_date) BETWEEN '$safe_from_date' AND '$safe_to_date'
                LEFT JOIN hotel_billing_entities hbe ON hbe.id=(
                    SELECT MAX(hbe_latest.id) FROM hotel_billing_entities hbe_latest
                    WHERE hbe_latest.hotel_id=hb.hotel_id AND hbe_latest.is_deleted=0 AND hbe_latest.is_verified=1
                )
                WHERE hb.is_payment_complete IN (0,1) AND hb.is_deleted=0 AND hb.status_auth_taxivaxi=3
                GROUP BY hb.id ORDER BY payments.payment_date ASC,hb.id ASC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $rows = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $vendor_nights = (float)$row['vendor_nights'];
                $total_amount = (float)$row['total_amount'];
                $total_paid = (float)$row['total_amount_paid'];
                $tds = (float)$row['total_tds'];
                $rows[] = array(
                    'Booking ID' => $row['reference_no'],
                    'Hotel Name' => $row['assigned_hotel'],
                    'Hotel GSTIN' => $row['hotel_gstin'],
                    'Hotel City' => $row['city'],
                    'Portal Used' => $row['portal_used'],
                    'Check In Date' => $row['arrival_datetime'],
                    'Check Out Date' => $row['dep_datetime'],
                    'Vendor Nights' => $vendor_nights,
                    'Vendor Per Night Price' => $vendor_nights > 0 ? round($total_amount/$vendor_nights,2) : 0,
                    'Is Vendor GST Applicable' => $row['is_vendor_gst_applicable']=='1' ? 'Yes' : 'No',
                    'Total Amount' => round($total_amount,2),
                    'Amount Raised' => round((float)$row['total_amount_raised'],2),
                    'TDS' => round($tds,2),
                    'Total Amount Paid' => round($total_paid,2),
                    'Amount Pending' => round(max(0,$total_amount-$total_paid-$tds),2),
                    'Payment Request Date' => $row['payment_request_date'],
                    'Payment Mode' => $row['payment_mode'],
                    'Payment Date' => $row['payment_date']
                );
            }
            if (!count($rows)) {
                throw new Exception('No payment records found for the selected Payment Date range.');
            }

            $filename = 'Hotel_Payments_Partial_and_Completed_'.$from_date.'_to_'.$to_date.'.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="'.$filename.'"');
            header('Pragma: no-cache');
            header('Expires: 0');
            $out = fopen('php://output','w');
            fwrite($out,"\xEF\xBB\xBF");
            fputcsv($out,array_keys($rows[0]),',','"');
            foreach ($rows as $row) {
                fputcsv($out,array_values($row),',','"');
            }
            fclose($out);
            exit;
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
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
                $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id'  and is_deleted = 0 and status_auth_taxivaxi = '3'");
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
            assigned_hotel = '$assigned_hotel',    assigned_room_type ='$assigned_room_type', hotel_contact = '$hotel_contact',
            assigned_hotel_address = '$assigned_hotel_address', is_assign = 1, daily_breakfast = '$daily_breakfast',
            meal_plan = '$meal_plan', status_auth_taxivaxi = 3, status = '$status' , taxivaxi_assign_time=now(),
            portal_used = '$portal_used', hotel_email = '$hotel_email', agent_id = '$agent_id', taxivaxi_comment = '$taxivaxi_comment',
            is_ac_room = '$is_ac_room', is_prepaid_booking = '$is_prepaid_booking', hotel_id = '$hotel_id',hotel_comment='$hotel_comment'
            WHERE id = '$booking_id'");

            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*, IFNULL(bs.country_id, NULLIF(b.country_id, 0)) `booking_country_id`, bct.country_name `booking_country_name`, a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15, a.hotel_mgmt_fee_0_7_international,
                    a.hotel_mgmt_fee_8_14_international, a.hotel_mgmt_fee_15_international,a.is_hotel_mgmt_fee_per_booking,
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
                    left join cities `bc` on b.city_id = bc.id
                    left join states `bs` on bc.state_id = bs.id
                    left join countries `bct` on IFNULL(bs.country_id, NULLIF(b.country_id, 0)) = bct.id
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
                    where  b.id = '$booking_id'  and b.is_deleted = 0 LIMIT 1");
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
                $hotel_mgmt_fee = $this->getHotelMgmtFeeForDays($resultb, $days);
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
                        mysqli_query($this->db, "UPDATE hotel_invoice set voucher='$voucher', total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',created_by = '$auth_id',paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '$is_vendor_registered', vendor_gst_id ='$vendor_gst_id' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount' , vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned',is_vendor_gst_applicable='$is_vendor_gst_applicable',modified_by='$auth_id'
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

    private function isInternationalHotelBooking($booking_details)
    {
        $country_name = '';
        if (isset($booking_details['booking_country_name'])) {
            $country_name = trim($booking_details['booking_country_name']);
        } elseif (isset($booking_details['country_name'])) {
            $country_name = trim($booking_details['country_name']);
        }

        if ($country_name == '' && !empty($booking_details['city_id'])) {
            $city_id = (int)$booking_details['city_id'];
            $sql_country = mysqli_query($this->db, "SELECT s.country_id, ct.country_name
                FROM cities `c`
                INNER JOIN states `s` ON c.state_id = s.id
                INNER JOIN countries `ct` ON s.country_id = ct.id
                WHERE c.id = '$city_id'
                LIMIT 1");
            if ($sql_country && mysqli_num_rows($sql_country) > 0) {
                $country = mysqli_fetch_array($sql_country, MYSQLI_ASSOC);
                $booking_details['booking_country_id'] = $country['country_id'];
                $country_name = trim($country['country_name']);
            }
        }

        if ($country_name == '') {
            $country_id = 0;
            if (!empty($booking_details['booking_country_id'])) {
                $country_id = (int)$booking_details['booking_country_id'];
            } elseif (!empty($booking_details['country_id'])) {
                $country_id = (int)$booking_details['country_id'];
            }

            $sql_country = false;
            if ($country_id > 0) {
                $sql_country = mysqli_query($this->db, "SELECT country_name FROM countries WHERE id = '$country_id' LIMIT 1");
            }
            if ($sql_country && mysqli_num_rows($sql_country) > 0) {
                $country = mysqli_fetch_array($sql_country, MYSQLI_ASSOC);
                $country_name = trim($country['country_name']);
            }
        }

        return $country_name != '' && strcasecmp($country_name, 'India') !== 0;
    }
    
    private function getHotelMgmtFeeForDays($booking_details, $days)
    {
        if ($days > 14) {
            $domestic_key = 'hotel_mgmt_fee_15';
            $international_key = 'hotel_mgmt_fee_15_international';
        } elseif ($days > 7) {
            $domestic_key = 'hotel_mgmt_fee_8_14';
            $international_key = 'hotel_mgmt_fee_8_14_international';
        } else {
            $domestic_key = 'hotel_mgmt_fee_0_7';
            $international_key = 'hotel_mgmt_fee_0_7_international';
        }

        if ($this->isInternationalHotelBooking($booking_details) && isset($booking_details[$international_key]) && $booking_details[$international_key] !== '') {
            return $booking_details[$international_key];
        }

        return isset($booking_details[$domestic_key]) ? $booking_details[$domestic_key] : 0;
    }

}
