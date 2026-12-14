<?php

trait BillingRecentApis
{
    private function clientledgerpaymentbreakdown()
    {
        $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $clientId = isset($this->_request['client_id']) ? (int) $this->_request['client_id'] : 0;
        $entityId = isset($this->_request['billing_entity_id']) ? (int) $this->_request['billing_entity_id'] : 0;
        $financialYear = isset($this->_request['financial_year']) && is_numeric($this->_request['financial_year'])
            ? (int) $this->_request['financial_year']
            : $this->getCurrentFinancialYear();
        $start = sprintf('20%02d-04-01', $financialYear);
        $end = sprintf('20%02d-04-01', ($financialYear + 1) % 100);
        if (!$clientId || !$entityId) {
            $this->response($this->json(array('success'=>'0','error'=>'Client and billing entity are required.')), 200);
            return;
        }

        try {
            $receiptAdjustment=$this->clientReceiptAdjustmentExpressions('r.');
            $identity = mysqli_query($this->db, "SELECT a.corporate_name,be.entity_name
                FROM admins a INNER JOIN billing_entities be ON be.admin_id=a.id
                WHERE a.id='$clientId' AND be.id='$entityId' AND be.is_deleted=0 LIMIT 1");
            if (!$identity || !mysqli_num_rows($identity)) throw new Exception('Client ledger not found.');
            $client = mysqli_fetch_assoc($identity);

            $ledgerBills = array(); $sentBills = array(); $sentBillIds = array();
            $billQuery = mysqli_query($this->db, "SELECT b.id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,b.billing_period,b.services_billed,
                    CASE WHEN b.is_tax_invoice=2 THEN b.bill_date ELSE b.created END bill_date,
                    b.created,b.status,b.is_tax_invoice,b.bill_amount,
                    GREATEST(COALESCE(b.bill_amount,0)-COALESCE(b.reimbursement_amount,0),0) tax_invoice_amount,
                    COALESCE(b.reimbursement_amount,0) reimbursement_invoice_amount,
                    CASE WHEN b.status=0 THEN COALESCE(reminder.sent_to_client_date,DATE(b.created)) ELSE reminder.sent_to_client_date END sent_to_client_date,
                    COALESCE(reminder.no_of_reminders,0) no_of_reminders,
                    reminder.last_reminder_date
                FROM bills_offline b
                LEFT JOIN (
                    SELECT bill_offline_id,
                        DATE(MIN(created)) sent_to_client_date,
                        GREATEST(COUNT(*)-1,0) no_of_reminders,
                        CASE WHEN COUNT(*)>1 THEN DATE(MAX(created)) ELSE NULL END last_reminder_date
                    FROM bills_offline_reminder WHERE reminder_type=1 GROUP BY bill_offline_id
                ) reminder ON reminder.bill_offline_id=b.id
                WHERE b.admin_id='$clientId' AND b.billing_entity_id='$entityId' AND b.is_deleted=0
                  AND b.system_generated=0
                  AND (
                      (b.is_tax_invoice=2 AND b.bill_date >= '$start' AND b.bill_date < '$end')
                      OR
                      (b.status IN (0,1) AND COALESCE(b.is_tax_invoice,0)<>2
                          AND b.created >= '$start' AND b.created < '$end')
                  )
                ORDER BY bill_date DESC,id DESC");
            if (!$billQuery) throw new Exception(mysqli_error($this->db));
            while ($bill=mysqli_fetch_assoc($billQuery)) {
                if ((int)$bill['is_tax_invoice'] === 2) {
                    $bill['ledger_category']='bills_raised';
                    $ledgerBills[]=$bill;
                } else {
                    $bill['ledger_category']=(int)$bill['status']===1?'verified_not_raised':'unbilled_sent';
                    $sentBills[(int)$bill['id']]=$bill;
                    $sentBillIds[]=(int)$bill['id'];
                }
            }

            if (count($sentBillIds)) {
                $mappedSentIds=array();
                $sentIdList=implode(',',array_unique($sentBillIds));
                $sentBookingServices=$this->clientLedgerBookingServices();
                $sentBookingParts=array();
                foreach ($sentBookingServices as $sentBookingService) {
                    list($displayService,$mappingService,$bookingTable,$invoiceTable,$serviceDateColumn,$assignColumn,$amountExpression)=$sentBookingService;
                    $sentBookingParts[]="SELECT m.bill_offline_id,'$displayService' service_type,b.id booking_id,b.reference_no booking_reference,
                            DATE(b.$assignColumn) assign_date,DATE(b.$serviceDateColumn) service_date,($amountExpression) booking_amount
                        FROM (
                            SELECT bill_offline_id,booking_id FROM bills_offline_booking_mappings
                            WHERE is_active=1 AND service_type='$mappingService' AND bill_offline_id IN ($sentIdList)
                            UNION
                            SELECT bo.id bill_offline_id,legacy.id booking_id
                            FROM bills_offline bo INNER JOIN $bookingTable legacy
                              ON FIND_IN_SET(CAST(bo.id AS CHAR),REPLACE(COALESCE(legacy.offline_bill_id,''),' ',''))>0
                            WHERE bo.id IN ($sentIdList)
                        ) m
                        INNER JOIN $bookingTable b ON b.id=m.booking_id
                        LEFT JOIN $invoiceTable i ON i.id=(SELECT MAX(latest_invoice.id) FROM $invoiceTable latest_invoice
                            WHERE latest_invoice.booking_id=b.id)
                        GROUP BY m.bill_offline_id,b.id,b.reference_no,b.$assignColumn,b.$serviceDateColumn";
                }
                $sentBookingQuery=mysqli_query($this->db,implode(' UNION ALL ',$sentBookingParts));
                if (!$sentBookingQuery) throw new Exception(mysqli_error($this->db));
                while ($booking=mysqli_fetch_assoc($sentBookingQuery)) {
                    $mappedBillId=(int)$booking['bill_offline_id'];
                    if (!isset($sentBills[$mappedBillId])) continue;
                    $sentRow=$sentBills[$mappedBillId];
                    $sentRow['service_type']=$booking['service_type'];
                    $sentRow['booking_id']=$booking['booking_id'];
                    $sentRow['booking_reference']=$booking['booking_reference'];
                    $sentRow['assign_date']=$booking['assign_date'];
                    $sentRow['service_date']=$booking['service_date'];
                    $sentRow['bill_amount']=$booking['booking_amount'];
                    $ledgerBills[]=$sentRow;
                    $mappedSentIds[$mappedBillId]=true;
                }
                foreach ($sentBills as $sentBillId=>$sentBill) {
                    if (!isset($mappedSentIds[$sentBillId])) $ledgerBills[]=$sentBill;
                }
            }

            $unbilledInvoiceSql=$this->clientLedgerUnbilledInvoiceSql($start,$end);
            $unbilledQuery=mysqli_query($this->db,"SELECT service_type,booking_id,booking_reference,invoice_id,service_date,assign_date,amount
                FROM ($unbilledInvoiceSql) unbilled_invoices
                WHERE admin_id='$clientId' AND billing_entity_id='$entityId'
                ORDER BY assign_date DESC,booking_id DESC");
            if (!$unbilledQuery) throw new Exception(mysqli_error($this->db));
            while ($invoice=mysqli_fetch_assoc($unbilledQuery)) {
                $ledgerBills[]=array(
                    'id'=>0,'bill_reference_no'=>$invoice['booking_reference'],'tax_invoice_id'=>'',
                    'reimbursement_invoice_id'=>'','bill_date'=>$invoice['service_date'],'created'=>$invoice['service_date'],
                    'status'=>'Invoice assigned; offline bill not created','is_tax_invoice'=>0,
                    'bill_amount'=>$invoice['amount'],'tax_invoice_amount'=>0,'reimbursement_invoice_amount'=>0,
                    'sent_to_client_date'=>'','no_of_reminders'=>0,'last_reminder_date'=>'','ledger_category'=>'unbilled_not_sent',
                    'service_type'=>$invoice['service_type'],'booking_id'=>$invoice['booking_id'],'invoice_id'=>$invoice['invoice_id'],
                    'assign_date'=>$invoice['assign_date']
                );
            }

            $directPayments = array();
            $direct = mysqli_query($this->db, "SELECT p.id,p.payment_date,p.payment_mode,p.payment_reference_no,p.payment_receipt,
                    b.id bill_offline_id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,
                    GREATEST(COALESCE(NULLIF(p.payment_total_amount,0),COALESCE(p.payment_amount_received,0)+COALESCE(p.payment_tds,0))-COALESCE(p.payment_tds,0),0) paid_amount,
                    COALESCE(p.payment_tds,0) tds_amount,
                    COALESCE(NULLIF(p.payment_total_amount,0),COALESCE(p.payment_amount_received,0)+COALESCE(p.payment_tds,0)) total_amount
                FROM bills_offline_payment_log p
                INNER JOIN bills_offline b ON b.id=p.bill_offline_id
                WHERE b.admin_id='$clientId' AND b.billing_entity_id='$entityId' AND b.is_deleted=0
                  AND b.system_generated=0
                  AND p.payment_date >= '$start' AND p.payment_date < '$end'
                  AND NOT EXISTS (
                      SELECT 1 FROM client_receipt_invoice_mapping m
                      INNER JOIN client_receipts r ON r.id=m.receipt_id
                      WHERE m.bill_offline_id=p.bill_offline_id AND r.transaction_date=p.payment_date
                        AND p.payment_reference_no=IF(NULLIF(r.reference_number,'') IS NULL,r.receipt_number,r.reference_number)
                  ) ORDER BY p.payment_date DESC,p.id DESC");
            if (!$direct) throw new Exception(mysqli_error($this->db));
            while ($row=mysqli_fetch_assoc($direct)) $directPayments[]=$row;

            $receipts = array(); $receiptIds = array();
            $receiptQuery = mysqli_query($this->db, "SELECT r.id,r.receipt_number,r.receipt_date,r.transaction_date,r.reference_number,
                    r.receipt_type,r.amount_received,
                    r.amount_received-COALESCE(r.tds_amount,0)-{$receiptAdjustment['other']} payment_amount,
                    COALESCE(r.tds_amount,0) tds_amount,{$receiptAdjustment['other']} other_amount,COALESCE(r.mapped_amount,0) mapped_amount,
                    COALESCE(r.advance_amount,0) advance_amount,COALESCE(r.on_account_amount,0) on_account_amount,
                    COALESCE(r.opening_balance_amount,0) opening_balance_amount,
                    GREATEST(r.amount_received-
                        COALESCE((SELECT SUM(COALESCE(m.mapped_amount,0)+COALESCE(m.mapped_tds,0)+COALESCE(m.mapped_other,0))
                            FROM client_receipt_invoice_mapping m WHERE m.receipt_id=r.id AND m.is_active=1),0)-
                        COALESCE(r.advance_amount,0)-{$receiptAdjustment['advance_tds']}-{$receiptAdjustment['advance_other']}-
                        COALESCE(r.on_account_amount,0)-{$receiptAdjustment['on_account_tds']}-{$receiptAdjustment['on_account_other']}-
                        COALESCE(r.opening_balance_amount,0)-{$receiptAdjustment['opening_tds']}-{$receiptAdjustment['opening_other']},0) unallocated_amount,
                    pm.name payment_mode
                FROM client_receipts r LEFT JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
                WHERE r.client_id='$clientId' AND r.billing_entity_id='$entityId' AND r.status<>'cancelled'
                  AND r.transaction_date >= '$start' AND r.transaction_date < '$end'
                ORDER BY r.transaction_date DESC,r.id DESC");
            if (!$receiptQuery) throw new Exception(mysqli_error($this->db));
            while ($row=mysqli_fetch_assoc($receiptQuery)) {
                $row['mappings']=array(); $receiptIds[]=(int)$row['id']; $receipts[(int)$row['id']]=$row;
            }

            $mappings = array();
            if (count($receiptIds)) {
                $idList=implode(',', $receiptIds);
                $mappingQuery=mysqli_query($this->db, "SELECT m.id mapping_id,m.receipt_id,m.bill_offline_id,m.allocation_source,
                        m.mapped_amount,m.mapped_tds,COALESCE(m.mapped_other,0) mapped_other,
                        COALESCE(m.mapped_amount,0)+COALESCE(m.mapped_tds,0)+COALESCE(m.mapped_other,0) net_amount,
                        b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id
                    FROM client_receipt_invoice_mapping m INNER JOIN bills_offline b ON b.id=m.bill_offline_id
                    WHERE m.receipt_id IN ($idList) AND m.is_active=1 ORDER BY m.id");
                if (!$mappingQuery) throw new Exception(mysqli_error($this->db));
                while ($mapping=mysqli_fetch_assoc($mappingQuery)) {
                    $mappings[]=$mapping;
                    $receipts[(int)$mapping['receipt_id']]['mappings'][]=$mapping;
                }
            }

            $receiptRows=array_values($receipts);
            $totals=array('direct_paid'=>0,'direct_tds'=>0,'direct_total'=>0,'receipt_paid'=>0,'receipt_tds'=>0,'receipt_other'=>0,
                'receipt_total'=>0,'paid_amount'=>0,'tds_amount'=>0,'payment_total'=>0,'advance_amount'=>0,'on_account_amount'=>0,'opening_balance_amount'=>0);
            foreach ($directPayments as $row) {
                $totals['direct_paid']+=(float)$row['paid_amount']; $totals['direct_tds']+=(float)$row['tds_amount'];
                $totals['direct_total']+=(float)$row['total_amount'];
            }
            foreach ($receiptRows as $row) {
                $totals['receipt_paid']+=(float)$row['amount_received'];
                $totals['receipt_tds']+=(float)$row['tds_amount'];
                $totals['receipt_other']+=(float)$row['other_amount'];
                $totals['receipt_total']+=(float)$row['amount_received'];
                $totals['advance_amount']+=(float)$row['advance_amount']; $totals['on_account_amount']+=(float)$row['on_account_amount'];
                $totals['opening_balance_amount']+=(float)$row['opening_balance_amount'];
            }
            $totals['paid_amount']=$totals['direct_paid']+$totals['receipt_paid'];
            $totals['tds_amount']=$totals['direct_tds']+$totals['receipt_tds'];
            $totals['payment_total']=$totals['direct_total']+$totals['receipt_total'];

            $this->response($this->json(array('success'=>'1','error'=>'','response'=>array(
                'client'=>array('client_id'=>$clientId,'billing_entity_id'=>$entityId,'corporate_name'=>$client['corporate_name'],'entity_name'=>$client['entity_name']),
                'financial_year'=>sprintf('20%02d-%02d', $financialYear, ($financialYear + 1) % 100),
                'totals'=>$totals,'ledger_bills'=>$ledgerBills,'direct_payments'=>$directPayments,'receipts'=>$receiptRows,'mappings'=>$mappings
            ))), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())), 200);
        }
    }
    
    private function offlineBillMappingTables()
    {
        $bookingTables=array('bookings','bus_bookings','train_bookings','hotel_bookings','flight_bookings');
        foreach ($bookingTables as $bookingTable) {
            $columnQuery=mysqli_query($this->db,"SELECT DATA_TYPE FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$bookingTable' AND COLUMN_NAME='offline_bill_id'");
            if (!$columnQuery||mysqli_num_rows($columnQuery)!==1) {
                throw new Exception("Unable to verify $bookingTable.offline_bill_id column.");
            }
            $dataType=strtolower((string)mysqli_fetch_assoc($columnQuery)['DATA_TYPE']);
            if (!in_array($dataType,array('varchar','char','text','mediumtext','longtext'),true)) {
                if (!mysqli_query($this->db,"ALTER TABLE $bookingTable MODIFY offline_bill_id VARCHAR(1000) NULL DEFAULT NULL")) {
                    throw new Exception("Unable to make $bookingTable.offline_bill_id support multiple Bill IDs. Run the billing mapping SQL migration. Database error: ".mysqli_error($this->db));
                }
            }
        }

        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS bills_offline_booking_mappings (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            bill_offline_id BIGINT UNSIGNED NOT NULL,
            service_type VARCHAR(20) NOT NULL,
            booking_id BIGINT UNSIGNED NOT NULL,
            previous_invoice_statuses LONGTEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            removed_by BIGINT UNSIGNED NULL,
            removed_at DATETIME NULL,
            PRIMARY KEY(id),
            UNIQUE KEY uq_offline_bill_booking(bill_offline_id,service_type,booking_id),
            KEY idx_offline_booking(service_type,booking_id,is_active),
            KEY idx_offline_bill_active(bill_offline_id,is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception('Unable to create offline bill booking mappings: '.mysqli_error($this->db));
        }
        $previousStatusesColumn=mysqli_query($this->db,"SELECT COUNT(*) total FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bills_offline_booking_mappings'
              AND COLUMN_NAME='previous_invoice_statuses'");
        if (!$previousStatusesColumn) throw new Exception('Unable to verify invoice status tracking column: '.mysqli_error($this->db));
        $previousStatusesExists=(int)mysqli_fetch_assoc($previousStatusesColumn)['total']>0;
        if (!$previousStatusesExists) {
            if (!mysqli_query($this->db,"ALTER TABLE bills_offline_booking_mappings ADD previous_invoice_statuses LONGTEXT NULL AFTER booking_id")) {
                throw new Exception('Unable to add previous_invoice_statuses column. Run the billing mapping SQL migration. Database error: '.mysqli_error($this->db));
            }
        }
        $verifyPreviousStatuses=mysqli_query($this->db,"SELECT COUNT(*) total FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bills_offline_booking_mappings'
              AND COLUMN_NAME='previous_invoice_statuses'");
        if (!$verifyPreviousStatuses||(int)mysqli_fetch_assoc($verifyPreviousStatuses)['total']!==1) {
            throw new Exception('previous_invoice_statuses column is missing. Run database/bills_offline_delete_and_mapping.sql once.');
        }

        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS bills_offline_delete_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            bill_offline_id BIGINT UNSIGNED NOT NULL,
            bill_reference_no VARCHAR(100) NULL,
            client_id BIGINT UNSIGNED NOT NULL,
            billing_entity_id BIGINT UNSIGNED NOT NULL,
            bill_status INT NOT NULL,
            bill_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
            deleted_by BIGINT UNSIGNED NOT NULL,
            reason TEXT NOT NULL,
            mapping_details LONGTEXT NULL,
            bill_snapshot LONGTEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_deleted_offline_bill(bill_offline_id),
            KEY idx_deleted_client_entity(client_id,billing_entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception('Unable to create offline bill deletion logs: '.mysqli_error($this->db));
        }
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS bills_offline_booking_invoice_statuses (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            mapping_id BIGINT UNSIGNED NOT NULL,
            invoice_id BIGINT UNSIGNED NOT NULL,
            previous_status INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_mapping_invoice(mapping_id,invoice_id),
            KEY idx_mapping_status(mapping_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception('Unable to create offline bill invoice status history: '.mysqli_error($this->db));
        }
    }
    
    private function deleteOfflineBill()
    {
        $deletedBy=$this->checkTaxivaxiAdmin(isset($this->_request['access_token'])?$this->_request['access_token']:'');
        $billId=isset($this->_request['bill_id'])?(int)$this->_request['bill_id']:0;
        $reason=isset($this->_request['reason'])?trim((string)$this->_request['reason']):'';
        if ($billId<=0||$reason==='') {
            $this->response($this->json(array('success'=>'0','error'=>'Valid Bill ID and deletion reason are required.')),200);
        }

        try {
            $this->offlineBillMappingTables();
            mysqli_begin_transaction($this->db);
            $billQuery=mysqli_query($this->db,"SELECT * FROM bills_offline WHERE id='$billId' AND is_deleted=0 FOR UPDATE");
            if (!$billQuery||mysqli_num_rows($billQuery)!==1) throw new Exception('Active offline bill not found.');
            $bill=mysqli_fetch_assoc($billQuery);

            $paymentQuery=mysqli_query($this->db,"SELECT COUNT(*) total FROM bills_offline_payment_log WHERE bill_offline_id='$billId'");
            if (!$paymentQuery) throw new Exception(mysqli_error($this->db));
            $excludedPaymentLogs=(int)mysqli_fetch_assoc($paymentQuery)['total'];

            $receiptQuery=mysqli_query($this->db,"SELECT m.*,r.amount_received,r.mapped_amount receipt_mapped_amount,
                    r.advance_amount receipt_advance_amount,r.on_account_amount receipt_on_account_amount,
                    r.opening_balance_amount receipt_opening_balance_amount,r.tds_amount receipt_tds_amount
                FROM client_receipt_invoice_mapping m INNER JOIN client_receipts r ON r.id=m.receipt_id
                WHERE m.bill_offline_id='$billId' AND m.is_active=1 FOR UPDATE");
            if (!$receiptQuery) throw new Exception(mysqli_error($this->db));
            $receiptReversals=array();
            while ($receiptMapping=mysqli_fetch_assoc($receiptQuery)) {
                $receiptId=(int)$receiptMapping['receipt_id']; $mappingId=(int)$receiptMapping['id'];
                if (!isset($receiptReversals[$receiptId])) $receiptReversals[$receiptId]=array(
                    'amount_received'=>(float)$receiptMapping['amount_received'],
                    'advance'=>(float)$receiptMapping['receipt_advance_amount'],
                    'on_account'=>(float)$receiptMapping['receipt_on_account_amount'],
                    'opening_balance'=>(float)$receiptMapping['receipt_opening_balance_amount'],
                    'restore_advance'=>0,'restore_on_account'=>0,'restore_opening_balance'=>0,'tds'=>0,'mappings'=>array()
                );
                $mappedAmount=(float)$receiptMapping['mapped_amount'];
                if ($receiptMapping['allocation_source']==='advance') $receiptReversals[$receiptId]['restore_advance']+=$mappedAmount;
                if ($receiptMapping['allocation_source']==='on_account') $receiptReversals[$receiptId]['restore_on_account']+=$mappedAmount;
                if ($receiptMapping['allocation_source']==='opening_balance') $receiptReversals[$receiptId]['restore_opening_balance']+=$mappedAmount;
                $receiptReversals[$receiptId]['tds']+=(float)$receiptMapping['mapped_tds'];
                $receiptReversals[$receiptId]['mappings'][$mappingId]=$mappedAmount;
                $safeReason=mysqli_real_escape_string($this->db,$reason);
                if (!mysqli_query($this->db,"UPDATE client_receipt_invoice_mapping SET is_active=0,reversed_by='$deletedBy',reversed_at=NOW(),
                    reversal_reason='$safeReason' WHERE id='$mappingId' AND is_active=1")||mysqli_affected_rows($this->db)!==1) {
                    throw new Exception('Unable to reverse receipt mapping #'.$mappingId.'.');
                }
            }
            foreach ($receiptReversals as $receiptId=>$reversal) {
                $activeMappedQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_amount
                    FROM client_receipt_invoice_mapping WHERE receipt_id='$receiptId' AND is_active=1 FOR UPDATE");
                if (!$activeMappedQuery) throw new Exception('Unable to recalculate receipt #'.$receiptId.'.');
                $activeMapped=round((float)mysqli_fetch_assoc($activeMappedQuery)['mapped_amount'],2);
                $advance=round($reversal['advance']+$reversal['restore_advance'],2);
                $onAccount=round($reversal['on_account']+$reversal['restore_on_account'],2);
                $openingBalance=round($reversal['opening_balance']+$reversal['restore_opening_balance'],2);
                $tds=round(max(0,(float)$reversal['tds']),2);
                $allocated=$activeMapped+$advance+$onAccount+$openingBalance;
                $receiptStatus=$allocated<=0?'pending_mapping':($allocated+.001>=$reversal['amount_received']?'fully_mapped':'partially_mapped');
                if (!mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='$activeMapped',advance_amount='$advance',on_account_amount='$onAccount',opening_balance_amount='$openingBalance',
                    tds_amount=GREATEST(COALESCE(tds_amount,0)-'$tds',0),status='$receiptStatus',updated_by='$deletedBy' WHERE id='$receiptId'")) {
                    throw new Exception('Unable to update receipt #'.$receiptId.' after reversal.');
                }
                $safeAdjustmentReason=mysqli_real_escape_string($this->db,'Bill deleted: '.$reason);
                foreach ($reversal['mappings'] as $mappingId=>$mappedAmount) {
                    mysqli_query($this->db,"INSERT INTO receipt_adjustment_history
                        (receipt_id,mapping_id,adjustment_type,amount,balance_before,balance_after,performed_by,remarks)
                        VALUES('$receiptId','$mappingId','unmapped','$mappedAmount','0','0','$deletedBy','$safeAdjustmentReason')");
                }
            }

            $creditTable=mysqli_query($this->db,"SHOW TABLES LIKE 'client_credit_notes'");
            if ($creditTable&&mysqli_num_rows($creditTable)>0) {
                $creditQuery=mysqli_query($this->db,"SELECT COUNT(*) total FROM client_credit_notes WHERE bill_offline_id='$billId'");
                if (!$creditQuery) throw new Exception(mysqli_error($this->db));
                if ((int)mysqli_fetch_assoc($creditQuery)['total']>0) throw new Exception('Bill has generated Credit Notes and cannot be deleted.');
            }

            $serviceConfig=array(
                'Cab'=>array('booking_table'=>'bookings','invoice_table'=>'invoice','bill_ids_field'=>'taxi_booking_ids'),
                'Bus'=>array('booking_table'=>'bus_bookings','invoice_table'=>'bus_invoice','bill_ids_field'=>'bus_booking_ids'),
                'Train'=>array('booking_table'=>'train_bookings','invoice_table'=>'train_invoice','bill_ids_field'=>'train_booking_ids'),
                'Hotel'=>array('booking_table'=>'hotel_bookings','invoice_table'=>'hotel_invoice','bill_ids_field'=>'hotel_booking_ids'),
                'Flight'=>array('booking_table'=>'flight_bookings','invoice_table'=>'flight_invoice','bill_ids_field'=>'flight_booking_ids')
            );
            $removedMappings=array();
            foreach ($serviceConfig as $serviceType=>$config) {
                $bookingIds=array(); $previousStatusesByBooking=array();
                $mapped=mysqli_query($this->db,"SELECT id,booking_id,previous_invoice_statuses FROM bills_offline_booking_mappings
                    WHERE bill_offline_id='$billId' AND service_type='$serviceType' AND is_active=1 FOR UPDATE");
                if (!$mapped) throw new Exception(mysqli_error($this->db));
                while ($mapping=mysqli_fetch_assoc($mapped)) {
                    $mappedBookingId=(int)$mapping['booking_id'];
                    $bookingIds[$mappedBookingId]=true;
                    $decodedStatuses=json_decode($mapping['previous_invoice_statuses'],true);
                    if (is_array($decodedStatuses)) $previousStatusesByBooking[$mappedBookingId]=$decodedStatuses;
                    $statusRows=mysqli_query($this->db,"SELECT invoice_id,previous_status FROM bills_offline_booking_invoice_statuses WHERE mapping_id='".(int)$mapping['id']."'");
                    if (!$statusRows) throw new Exception(mysqli_error($this->db));
                    while ($statusRow=mysqli_fetch_assoc($statusRows)) $previousStatusesByBooking[$mappedBookingId][(int)$statusRow['invoice_id']]=(int)$statusRow['previous_status'];
                }
                $legacyIds=isset($bill[$config['bill_ids_field']])?explode(',',$bill[$config['bill_ids_field']]):array();
                foreach ($legacyIds as $legacyId) if ((int)$legacyId>0) $bookingIds[(int)$legacyId]=true;

                foreach (array_keys($bookingIds) as $bookingId) {
                    $bookingTable=$config['booking_table']; $invoiceTable=$config['invoice_table'];
                    $remainingBillIds=$this->removeOfflineBillId($bookingTable,$serviceType,$bookingId,$billId);
                    if (!count($remainingBillIds)) {
                        $statuses=isset($previousStatusesByBooking[$bookingId])?$previousStatusesByBooking[$bookingId]:array();
                        if (count($statuses)) {
                            foreach ($statuses as $invoiceId=>$previousStatus) {
                                $invoiceId=(int)$invoiceId; $previousStatus=(int)$previousStatus;
                                if ($invoiceId>0&&!mysqli_query($this->db,"UPDATE $invoiceTable SET status='$previousStatus' WHERE id='$invoiceId' AND booking_id='$bookingId'")) throw new Exception(mysqli_error($this->db));
                            }
                        } elseif (!mysqli_query($this->db,"UPDATE $invoiceTable SET status=6 WHERE booking_id='$bookingId' AND status=9")) {
                            throw new Exception(mysqli_error($this->db));
                        }
                    }
                    $removedMappings[]=array('service_type'=>$serviceType,'booking_id'=>$bookingId,'removed_bill_id'=>$billId,
                        'remaining_bill_ids'=>$remainingBillIds,'restored_invoice_statuses'=>(!count($remainingBillIds)&&isset($previousStatusesByBooking[$bookingId]))?$previousStatusesByBooking[$bookingId]:array());
                }
            }

            if (!mysqli_query($this->db,"UPDATE bills_offline_booking_mappings SET is_active=0,removed_by='$deletedBy',removed_at=NOW()
                WHERE bill_offline_id='$billId' AND is_active=1")) throw new Exception(mysqli_error($this->db));
            if (!mysqli_query($this->db,"UPDATE bills_offline_services SET is_deleted=1 WHERE bill_offline_id='$billId'")) throw new Exception(mysqli_error($this->db));
            if (!mysqli_query($this->db,"UPDATE bills_offline SET is_deleted=1 WHERE id='$billId' AND is_deleted=0")) throw new Exception(mysqli_error($this->db));

            $safeReference=mysqli_real_escape_string($this->db,(string)$bill['bill_reference_no']);
            $safeReason=mysqli_real_escape_string($this->db,$reason);
            $mappingJson=mysqli_real_escape_string($this->db,json_encode($removedMappings));
            $snapshotJson=mysqli_real_escape_string($this->db,json_encode($bill));
            $clientId=(int)$bill['admin_id']; $entityId=(int)$bill['billing_entity_id'];
            $billStatus=(int)$bill['status']; $billAmount=(float)$bill['bill_amount'];
            if (!mysqli_query($this->db,"INSERT INTO bills_offline_delete_logs
                (bill_offline_id,bill_reference_no,client_id,billing_entity_id,bill_status,bill_amount,deleted_by,reason,mapping_details,bill_snapshot)
                VALUES('$billId','$safeReference','$clientId','$entityId','$billStatus','$billAmount','$deletedBy','$safeReason','$mappingJson','$snapshotJson')")) throw new Exception(mysqli_error($this->db));
            $reversalAmount=0-$billAmount;
            if (!mysqli_query($this->db,"INSERT INTO bills_offline_balance_logs(bill_offline_id,admin_id,action_by,balance,created_by)
                VALUES('$billId','$clientId','delete','$reversalAmount','$deletedBy')")) throw new Exception(mysqli_error($this->db));

            $this->reconcileAllOpeningBalanceLedgers($clientId,$entityId);
            mysqli_commit($this->db);
            $this->response($this->json(array('success'=>'1','message'=>'Bill deleted; booking mappings, payments, receipts and ledger balances were reconciled successfully.',
                'response'=>array('bill_id'=>$billId,'removed_mappings'=>count($removedMappings),'excluded_payment_logs'=>$excludedPaymentLogs,
                    'reversed_receipt_mappings'=>array_sum(array_map(function($item){return count($item['mappings']);},$receiptReversals))))),200);
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }
    
    private function appendOfflineBillId($bookingTable, $serviceType, $bookingId, $billId)
    {
        $allowedTables=array('bookings','bus_bookings','train_bookings','hotel_bookings','flight_bookings');
        if (!in_array($bookingTable,$allowedTables,true)) throw new Exception('Invalid booking table.');
        $bookingId=(int)$bookingId; $billId=(int)$billId;
        $query=mysqli_query($this->db,"SELECT offline_bill_id FROM $bookingTable WHERE id='$bookingId' FOR UPDATE");
        if (!$query||mysqli_num_rows($query)!==1) throw new Exception("Booking $bookingId not found in $bookingTable.");
        $current=(string)mysqli_fetch_assoc($query)['offline_bill_id'];
        $ids=array();
        foreach (explode(',',$current) as $id) if ((int)$id>0) $ids[(int)$id]=true;
        $safeServiceType=mysqli_real_escape_string($this->db,$serviceType);
        $mappedQuery=mysqli_query($this->db,"SELECT m.bill_offline_id FROM bills_offline_booking_mappings m
            INNER JOIN bills_offline bo ON bo.id=m.bill_offline_id
            WHERE m.service_type='$safeServiceType' AND m.booking_id='$bookingId' AND m.is_active=1 AND bo.is_deleted=0");
        if (!$mappedQuery) throw new Exception('Unable to read existing offline Bill mappings: '.mysqli_error($this->db));
        while ($mapped=mysqli_fetch_assoc($mappedQuery)) $ids[(int)$mapped['bill_offline_id']]=true;
        $ids[$billId]=true;
        $value=mysqli_real_escape_string($this->db,implode(',',array_keys($ids)));
        if (!mysqli_query($this->db,"UPDATE $bookingTable SET offline_bill_id='$value' WHERE id='$bookingId'")) {
            throw new Exception('Unable to append offline Bill ID: '.mysqli_error($this->db));
        }
        return array_keys($ids);
    }

    private function removeOfflineBillId($bookingTable, $serviceType, $bookingId, $billId)
    {
        $allowedTables=array('bookings','bus_bookings','train_bookings','hotel_bookings','flight_bookings');
        if (!in_array($bookingTable,$allowedTables,true)) throw new Exception('Invalid booking table.');
        $bookingId=(int)$bookingId; $billId=(int)$billId;
        $query=mysqli_query($this->db,"SELECT offline_bill_id FROM $bookingTable WHERE id='$bookingId' FOR UPDATE");
        if (!$query||mysqli_num_rows($query)!==1) throw new Exception("Booking $bookingId not found in $bookingTable.");
        $before=array();
        foreach (explode(',',(string)mysqli_fetch_assoc($query)['offline_bill_id']) as $id) if ((int)$id>0) $before[(int)$id]=true;
        unset($before[$billId]);
        $safeServiceType=mysqli_real_escape_string($this->db,$serviceType);
        $mappedQuery=mysqli_query($this->db,"SELECT m.bill_offline_id FROM bills_offline_booking_mappings m
            INNER JOIN bills_offline bo ON bo.id=m.bill_offline_id
            WHERE m.service_type='$safeServiceType' AND m.booking_id='$bookingId' AND m.is_active=1
              AND m.bill_offline_id<>'$billId' AND bo.is_deleted=0");
        if (!$mappedQuery) throw new Exception('Unable to read remaining offline Bill mappings: '.mysqli_error($this->db));
        while ($mapped=mysqli_fetch_assoc($mappedQuery)) $before[(int)$mapped['bill_offline_id']]=true;
        $remaining=array_keys($before);
        $value=count($remaining)?implode(',',$remaining):'0';
        $safeValue=mysqli_real_escape_string($this->db,$value);
        if (!mysqli_query($this->db,"UPDATE $bookingTable SET offline_bill_id='$safeValue' WHERE id='$bookingId'")) {
            throw new Exception('Unable to remove offline Bill ID: '.mysqli_error($this->db));
        }
        return $remaining;
    }
    
    private function offlineBillBookingReport()
    {
        $this->checkTaxivaxiAdmin(isset($this->_request['access_token'])?$this->_request['access_token']:'');
        $billId=isset($this->_request['bill_id'])?(int)$this->_request['bill_id']:0;
        if ($billId<=0) return $this->filteredOfflineBillBookingReport();
        try {
            $this->offlineBillMappingTables();
            $billQuery=mysqli_query($this->db,"SELECT bo.id,bo.bill_reference_no,bo.tax_invoice_id,bo.reimbursement_invoice_id,
                    bo.billing_period,bo.status,a.corporate_name,be.entity_name
                FROM bills_offline bo
                LEFT JOIN admins a ON a.id=bo.admin_id
                LEFT JOIN billing_entities be ON be.id=bo.billing_entity_id
                WHERE bo.id='$billId' AND bo.is_deleted=0 LIMIT 1");
            if (!$billQuery||mysqli_num_rows($billQuery)!==1) throw new Exception('Offline bill not found.');
            $bill=mysqli_fetch_assoc($billQuery); $rows=array();
            $serviceConfig=array(
                'Cab'=>array('booking_table'=>'bookings','invoice_table'=>'invoice'),
                'Bus'=>array('booking_table'=>'bus_bookings','invoice_table'=>'bus_invoice'),
                'Train'=>array('booking_table'=>'train_bookings','invoice_table'=>'train_invoice'),
                'Hotel'=>array('booking_table'=>'hotel_bookings','invoice_table'=>'hotel_invoice'),
                'Flight'=>array('booking_table'=>'flight_bookings','invoice_table'=>'flight_invoice')
            );
            foreach ($serviceConfig as $serviceType=>$config) {
                $safeService=mysqli_real_escape_string($this->db,$serviceType);
                $mappingQuery=mysqli_query($this->db,"SELECT id,booking_id,previous_invoice_statuses,created_at
                    FROM bills_offline_booking_mappings
                    WHERE bill_offline_id='$billId' AND service_type='$safeService' AND is_active=1 ORDER BY booking_id");
                if (!$mappingQuery) throw new Exception(mysqli_error($this->db));
                while ($mapping=mysqli_fetch_assoc($mappingQuery)) {
                    $bookingId=(int)$mapping['booking_id']; $bookingTable=$config['booking_table']; $invoiceTable=$config['invoice_table'];
                    $bookingQuery=mysqli_query($this->db,"SELECT offline_bill_id FROM $bookingTable WHERE id='$bookingId' LIMIT 1");
                    $offlineIds=$bookingQuery&&mysqli_num_rows($bookingQuery)?(string)mysqli_fetch_assoc($bookingQuery)['offline_bill_id']:'';
                    $mappingId=(int)$mapping['id'];
                    $invoiceQuery=mysqli_query($this->db,"SELECT i.id,i.status FROM bills_offline_booking_invoice_statuses s
                        INNER JOIN $invoiceTable i ON i.id=s.invoice_id
                        WHERE s.mapping_id='$mappingId' AND i.booking_id='$bookingId' ORDER BY i.id");
                    if (!$invoiceQuery) throw new Exception(mysqli_error($this->db));
                    if (!mysqli_num_rows($invoiceQuery)) {
                        $invoiceQuery=mysqli_query($this->db,"SELECT id,status FROM $invoiceTable WHERE booking_id='$bookingId' ORDER BY id");
                        if (!$invoiceQuery) throw new Exception(mysqli_error($this->db));
                    }
                    $invoiceStatuses=array();
                    while ($invoice=mysqli_fetch_assoc($invoiceQuery)) $invoiceStatuses[]='Invoice #'.(int)$invoice['id'].' = Status '.(int)$invoice['status'];
                    $relatedQuery=mysqli_query($this->db,"SELECT GROUP_CONCAT(DISTINCT CONCAT(bo.bill_reference_no,' (#',bo.id,')') ORDER BY bo.id SEPARATOR ', ') bill_references
                        FROM bills_offline_booking_mappings m INNER JOIN bills_offline bo ON bo.id=m.bill_offline_id
                        WHERE m.service_type='$safeService' AND m.booking_id='$bookingId' AND m.is_active=1 AND bo.is_deleted=0");
                    if (!$relatedQuery) throw new Exception(mysqli_error($this->db));
                    $related=(string)mysqli_fetch_assoc($relatedQuery)['bill_references'];
                    $stageMap=array(0=>'Approval Pending',1=>'Verified / Bill Not Raised',2=>'Sent to Client / Unpaid',3=>'Partially Paid',4=>'Paid',6=>'Bill Raised',7=>'DSC Uploaded');
                    $rows[]=array('corporate_name'=>$bill['corporate_name'],'entity_name'=>$bill['entity_name'],
                        'bill_stage'=>isset($stageMap[(int)$bill['status']])?$stageMap[(int)$bill['status']]:'Status '.$bill['status'],
                        'tax_invoice_id'=>$bill['tax_invoice_id'],'reimbursement_invoice_id'=>$bill['reimbursement_invoice_id'],
                        'service_type'=>$serviceType,'booking_id'=>$bookingId,'offline_bill_ids'=>$offlineIds,
                        'active_bills'=>$related,'invoice_statuses'=>implode(', ',$invoiceStatuses),
                        'previous_invoice_statuses'=>json_decode($mapping['previous_invoice_statuses'],true),'mapped_at'=>$mapping['created_at']);
                }
            }
            $this->response($this->json(array('success'=>'1','error'=>'','response'=>array('bill'=>$bill,'rows'=>$rows))),200);
        } catch (Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }
    
    private function clientLedgerUnbilledInvoiceSql($start, $end)
    {
        $services = $this->clientLedgerBookingServices();
        $queries = array();
        foreach ($services as $service) {
            list($serviceType,$mappingService,$bookingTable,$invoiceTable,$serviceDateColumn,$assignDateColumn,$amountExpression)=$service;
            $queries[]="SELECT b.admin_id,be.id billing_entity_id,'$serviceType' service_type,
                    b.id booking_id,b.reference_no booking_reference,i.id invoice_id,
                    DATE(b.$serviceDateColumn) service_date,DATE(b.$assignDateColumn) assign_date,
                    ($amountExpression) amount
                FROM $bookingTable b
                INNER JOIN billing_entities be ON be.admin_id=b.admin_id AND be.entity_name=b.billing_entity AND be.is_deleted=0
                INNER JOIN $invoiceTable i ON i.booking_id=b.id
                WHERE b.is_deleted=0 AND b.$assignDateColumn>='$start' AND b.$assignDateColumn<'$end'
                  AND (
                      i.status IN (1,2,6,7)
                      OR (
                          EXISTS (
                              SELECT 1 FROM bills_offline system_status_bill
                              WHERE system_status_bill.id=CAST(TRIM(b.offline_bill_id) AS UNSIGNED)
                                AND system_status_bill.system_generated=1
                          )
                          AND i.id=(SELECT MAX(system_invoice.id) FROM $invoiceTable system_invoice
                              WHERE system_invoice.booking_id=b.id)
                      )
                  )
                  AND NOT EXISTS (SELECT 1 FROM $invoiceTable newer_invoice
                      WHERE newer_invoice.booking_id=b.id AND newer_invoice.status IN (1,2,6,7) AND newer_invoice.id>i.id)
                  AND (
                      b.offline_bill_id IS NULL
                      OR TRIM(b.offline_bill_id)=''
                      OR TRIM(b.offline_bill_id)='0'
                      OR EXISTS (
                          SELECT 1 FROM bills_offline bo
                          WHERE bo.id=CAST(TRIM(b.offline_bill_id) AS UNSIGNED)
                            AND bo.system_generated=1
                      )
                  )";
        }
        return implode(" UNION ALL ",$queries);
    }

    
    private function ensureOpeningBalanceLogTable()
    {
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS bill_offline_opening_balance_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ledger_id BIGINT UNSIGNED NOT NULL,
            admin_id BIGINT UNSIGNED NOT NULL,
            billing_entity_id BIGINT UNSIGNED NOT NULL,
            financial_year SMALLINT UNSIGNED NOT NULL,
            action VARCHAR(50) NOT NULL,
            source VARCHAR(50) NOT NULL DEFAULT 'opening_balance',
            source_id BIGINT UNSIGNED NULL,
            opening_balance_before DECIMAL(15,2) NOT NULL DEFAULT 0,
            opening_balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
            closing_balance_before DECIMAL(15,2) NOT NULL DEFAULT 0,
            closing_balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
            comment TEXT NULL,
            details LONGTEXT NULL,
            performed_by BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_opening_ledger (ledger_id,created_at),
            KEY idx_opening_client_entity (admin_id,billing_entity_id,financial_year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new Exception("Unable to prepare opening balance audit logs: " . mysqli_error($this->db));
        }
    }

    private function logOpeningBalanceAction($ledger, $action, $source, $source_id, $opening_before, $opening_after, $closing_before, $closing_after, $comment, $details, $performed_by)
    {
        $this->ensureOpeningBalanceLogTable();
        $action = mysqli_real_escape_string($this->db, $action);
        $source = mysqli_real_escape_string($this->db, $source);
        $comment = mysqli_real_escape_string($this->db, trim((string) $comment));
        $details = mysqli_real_escape_string($this->db, json_encode($details));
        $source_id = $source_id ? (int) $source_id : 'NULL';
        $query = "INSERT INTO bill_offline_opening_balance_logs
            (ledger_id,admin_id,billing_entity_id,financial_year,action,source,source_id,
             opening_balance_before,opening_balance_after,closing_balance_before,closing_balance_after,
             comment,details,performed_by)
            VALUES ('".(int)$ledger['id']."','".(int)$ledger['admin_id']."','".(int)$ledger['billing_entity_id']."','".(int)$ledger['selected_year']."',
             '$action','$source',$source_id,'".round((float)$opening_before,2)."','".round((float)$opening_after,2)."',
             '".round((float)$closing_before,2)."','".round((float)$closing_after,2)."','$comment','$details','".(int)$performed_by."')";
        if (!mysqli_query($this->db, $query)) throw new Exception("Unable to save opening balance audit log: " . mysqli_error($this->db));
    }
    
    private function getopeningbalancelogs()
    {
        $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
        $ledger_id = isset($this->_request['id']) ? (int) $this->_request['id'] : 0;
        if ($ledger_id <= 0) $this->response($this->json(array('success'=>'0','error'=>'A valid opening balance ledger is required.')),200);
        try {
            $this->ensureOpeningBalanceLogTable();
            $sql = mysqli_query($this->db, "SELECT l.*,COALESCE(a.username,CONCAT('Admin #',l.performed_by)) performed_by_name
                FROM bill_offline_opening_balance_logs l
                LEFT JOIN taxivaxi_admins a ON a.id=l.performed_by
                WHERE l.ledger_id='$ledger_id' ORDER BY l.created_at DESC,l.id DESC");
            if (!$sql) throw new Exception("Unable to load opening balance audit logs: ".mysqli_error($this->db));
            $rows=array(); while($row=mysqli_fetch_assoc($sql)){$row['details']=json_decode($row['details'],true);$rows[]=$row;}
            $this->response($this->json(array('success'=>'1','response'=>$rows)),200);
        } catch(Exception $e) {$this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);}
    }
    
    private function clientReceiptAdjustmentExpressions($prefix='')
    {
        $expressions=array();
        foreach(array(
            'other'=>'other_amount',
            'advance_tds'=>'advance_tds','advance_other'=>'advance_other',
            'on_account_tds'=>'on_account_tds','on_account_other'=>'on_account_other',
            'opening_tds'=>'opening_balance_tds','opening_other'=>'opening_balance_other'
        ) as $key=>$column){
            $check=mysqli_query($this->db,"SHOW COLUMNS FROM client_receipts LIKE '$column'");
            if(!$check)throw new Exception('Unable to verify receipt adjustment fields: '.mysqli_error($this->db));
            $expressions[$key]=mysqli_num_rows($check)?'COALESCE('.$prefix.$column.',0)':'0';
        }
        return $expressions;
    }
    
    private function ensureOfflineBillDscFilesTable()
    {
        $sql="CREATE TABLE IF NOT EXISTS bills_offline_dsc_files (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            bill_offline_id INT NOT NULL,
            generate_log_id INT NOT NULL,
            invoice_copy VARCHAR(1000) NULL,
            dsc_copy VARCHAR(1000) NOT NULL,
            original_name VARCHAR(255) NULL,
            remark VARCHAR(500) NULL,
            uploaded_by INT NOT NULL,
            uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_bill_generate_log (bill_offline_id,generate_log_id),
            KEY idx_dsc_bill (bill_offline_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        if(!mysqli_query($this->db,$sql))throw new Exception('Unable to prepare multiple DSC storage: '.mysqli_error($this->db));
    }
    
    private function dscUploadInvoices()
    {
        $tokenId=isset($this->_request['access_token'])?$this->_request['access_token']:'';
        $billId=isset($this->_request['bill_id'])?(int)$this->_request['bill_id']:0;
        $this->checkTaxivaxiAdmin($tokenId);

        try {
            if($billId<=0)throw new Exception('Valid Bill ID is required.');
            $this->ensureOfflineBillDscFilesTable();
            $billQuery=mysqli_query($this->db,"SELECT id,bill_reference_no,status FROM bills_offline WHERE id='$billId' AND is_deleted=0 LIMIT 1");
            if(!$billQuery||mysqli_num_rows($billQuery)!==1)throw new Exception('Bill not found.');
            $bill=mysqli_fetch_assoc($billQuery);

            $query=mysqli_query($this->db,"SELECT gl.id generate_log_id,gl.voucher,gl.service_type,gl.booking_id,
                    df.dsc_copy,df.original_name,df.uploaded_at
                FROM bills_offline_generate_log gl
                LEFT JOIN bills_offline_dsc_files df
                    ON df.bill_offline_id=gl.bill_offline_id AND df.generate_log_id=gl.id
                WHERE gl.bill_offline_id='$billId'
                ORDER BY gl.id");
            if(!$query)throw new Exception('Unable to load generated invoices: '.mysqli_error($this->db));

            $rows=array();
            while($row=mysqli_fetch_assoc($query))$rows[]=$row;
            if(!count($rows))throw new Exception('No generated invoice files were found for this bill. Please generate the bill first.');

            $this->response($this->json(array('success'=>'1','error'=>'','response'=>array('bill'=>$bill,'invoices'=>$rows))),200);
        } catch(Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }
    
    private function createDscInvoiceZip($dscFiles,$billId,$billReference)
    {
        if(!class_exists('ZipArchive'))throw new Exception('PHP ZIP extension is required to send DSC invoices.');
        if(!is_array($dscFiles)||!count($dscFiles))throw new Exception('No DSC files are available for ZIP creation.');

        $safeReference=preg_replace('/[^A-Za-z0-9_-]+/','_',trim((string)$billReference));
        if($safeReference==='')$safeReference='bill_'.$billId;
        $zipPath=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR
            .'DSC_Invoices_'.$safeReference.'_'.(int)$billId.'_'.date('YmdHis').'_'.mt_rand(1000,9999).'.zip';

        $zip=new ZipArchive();
        if($zip->open($zipPath,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)
            throw new Exception('Unable to create DSC invoice ZIP file.');

        $usedNames=array();$added=0;
        foreach($dscFiles as $index=>$fileUrl){
            $fileUrl=trim((string)$fileUrl);
            if($fileUrl==='')continue;
            $content=@file_get_contents($fileUrl);
            if($content===false){$zip->close();@unlink($zipPath);throw new Exception('Unable to download DSC invoice '.($index+1).' for ZIP creation.');}

            $urlPath=parse_url($fileUrl,PHP_URL_PATH);
            $originalName=basename($urlPath?$urlPath:$fileUrl);
            $originalName=preg_replace('/[^A-Za-z0-9._-]+/','_',$originalName);
            if($originalName===''||$originalName==='.')$originalName='DSC_Invoice_'.($index+1).'.pdf';
            $entryName=$originalName;$suffix=2;
            while(isset($usedNames[strtolower($entryName)])){
                $extension=pathinfo($originalName,PATHINFO_EXTENSION);
                $base=pathinfo($originalName,PATHINFO_FILENAME);
                $entryName=$base.'_'.$suffix.($extension!==''?'.'.$extension:'');$suffix++;
            }
            $usedNames[strtolower($entryName)]=true;
            if(!$zip->addFromString($entryName,$content)){$zip->close();@unlink($zipPath);throw new Exception('Unable to add a DSC invoice to ZIP.');}
            $added++;
        }
        $zip->close();
        if(!$added||!is_file($zipPath)||filesize($zipPath)<=0){@unlink($zipPath);throw new Exception('DSC invoice ZIP file is empty.');}
        return $zipPath;
    }
    
    private function filteredOfflineBillBookingReport()
    {
        try {
        $clientId=isset($this->_request['client_id'])?(int)$this->_request['client_id']:0;
        $category=isset($this->_request['category'])?trim((string)$this->_request['category']):'all';
        $from=isset($this->_request['from_date'])?trim((string)$this->_request['from_date']):'';
        $to=isset($this->_request['to_date'])?trim((string)$this->_request['to_date']):'';
        $allowed=array('all','unbilled_not_sent','unbilled_sent','verified_not_raised','bills_raised','closing_balance');
        if(!in_array($category,$allowed,true))throw new Exception('Valid report status is required.');
        if(!$from||!$to||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$from)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$to)||$from>$to)
            throw new Exception('Valid From Date and To Date are required.');

        $safeFrom=mysqli_real_escape_string($this->db,$from);
        $safeTo=mysqli_real_escape_string($this->db,$to);
        $clientCondition=$clientId?" AND source.admin_id='$clientId'":'';
        $rows=array();
        $services=$this->clientLedgerBookingServices();

        if(in_array($category,array('all','closing_balance','unbilled_not_sent'),true)){
            $parts=array();
            foreach($services as $service){
                list($display,$mapping,$bookingTable,$invoiceTable,$serviceDate,$assignDate,$amountExpression)=$service;
                $filterDate=in_array($display,array('Taxi','Hotel'),true)?$serviceDate:$assignDate;
                $parts[]="SELECT b.admin_id,be.id billing_entity_id,a.corporate_name,be.entity_name,
                        '$display' service_type,b.id booking_id,b.reference_no booking_reference,
                        DATE(b.$filterDate) report_date,DATE(b.$serviceDate) service_date,DATE(b.$assignDate) assign_date,
                        ($amountExpression) amount,CAST(i.id AS CHAR) invoice_ids,
                        CONCAT('Invoice #',i.id,' = Status ',i.status) invoice_statuses
                    FROM $bookingTable b INNER JOIN admins a ON a.id=b.admin_id
                    INNER JOIN billing_entities be ON be.admin_id=b.admin_id AND be.entity_name=b.billing_entity AND be.is_deleted=0
                    INNER JOIN $invoiceTable i ON i.booking_id=b.id
                    WHERE  b.is_deleted=0 AND DATE(b.$filterDate)>='$safeFrom' AND DATE(b.$filterDate)<='$safeTo'
                      AND (
                          i.status IN (1,2,6,7)
                          OR (
                              EXISTS (
                                  SELECT 1 FROM bills_offline system_status_bill
                                  WHERE system_status_bill.id=CAST(TRIM(b.offline_bill_id) AS UNSIGNED)
                                    AND system_status_bill.system_generated=1
                              )
                              AND i.id=(SELECT MAX(system_invoice.id) FROM $invoiceTable system_invoice
                                  WHERE system_invoice.booking_id=b.id)
                          )
                      )
                      AND NOT EXISTS (SELECT 1 FROM $invoiceTable newer_invoice
                          WHERE newer_invoice.booking_id=b.id AND newer_invoice.status IN (1,2,6,7) AND newer_invoice.id>i.id)
                      AND (
                          b.offline_bill_id IS NULL
                          OR TRIM(b.offline_bill_id)=''
                          OR TRIM(b.offline_bill_id)='0'
                          OR EXISTS (
                              SELECT 1 FROM bills_offline bo
                              WHERE bo.id=CAST(TRIM(b.offline_bill_id) AS UNSIGNED)
                                AND bo.system_generated=1
                          )
                      )
                    ";
            }
            $query=mysqli_query($this->db,"SELECT source.* FROM (".implode(' UNION ALL ',$parts).") source WHERE 1 $clientCondition ORDER BY report_date DESC,booking_id DESC");
            if(!$query)throw new Exception('Unable to load unbilled bookings: '.mysqli_error($this->db));
            while($row=mysqli_fetch_assoc($query)){
                $row=array_merge($row,array('ledger_category'=>'unbilled_not_sent','bill_stage'=>'Unbilled Not Sent to Client','bill_id'=>0,
                    'bill_reference_no'=>'','tax_invoice_id'=>'','reimbursement_invoice_id'=>'','billing_period'=>'','mapped_at'=>''));
                $rows[]=$row;
            }
        }

        if($category!=='unbilled_not_sent'){
            $billCategory="CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN 'bills_raised' WHEN bo.status=1 THEN 'verified_not_raised' ELSE 'unbilled_sent' END";
            $stage="CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN 'Bills Raised' WHEN bo.status=1 THEN 'Verified - Bill Not Raised' ELSE 'Unbilled Sent to Client' END";
            $mappedParts=array();
            foreach($services as $service){
                list($display,$mapping,$bookingTable,$invoiceTable,$serviceDate,$assignDate,$amountExpression)=$service;
                $filterDate=in_array($display,array('Taxi','Hotel'),true)?$serviceDate:$assignDate;
                $safeMapping=mysqli_real_escape_string($this->db,$mapping);
                $mappedAmountExpression=str_replace('i.','amount_invoice.',$amountExpression);
                $mappedParts[]="SELECT bo.admin_id,bo.billing_entity_id,a.corporate_name,be.entity_name,bo.id bill_id,
                        bo.bill_reference_no,bo.tax_invoice_id,bo.reimbursement_invoice_id,bo.billing_period,bo.status,
                        $billCategory ledger_category,$stage bill_stage,'$display' service_type,
                        b.id booking_id,b.reference_no booking_reference,DATE(b.$serviceDate) service_date,DATE(b.$assignDate) assign_date,
                        CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN DATE(COALESCE(bo.bill_date,bo.created)) ELSE DATE(b.$filterDate) END report_date,
                        COALESCE(($mappedAmountExpression),0) amount,GROUP_CONCAT(DISTINCT i.id ORDER BY i.id) invoice_ids,
                        GROUP_CONCAT(DISTINCT CONCAT('Invoice #',i.id,' = Status ',i.status) ORDER BY i.id SEPARATOR ', ') invoice_statuses,
                        MIN(m.created_at) mapped_at
                    FROM bills_offline bo INNER JOIN admins a ON a.id=bo.admin_id
                    LEFT JOIN billing_entities be ON be.id=bo.billing_entity_id
                    INNER JOIN bills_offline_booking_mappings m ON m.bill_offline_id=bo.id AND m.service_type='$safeMapping' AND m.is_active=1
                    INNER JOIN $bookingTable b ON b.id=m.booking_id
                    LEFT JOIN $invoiceTable i ON i.booking_id=b.id
                    LEFT JOIN $invoiceTable amount_invoice ON amount_invoice.id=(
                        SELECT MAX(latest_amount_invoice.id) FROM $invoiceTable latest_amount_invoice
                        WHERE latest_amount_invoice.booking_id=b.id)
                    WHERE bo.is_deleted=0 AND bo.system_generated=0
                    GROUP BY bo.id,a.corporate_name,be.entity_name,b.id,b.reference_no,b.$serviceDate,b.$assignDate";
            }
            $categoryCondition='';
            if(!in_array($category,array('all','closing_balance'),true)){
                $safeCategory=mysqli_real_escape_string($this->db,$category);
                $categoryCondition=" AND source.ledger_category='$safeCategory'";
            }
            $query=mysqli_query($this->db,"SELECT source.* FROM (".implode(' UNION ALL ',$mappedParts).") source
                WHERE source.report_date>='$safeFrom' AND source.report_date<='$safeTo' $clientCondition $categoryCondition
                ORDER BY source.report_date DESC,source.bill_id DESC,source.booking_id DESC");
            if(!$query)throw new Exception('Unable to load mapped bill bookings: '.mysqli_error($this->db));
            while($row=mysqli_fetch_assoc($query))$rows[]=$row;
        }

        $total=0;foreach($rows as $row)$total+=(float)$row['amount'];
        $this->response($this->json(array('success'=>'1','error'=>'','response'=>array(
            'bill'=>null,'rows'=>$rows,'filters'=>array('client_id'=>$clientId,'category'=>$category,'from_date'=>$from,'to_date'=>$to),
            'summary'=>array('row_count'=>count($rows),'total_amount'=>$total)
        ))),200);
        } catch(Exception $e) {
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }
    
    
    private function reconcileofflinebillbookings()
    {
        // This is a full financial-year reconciliation and can take longer
        // than a normal API request. Continue even if Postman/proxy disconnects.
        @set_time_limit(0);
        ignore_user_abort(true);

        $performedBy=$this->checkTaxivaxiAdmin(isset($this->_request['access_token'])?$this->_request['access_token']:'');
        $fromDate='2026-04-01';
        $processLockName='reconcile_offline_bill_bookings_2026';
        $safeProcessLockName=mysqli_real_escape_string($this->db,$processLockName);
        $processLockAcquired=false;

        try {
            // Prevent two admins/Postman requests from running this full job
            // simultaneously. The lock is connection-scoped and is also
            // released automatically if PHP/database connection terminates.
            $processLockQuery=mysqli_query($this->db,"SELECT GET_LOCK('$safeProcessLockName',0) acquired");
            if (!$processLockQuery) throw new Exception('Unable to check reconciliation process lock: '.mysqli_error($this->db));
            $processLockAcquired=(int)mysqli_fetch_assoc($processLockQuery)['acquired']===1;
            if (!$processLockAcquired) {
                $this->response($this->json(array(
                    'success'=>'0',
                    'error'=>'Offline bill reconciliation is already running. Please wait for the current process to finish.'
                )),409);
            }

            $this->offlineBillMappingTables();

            $billQuery=mysqli_query($this->db,"SELECT b.id,b.bill_reference_no,b.admin_id,b.status,b.bill_data,
                    b.taxi_booking_ids,b.bus_booking_ids,b.train_booking_ids,b.hotel_booking_ids,b.flight_booking_ids
                FROM bills_offline b
                WHERE b.is_deleted=0 AND COALESCE(b.system_generated,0)=0 AND b.admin_id<>1 AND b.id > 4200 and b.id <= 4300 
                  AND b.created>='$fromDate 00:00:00'
                  AND b.created<DATE_ADD(CURDATE(),INTERVAL 1 DAY)
                  AND b.bill_data IS NOT NULL AND TRIM(b.bill_data)<>''
                ORDER BY b.id ASC");
            if (!$billQuery) throw new Exception('Unable to load offline bills: '.mysqli_error($this->db));

            $serviceConfig=array(
                'Cab'=>array('booking_table'=>'bookings','invoice_table'=>'invoice','ids_field'=>'taxi_booking_ids'),
                'Bus'=>array('booking_table'=>'bus_bookings','invoice_table'=>'bus_invoice','ids_field'=>'bus_booking_ids'),
                'Train'=>array('booking_table'=>'train_bookings','invoice_table'=>'train_invoice','ids_field'=>'train_booking_ids'),
                'Hotel'=>array('booking_table'=>'hotel_bookings','invoice_table'=>'hotel_invoice','ids_field'=>'hotel_booking_ids'),
                'Flight'=>array('booking_table'=>'flight_bookings','invoice_table'=>'flight_invoice','ids_field'=>'flight_booking_ids')
            );
            $responseRows=array(); $updatedBills=array(); $failedBills=array();
            $totals=array('bills_checked'=>0,'bills_updated'=>0,'bookings_found'=>0,'bookings_mapped'=>0,'errors'=>0);

            while ($bill=mysqli_fetch_assoc($billQuery)) {
                $totals['bills_checked']++;
                $invoiceStatus=$this->offlineBillInvoiceStatus($bill['status']);
                $result=array('bill_id'=>(int)$bill['id'],'bill_reference_no'=>$bill['bill_reference_no'],
                    'bill_status'=>(int)$bill['status'],'invoice_status'=>$invoiceStatus,
                    'bill_data'=>$bill['bill_data'],'status'=>'pending',
                    'service_booking_ids'=>array(),'bookings'=>array(),'errors'=>array());
                try {
                    $sheetRows=$this->readOfflineBillBookingSheet($bill['bill_data']);
                    $seen=array(); $idsByService=array(); $mappedCount=0;
                    foreach ($serviceConfig as $serviceType=>$config) $idsByService[$serviceType]=array();
                    mysqli_begin_transaction($this->db);

                    // Serialize this bill against normal billing actions and
                    // re-read its latest status inside the transaction.
                    $lockedBillQuery=mysqli_query($this->db,"SELECT status FROM bills_offline
                        WHERE id='".(int)$bill['id']."' AND is_deleted=0 FOR UPDATE");
                    if (!$lockedBillQuery||mysqli_num_rows($lockedBillQuery)!==1) {
                        throw new Exception('Offline bill no longer exists or was deleted while reconciliation was running.');
                    }
                    $bill['status']=(int)mysqli_fetch_assoc($lockedBillQuery)['status'];
                    $invoiceStatus=$this->offlineBillInvoiceStatus($bill['status']);
                    $result['bill_status']=$bill['status'];
                    $result['invoice_status']=$invoiceStatus;

                    foreach ($sheetRows as $sheetRow) {
                        $serviceType=$this->normalizeOfflineBillService($sheetRow['service_type']);
                        $bookingId=(int)preg_replace('/\D/','',(string)$sheetRow['booking_id']);
                        if ($bookingId<=0||!isset($serviceConfig[$serviceType])) {
                            $result['errors'][]='Skipped row '.$sheetRow['row'].': invalid Booking ID or Usage Type.';
                            continue;
                        }
                        $key=$serviceType.'|'.$bookingId;
                        if (isset($seen[$key])) continue;
                        $seen[$key]=true; $totals['bookings_found']++;
                        $config=$serviceConfig[$serviceType]; $bookingTable=$config['booking_table']; $invoiceTable=$config['invoice_table'];
                        $bookingQuery=mysqli_query($this->db,"SELECT id,admin_id,offline_bill_id FROM $bookingTable WHERE id='$bookingId' LIMIT 1");
                        if (!$bookingQuery||mysqli_num_rows($bookingQuery)!==1) {
                            $result['errors'][]="$serviceType booking #$bookingId was not found."; continue;
                        }
                        $booking=mysqli_fetch_assoc($bookingQuery);
                        if ((int)$booking['admin_id']!==(int)$bill['admin_id']) {
                            $result['errors'][]="$serviceType booking #$bookingId belongs to another client."; continue;
                        }
                        $invoiceQuery=mysqli_query($this->db,"SELECT id,status FROM $invoiceTable WHERE booking_id='$bookingId' ORDER BY id FOR UPDATE");
                        if (!$invoiceQuery||mysqli_num_rows($invoiceQuery)===0) {
                            $result['errors'][]="No $serviceType invoice was found for booking #$bookingId."; continue;
                        }
                        $previousStatuses=array();
                        while ($invoice=mysqli_fetch_assoc($invoiceQuery)) $previousStatuses[(int)$invoice['id']]=(int)$invoice['status'];
                        $result['bookings'][]=array('service_type'=>$serviceType,'booking_id'=>$bookingId,
                            'previous_invoice_statuses'=>$previousStatuses,'new_invoice_status'=>$invoiceStatus);
                        $idsByService[$serviceType][$bookingId]=true;

                        $this->appendOfflineBillId($bookingTable,$serviceType,$bookingId,(int)$bill['id']);
                        if (!mysqli_query($this->db,"UPDATE $invoiceTable SET previous_status=status,status='$invoiceStatus' WHERE booking_id='$bookingId'")) {
                            throw new Exception("Unable to update $serviceType invoice status: ".mysqli_error($this->db));
                        }
                        $safeService=mysqli_real_escape_string($this->db,$serviceType);
                        $statusesJson=mysqli_real_escape_string($this->db,json_encode($previousStatuses));
                        $mapping=mysqli_query($this->db,"INSERT INTO bills_offline_booking_mappings
                            (bill_offline_id,service_type,booking_id,previous_invoice_statuses,is_active,created_by)
                            VALUES('".(int)$bill['id']."','$safeService','$bookingId','$statusesJson',1,'".(int)$performedBy."')
                            ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),is_active=1,removed_by=NULL,removed_at=NULL");
                        if (!$mapping) throw new Exception('Unable to save booking mapping: '.mysqli_error($this->db));
                        $mappingId=(int)mysqli_insert_id($this->db);
                        foreach ($previousStatuses as $invoiceId=>$previousStatus) {
                            if (!mysqli_query($this->db,"INSERT IGNORE INTO bills_offline_booking_invoice_statuses
                                (mapping_id,invoice_id,previous_status) VALUES('$mappingId','".(int)$invoiceId."','".(int)$previousStatus."')")) {
                                throw new Exception('Unable to save invoice status history: '.mysqli_error($this->db));
                            }
                        }
                        $mappedCount++;
                    }

                    if (!count($result['bookings'])) throw new Exception('No valid booking and service rows were found in Bill Data.');
                    $updates=array();
                    foreach ($serviceConfig as $serviceType=>$config) {
                        $existing=array();
                        foreach (explode(',',(string)$bill[$config['ids_field']]) as $id) if ((int)$id>0) $existing[(int)$id]=true;
                        foreach (array_keys($idsByService[$serviceType]) as $id) $existing[$id]=true;
                        $safeIds=mysqli_real_escape_string($this->db,implode(',',array_keys($existing)));
                        $updates[]=$config['ids_field']."='$safeIds'";
                        $result['service_booking_ids'][$config['ids_field']]=array_values(array_map('intval',array_keys($existing)));
                    }
                    $updates[]='is_bill_id_updated=1';
                    if (!mysqli_query($this->db,"UPDATE bills_offline SET ".implode(',',$updates)." WHERE id='".(int)$bill['id']."'")) {
                        throw new Exception('Unable to update service-wise Bill IDs: '.mysqli_error($this->db));
                    }
                    mysqli_commit($this->db);
                    $totals['bookings_mapped']+=$mappedCount;
                    $result['status']='updated'; $totals['bills_updated']++;
                    $updatedBills[]=array(
                        'bill_id'=>(int)$bill['id'],
                        'bill_reference_no'=>$bill['bill_reference_no'],
                        'bookings_updated'=>$mappedCount,
                        'service_booking_ids'=>$result['service_booking_ids']
                    );
                } catch (Throwable $billException) {
                    mysqli_rollback($this->db);
                    $result['status']='error'; $result['errors'][]=$billException->getMessage(); $totals['errors']++;
                    $failedBills[]=array(
                        'bill_id'=>(int)$bill['id'],
                        'bill_reference_no'=>$bill['bill_reference_no'],
                        'error'=>$billException->getMessage()
                    );
                }
                $responseRows[]=$result;
            }

            mysqli_query($this->db,"SELECT RELEASE_LOCK('$safeProcessLockName')");
            $processLockAcquired=false;
            $this->response($this->json(array('success'=>'1','error'=>'','message'=>'All eligible offline bill bookings were processed.',
                'response'=>array(
                    'from_date'=>$fromDate,
                    'totals'=>$totals,
                    'updated_bills'=>$updatedBills,
                    'failed_bills'=>$failedBills,
                    'bills'=>$responseRows
                ))),200);
        } catch (Throwable $e) {
            if ($processLockAcquired) mysqli_query($this->db,"SELECT RELEASE_LOCK('$safeProcessLockName')");
            $this->response($this->json(array('success'=>'0','error'=>$e->getMessage())),200);
        }
    }

    private function normalizeOfflineBillService($value)
    {
        $value=strtolower(trim((string)$value));
        $aliases=array('cab'=>'Cab','taxi'=>'Cab','bus'=>'Bus','train'=>'Train','hotel'=>'Hotel','flight'=>'Flight','air'=>'Flight');
        return isset($aliases[$value])?$aliases[$value]:'';
    }

    private function offlineBillInvoiceStatus($billStatus)
    {
        $billStatus=(int)$billStatus;

        // bills_offline status 4 means fully paid.
        if ($billStatus===4) return 5;

        // These statuses mean the final bill has been raised. Status 3 is a
        // partially paid bill, so the service invoice remains in billed state.
        if (in_array($billStatus,array(2,3,6,7,11),true)) return 4;

        // Verified by client/Taxivaxi, but the final bill is not raised yet.
        if ($billStatus===1) return 10;

        // Approval pending / billing sheet sent (including statuses 0 and 21).
        return 9;
    }

    private function readOfflineBillBookingSheet($source)
    {
        $source=trim((string)$source); $temporaryFile='';
        if ($source==='') throw new Exception('Bill data file is empty.');
        if (preg_match('#^https?://#i',$source)) {
            $temporaryFile=tempnam(sys_get_temp_dir(),'bill_reconcile_');
            if ($temporaryFile===false) throw new Exception('Unable to prepare a temporary billing file.');
            $handle=fopen($temporaryFile,'wb');
            $curl=curl_init($source);
            curl_setopt_array($curl,array(CURLOPT_FILE=>$handle,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>3,
                CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>60,CURLOPT_FAILONERROR=>true,CURLOPT_USERAGENT=>'CoTrav Billing Reconciliation'));
            $downloaded=curl_exec($curl); $downloadError=curl_error($curl); curl_close($curl); fclose($handle);
            if (!$downloaded||filesize($temporaryFile)===0) { @unlink($temporaryFile); throw new Exception('Unable to download Bill Data: '.$downloadError); }
            if (filesize($temporaryFile)>25*1024*1024) { @unlink($temporaryFile); throw new Exception('Bill Data exceeds the 25 MB reconciliation limit.'); }
            $path=$temporaryFile;
        } else {
            $path=$source;
            if (!is_file($path)) throw new Exception('Bill Data is not a readable URL or local file.');
        }
        try {
            if (!class_exists('PHPExcel_IOFactory')) require_once dirname(__DIR__,3).'/vendor/autoload.php';
            $reader=PHPExcel_IOFactory::createReaderForFile($path); $reader->setReadDataOnly(true); $workbook=$reader->load($path);
            $rows=array();
            for ($sheetIndex=0;$sheetIndex<$workbook->getSheetCount();$sheetIndex++) {
                $sheet=$workbook->getSheet($sheetIndex); $usageColumn='C';
                foreach (array('C','D') as $column) {
                    $header=strtolower(preg_replace('/[^a-z0-9]/i','',(string)$sheet->getCell($column.'1')->getFormattedValue()));
                    if ($header==='usagetype') { $usageColumn=$column; break; }
                }
                for ($row=2;$row<=$sheet->getHighestRow();$row++) {
                    $bookingId=trim((string)$sheet->getCell('B'.$row)->getFormattedValue());
                    $service=trim((string)$sheet->getCell($usageColumn.$row)->getFormattedValue());
                    if ($bookingId!==''||$service!=='') $rows[]=array('booking_id'=>$bookingId,'service_type'=>$service,'row'=>$sheet->getTitle().'!'.$row);
                }
            }
            if (!count($rows)) throw new Exception('No billing rows found. Expected Booking ID in column B and Usage Type in column C or D.');
            return $rows;
        } finally {
            if ($temporaryFile!==''&&is_file($temporaryFile)) @unlink($temporaryFile);
        }
    }
    
    private function clientLedgerBookingServices()
    {
        return array(
            /* Keep these booking-level debit calculations in sync with
             * REPORTS::getBillingReport().  Using invoice.sub_total for every
             * service made the client ledger disagree with the billing report
             * (most visibly for DexIT hotels and for cab bookings). */
            array('Taxi','Cab','bookings','invoice','pickup_datetime','assign_date',
                "CASE WHEN b.admin_id=56 THEN ROUND(
                        CASE WHEN COALESCE(i.sub_total,0)>0 THEN i.sub_total ELSE COALESCE(i.total_ex_tax,0) END
                        *1.207848,2)
                    ELSE COALESCE(i.base_rate,0)+COALESCE(i.extra_hours_charge,0)+COALESCE(i.extra_kms_charge,0)
                    +CASE WHEN COALESCE(b.extra_driver_allowance,0)>0
                        THEN COALESCE(b.extra_driver_allowance,0)*COALESCE(i.hours_done,0)
                        ELSE COALESCE(i.driver,0) END
                    +COALESCE(i.extras,0)+COALESCE(i.taxivaxi_tax_charge,0)+COALESCE(i.tax,0) END"),
            array('Bus','Bus','bus_bookings','bus_invoice','pickup_datetime_taxivaxi','taxivaxi_assign_time',
                "CASE WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN COALESCE(i.total,0)+COALESCE(i.taxivaxi_charge,0)
                    ELSE COALESCE(i.sub_total,0) END"),
            array('Train','Train','train_bookings','train_invoice','pickup_datetime_taxivaxi','taxivaxi_assign_time',
                "CASE WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN
                        CASE WHEN COALESCE(i.is_cancelled,0)=1
                            THEN COALESCE(i.cancellation_charge,0)+COALESCE(i.surcharge,0)+COALESCE(i.taxivaxi_charge,0)
                            ELSE COALESCE(i.total,0)+COALESCE(i.taxivaxi_charge,0) END
                    ELSE COALESCE(i.sub_total,0) END"),
            array('Hotel','Hotel','hotel_bookings','hotel_invoice','arrival_datetime','taxivaxi_assign_time',
                "CASE
                    WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total_ex_tax,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN COALESCE(i.total_ex_tax,0)+COALESCE(i.taxivaxi_charge,0)
                    /* DexIT's report defines Total Client Price without room
                     * tax.  In hotel_invoice that is the portal subtotal less
                     * tax_on_room (2301 - 324 = 1977 for TVDEXITHTL116983). */
                    WHEN b.admin_id=89 THEN GREATEST(COALESCE(i.sub_total,0)-COALESCE(i.tax_on_room,0),0)
                    ELSE COALESCE(i.sub_total,0) END"),
            array('Flight','Flight','flight_bookings','flight_invoice','departure_datetime_taxivaxi','taxivaxi_assign_time',
                "CASE WHEN b.admin_id=56 THEN ROUND((COALESCE(i.total,0)-COALESCE(i.gst_k3,0))*1.207848,2)
                    ELSE COALESCE(i.sub_total,0) END")
        );
    }
}
