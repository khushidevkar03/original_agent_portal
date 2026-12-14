<?php

trait HotelGstTrait
{
    private function allHotelGstBackup()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $search_gst_date = $this->_request['search_gst_date'];
        $hotel_name = $this->_request['hotel_name'];
        $filter_by = $this->_request['filter_by'];
        list($from_date, $to_date) = explode(' - ', $search_gst_date);
        $selected_year = $this->_request['selected_year']; // e.g., "2024-2025"
        list($start_year, $end_year) = explode('-', $selected_year);
        $start_date = $start_year . '-04-01';
        $end_date = $end_year . '-04-01';
        try {
            if ($type == '8') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1 and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 
                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date' ";
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        $query .= " GROUP BY hb.id 
                        HAVING 
                            SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                            OR hb.is_prepaid_booking = 1
                        ORDER BY hb.dep_datetime DESC ";
                }
            } else if ($type == '13') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vender_gst_verified = 2
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '16') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join cities `c` on c.id = h.city_id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    ";
                    // AND (
                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                    //     OR 
                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                    //      AND hb.dep_datetime <= CURRENT_DATE)
                    // )
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    ";
                    // AND (
                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                    //     OR 
                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                    //      AND hb.dep_datetime <= CURRENT_DATE)
                    // )
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING
                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if($type == '18'){
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vender_gst_verified = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime BETWEEN '$start_date' AND '$end_date'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // AND (
                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                    //     OR 
                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                    //      AND hb.dep_datetime <= CURRENT_DATE)
                    // )
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['id'];
                        if ($rlt['comment'] == '') {
                            $rlt['comment'] = 'NA';
                        }
                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";
                    if ($is_prepaid_booking) {
                        $rlt['amount_paid'] = 'NA';
                    } else {
                        if ($rlt['amount_paid']) {
                            $rlt['amount_paid'] = $rlt['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }
                        if ($rlt['total_amount_raised']) {
                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];
                        } else {
                            $rlt['total_amount_raised'] = 0;
                        }
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }
                        $payment_status = $rlt['payment_status'];
                        if ($payment_status == 1 or $payment_status == 2) {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                        } elseif ($payment_status == 3 or $payment_status == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($payment_status == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }
                        $rlt['last_payment_status'] = $payment_status;
                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        // $rlt['requested_by'] = $payment_details['requested_by'];
                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];
            			$rlt['Is Vendor GST Applicable'] = 'No';
            			if ($rlt['is_vendor_gst_applicable'] == '1') {
            				$rlt['Is Vendor GST Applicable'] = 'Yes';
            			}
            			$rlt['Taxable Amount'] = '0.00';
            			$rlt['GST Amount'] = '0.00';
            			if ($rlt['is_vendor_gst_applicable'] == '1') 
            			{
                            if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                                }
                            }
            				
            				$rlt['Taxable Amount'] = $taxable_amount;  
            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            			}
            			else
            			{
            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
            				$rlt['GST Amount'] = '0.00';
            			}
                    }
                    $result[] = $rlt;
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

    private function allHotelGst()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $filter_by = $this->_request['filter_by'];
        $search_gst_date = $this->_request['search_gst_date'];
        $hotel_name = $this->_request['hotel_name'];
        list($from_date, $to_date) = explode(' - ', $search_gst_date);
        $gst_unique_id = $this->_request['gst_unique_id'];
        $is_search_by_booking_id = $this->_request['is_search_by_booking_id'];
        $search_booking_id = $this->_request['search_booking_id'];
        $selected_year = $this->_request['selected_year'];
        if (!empty($selected_year)) {
            list($start_year, $end_year) = explode('-', $selected_year);
            // Convert to proper date format
            $from_date_year = $start_year . '-04-01';
            $to_date_year = $end_year . '-04-01';
        }
        if($is_search_by_booking_id =='1'){
        $sql=mysqli_query($this->db,"SELECT hi.*,hb.status_auth_taxivaxi,hb.is_prepaid_booking,hb.dep_datetime,hpr.payment_status from hotel_invoice `hi` INNER JOIN hotel_bookings `hb` on hi.booking_id=hb.id LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id where hb.id='$search_booking_id' limit 1");
         if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $status_auth_taxivaxi=$rlt['status_auth_taxivaxi'];
            $is_vendor_gst_applicable=$rlt['is_vendor_gst_applicable'];
            $is_vender_gst_verified=$rlt['is_vender_gst_verified'];
            $dep_datetime=$rlt['dep_datetime'];
            $is_vendor_gst_paid=$rlt['is_vendor_gst_paid'];
            $entered_in_busy=$rlt['entered_in_busy'];
            $gst_input_received_status=$rlt['gst_input_received_status'];
            $payment_status=$rlt['payment_status'];
            $is_prepaid_booking=$rlt['is_prepaid_booking'];
            $startOfLastMonth = (new DateTime('first day of last month'))->format('Y-m-d');
            $startOfCurrentMonth = (new DateTime('first day of this month'))->format('Y-m-d');
            $today = (new DateTime())->format('Y-m-d');
            $currentTimestamp = (new DateTime())->format('Y-m-d H:i:s');
            $dateCondition = "( (hb.dep_datetime >= '$startOfLastMonth' AND hb.dep_datetime < '$startOfCurrentMonth')
                OR 
                (hb.dep_datetime >= '$startOfCurrentMonth' AND hb.dep_datetime <= '$today')
            )";
            if ($is_prepaid_booking=='0' && $payment_status != '5' && $is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01')){
                $type='8';
            }else if(($is_prepaid_booking=='1' || $payment_status == '5') && $is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01')){
                $type='77';
            }else if($is_vendor_gst_applicable == '1' && $is_vender_gst_verified == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                 $type='13';
            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '0' &&$status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                 $type='9';
            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '1' && ($gst_input_received_status == '0' || $gst_input_received_status == '3') && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                 $type='12';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '1' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '15';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '16';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $is_vender_gst_verified == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '11';
            }else if($is_vendor_gst_applicable == '0'  && $entered_in_busy=='0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '14';
            }else if($is_vendor_gst_applicable == '0'  && $payment_status =='5' && $is_prepaid_booking == '0' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){
                $type = '17';
            }else if($is_vender_gst_verified == '0'  && $entered_in_busy == '1' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){
                $type = '18';
            }
            }

          }
        try {
            if ($type == '8') {
                if($filter_by){
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hi.paid_by_taxivaxi > 0 AND hb.is_prepaid_booking=0 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id HAVING amount_paid = 0
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0 AND hb.is_prepaid_booking=0
                          ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                        }
                        $query .= " GROUP BY hb.id HAVING amount_paid = 0
                        ORDER BY hb.dep_datetime DESC ";
                }
            }else if ($type == '77') {
                if($filter_by){
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hi.paid_by_taxivaxi > 0";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id HAVING hb.is_prepaid_booking = 1 OR amount_paid > 0
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0
                          ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                        }
                        $query .= " GROUP BY hb.id HAVING hb.is_prepaid_booking = 1 OR amount_paid > 0 ORDER BY hb.dep_datetime DESC ";
                }
            } else if ($type == '13') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2 and hb.status_auth_taxivaxi = 3 ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    } 
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                     $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC ";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 "; 
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    } 
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3) and hb.status_auth_taxivaxi = 3  ";
                   if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1 and hb.status_auth_taxivaxi = 3  ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }            
            else if ($type == '16') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2 and hb.status_auth_taxivaxi = 3  ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }             
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join cities `c` on c.id = h.city_id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and ";
                    $query .= " hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0 and hb.status_auth_taxivaxi = 3 AND hi.status != '8'";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    if (!$filter_by) {
                        $query .= " AND hi.gst_details_unique_id='$gst_unique_id'";
                    }
                    $query .= " GROUP BY hb.id ORDER BY hb.dep_datetime DESC ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                    ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if($type == '18'){
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 
                    ";
                       if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id 
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }

            // $response = array('success' => "0", 'error' => $query);
            //     $this->response($this->json($response), 200);
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['id'];
                        if ($rlt['comment'] == '') {
                            $rlt['comment'] = 'NA';
                        }
                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";
                    if ($is_prepaid_booking) {
                        $rlt['amount_paid'] = 'NA';
                    } else {
                        if ($rlt['amount_paid']) {
                            $rlt['amount_paid'] = $rlt['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }
                        if ($rlt['total_amount_raised']) {
                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];
                        } else {
                            $rlt['total_amount_raised'] = 0;
                        }
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }
                        $payment_status = $rlt['payment_status'];
                        if ($payment_status == 1 or $payment_status == 2) {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                        } elseif ($payment_status == 3 or $payment_status == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($payment_status == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }
                        $rlt['last_payment_status'] = $payment_status;
                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        // $rlt['requested_by'] = $payment_details['requested_by'];
                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];
            			$rlt['Is Vendor GST Applicable'] = 'No';
            			if ($rlt['is_vendor_gst_applicable'] == '1') {
            				$rlt['Is Vendor GST Applicable'] = 'Yes';
            			}
            			$rlt['Taxable Amount'] = '0.00';
            			$rlt['GST Amount'] = '0.00';
            			if ($rlt['is_vendor_gst_applicable'] == '1') 
            			{
                            if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                                }
                            }
            				
            				$rlt['Taxable Amount'] = $taxable_amount;  
            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            			}
            			else
            			{
            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
            				$rlt['GST Amount'] = '0.00';
            			}
                    }
                    $result[] = $rlt;
                }
                if($is_search_by_booking_id){
                    $result = array('access_token' => $token_id, 'Bookings' => $result, 'type' => $type);
                }else{
                    $result = array('access_token' => $token_id, 'Bookings' => $result);
                }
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

    private function allHotelGstCurrent()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $search_gst_date = $this->_request['search_gst_date'];
        $hotel_name = $this->_request['hotel_name'];
        $filter_by = $this->_request['filter_by'];
        list($from_date, $to_date) = explode(' - ', $search_gst_date);
        try {
            if ($type == '8') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) = 0
                        OR hb.is_prepaid_booking = 0
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hi.is_vendor_gst_applicable = 1 and hb.is_deleted = 0  AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 
                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01' ";
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        $query .= " GROUP BY hb.id 
                        HAVING 
                            SUM(hpr.amount_paid) = 0
                            OR hb.is_prepaid_booking = 0
                        ORDER BY hb.dep_datetime DESC ";
                }
            }else if ($type == '77') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) > 0
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 
                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01' ";
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        $query .= " GROUP BY hb.id 
                        HAVING 
                            SUM(hpr.amount_paid) > 0
                            OR hb.is_prepaid_booking = 1
                        ORDER BY hb.dep_datetime DESC ";
                }
            } else if ($type == '13') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vender_gst_verified = 2
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '16') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,
                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join cities `c` on c.id = h.city_id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 1  and hb.is_deleted = 0 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >= '2025-04-01'";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    ";
                    // AND (
                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                    //     OR 
                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                    //      AND hb.dep_datetime <= CURRENT_DATE)
                    // )
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >= '2025-04-01'";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vendor_gst_applicable = 0  and hb.is_deleted = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING
                    SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi)
                    ORDER BY hb.dep_datetime DESC";
                }
                // AND (
                //         (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                //          AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                //         OR 
                //         (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                //          AND hb.dep_datetime <= CURRENT_DATE)
                //     )
            }
            else if($type == '18'){
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hi.is_vender_gst_verified = 0  and hb.is_deleted = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2025-04-01'
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // AND (
                    //     (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                    //      AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                    //     OR 
                    //     (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                    //      AND hb.dep_datetime <= CURRENT_DATE)
                    // )
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['id'];
                        if ($rlt['comment'] == '') {
                            $rlt['comment'] = 'NA';
                        }
                        $taxivaxi_comment .= $rlt['assigned_by'] . ": " . $rlt['comment'] . "<br>";
                    if ($is_prepaid_booking) {
                        $rlt['amount_paid'] = 'NA';
                    } else {
                        if ($rlt['amount_paid']) {
                            $rlt['amount_paid'] = $rlt['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }
                        if ($rlt['total_amount_raised']) {
                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];
                        } else {
                            $rlt['total_amount_raised'] = 0;
                        }
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }
                        $payment_status = $rlt['payment_status'];
                        if ($payment_status == 1 or $payment_status == 2) {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                        } elseif ($payment_status == 3 or $payment_status == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($payment_status == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }
                        $rlt['last_payment_status'] = $payment_status;
                        // $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        // $rlt['requested_by'] = $payment_details['requested_by'];
                        // $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];
            			$rlt['Is Vendor GST Applicable'] = 'No';
            			if ($rlt['is_vendor_gst_applicable'] == '1') {
            				$rlt['Is Vendor GST Applicable'] = 'Yes';
            			}
            			$rlt['Taxable Amount'] = '0.00';
            			$rlt['GST Amount'] = '0.00';
            			if ($rlt['is_vendor_gst_applicable'] == '1') 
            			{
                            if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                                }
                            }
            				
            				$rlt['Taxable Amount'] = $taxable_amount;  
            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            			}
            			else
            			{
            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
            				$rlt['GST Amount'] = '0.00';
            			}
                    }
                    $result[] = $rlt;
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

    private function downloadHotelGstDetails()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $type = $this->_request['gst_type'];
        $download_gst_date = $this->_request['download_gst_date'];
        $filter_by = $this->_request['filter_by'];
       
        list($from_date, $to_date) = explode(' - ', $download_gst_date);
   
            if ($type == '8') {
                if($filter_by){
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.entered_in_busy,hfs.comment AS last_followup_status
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    LEFT JOIN (
                        SELECT f1.booking_id, f1.comment
                        FROM hotel_gst_invoice_follow_status_logs f1
                        INNER JOIN (
                            SELECT booking_id, MAX(id) AS max_id
                            FROM hotel_gst_invoice_follow_status_logs
                            GROUP BY booking_id
                        ) f2 ON f1.booking_id = f2.booking_id AND f1.id = f2.max_id
                    ) hfs ON hb.id = hfs.booking_id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                    and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0
                    AND hb.dep_datetime < CURRENT_TIMESTAMP";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC ";
                }
                else{
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,cs.name as statename,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.entered_in_busy
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join cities `c` on c.id = h.city_id
                        left join states `cs` on cs.id = c.state_id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0
                        AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01' ";
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        $query .= " GROUP BY hb.id 
                        
                        ORDER BY hb.dep_datetime DESC ";
                }
            } else if ($type == '13') {
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                   
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '16') {
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,hi.gst_input_comment,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date, ta.username `assigned_by`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_statuss,hpr.payment_status,cs.name as statename,
                    MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hi.vendor_gst_paid_date) AS pending_days,hi.comment,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join cities `c` on c.id = h.city_id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                    and hb.status_auth_taxivaxi = 3  AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,cs.name as statename,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,cs.name as statename,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,cs.name as statename,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,cs.name as statename,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    ";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if($type == '18'){
                $query = "SELECT hb.*,hbe.gst_id,hi.seller_voucher,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,cs.name as statename,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join cities `c` on c.id = h.city_id
                    left join states `cs` on cs.id = c.state_id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 
                    AND hb.dep_datetime < CURRENT_TIMESTAMP
                    AND (
                        (hb.dep_datetime >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 1 MONTH), '%Y-%m-01') 
                         AND hb.dep_datetime < DATE_FORMAT(CURRENT_DATE, '%Y-%m-01'))
                        OR 
                        (hb.dep_datetime >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') 
                         AND hb.dep_datetime <= CURRENT_DATE)
                    )
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }

            
        $sql = mysqli_query($this->db, $query);
        try {
            $result = array();
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $booking_id = $rlt['id'];
                $rlt2['SR No.'] = $sr_no;
                $rlt2['Booking ID'] = $rlt['reference_no'];
                $rlt2['Client Name'] = $rlt['corporate_name'];
                $rlt2['Billing Entity Name'] = $rlt['billing_entity'];
                $rlt2['State'] = $rlt['statename'];
                $rlt2['TCS/NON TCS'] = ($rlt['admin_id'] == '1') ? "TCS" : "NON TCS";
                $rlt2['SPOC Details'] = $rlt['user_name'];
                $rlt2['Assigned By'] = $rlt['assigned_by'];
                $rlt2['Guest Name'] = $rlt['passenger_details'];
                $rlt2['Confirmation ID'] = $rlt['voucher_number'];
                $rlt2['City/Area'] = $rlt['city'];
                $rlt2['Room Type'] = $rlt['assigned_room_type'];
                $rlt2['Hotel Name'] = $rlt['assigned_hotel'];
                $rlt2['GST No.'] = ($rlt['gst_id']) ? $rlt['gst_id'] : "NA";
                $rlt2['Portal Used'] = $rlt['portal_used'];
                $rlt2['Is Prepaid'] = $rlt['is_prepaid_booking'];
                $rlt2['Check-In Date'] = $rlt['arrival_datetime'];
                $rlt2['Check-Out Date'] = $rlt['dep_datetime'];
                $rlt2['Total Amount'] = $rlt['paid_by_taxivaxi'];
                $rlt2['No Of Nights'] = $rlt['days'];
                $rlt2['Is Vendor GST Applicable'] = ($rlt['is_vendor_gst_applicable'] == '1') ? "Yes" : "No";
                if ($rlt['is_vendor_gst_applicable'] == '1') 
                {
                   if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($rlt2['Vendor Per Night Price'] > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                                }
                            }else{
                                if($rlt2['Vendor Per Night Price'] > 8400) {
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
                if($rlt['is_prepaid_booking'] == 0){
                    $rlt2['Total Amount Paid'] = $rlt['amount_paid'];
                    $rlt2['Balance Amount'] = $rlt['paid_by_taxivaxi'] - $rlt['amount_paid'];
                }else{
                    $rlt2['Total Amount Paid'] = $rlt['paid_by_taxivaxi'];
                    $rlt2['Balance Amount'] = 0;
                }
                $query_p = "SELECT amount_paid, payment_date, voucher from hotel_payment_requests WHERE booking_id = '$booking_id'";     
                $sql_p = mysqli_query($this->db, $query_p);
                $amount_paid = '';
                $payment_date = '';
                $payment_receipt = '';
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $amount_paid .= $rlt_p['amount_paid'] . ", ";
                    $total_amount_paid += $rlt_p['amount_paid'];
                    $payment_date .= $rlt_p['payment_date'] . ", ";
                    $payment_receipt .= $rlt_p['voucher']. ", ";
                }
                $rlt2['Payment Amount(s)'] = rtrim($amount_paid, ", ");
                $rlt2['Payment Date(s)'] = rtrim($payment_date, ", ");
                $rlt2['Payment Receipts'] = rtrim($payment_receipt,", ");
                $rlt2['Taxivaxi SPOC'] = $rlt['last_assigned_by'];
                $rlt2['OTA Voucher'] = $rlt['seller_voucher'];
                $busy = '';

                if (isset($rlt['entered_in_busy'])) {
                    if ($rlt['entered_in_busy'] == '1') {
                        $busy = "Yes";
                    } else {
                        $busy = "No";
                    }
                }
                
                $rlt2['Entered In Busy'] = $busy;
                if ($type == '8') {
                $rlt2['Last Followup Status'] ='NA';
                if(!empty($rlt['last_followup_status']))
                $rlt2['Last Followup Status'] = $rlt['last_followup_status'];
                }
                $sr_no++;
                array_push($result, $rlt2);
            }
            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function allHotelGstByUniqueId()
    { 
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $search_gst_date = $this->_request['search_gst_date'];
        $hotel_name = $this->_request['hotel_name'];
        $filter_by = $this->_request['filter_by'];
        $is_search_by_booking_id = $this->_request['is_search_by_booking_id'];
        $search_booking_id = preg_replace('/[a-zA-Z]+/', '', $this->_request['search_booking_id']);
        list($from_date, $to_date) = explode(' - ', $search_gst_date);
        $selected_year = $this->_request['selected_year'];
        if (!empty($selected_year)) {
            list($start_year, $end_year) = explode('-', $selected_year);
            // Convert to proper date format
            $from_date_year = $start_year . '-04-01';
            $to_date_year = $end_year . '-04-01';
        }
        if($is_search_by_booking_id =='1'){
        $sql=mysqli_query($this->db,"SELECT hi.*,hb.status_auth_taxivaxi,hb.is_prepaid_booking,hb.dep_datetime,hpr.payment_status from hotel_invoice `hi` INNER JOIN hotel_bookings `hb` on hi.booking_id=hb.id LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id where hb.id='$search_booking_id' limit 1");
         if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $status_auth_taxivaxi=$rlt['status_auth_taxivaxi'];
            $is_vendor_gst_applicable=$rlt['is_vendor_gst_applicable'];
            $is_vender_gst_verified=$rlt['is_vender_gst_verified'];
            $dep_datetime=$rlt['dep_datetime'];
            $is_vendor_gst_paid=$rlt['is_vendor_gst_paid'];
            $entered_in_busy=$rlt['entered_in_busy'];
            $gst_input_received_status=$rlt['gst_input_received_status'];
            $payment_status=$rlt['payment_status'];
            $is_prepaid_booking=$rlt['is_prepaid_booking'];
            $startOfLastMonth = (new DateTime('first day of last month'))->format('Y-m-d');
            $startOfCurrentMonth = (new DateTime('first day of this month'))->format('Y-m-d');
            $today = (new DateTime())->format('Y-m-d');
            $currentTimestamp = (new DateTime())->format('Y-m-d H:i:s');
            $dateCondition = "( (hb.dep_datetime >= '$startOfLastMonth' AND hb.dep_datetime < '$startOfCurrentMonth')
                OR 
                (hb.dep_datetime >= '$startOfCurrentMonth' AND hb.dep_datetime <= '$today')
            )";

            if ($is_prepaid_booking=='0' && $payment_status != '5' && $is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01')){
                $type='8';
            }else if(($is_prepaid_booking=='1' || $payment_status == '5') && $is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime >= '2024-04-01')){
                $type='77';
            }else if($is_vendor_gst_applicable == '1' && $is_vender_gst_verified == '2' && $status_auth_taxivaxi == '3' ){
                $type='13';
            }else if($is_vendor_gst_applicable == '1' && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                 $type='9';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid == '1' && $is_vender_gst_verified == '1' && $entered_in_busy == '1' && ($gst_input_received_status == '0' || $gst_input_received_status == 3) && $status_auth_taxivaxi == 3 && ($dep_datetime < $currentTimestamp)){
                $type = '12';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '1' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '15';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $entered_in_busy == '1' && $gst_input_received_status == '2' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '16';
            }else if($is_vendor_gst_applicable == '1'  && $is_vendor_gst_paid =='1' && $is_vender_gst_verified == '0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '11';
            }else if($is_vendor_gst_applicable == '0'  && $entered_in_busy=='0' && $status_auth_taxivaxi == '3' && ($dep_datetime < $currentTimestamp)){
                $type = '14';
            }else if($is_vendor_gst_applicable == '0'  && $payment_status =='5' && $is_prepaid_booking == '0' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){
                $type = '17';
            }else if($is_vender_gst_verified == '0'  && $entered_in_busy == '1' && $status_auth_taxivaxi = '3' && ($dep_datetime < $currentTimestamp) ){
                $type = '18';
            }
            }
          }
        try {
            if ($type == '8') {
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0 AND hb.is_prepaid_booking=0
                        ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                        }
                        $query .= " GROUP BY hb.id HAVING amount_paid = 0
                        ORDER BY hb.dep_datetime DESC ";
            }else if ($type == '77') {
                    $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,
                        CASE 
                            WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                            ELSE 'Less than 80%'
                        END AS payment_statuss,hpr.payment_status,
                        MAX(hpr.payment_date) AS last_payment_date,ta.username `assigned_by`,DATEDIFF(CURRENT_DATE, hb.dep_datetime) AS pending_days,hi.vendor_tax_amount,hi.vendor_taxable_amount
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0
                        and hb.status_auth_taxivaxi = 3 AND hi.paid_by_taxivaxi > 0
                        ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                        }
                        $query .= " GROUP BY hb.id HAVING hb.is_prepaid_booking = 1 OR amount_paid > 0
                        ORDER BY hb.dep_datetime DESC ";
            }else if ($type == '13') {
                if($filter_by){
                    $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_gst_verified_remark,hi.vendor_gst_bill_voucher,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        left join states `s` on hi.vendor_state_id = s.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vender_gst_verified = 2
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                        ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2
                        and hb.status_auth_taxivaxi = 3 AND hi.status != '8' 
                        ";
                        if($filter_by == '1'){
                            $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                        }else if($filter_by == '2'){
                            $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                        }else if($filter_by == '3'){
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                            $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                        }
                        $query .=" GROUP BY hi.gst_details_unique_id
                        ORDER BY hb.dep_datetime DESC";
                        // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                }else{
                    $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_gst_verified_remark,hi.vendor_gst_bill_voucher,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        left join states `s` on hi.vendor_state_id = s.id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vender_gst_verified = 2
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                        ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2
                        and hb.status_auth_taxivaxi = 3 AND hi.status != '8' 
                        ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($is_search_by_booking_id){
                            $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                        }
                        $query .=" GROUP BY hi.gst_details_unique_id
                        ORDER BY hb.dep_datetime DESC";
                        // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    }
            } 
            else if ($type == '9') {
                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code
                    ,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,SUM(hi.vendor_room_nights) `vendor_room_nights`,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id         
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                  
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1
                                  AND is_vender_gst_verified = 1
                                  AND entered_in_busy = 0
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                    ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 AND hi.status != '8' ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                    }
                    $query .= " GROUP BY hi.gst_details_unique_id
                    ORDER BY hb.dep_datetime DESC";
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } else if ($type == '12') {
                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`
                    ,SUM(hi.vendor_gst_paid) `vendor_gst_paid`,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid) `vendor_amount_paid`, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id                    
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id                    
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1
                                  AND is_vender_gst_verified = 1
                                  AND entered_in_busy = 1
                                  AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                    ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND (gst_input_received_status = 0 OR gst_input_received_status = 3)
                    and hb.status_auth_taxivaxi = 3 AND hi.status != '8'  ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                    }
                    $query .= " GROUP BY hi.gst_details_unique_id
                    ORDER BY hb.dep_datetime DESC";
                    // WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1 AND hi.entered_in_busy = 1 AND gst_input_received_status = 0
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            } 
            else if ($type == '15') {
                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    SUM(hi.vendor_gst_paid),hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid) `vendor_amount_paid`, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(hi.vendor_room_nights) `vendor_room_nights`,hi.gst_input_comment,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1
                                  AND entered_in_busy = 1
                                  AND gst_input_received_status = 1
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                    ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 1
                    and hb.status_auth_taxivaxi = 3 AND hi.status != '8' ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                    }
                    $query .= " GROUP BY hi.gst_details_unique_id
                    ORDER BY hb.dep_datetime DESC";
            } 
            else if ($type == '16') {
                $query = "SELECT GROUP_CONCAT(hb.reference_no SEPARATOR ', ') `booking_id`,sum(hb.days) `days`,hbe.gst_id,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, SUM(hi.total_ex_tax) `total_ex_tax`, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,
                    SUM(hi.vendor_gst_paid),hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,s.name as state_name,hi.gst_input_received_status,SUM(hi.vendor_room_nights) `vendor_room_nights`,hi.gst_input_comment,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                     LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1
                                  AND entered_in_busy = 1
                                  AND gst_input_received_status = 2
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                    ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid =1 and hi.entered_in_busy = 1 AND gst_input_received_status = 2
                    and hb.status_auth_taxivaxi = 3 AND hi.status != '8'  ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                    }
                    $query .= " GROUP BY hi.gst_details_unique_id
                    ORDER BY hb.dep_datetime DESC";
            } 
            else if ($type == '11') { //verify
                if($filter_by){
                    $query = "SELECT GROUP_CONCAT(DISTINCT hb.reference_no SEPARATOR ', ') `booking_id`,hbe.gst_id,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, hi.total_ex_tax, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`
                        , SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_bill_voucher,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.comment,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        left join cities `c` on c.id = h.city_id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1 
                                  AND is_vender_gst_verified = 0
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                        ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                        and hb.status_auth_taxivaxi = 3  AND hi.status != '8' ";
                        if($filter_by == '1'){
                            $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                        }else if($filter_by == '2'){
                            $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                        }else if($filter_by == '3'){
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                        }
                        if($hotel_name){
                            $query .= " AND hb.hotel_id = '$hotel_name'";
                        }
                        if($is_search_by_booking_id){
                            $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                        }
                        $query .= " GROUP BY hi.gst_details_unique_id
                        ORDER BY hb.dep_datetime DESC";
                        //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    }else{
                        $query = "SELECT GROUP_CONCAT(DISTINCT hb.reference_no SEPARATOR ', ') `booking_id`,hbe.gst_id,sum(hb.days) `days`,hb.is_prepaid_booking,hb.assigned_hotel,hb.city,hi.gst_details_unique_id,a.corporate_name, hi.total_ex_tax, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, SUM(hi.vendor_room_nights) `vendor_room_nights`
                        , SUM(hi.vendor_amount_paid), hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_bill_voucher,
                        IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.comment,hi.vendor_tax_amount,hi.vendor_taxable_amount,ps.paid_by_taxivaxi
                        FROM hotel_bookings `hb`
                        inner join users `u` ON hb.user_id = u.id
                        left join hotel_invoice `hi` on hb.id=hi.booking_id
                        left join hotels `h` on hb.hotel_id = h.id
                        left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                        left join admins `a` on hb.admin_id = a.id
                        left join cities `c` on c.id = h.city_id
                        LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                        left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                        LEFT JOIN (
                            SELECT 
                                gst_details_unique_id,
                                SUM(paid_by_taxivaxi) AS paid_by_taxivaxi
                            FROM (
                                SELECT DISTINCT id, gst_details_unique_id, paid_by_taxivaxi
                                FROM hotel_invoice
                                WHERE is_vendor_gst_applicable = 1 
                                  AND is_vendor_gst_paid = 1 
                                  AND is_vender_gst_verified = 0
                            ) AS unique_hi
                            GROUP BY gst_details_unique_id
                        ) ps ON ps.gst_details_unique_id = hi.gst_details_unique_id
                        WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                        and hb.status_auth_taxivaxi = 3  AND hi.status != '8' ";
                        if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                        if($is_search_by_booking_id){
                            $query .= " AND hi.gst_details_unique_id = ( SELECT gst_details_unique_id FROM hotel_invoice WHERE booking_id = '$search_booking_id' LIMIT 1 )";
                        }
                        $query .= " GROUP BY hi.gst_details_unique_id
                        ORDER BY hb.dep_datetime DESC";
                        //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    }
            }else if ($type == '14') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 AND hi.entered_in_busy = 0
                    and hb.status_auth_taxivaxi = 3 
                  ";
                    if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8) OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if ($type == '17') {
                if($filter_by){
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3 ";
                    if($filter_by == '1'){
                        $query .= " AND hpr.payment_date BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '2'){
                        $query .= " AND hb.arrival_datetime BETWEEN '$from_date' AND '$to_date'";
                    }else if($filter_by == '3'){
                        $query .= " AND hb.dep_datetime BETWEEN '$from_date' AND '$to_date'";
                    }
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    $query .= " GROUP BY hb.id 
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }else{
                    $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.entered_in_busy,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vendor_gst_applicable = 0 and hpr.payment_status = 5 AND hb.is_prepaid_booking = '0'
                    and hb.status_auth_taxivaxi = 3
                    ";
                   if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    //and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
                    if($hotel_name){
                        $query .= " AND hb.hotel_id = '$hotel_name'";
                    }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id
                    HAVING SUM(hpr.amount_paid) < (hi.paid_by_taxivaxi * 0.8)
                    ORDER BY hb.dep_datetime DESC";
                }
            }
            else if($type == '18'){
                $query = "SELECT hb.*,hbe.gst_id,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS amount_paid,hpr.payment_date AS last_payment_date, ta.username `assigned_by`,hpr.payment_status, IFNULL(SUM(hpr.requested_amount),0) `total_amount_raised`,hi.vendor_tax_amount,hi.vendor_taxable_amount
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join hotel_billing_entities `hbe` on hbe.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests `hpr` ON hb.id = hpr.booking_id
                    left join taxivaxi_admins `ta` on hb.last_assigned_by = ta.id
                    WHERE hb.admin_id != 76  and hb.is_deleted = 0 and hi.is_vender_gst_verified = 0 AND hi.entered_in_busy = 1
                    and hb.status_auth_taxivaxi = 3 AND hi.status != '8' 
                  ";
                     if (!empty($selected_year)) {
                            $query .= " AND hb.dep_datetime BETWEEN '$from_date_year' AND '$to_date_year'";
                        }else{
                            $query .= " AND hb.dep_datetime < CURRENT_TIMESTAMP AND hb.dep_datetime >= '2024-04-01'";
                        }
                    if($is_search_by_booking_id){
                        $query .= " AND hb.id = '$search_booking_id'";
                    }
                    $query .= " GROUP BY hb.id 
                    ORDER BY hb.dep_datetime DESC";
                    // and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH)
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    if ($is_prepaid_booking) {
                        $rlt['amount_paid'] = 'NA';
                    } else {
                        if ($rlt['amount_paid']) {
                            $rlt['amount_paid'] = $rlt['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }
                        if ($rlt['total_amount_raised']) {
                            $rlt['total_amount_raised'] = $rlt['total_amount_raised'];
                        } else {
                            $rlt['total_amount_raised'] = 0;
                        }
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }  
                        $per_night_price = $rlt['paid_by_taxivaxi'] / $rlt['vendor_room_nights'];
                        $rlt['Taxable Amount'] = '0.00';
            			$rlt['GST Amount'] = '0.00';
            			if ($rlt['is_vendor_gst_applicable'] == '1') 
            			{
                            if($rlt['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.18,2);
                                }else{
                                    $taxable_amount = round($rlt['paid_by_taxivaxi']/1.12,2);
                                }
                            }
            				$rlt['Taxable Amount'] = $taxable_amount;  
            				$rlt['GST Amount'] = $rlt['paid_by_taxivaxi'] - $taxable_amount;  
            			}
            			else
            			{
            				$rlt['Taxable Amount'] = $rlt['paid_by_taxivaxi'];
            				$rlt['GST Amount'] = '0.00';
            			}
                    }
                    $result[] = $rlt;
                }
                if($is_search_by_booking_id =='1'){
                $result = array('access_token' => $token_id, 'Bookings' => $result,'type'=>$type);
                }else{
                  $result = array('access_token' => $token_id, 'Bookings' => $result);  
                }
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

    private function bulkGstInvoice() {
        $ref        = mysqli_real_escape_string($this->db, trim($this->_request['ref']));
        $furl       = mysqli_real_escape_string($this->db, trim($this->_request['furl']));
        $comment    = mysqli_real_escape_string($this->db, trim($this->_request['comment']));
        $excel_id   = (int) $this->_request['excel_id'];
        $unique     = mysqli_real_escape_string($this->db, trim($this->_request['unique']));
        $is_first   = $this->_request['is_first'];
        $master_ref = mysqli_real_escape_string($this->db, trim($this->_request['master_ref']));
    
        try {
            $check = mysqli_query($this->db,
                "SELECT b.id, hi.id as invoice_id
                 FROM hotel_bookings b
                 LEFT JOIN hotel_invoice hi ON hi.booking_id = b.id
                 WHERE b.reference_no = '$ref' and b.is_deleted = 0 
                 LIMIT 1"
            );
    
            if (mysqli_num_rows($check) > 0) {
                $rlt        = mysqli_fetch_assoc($check);
                $booking_id = $rlt['id'];
                $invoice_id = $rlt['invoice_id'];
    
                if ($is_first === '1') {
                    // Scenario A or B — use own invoice_id
                    $unique_id = 'TVGST' . $invoice_id;
                } else {
                    // Scenario C — fetch master ref invoice_id so all in group share same unique_id
                    $master_check = mysqli_query($this->db,
                        "SELECT hi.id as invoice_id
                         FROM hotel_bookings b
                         LEFT JOIN hotel_invoice hi ON hi.booking_id = b.id
                         WHERE b.reference_no = '$master_ref' and b.is_deleted = 0 
                         LIMIT 1"
                    );
    
                    if (mysqli_num_rows($master_check) > 0) {
                        $master_row = mysqli_fetch_assoc($master_check);
                        $unique_id  = 'TVGST' . $master_row['invoice_id'];
                    } else {
                        // Fallback — use own invoice_id
                        $unique_id = 'TVGST' . $invoice_id;
                    }
                }
    
                // Update hotel_invoice — set gst_invoice_update = 1 on success
                $update = mysqli_query($this->db,
                    "UPDATE hotel_invoice
                     SET gst_bulk_excel_id       = $excel_id,
                         gst_details_unique_id   = '$unique_id',
                         is_vendor_gst_paid      = 1,
                         vendor_gst_paid_date    = NOW(),
                         comment                 = '$comment',
                         vendor_gst_bill_voucher = '$furl',
                         gst_invoice_update      = 1
                     WHERE booking_id = '$booking_id'"
                );
    
                if (!$update) {
                    // Mark as failed in DB
                    mysqli_query($this->db,
                        "UPDATE hotel_invoice
                         SET gst_invoice_update = 0
                         WHERE booking_id = '$booking_id'"
                    );
                    throw new Exception("Update failed: " . mysqli_error($this->db));
                }
    
                $this->response($this->json([
                    'success'      => '1',
                    'error'        => '',
                    'response'     => 'Gst Updated',
                    'booking_id'   => $booking_id,
                    'invoice_id'   => $invoice_id,
                    'reference_no' => $ref,
                ]), 200);
    
            } else {
                $this->response($this->json([
                    'success'      => '0',
                    'error'        => 'No Result Found',
                    'reference_no' => $ref,
                ]), 200);
            }
    
        } catch (Exception $e) {
            $this->response($this->json([
                'success'      => '0',
                'error'        => $e->getMessage(),
                'reference_no' => $ref,
            ]), 200);
        }
    }
    
    
    private function excelbulkGstInvoice(){

        $excel_file = $this->_request['excel_file'];
        $token_id   = $this->_request['access_token'];
        $remark     = $this->_request['remark'];
    
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
    
        try {
    
            $excel_file = mysqli_real_escape_string($this->db, $excel_file);
            $remark     = mysqli_real_escape_string($this->db, $remark);
            $auth_id    = mysqli_real_escape_string($this->db, $auth_id);
    
            $insert = mysqli_query($this->db, "
                INSERT INTO hotel_gst_invoice_logs 
                (excel_file, auth_id, remark) 
                VALUES ('$excel_file', '$auth_id', '$remark')
            ");
    
            if (!$insert) {
                throw new Exception("Insert failed: " . mysqli_error($this->db));
            }
    
            $insert_id = mysqli_insert_id($this->db);
    
            $success = array(
                'success' => "1",
                "error"   => "",
                "response"=> "GST Log Created",
                "id"      => $insert_id
            );
    
            $this->response($this->json($success), 200);
    
        } catch (Exception $e) {
    
            $response = array(
                'success' => "0",
                'error'   => $e->getMessage()
            );
    
            $this->response($this->json($response), 200);
        }
    }
    
    private function addbulkgstdetailsfollwupstatus(){
        
        $token_id   = $this->_request['access_token'];
        
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $data_array     = $this->_request['data_array'];
        
        
        
        
        $success_count = 0;
        $failed_count = 0;
        $failed_booking = array();
        
       
       $data_array = json_decode($this->_request['data_array'], true);     
        
        
        foreach ($data_array as $data) {
            
            $ref_no = trim($data['booking_id']);
            
           
            
            $follow_status = trim($data['follow_status']);
        
            $this->writeBulkFollowupLog(
                "Reference : {$ref_no} | Follow Status : {$follow_status}"
            );
        
            $query = "SELECT b.id,
                             i.id AS invoice_id
                      FROM hotel_bookings b
                      LEFT JOIN hotel_invoice i
                             ON i.booking_id = b.id
                      WHERE b.reference_no = '$ref_no' and b.is_deleted = 0 ";
                      
          
            
            
        
            $sqls = mysqli_query($this->db, $query);
            
       
        
            if (mysqli_num_rows($sqls) > 0) {
        
                $rlts = mysqli_fetch_assoc($sqls);
                
                $booking_id = $rlts['id'];
                $invoice_id = $rlts['invoice_id'];
                
             
                $insert = mysqli_query($this->db,"
                    INSERT INTO hotel_gst_invoice_follow_status_logs
                    (
                        booking_id,
                        invoice_id,
                        comment,
                        commented_by
                    )
                    VALUES
                    (
                        '$booking_id',
                        '$invoice_id',
                        '$follow_status',
                        '$auth_id'
                    )
                ");
                
               
        
            
        
                if ($insert) {
        
                    $success_count++;
        
                    $insert_id = mysqli_insert_id($this->db);
        
                    $this->writeBulkFollowupLog(
                        "SUCCESS | Ref : {$ref_no} | Insert ID : {$insert_id}"
                    );
        
                } else {
        
                    $failed_count++;
        
                    $failed_booking[] = $ref_no;
        
                    $this->writeBulkFollowupLog(
                        "FAILED INSERT | Ref : {$ref_no} | ".mysqli_error($this->db)
                    );
                }
        
            } else {
        
                $failed_count++;
        
                $failed_booking[] = $ref_no;
        
                $this->writeBulkFollowupLog(
                    "BOOKING NOT FOUND | Ref : {$ref_no}"
                );
            }
        }
        
        $success = array(
            'success' => 1,
            'error' => '',
            'response' => array(
                'message' => 'Bulk upload completed.',
                'success_count' => $success_count,
                'failed_count' => $failed_count,
                'failed_booking' => $failed_booking
            )
        );
        
        $this->response($this->json($success), 200);
    	
    	
    }
    
    private function writeBulkFollowupLog($message)
    {
        $logDir = __DIR__ . "/logs/bulk_followup_logs/";
    
        if (!file_exists($logDir)) {
            mkdir($logDir, 0777, true);
        }
    
        $logFile = $logDir . "bulk_followup_" . date("Y-m-d") . ".log";
    
        file_put_contents(
            $logFile,
            "[" . date("Y-m-d H:i:s") . "] " . $message . PHP_EOL,
            FILE_APPEND
        );
    }


}
