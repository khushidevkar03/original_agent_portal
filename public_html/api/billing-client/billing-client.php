<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
error_reporting(E_ERROR | E_PARSE);

require_once("../db.php");
require_once("../Rest.inc.php");

/**
 * Read-only billing API for the corporate/client portal.
 *
 * Security rule: the client ID is always resolved from access_token through
 * admins_access_tokens -> admin_logins. No endpoint accepts admin_id/client_id.
 */
class BillingClient extends REST
{
    private $db;
    private $admin = null;

    public function __construct()
    {
        parent::__construct();
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD, DB);
        if ($this->db) mysqli_set_charset($this->db, "utf8mb4");
    }

    public function __destruct()
    {
        if ($this->db) mysqli_close($this->db);
    }

    private function out($data, $status = 200)
    {
        $this->response(json_encode($data), $status);
    }

    private function ok($response)
    {
        $this->out(array("success"=>"1", "error"=>"", "response"=>$response));
    }

    private function fail($message, $status = 200)
    {
        $this->out(array("success"=>"0", "error"=>$message), $status);
    }

    private function authenticate()
    {
        if ($this->get_request_method() !== "POST") $this->fail("Method Not Acceptable", 406);
        if (!$this->db) $this->fail("Database connection failed.", 500);

        $token = isset($this->_request["access_token"])
            ? trim((string)$this->_request["access_token"])
            : "";
        if ($token === "") $this->fail("Access Token Empty");

        $safeToken = mysqli_real_escape_string($this->db, $token);
        $query = mysqli_query($this->db, "SELECT al.admin_id,al.id admin_login_id,a.corporate_name
            FROM admins_access_tokens at
            INNER JOIN admin_logins al ON al.id=at.admin_id
            INNER JOIN admins a ON a.id=al.admin_id
            WHERE at.access_token='$safeToken' AND a.is_deleted=0 LIMIT 1");
        if (!$query || mysqli_num_rows($query) !== 1) $this->fail("Access Token Invalid");

        $this->admin = mysqli_fetch_assoc($query);
        return $this->admin;
    }

    private function adminId()
    {
        if (!$this->admin) $this->authenticate();
        return (int)$this->admin["admin_id"];
    }

    private function currentFinancialYear()
    {
        return date("n") >= 4 ? (int)date("y") : (int)date("y", strtotime("-1 year"));
    }

    private function clientProfile($admin)
    {
        return array("corporate_name"=>$admin["corporate_name"]);
    }

    private function statusLabel($status)
    {
        $labels = array(
            0=>"Approval Pending", 1=>"Verified / Bill Not Raised",
            2=>"Sent to Client / Unpaid", 3=>"Partially Paid", 4=>"Paid",
            6=>"Bill Raised", 7=>"DSC Uploaded", 21=>"Billing Sheet Sent / Approval Pending"
        );
        $status = (int)$status;
        return isset($labels[$status]) ? $labels[$status] : "Status ".$status;
    }

    private function billRows($adminId, $excludeSystemGenerated = false, $includePaymentDetails = false)
    {
        $financialYear = $this->currentFinancialYear();
        $systemGeneratedCondition = $excludeSystemGenerated ? " AND b.system_generated=0" : "";
        $query = mysqli_query($this->db, "SELECT b.id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,
                b.billing_entity_id,be.entity_name,b.billing_period,b.services_billed,b.status,b.bill_date,b.created,
                b.modified,b.created created_by_time,b.modified modified_by_time,
                b.created_by,b.modified_by,created_user.username created_by_name,
                modified_user.username modified_by_name,
                b.basic_value taxable_amount,b.reimbursement_amount,b.total_tax gst_amount,b.bill_amount,
                COALESCE(b.payment_amount_received,0) payment_amount_received,COALESCE(b.payment_tds,0) payment_tds,
                COALESCE(b.payment_other,0) payment_other,
                b.payment_status,b.payment_total_amount,b.payment_diff,b.payment_date,b.payment_mode,
                b.payment_reference_no,b.payment_receipt,
                GREATEST(COALESCE(b.bill_amount,0)-COALESCE(b.payment_amount_received,0)-COALESCE(b.payment_tds,0)-COALESCE(b.payment_other,0),0) pending_amount,
                COALESCE(ob.opening_balance,0) opening_balance_1_april,
                COALESCE(ob.balance,0) ledger_closing_balance,
                COALESCE(b.opening_balance,0) opening_balance,COALESCE(b.closing_balance,0) closing_balance,
                b.event_id,e.event_name,e.event_code,
                b.bill_data,b.bill_copy,b.bill_voucher,b.dsc_copy,b.approve_email,
                b.approve_email verified_attachment,
                b.verified_by,taxivaxi_verified.username verified_by_name,b.verified_at verified_at,
                b.verified_at verified_by_time,
                b.approver_id,client_verified.contact_name client_verified_by_name,b.approve_time client_verified_at,
                b.bill_generated_by,bill_generated.username bill_generated_by_name,b.bill_generated_at,
                COALESCE((SELECT GROUP_CONCAT(st.service_name ORDER BY st.service_name SEPARATOR ', ')
                    FROM service_types st WHERE FIND_IN_SET(st.id,b.services_billed)), '') service_names,
                COALESCE((SELECT SUM(m.mapped_amount+m.mapped_tds+COALESCE(m.mapped_other,0))
                    FROM client_receipt_invoice_mapping m INNER JOIN client_receipts r ON r.id=m.receipt_id
                    WHERE m.bill_offline_id=b.id AND m.is_active=1 AND r.status<>'cancelled'),0) receipt_allocated_amount
            FROM bills_offline b
            LEFT JOIN billing_entities be ON be.id=b.billing_entity_id AND be.admin_id=b.admin_id
            LEFT JOIN bill_offline_admin_opening_balance ob ON ob.admin_id=b.admin_id
                AND ob.billing_entity_id=b.billing_entity_id AND ob.selected_year='$financialYear'
            LEFT JOIN events e ON e.id=b.event_id
            LEFT JOIN taxivaxi_admins created_user ON created_user.id=b.created_by
            LEFT JOIN taxivaxi_admins modified_user ON modified_user.id=b.modified_by
            LEFT JOIN taxivaxi_admins taxivaxi_verified ON taxivaxi_verified.id=b.verified_by
            LEFT JOIN admins client_verified ON client_verified.id=b.approver_id
            LEFT JOIN taxivaxi_admins bill_generated ON bill_generated.id=b.bill_generated_by
            WHERE b.admin_id='$adminId' AND b.is_deleted=0 $systemGeneratedCondition
            ORDER BY COALESCE(b.bill_date,DATE(b.created)) DESC,b.id DESC LIMIT 5000");
        if (!$query) throw new Exception("Unable to load bills: ".mysqli_error($this->db));

        $rows = array();
        while ($row = mysqli_fetch_assoc($query)) {
            $row["status_label"] = $this->statusLabel($row["status"]);
            $row["tax_bill_copy"] = array();
            $row["generated_invoices"] = array();
            $row["dsc_files"] = array();
            if ($includePaymentDetails) {
                $receivedAmount = (float)$row["payment_amount_received"];
                $tdsAmount = (float)$row["payment_tds"];
                $otherAmount = (float)$row["payment_other"];
                $settledAmount = $receivedAmount + $tdsAmount + $otherAmount;
                $row["payment_summary"] = array(
                    "bill_amount"=>(float)$row["bill_amount"],
                    "amount_received"=>$receivedAmount,
                    "tds_amount"=>$tdsAmount,
                    "other_amount"=>$otherAmount,
                    "total_settled_amount"=>$settledAmount,
                    "pending_amount"=>(float)$row["pending_amount"],
                    "payment_status"=>$row["payment_status"],
                    "last_payment_date"=>$row["payment_date"],
                    "last_payment_mode"=>$row["payment_mode"],
                    "last_payment_reference_no"=>$row["payment_reference_no"],
                    "last_payment_receipt"=>$row["payment_receipt"]
                );
                $row["payment_details"] = array();
            }
            $rows[] = $row;
        }

        // Attach every generated invoice and its corresponding DSC file. The
        // join through bills_offline prevents data from another client being
        // returned even if an invoice-log ID is supplied or mapped incorrectly.
        if (count($rows)) {
            $rowIndexes = array();
            $billIds = array();
            foreach ($rows as $index => $row) {
                $billId = (int)$row["id"];
                $rowIndexes[$billId] = $index;
                $billIds[] = $billId;
            }

            $invoiceQuery = mysqli_query($this->db, "SELECT gl.bill_offline_id,gl.id generate_log_id,
                    gl.voucher,gl.service_type,gl.booking_id,gl.remark,
                    df.dsc_copy,df.original_name,df.remark dsc_remark,df.uploaded_by,
                    dsc_user.username dsc_uploaded_by_name,df.uploaded_at
                FROM bills_offline_generate_log gl
                INNER JOIN bills_offline b ON b.id=gl.bill_offline_id AND b.admin_id='$adminId' AND b.is_deleted=0
                LEFT JOIN bills_offline_dsc_files df ON df.bill_offline_id=gl.bill_offline_id
                    AND df.generate_log_id=gl.id
                LEFT JOIN taxivaxi_admins dsc_user ON dsc_user.id=df.uploaded_by
                WHERE gl.bill_offline_id IN (".implode(',', $billIds).")
                ORDER BY gl.bill_offline_id,gl.id");
            if (!$invoiceQuery) throw new Exception("Unable to load generated invoice and DSC details: ".mysqli_error($this->db));

            while ($invoice = mysqli_fetch_assoc($invoiceQuery)) {
                $billId = (int)$invoice["bill_offline_id"];
                if (!isset($rowIndexes[$billId])) continue;
                unset($invoice["bill_offline_id"]);
                if (!empty($invoice["voucher"])) {
                    $rows[$rowIndexes[$billId]]["tax_bill_copy"][] = $invoice["voucher"];
                }
                $rows[$rowIndexes[$billId]]["generated_invoices"][] = $invoice;
                if (!empty($invoice["dsc_copy"])) {
                    $rows[$rowIndexes[$billId]]["dsc_files"][] = $invoice;
                }
            }

            // Older single-invoice flows stored the generated PDF directly
            // on bills_offline.bill_voucher without creating a generate-log
            // row. Use it only as a fallback so logged multiple invoices are
            // not duplicated or replaced.
            foreach ($rows as $index => $row) {
                if (count($row["tax_bill_copy"]) || empty($row["bill_voucher"])) continue;
                $legacyInvoice = array(
                    "generate_log_id"=>null,
                    "voucher"=>$row["bill_voucher"],
                    "service_type"=>null,
                    "booking_id"=>null,
                    "remark"=>"Legacy single generated invoice",
                    "dsc_copy"=>$row["dsc_copy"],
                    "original_name"=>null,
                    "dsc_remark"=>null,
                    "uploaded_by"=>null,
                    "dsc_uploaded_by_name"=>null,
                    "uploaded_at"=>null
                );
                $rows[$index]["tax_bill_copy"][] = $row["bill_voucher"];
                $rows[$index]["generated_invoices"][] = $legacyInvoice;
                if (!empty($row["dsc_copy"])) $rows[$index]["dsc_files"][] = $legacyInvoice;
            }

            if ($includePaymentDetails) {
                $paymentQuery = mysqli_query($this->db, "SELECT pl.*,payment_user.username payment_added_name
                    FROM bills_offline_payment_log pl
                    INNER JOIN bills_offline b ON b.id=pl.bill_offline_id
                        AND b.admin_id='$adminId' AND b.is_deleted=0
                    LEFT JOIN taxivaxi_admins payment_user ON payment_user.id=pl.created_by
                    WHERE pl.bill_offline_id IN (".implode(',', $billIds).")
                    ORDER BY pl.bill_offline_id,pl.id");
                if (!$paymentQuery) throw new Exception("Unable to load bill payment details: ".mysqli_error($this->db));

                while ($payment = mysqli_fetch_assoc($paymentQuery)) {
                    $billId = (int)$payment["bill_offline_id"];
                    if (!isset($rowIndexes[$billId])) continue;
                    $rows[$rowIndexes[$billId]]["payment_details"][] = $payment;
                }
            }
        }
        return $rows;
    }

    private function receiptRows($adminId)
    {
        $query = mysqli_query($this->db, "SELECT r.id,r.receipt_number,r.financial_year,r.receipt_date,r.transaction_date,
                r.billing_entity_id,be.entity_name,r.receipt_type,pm.name payment_mode,r.reference_number,
                r.cheque_number,r.utr_number,r.bank_name,r.amount_received,COALESCE(r.tds_amount,0) tds_amount,
                COALESCE(r.other_amount,0) other_amount,COALESCE(r.mapped_amount,0) mapped_amount,
                COALESCE(r.advance_amount,0) advance_amount,COALESCE(r.on_account_amount,0) on_account_amount,
                COALESCE(r.opening_balance_amount,0) opening_balance_amount,r.currency,r.remarks,r.status,r.created_at,
                COALESCE((SELECT d.document_url FROM client_receipt_documents d
                    WHERE d.receipt_id=r.id AND d.is_deleted=0 ORDER BY d.id DESC LIMIT 1),'') document_url,
                COALESCE((SELECT GROUP_CONCAT(DISTINCT b.bill_reference_no ORDER BY b.bill_reference_no SEPARATOR ', ')
                    FROM client_receipt_invoice_mapping m INNER JOIN bills_offline b ON b.id=m.bill_offline_id
                    WHERE m.receipt_id=r.id AND m.is_active=1 AND b.admin_id='$adminId'), '') bill_references
            FROM client_receipts r
            LEFT JOIN billing_entities be ON be.id=r.billing_entity_id AND be.admin_id=r.client_id
            LEFT JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
            WHERE r.client_id='$adminId'
            ORDER BY r.receipt_date DESC,r.id DESC LIMIT 5000");
        if (!$query) throw new Exception("Unable to load receipts: ".mysqli_error($this->db));

        $rows = array();
        while ($row = mysqli_fetch_assoc($query)) $rows[] = $row;
        return $rows;
    }

    private function receiptSummary($adminId)
    {
        $adjustments = array();
        foreach (array(
            "other"=>"other_amount", "advance_tds"=>"advance_tds", "advance_other"=>"advance_other",
            "on_account_tds"=>"on_account_tds", "on_account_other"=>"on_account_other",
            "opening_tds"=>"opening_balance_tds", "opening_other"=>"opening_balance_other"
        ) as $key => $column) {
            $check = mysqli_query($this->db, "SHOW COLUMNS FROM client_receipts LIKE '$column'");
            if (!$check) throw new Exception("Unable to verify receipt summary fields: ".mysqli_error($this->db));
            $adjustments[$key] = mysqli_num_rows($check) ? "COALESCE(r.$column,0)" : "0";
        }

        $unallocated = "GREATEST(COALESCE(r.amount_received,0)-COALESCE(r.mapped_amount,0)"
            ."-COALESCE(r.advance_amount,0)-{$adjustments['advance_tds']}-{$adjustments['advance_other']}"
            ."-COALESCE(r.on_account_amount,0)-{$adjustments['on_account_tds']}-{$adjustments['on_account_other']}"
            ."-COALESCE(r.opening_balance_amount,0)-{$adjustments['opening_tds']}-{$adjustments['opening_other']},0)";

        $query = mysqli_query($this->db, "SELECT
                COUNT(CASE WHEN r.status<>'cancelled' THEN 1 END) total_receipts_count,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN r.amount_received ELSE 0 END),0) total_receipts_amount,
                COUNT(CASE WHEN r.status<>'cancelled' AND DATE(r.transaction_date)=CURDATE() THEN 1 END) today_receipts_count,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' AND DATE(r.transaction_date)=CURDATE() THEN r.amount_received ELSE 0 END),0) today_receipts_amount,
                COUNT(CASE WHEN r.status<>'cancelled' AND YEAR(r.transaction_date)=YEAR(CURDATE())
                    AND MONTH(r.transaction_date)=MONTH(CURDATE()) THEN 1 END) this_month_receipts_count,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' AND YEAR(r.transaction_date)=YEAR(CURDATE())
                    AND MONTH(r.transaction_date)=MONTH(CURDATE()) THEN r.amount_received ELSE 0 END),0) this_month_receipts_amount,
                COUNT(CASE WHEN r.status<>'cancelled' AND $unallocated>0 THEN 1 END) pending_mapping_count,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN $unallocated ELSE 0 END),0) pending_mapping_amount,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN COALESCE(r.advance_amount,0)
                    +{$adjustments['advance_tds']}+{$adjustments['advance_other']} ELSE 0 END),0) advance_available_amount,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN COALESCE(r.on_account_amount,0)
                    +{$adjustments['on_account_tds']}+{$adjustments['on_account_other']} ELSE 0 END),0) on_account_amount,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN COALESCE(r.opening_balance_amount,0)
                    +{$adjustments['opening_tds']}+{$adjustments['opening_other']} ELSE 0 END),0) against_opening_balance_amount,
                COALESCE(SUM(CASE WHEN r.status<>'cancelled' THEN COALESCE(r.mapped_amount,0) ELSE 0 END),0) mapped_amount,
                COUNT(CASE WHEN r.status='cancelled' THEN 1 END) cancelled_receipts_count,
                COALESCE(SUM(CASE WHEN r.status='cancelled' THEN r.amount_received ELSE 0 END),0) cancelled_amount
            FROM client_receipts r WHERE r.client_id='$adminId'");
        if (!$query) throw new Exception("Unable to load receipt summary: ".mysqli_error($this->db));
        return mysqli_fetch_assoc($query);
    }

    private function ledgerRows($adminId)
    {
        $financialYear = $this->currentFinancialYear();
        $start = sprintf("20%02d-04-01 00:00:00", $financialYear);
        $end = sprintf("20%02d-04-01 00:00:00", ($financialYear + 1) % 100);
        $unbilledSql = $this->clientLedgerUnbilledSql($start, $end, $adminId);
        $mappedSql = $this->clientLedgerMappedSql($start, $end, $adminId);
        $openingAdjustments = $this->receiptOpeningAdjustments();

        $query = mysqli_query($this->db, "SELECT ob.id ledger_id,a.id client_id,be.id billing_entity_id,
                '$financialYear' selected_year,a.corporate_name,be.entity_name,
                COALESCE(ob.opening_balance,0) opening_balance,
                COALESCE(ub.unbilled_not_sent_amount,0) unbilled_not_sent_amount,
                COALESCE(bs.unbilled_sent_amount,0) unbilled_sent_amount,
                COALESCE(bt.verified_not_raised_amount,0) verified_not_raised_amount,
                COALESCE(bt.bills_raised_amount,0) bills_raised_amount,
                COALESCE(rt.receipt_total,0) client_receipt_amount,
                COALESCE(ob.opening_balance,0)+COALESCE(ub.unbilled_not_sent_amount,0)
                    +COALESCE(bs.unbilled_sent_amount,0)+COALESCE(bt.verified_not_raised_amount,0)
                    +COALESCE(bt.bills_raised_amount,0)-COALESCE(rt.receipt_total,0) closing_balance
            FROM admins a
            INNER JOIN billing_entities be ON be.admin_id=a.id AND be.is_deleted=0
            LEFT JOIN bill_offline_admin_opening_balance ob ON ob.admin_id=a.id
                AND ob.billing_entity_id=be.id AND ob.selected_year='$financialYear'
            LEFT JOIN (
                SELECT admin_id,billing_entity_id,
                    SUM(CASE WHEN status=1 AND COALESCE(is_tax_invoice,0)<>2 THEN bill_amount ELSE 0 END) verified_not_raised_amount,
                    SUM(CASE WHEN is_tax_invoice=2 THEN bill_amount ELSE 0 END) bills_raised_amount
                FROM bills_offline WHERE admin_id='$adminId' AND is_deleted=0 AND system_generated=0
                  AND ((is_tax_invoice=2 AND bill_date>='$start' AND bill_date<'$end')
                    OR (status IN (0,1) AND COALESCE(is_tax_invoice,0)<>2 AND created>='$start' AND created<'$end'))
                GROUP BY admin_id,billing_entity_id
            ) bt ON bt.admin_id=a.id AND bt.billing_entity_id=be.id
            LEFT JOIN (
                SELECT sent_bill.admin_id,sent_bill.billing_entity_id,
                    SUM(COALESCE(mapped_bill.mapped_amount,sent_bill.bill_amount,0)) unbilled_sent_amount
                FROM bills_offline sent_bill
                LEFT JOIN (SELECT bill_offline_id,SUM(amount) mapped_amount FROM ($mappedSql) mapped_rows GROUP BY bill_offline_id) mapped_bill
                    ON mapped_bill.bill_offline_id=sent_bill.id
                WHERE sent_bill.admin_id='$adminId' AND sent_bill.is_deleted=0 AND sent_bill.system_generated=0
                  AND sent_bill.status=0 AND COALESCE(sent_bill.is_tax_invoice,0)<>2
                  AND sent_bill.created>='$start' AND sent_bill.created<'$end'
                GROUP BY sent_bill.admin_id,sent_bill.billing_entity_id
            ) bs ON bs.admin_id=a.id AND bs.billing_entity_id=be.id
            LEFT JOIN (SELECT admin_id,billing_entity_id,SUM(amount) unbilled_not_sent_amount
                FROM ($unbilledSql) unbilled_rows WHERE admin_id='$adminId' GROUP BY admin_id,billing_entity_id) ub
                ON ub.admin_id=a.id AND ub.billing_entity_id=be.id
            LEFT JOIN (SELECT client_id,billing_entity_id,
                    SUM(amount_received-COALESCE(opening_balance_amount,0)-{$openingAdjustments['tds']}-{$openingAdjustments['other']}) receipt_total
                FROM client_receipts WHERE client_id='$adminId' AND status<>'cancelled'
                  AND transaction_date>='$start' AND transaction_date<'$end' GROUP BY client_id,billing_entity_id) rt
                ON rt.client_id=a.id AND rt.billing_entity_id=be.id
            WHERE a.id='$adminId' AND a.is_deleted=0 ORDER BY be.entity_name");
        if (!$query) throw new Exception("Unable to load ledger: ".mysqli_error($this->db));

        $rows = array();
        $totals = array("opening_balance"=>0,"unbilled_not_sent_amount"=>0,"unbilled_sent_amount"=>0,
            "verified_not_raised_amount"=>0,"bills_raised_amount"=>0,"client_receipt_amount"=>0,"closing_balance"=>0);
        while ($row = mysqli_fetch_assoc($query)) {
            foreach ($totals as $field => $value) $totals[$field] += (float)$row[$field];
            $rows[] = $row;
        }

        $statusQuery = mysqli_query($this->db, "SELECT
                COUNT(id) total_bills_count,COALESCE(SUM(bill_amount),0) total_bills_amount,
                COUNT(CASE WHEN status=0 THEN 1 END) approval_pending_count,
                COALESCE(SUM(CASE WHEN status=0 THEN bill_amount ELSE 0 END),0) approval_pending_amount,
                COUNT(CASE WHEN status=1 THEN 1 END) approved_bills_count,
                COALESCE(SUM(CASE WHEN status=1 THEN bill_amount ELSE 0 END),0) approved_bills_amount,
                COUNT(CASE WHEN status=2 THEN 1 END) pending_payments_count,
                COALESCE(SUM(CASE WHEN status=2 THEN bill_amount ELSE 0 END),0) pending_payments_amount,
                COUNT(CASE WHEN status=3 THEN 1 END) partial_payments_count,
                COALESCE(SUM(CASE WHEN status=3 THEN bill_amount ELSE 0 END),0) partial_payments_amount,
                COUNT(CASE WHEN status=4 THEN 1 END) paid_payments_count,
                COALESCE(SUM(CASE WHEN status=4 THEN bill_amount ELSE 0 END),0) paid_payments_amount,
                COUNT(CASE WHEN status=2 AND bill_generated_at IS NOT NULL
                    AND DATEDIFF(CURDATE(),bill_generated_at)>30 THEN 1 END) over_30_days_pending_count,
                COALESCE(SUM(CASE WHEN status=2 AND bill_generated_at IS NOT NULL
                    AND DATEDIFF(CURDATE(),bill_generated_at)>30 THEN bill_amount ELSE 0 END),0) over_30_days_pending_amount
            FROM bills_offline
            WHERE admin_id='$adminId' AND is_deleted=0 AND system_generated=0
              AND COALESCE(bill_date,DATE(created))>='$start'
              AND COALESCE(bill_date,DATE(created))<'$end'");
        if (!$statusQuery) throw new Exception("Unable to load ledger bill status summary: ".mysqli_error($this->db));
        $statusSummary = mysqli_fetch_assoc($statusQuery);

        return array(
            "financial_year"=>sprintf("20%02d-%02d", $financialYear, ($financialYear + 1) % 100),
            "rows"=>$rows,
            "totals"=>$totals,
            "bill_status_summary"=>$statusSummary
        );
    }

    private function summary($bills, $receipts, $ledger)
    {
        $summary = array(
            "total_bills"=>count($bills), "total_bill_amount"=>0,
            "unpaid_bills"=>0, "unpaid_amount"=>0,
            "partial_bills"=>0, "partial_pending_amount"=>0,
            "paid_bills"=>0, "total_receipts"=>count($receipts),
            "total_receipt_amount"=>0, "closing_balance"=>0
        );
        foreach ($bills as $bill) {
            $summary["total_bill_amount"] += (float)$bill["bill_amount"];
            if ((int)$bill["status"] === 2) { $summary["unpaid_bills"]++; $summary["unpaid_amount"] += (float)$bill["pending_amount"]; }
            if ((int)$bill["status"] === 3) { $summary["partial_bills"]++; $summary["partial_pending_amount"] += (float)$bill["pending_amount"]; }
            if ((int)$bill["status"] === 4) $summary["paid_bills"]++;
        }
        foreach ($receipts as $receipt) if ($receipt["status"] !== "cancelled") $summary["total_receipt_amount"] += (float)$receipt["amount_received"];
        foreach ($ledger["rows"] as $row) $summary["closing_balance"] += (float)$row["closing_balance"];
        return $summary;
    }

    private function bills()
    {
        $admin = $this->authenticate();
        $this->ok(array("client"=>$this->clientProfile($admin), "rows"=>$this->billRows((int)$admin["admin_id"])));
    }

    private function billingentities()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $query = mysqli_query($this->db, "SELECT id,entity_name,billing_company_name,billing_city,
                address_1,address_2,address_3,contact_name,contact_no,contact_email,gst_id,pan_no
            FROM billing_entities
            WHERE admin_id='$adminId' AND is_deleted=0
            ORDER BY entity_name");
        if (!$query) throw new Exception("Unable to load billing entities: ".mysqli_error($this->db));

        $rows = array();
        while ($row = mysqli_fetch_assoc($query)) $rows[] = $row;
        $this->ok(array("client"=>$this->clientProfile($admin), "rows"=>$rows));
    }

    private function billingentity()
    {
        $this->billingentities();
    }

    private function receipts()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $this->ok(array(
            "client"=>$this->clientProfile($admin),
            "summary"=>$this->receiptSummary($adminId),
            "rows"=>$this->receiptRows($adminId)
        ));
    }

    private function downloadclientreceipts()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $dateType = isset($this->_request["date_type"])
            ? strtolower(trim((string)$this->_request["date_type"]))
            : "payment_date";
        $dateColumns = array(
            "payment_date"=>"r.transaction_date",
            "receipt_date"=>"r.receipt_date",
            "created_date"=>"r.created_at"
        );
        if (!isset($dateColumns[$dateType])) throw new Exception("Valid receipt date type is required.");

        $from = isset($this->_request["from_date"]) ? trim((string)$this->_request["from_date"]) : "";
        $to = isset($this->_request["to_date"]) ? trim((string)$this->_request["to_date"]) : "";
        if (($from === "") !== ($to === "")) throw new Exception("Both From Date and To Date are required.");
        $dateCondition = "";
        if ($from !== "") {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
                throw new Exception("Valid From Date and To Date are required.");
            }
            $safeFrom = mysqli_real_escape_string($this->db, $from);
            $safeTo = mysqli_real_escape_string($this->db, $to);
            $dateColumn = $dateColumns[$dateType];
            $dateCondition = " AND DATE($dateColumn)>='$safeFrom' AND DATE($dateColumn)<='$safeTo'";
        }

        $query = mysqli_query($this->db, "SELECT r.id,r.receipt_number,r.financial_year,r.receipt_date,
                r.transaction_date,r.billing_entity_id,be.entity_name,r.receipt_type,
                pm.name payment_mode,r.reference_number,r.cheque_number,r.utr_number,r.bank_name,
                r.amount_received,COALESCE(r.tds_amount,0) tds_amount,
                COALESCE(r.other_amount,0) other_amount,COALESCE(r.mapped_amount,0) mapped_amount,
                COALESCE(r.advance_amount,0) advance_amount,COALESCE(r.on_account_amount,0) on_account_amount,
                COALESCE(r.opening_balance_amount,0) opening_balance_amount,r.currency,r.remarks,r.status,r.created_at,
                COALESCE((SELECT d.document_url FROM client_receipt_documents d
                    WHERE d.receipt_id=r.id AND d.is_deleted=0 ORDER BY d.id DESC LIMIT 1),'') document_url,
                COALESCE((SELECT GROUP_CONCAT(DISTINCT b.bill_reference_no ORDER BY b.bill_reference_no SEPARATOR ', ')
                    FROM client_receipt_invoice_mapping m INNER JOIN bills_offline b ON b.id=m.bill_offline_id
                    WHERE m.receipt_id=r.id AND m.is_active=1 AND b.admin_id='$adminId'),'') bill_references
            FROM client_receipts r
            LEFT JOIN billing_entities be ON be.id=r.billing_entity_id AND be.admin_id=r.client_id
            LEFT JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
            WHERE r.client_id='$adminId' $dateCondition
            ORDER BY r.transaction_date DESC,r.id DESC");
        if (!$query) throw new Exception("Unable to load client receipts: ".mysqli_error($this->db));

        $rows = array();
        $total = 0;
        while ($row = mysqli_fetch_assoc($query)) {
            $rows[] = $row;
            if ($row["status"] !== "cancelled") $total += (float)$row["amount_received"];
        }
        if (!count($rows)) $this->fail("No Result Found");

        $this->ok(array(
            "client"=>$this->clientProfile($admin),
            "filters"=>array("date_type"=>$dateType,"from_date"=>$from,"to_date"=>$to),
            "summary"=>array("row_count"=>count($rows),"total_receipt_amount"=>$total),
            "rows"=>$rows
        ));
    }

    private function clientLedgerServices()
    {
        return array(
            array("Taxi","Cab","bookings","invoice","pickup_datetime","assign_date",
                "CASE WHEN b.admin_id=56 THEN ROUND((CASE WHEN COALESCE(i.sub_total,0)>0 THEN i.sub_total ELSE COALESCE(i.total_ex_tax,0) END)*1.207848,2)
                    ELSE COALESCE(i.base_rate,0)+COALESCE(i.extra_hours_charge,0)+COALESCE(i.extra_kms_charge,0)
                    +CASE WHEN COALESCE(b.extra_driver_allowance,0)>0 THEN COALESCE(b.extra_driver_allowance,0)*COALESCE(i.hours_done,0) ELSE COALESCE(i.driver,0) END
                    +COALESCE(i.extras,0)+COALESCE(i.taxivaxi_tax_charge,0)+COALESCE(i.tax,0) END"),
            array("Bus","Bus","bus_bookings","bus_invoice","pickup_datetime_taxivaxi","taxivaxi_assign_time",
                "CASE WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN COALESCE(i.total,0)+COALESCE(i.taxivaxi_charge,0) ELSE COALESCE(i.sub_total,0) END"),
            array("Train","Train","train_bookings","train_invoice","pickup_datetime_taxivaxi","taxivaxi_assign_time",
                "CASE WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN CASE WHEN COALESCE(i.is_cancelled,0)=1
                        THEN COALESCE(i.cancellation_charge,0)+COALESCE(i.surcharge,0)+COALESCE(i.taxivaxi_charge,0)
                        ELSE COALESCE(i.total,0)+COALESCE(i.taxivaxi_charge,0) END ELSE COALESCE(i.sub_total,0) END"),
            array("Hotel","Hotel","hotel_bookings","hotel_invoice","arrival_datetime","taxivaxi_assign_time",
                "CASE WHEN b.admin_id=56 THEN ROUND(COALESCE(i.total_ex_tax,0)*1.207848,2)
                    WHEN b.admin_id=13 THEN COALESCE(i.total_ex_tax,0)+COALESCE(i.taxivaxi_charge,0)
                    WHEN b.admin_id=89 THEN GREATEST(COALESCE(i.sub_total,0)-COALESCE(i.tax_on_room,0),0)
                    ELSE COALESCE(i.sub_total,0) END"),
            array("Flight","Flight","flight_bookings","flight_invoice","departure_datetime_taxivaxi","taxivaxi_assign_time",
                "CASE WHEN b.admin_id=56 THEN ROUND((COALESCE(i.total,0)-COALESCE(i.gst_k3,0))*1.207848,2) ELSE COALESCE(i.sub_total,0) END")
        );
    }

    private function clientLedgerUnbilledSql($start,$end,$adminId)
    {
        $adminId=(int)$adminId;
        $parts=array();
        foreach($this->clientLedgerServices() as $service){
            list($display,$mapping,$bookingTable,$invoiceTable,$serviceDate,$assignDate,$amountExpression)=$service;
            $parts[]="SELECT b.admin_id,be.id billing_entity_id,($amountExpression) amount
                FROM $bookingTable b
                INNER JOIN billing_entities be ON be.admin_id=b.admin_id AND be.entity_name=b.billing_entity AND be.is_deleted=0
                INNER JOIN $invoiceTable i ON i.booking_id=b.id
                WHERE b.admin_id='$adminId' AND b.is_deleted=0 AND b.$assignDate>='$start' AND b.$assignDate<'$end'
                  AND i.status IN (1,2,6,7)
                  AND NOT EXISTS (SELECT 1 FROM $invoiceTable newer_invoice WHERE newer_invoice.booking_id=b.id
                      AND newer_invoice.status IN (1,2,6,7) AND newer_invoice.id>i.id)
                  AND (b.offline_bill_id IS NULL OR TRIM(b.offline_bill_id)='' OR TRIM(b.offline_bill_id)='0')";
        }
        return implode(" UNION ALL ",$parts);
    }

    private function clientLedgerMappedSql($start,$end,$adminId)
    {
        $adminId=(int)$adminId;
        $parts=array();
        foreach($this->clientLedgerServices() as $service){
            list($display,$mapping,$bookingTable,$invoiceTable,$serviceDate,$assignDate,$amountExpression)=$service;
            $safeMapping=mysqli_real_escape_string($this->db,$mapping);
            $parts[]="SELECT bo.id bill_offline_id,($amountExpression) amount
                FROM bills_offline bo
                INNER JOIN (
                    SELECT bill_mapping.bill_offline_id,bill_mapping.booking_id
                    FROM bills_offline_booking_mappings bill_mapping
                    INNER JOIN bills_offline mapped_bill ON mapped_bill.id=bill_mapping.bill_offline_id
                        AND mapped_bill.admin_id='$adminId' AND mapped_bill.is_deleted=0
                    WHERE bill_mapping.is_active=1 AND bill_mapping.service_type='$safeMapping'
                    UNION
                    SELECT legacy_bill.id,legacy_booking.id FROM bills_offline legacy_bill
                    INNER JOIN $bookingTable legacy_booking
                      ON FIND_IN_SET(CAST(legacy_bill.id AS CHAR),REPLACE(COALESCE(legacy_booking.offline_bill_id,''),' ',''))>0
                    WHERE legacy_bill.admin_id='$adminId' AND legacy_bill.is_deleted=0
                      AND legacy_booking.admin_id='$adminId'
                ) mapped_booking ON mapped_booking.bill_offline_id=bo.id
                INNER JOIN $bookingTable b ON b.id=mapped_booking.booking_id
                LEFT JOIN $invoiceTable i ON i.id=(SELECT MAX(latest_invoice.id) FROM $invoiceTable latest_invoice WHERE latest_invoice.booking_id=b.id)
                WHERE bo.admin_id='$adminId' AND bo.is_deleted=0 AND bo.system_generated=0
                  AND bo.status=0 AND COALESCE(bo.is_tax_invoice,0)<>2
                  AND bo.created>='$start' AND bo.created<'$end'";
        }
        return implode(" UNION ALL ",$parts);
    }

    private function receiptOpeningAdjustments()
    {
        $result=array();
        foreach(array("tds"=>"opening_balance_tds","other"=>"opening_balance_other") as $key=>$column){
            $check=mysqli_query($this->db,"SHOW COLUMNS FROM client_receipts LIKE '$column'");
            if(!$check)throw new Exception("Unable to verify receipt adjustment fields: ".mysqli_error($this->db));
            $result[$key]=mysqli_num_rows($check)?"COALESCE($column,0)":"0";
        }
        return $result;
    }

    private function downloadclientledger()
    {
        $admin=$this->authenticate();
        $adminId=(int)$admin["admin_id"];
        // The ledger calculation mirrors billing.php::clientledger(), while
        // the client-facing request accepts only access_token and year.
        // client_id is always resolved securely from the access token.
        $yearInput=isset($this->_request["year"])
            ? trim((string)$this->_request["year"])
            : "";
        if($yearInput==="")throw new Exception("Year is required.");
        if(preg_match('/^\d{2}$/',$yearInput))$financialYear=(int)$yearInput;
        elseif(preg_match('/^20(\d{2})$/',$yearInput,$yearMatch))$financialYear=(int)$yearMatch[1];
        elseif(preg_match('/^20(\d{2})-(?:\d{2}|20\d{2})$/',$yearInput,$yearMatch))$financialYear=(int)$yearMatch[1];
        else throw new Exception("A valid year is required. Use 26, 2026 or 2026-27.");

        $start=sprintf("20%02d-04-01 00:00:00",$financialYear);
        $end=sprintf("20%02d-04-01 00:00:00",($financialYear+1)%100);
        $unbilledSql=$this->clientLedgerUnbilledSql($start,$end,$adminId);
        $mappedSql=$this->clientLedgerMappedSql($start,$end,$adminId);
        $openingAdjustments=$this->receiptOpeningAdjustments();

        $query=mysqli_query($this->db,"SELECT ob.id ledger_id,a.id client_id,be.id billing_entity_id,
                '$financialYear' selected_year,a.corporate_name,be.entity_name,
                COALESCE(ob.opening_balance,0) opening_balance,
                COALESCE(ub.unbilled_not_sent_amount,0) unbilled_not_sent_amount,
                COALESCE(bs.unbilled_sent_amount,0) unbilled_sent_amount,
                COALESCE(bt.verified_not_raised_amount,0) verified_not_raised_amount,
                COALESCE(bt.bills_raised_amount,0) bills_raised_amount,
                COALESCE(rt.receipt_total,0) client_receipt_amount,
                COALESCE(ob.opening_balance,0)+COALESCE(ub.unbilled_not_sent_amount,0)
                    +COALESCE(bs.unbilled_sent_amount,0)+COALESCE(bt.verified_not_raised_amount,0)
                    +COALESCE(bt.bills_raised_amount,0)-COALESCE(rt.receipt_total,0) closing_balance
            FROM admins a
            INNER JOIN billing_entities be ON be.admin_id=a.id AND be.is_deleted=0
            LEFT JOIN bill_offline_admin_opening_balance ob ON ob.admin_id=a.id
                AND ob.billing_entity_id=be.id AND ob.selected_year='$financialYear'
            LEFT JOIN (
                SELECT admin_id,billing_entity_id,
                    SUM(CASE WHEN status=1 AND COALESCE(is_tax_invoice,0)<>2 THEN bill_amount ELSE 0 END) verified_not_raised_amount,
                    SUM(CASE WHEN is_tax_invoice=2 THEN bill_amount ELSE 0 END) bills_raised_amount
                FROM bills_offline WHERE admin_id='$adminId' AND is_deleted=0 AND system_generated=0
                  AND ((is_tax_invoice=2 AND bill_date>='$start' AND bill_date<'$end')
                    OR (status IN (0,1) AND COALESCE(is_tax_invoice,0)<>2 AND created>='$start' AND created<'$end'))
                GROUP BY admin_id,billing_entity_id
            ) bt ON bt.admin_id=a.id AND bt.billing_entity_id=be.id
            LEFT JOIN (
                SELECT sent_bill.admin_id,sent_bill.billing_entity_id,
                    SUM(COALESCE(mapped_bill.mapped_amount,sent_bill.bill_amount,0)) unbilled_sent_amount
                FROM bills_offline sent_bill
                LEFT JOIN (SELECT bill_offline_id,SUM(amount) mapped_amount FROM ($mappedSql) mapped_rows GROUP BY bill_offline_id) mapped_bill
                    ON mapped_bill.bill_offline_id=sent_bill.id
                WHERE sent_bill.admin_id='$adminId' AND sent_bill.is_deleted=0 AND sent_bill.system_generated=0
                  AND sent_bill.status=0 AND COALESCE(sent_bill.is_tax_invoice,0)<>2
                  AND sent_bill.created>='$start' AND sent_bill.created<'$end'
                GROUP BY sent_bill.admin_id,sent_bill.billing_entity_id
            ) bs ON bs.admin_id=a.id AND bs.billing_entity_id=be.id
            LEFT JOIN (SELECT admin_id,billing_entity_id,SUM(amount) unbilled_not_sent_amount
                FROM ($unbilledSql) unbilled_rows WHERE admin_id='$adminId' GROUP BY admin_id,billing_entity_id) ub
                ON ub.admin_id=a.id AND ub.billing_entity_id=be.id
            LEFT JOIN (SELECT client_id,billing_entity_id,
                    SUM(amount_received-COALESCE(opening_balance_amount,0)-{$openingAdjustments['tds']}-{$openingAdjustments['other']}) receipt_total
                FROM client_receipts WHERE client_id='$adminId' AND status<>'cancelled'
                  AND transaction_date>='$start' AND transaction_date<'$end' GROUP BY client_id,billing_entity_id) rt
                ON rt.client_id=a.id AND rt.billing_entity_id=be.id
            WHERE a.id='$adminId' AND a.is_deleted=0 ORDER BY be.entity_name");
        if(!$query)throw new Exception("Unable to load client ledger: ".mysqli_error($this->db));

        $rows=array();
        $totals=array("opening_balance"=>0,"unbilled_not_sent_amount"=>0,"unbilled_sent_amount"=>0,
            "verified_not_raised_amount"=>0,"bills_raised_amount"=>0,"client_receipt_amount"=>0,"closing_balance"=>0);
        while($row=mysqli_fetch_assoc($query)){
            foreach($totals as $field=>$value)$totals[$field]+=(float)$row[$field];
            $rows[]=$row;
        }
        if(!count($rows))$this->fail("No Result Found");
        $this->ok(array(
            "financial_year"=>sprintf("20%02d-%02d",$financialYear,($financialYear+1)%100),
            "rows"=>$rows,
            "totals"=>$totals
        ));
    }

    private function ledger()
    {
        $admin = $this->authenticate();
        $ledger = $this->ledgerRows((int)$admin["admin_id"]);
        $ledger["client"] = $this->clientProfile($admin);
        $this->ok($ledger);
    }

    private function balancereconciliationhistory()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];

        // Agent module sends `id`; API consumers may send `ledger_id`.
        // When either is supplied, resolve the ledger directly while still
        // enforcing ownership through the authenticated client.
        $ledgerIdInput = isset($this->_request["ledger_id"])
            ? (int)$this->_request["ledger_id"]
            : (isset($this->_request["id"]) ? (int)$this->_request["id"] : 0);

        $billingEntityId = isset($this->_request["billing_entity_id"])
            ? (int)$this->_request["billing_entity_id"]
            : 0;
        if ($ledgerIdInput <= 0 && $billingEntityId <= 0) {
            $this->fail("A valid ledger ID or billing entity ID is required.");
        }

        $financialYearInput = isset($this->_request["financial_year"])
            ? trim((string)$this->_request["financial_year"])
            : (string)$this->currentFinancialYear();

        // Accepted formats: 26, 2026, 2026-27 and 2026-2027.
        if (preg_match('/^\d{2}$/', $financialYearInput)) {
            $financialYear = (int)$financialYearInput;
        } elseif (preg_match('/^20(\d{2})$/', $financialYearInput, $yearMatch)) {
            $financialYear = (int)$yearMatch[1];
        } elseif (preg_match('/^20(\d{2})-(?:\d{2}|20\d{2})$/', $financialYearInput, $yearMatch)) {
            $financialYear = (int)$yearMatch[1];
        } else {
            $this->fail("A valid financial year is required. Use 26 or 2026-27.");
        }

        $ledgerWhere = $ledgerIdInput > 0
            ? "ob.id='$ledgerIdInput' AND ob.admin_id='$adminId'"
            : "ob.billing_entity_id='$billingEntityId' AND ob.selected_year='$financialYear' AND ob.admin_id='$adminId'";

        $ledgerQuery = mysqli_query($this->db, "SELECT ob.id ledger_id,ob.billing_entity_id,
                be.entity_name,ob.selected_year financial_year,
                COALESCE(ob.opening_balance,0) opening_balance,
                COALESCE(ob.balance,0) closing_balance
            FROM bill_offline_admin_opening_balance ob
            INNER JOIN billing_entities be ON be.id=ob.billing_entity_id
                AND be.admin_id=ob.admin_id AND be.is_deleted=0
            WHERE $ledgerWhere
            LIMIT 1");
        if (!$ledgerQuery) throw new Exception("Unable to load balance ledger: ".mysqli_error($this->db));
        if (mysqli_num_rows($ledgerQuery) !== 1) {
            $this->fail("No Result Found");
        }
        $ledger = mysqli_fetch_assoc($ledgerQuery);
        $ledgerId = (int)$ledger["ledger_id"];

        $historyQuery = mysqli_query($this->db, "SELECT l.id,l.ledger_id,l.billing_entity_id,
                l.financial_year,l.action,l.source,l.source_id,
                l.opening_balance_before,l.opening_balance_after,
                l.closing_balance_before,l.closing_balance_after,
                l.comment,l.details,l.performed_by,
                COALESCE(a.username,CONCAT('Admin #',l.performed_by)) performed_by_name,
                l.created_at
            FROM bill_offline_opening_balance_logs l
            INNER JOIN bill_offline_admin_opening_balance ob ON ob.id=l.ledger_id
                AND ob.admin_id='$adminId'
            LEFT JOIN taxivaxi_admins a ON a.id=l.performed_by
            WHERE l.ledger_id='$ledgerId'
            ORDER BY l.created_at DESC,l.id DESC");
        if (!$historyQuery) throw new Exception("Unable to load balance reconciliation history: ".mysqli_error($this->db));

        $rows = array();
        while ($row = mysqli_fetch_assoc($historyQuery)) {
            $details = json_decode($row["details"], true);
            $row["details"] = is_array($details) ? $details : array();
            $rows[] = $row;
        }
        if (!count($rows)) $this->fail("No Result Found");

        $this->ok(array(
            "client"=>$this->clientProfile($admin),
            "ledger"=>$ledger,
            "rows"=>$rows
        ));
    }

    private function getopeningbalancelogs()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $ledgerId = isset($this->_request["id"])
            ? (int)$this->_request["id"]
            : (isset($this->_request["ledger_id"]) ? (int)$this->_request["ledger_id"] : 0);
        if ($ledgerId <= 0) $this->fail("A valid opening balance ledger is required.");

        $ledgerQuery = mysqli_query($this->db, "SELECT ob.id
            FROM bill_offline_admin_opening_balance ob
            WHERE ob.id='$ledgerId' AND ob.admin_id='$adminId' LIMIT 1");
        if (!$ledgerQuery) throw new Exception("Unable to verify opening balance ledger: ".mysqli_error($this->db));
        if (mysqli_num_rows($ledgerQuery) !== 1) $this->fail("Opening balance ledger not found for this client.", 404);

        $historyQuery = mysqli_query($this->db, "SELECT l.*,
                COALESCE(a.username,CONCAT('Admin #',l.performed_by)) performed_by_name
            FROM bill_offline_opening_balance_logs l
            INNER JOIN bill_offline_admin_opening_balance ob ON ob.id=l.ledger_id
                AND ob.admin_id='$adminId'
            LEFT JOIN taxivaxi_admins a ON a.id=l.performed_by
            WHERE l.ledger_id='$ledgerId'
            ORDER BY l.created_at DESC,l.id DESC");
        if (!$historyQuery) throw new Exception("Unable to load opening balance audit logs: ".mysqli_error($this->db));

        $rows = array();
        while ($row = mysqli_fetch_assoc($historyQuery)) {
            $details = json_decode($row["details"], true);
            $row["details"] = is_array($details) ? $details : array();
            $rows[] = $row;
        }
        $this->ok($rows);
    }

    private function billBookingReportData($adminId)
    {
        $billId = isset($this->_request["bill_id"]) ? (int)$this->_request["bill_id"] : 0;
        $category = isset($this->_request["category"]) ? trim((string)$this->_request["category"]) : "all";
        $allowedCategories = array("all", "unbilled_not_sent", "unbilled_sent", "verified_not_raised", "bills_raised", "closing_balance");
        if (!in_array($category, $allowedCategories, true)) throw new Exception("Valid report status is required.");

        $dateType = isset($this->_request["date_type"])
            ? strtolower(trim((string)$this->_request["date_type"]))
            : "";
        $allowedDateTypes = array("", "booking_date", "service_date", "assigned_date", "bill_date", "payment_date");
        if (!in_array($dateType, $allowedDateTypes, true)) throw new Exception("Valid date type is required.");

        $serviceType = isset($this->_request["service_type"])
            ? strtolower(trim((string)$this->_request["service_type"]))
            : "all";
        if ($serviceType === "") $serviceType = "all";
        $allowedServiceTypes = array("all", "taxi", "cab", "bus", "train", "hotel", "flight");
        if (!in_array($serviceType, $allowedServiceTypes, true)) throw new Exception("Valid service type is required.");
        if ($serviceType === "cab") $serviceType = "taxi";

        $financialYear = $this->currentFinancialYear();
        $defaultFrom = sprintf("20%02d-04-01", $financialYear);
        $from = isset($this->_request["from_date"]) && $this->_request["from_date"] !== ""
            ? trim((string)$this->_request["from_date"]) : $defaultFrom;
        $to = isset($this->_request["to_date"]) && $this->_request["to_date"] !== ""
            ? trim((string)$this->_request["to_date"]) : date("Y-m-d");
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            throw new Exception("Valid From Date and To Date are required.");
        }
        $safeFrom = mysqli_real_escape_string($this->db, $from);
        $safeTo = mysqli_real_escape_string($this->db, $to);

        $bill = null;
        if ($billId > 0) {
            $billQuery = mysqli_query($this->db, "SELECT id,bill_reference_no,tax_invoice_id,reimbursement_invoice_id,
                    billing_period,status,billing_entity_id
                FROM bills_offline WHERE id='$billId' AND admin_id='$adminId' AND is_deleted=0 LIMIT 1");
            if (!$billQuery) throw new Exception("Unable to load bill: ".mysqli_error($this->db));
            if (mysqli_num_rows($billQuery) !== 1) throw new Exception("Bill not found for this client.");
            $bill = mysqli_fetch_assoc($billQuery);
        }

        $services = array(
            array("Taxi", "Cab", "bookings", "invoice", "booking_date", "pickup_datetime", "assign_date"),
            array("Bus", "Bus", "bus_bookings", "bus_invoice", "booking_datetime", "pickup_datetime_taxivaxi", "taxivaxi_assign_time"),
            array("Train", "Train", "train_bookings", "train_invoice", "booking_datetime", "pickup_datetime_taxivaxi", "taxivaxi_assign_time"),
            array("Hotel", "Hotel", "hotel_bookings", "hotel_invoice", "booking_date", "arrival_datetime", "taxivaxi_assign_time"),
            array("Flight", "Flight", "flight_bookings", "flight_invoice", "booking_datetime", "departure_datetime_taxivaxi", "taxivaxi_assign_time")
        );
        $rows = array();

        if ($billId <= 0 && !in_array($dateType, array("bill_date", "payment_date"), true)
            && in_array($category, array("all", "closing_balance", "unbilled_not_sent"), true)) {
            $parts = array();
            foreach ($services as $service) {
                list($display, $mapping, $bookingTable, $invoiceTable, $bookingDate, $serviceDate, $assignDate) = $service;
                if ($serviceType !== "all" && strtolower($display) !== $serviceType) continue;
                if ($dateType === "booking_date") $filterDate = $bookingDate;
                elseif ($dateType === "service_date") $filterDate = $serviceDate;
                elseif ($dateType === "assigned_date") $filterDate = $assignDate;
                else $filterDate = in_array($display, array("Taxi", "Hotel"), true) ? $serviceDate : $assignDate;
                $parts[] = "SELECT b.admin_id,be.id billing_entity_id,a.corporate_name,be.entity_name,
                        '$display' service_type,b.id booking_id,b.reference_no booking_reference,
                        DATE(b.$filterDate) report_date,DATE(b.$bookingDate) booking_date,
                        DATE(b.$serviceDate) service_date,DATE(b.$assignDate) assign_date,
                        NULL bill_date,NULL payment_date,
                        COALESCE(SUM(i.sub_total),0) amount,GROUP_CONCAT(DISTINCT i.id ORDER BY i.id) invoice_ids,
                        GROUP_CONCAT(DISTINCT CONCAT('Invoice #',i.id,' = Status ',i.status) ORDER BY i.id SEPARATOR ', ') invoice_statuses
                    FROM $bookingTable b
                    INNER JOIN admins a ON a.id=b.admin_id
                    INNER JOIN billing_entities be ON be.admin_id=b.admin_id AND be.entity_name=b.billing_entity AND be.is_deleted=0
                    INNER JOIN $invoiceTable i ON i.booking_id=b.id
                    WHERE b.admin_id='$adminId' AND b.is_deleted=0
                      AND DATE(b.$filterDate)>='$safeFrom' AND DATE(b.$filterDate)<='$safeTo'
                      AND i.status IN (1,2,6,7)
                      AND (b.offline_bill_id IS NULL OR TRIM(b.offline_bill_id)='' OR TRIM(b.offline_bill_id)='0')
                    GROUP BY b.admin_id,be.id,a.corporate_name,be.entity_name,b.id,b.reference_no,b.$bookingDate,b.$serviceDate,b.$assignDate";
            }
            $query = mysqli_query($this->db, "SELECT source.* FROM (".implode(" UNION ALL ", $parts).") source ORDER BY report_date DESC,booking_id DESC");
            if (!$query) throw new Exception("Unable to load unbilled bookings: ".mysqli_error($this->db));
            while ($row = mysqli_fetch_assoc($query)) {
                $rows[] = array_merge($row, array(
                    "ledger_category"=>"unbilled_not_sent", "bill_stage"=>"Unbilled Not Sent to Client",
                    "bill_id"=>0, "bill_reference_no"=>"", "tax_invoice_id"=>"",
                    "reimbursement_invoice_id"=>"", "billing_period"=>"", "mapped_at"=>""
                ));
            }
        }

        if ($category !== "unbilled_not_sent" || $billId > 0) {
            $parts = array();
            foreach ($services as $service) {
                list($display, $mapping, $bookingTable, $invoiceTable, $bookingDate, $serviceDate, $assignDate) = $service;
                if ($serviceType !== "all" && strtolower($display) !== $serviceType) continue;
                $paymentDateSql = "(SELECT MAX(r.transaction_date) FROM client_receipt_invoice_mapping rim
                    INNER JOIN client_receipts r ON r.id=rim.receipt_id
                    WHERE rim.bill_offline_id=bo.id AND rim.is_active=1 AND r.status<>'cancelled')";
                if ($dateType === "booking_date") $reportDateSql = "DATE(b.$bookingDate)";
                elseif ($dateType === "service_date") $reportDateSql = "DATE(b.$serviceDate)";
                elseif ($dateType === "assigned_date") $reportDateSql = "DATE(b.$assignDate)";
                elseif ($dateType === "bill_date") $reportDateSql = "DATE(COALESCE(bo.bill_date,bo.created))";
                elseif ($dateType === "payment_date") $reportDateSql = $paymentDateSql;
                else {
                    $defaultBookingDate = in_array($display, array("Taxi", "Hotel"), true) ? $serviceDate : $assignDate;
                    $reportDateSql = "CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN DATE(COALESCE(bo.bill_date,bo.created)) ELSE DATE(b.$defaultBookingDate) END";
                }
                $safeMapping = mysqli_real_escape_string($this->db, $mapping);
                $parts[] = "SELECT bo.admin_id,bo.billing_entity_id,a.corporate_name,be.entity_name,bo.id bill_id,
                        bo.bill_reference_no,bo.tax_invoice_id,bo.reimbursement_invoice_id,bo.billing_period,bo.status,
                        CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN 'bills_raised' WHEN bo.status=1 THEN 'verified_not_raised' ELSE 'unbilled_sent' END ledger_category,
                        CASE WHEN bo.is_tax_invoice=2 OR bo.status IN (6,7,2,3,4) THEN 'Bills Raised' WHEN bo.status=1 THEN 'Verified - Bill Not Raised' ELSE 'Unbilled Sent to Client' END bill_stage,
                        '$display' service_type,b.id booking_id,b.reference_no booking_reference,
                        DATE(b.$bookingDate) booking_date,DATE(b.$serviceDate) service_date,DATE(b.$assignDate) assign_date,
                        DATE(COALESCE(bo.bill_date,bo.created)) bill_date,$paymentDateSql payment_date,
                        $reportDateSql report_date,
                        COALESCE(SUM(i.sub_total),0) amount,GROUP_CONCAT(DISTINCT i.id ORDER BY i.id) invoice_ids,
                        GROUP_CONCAT(DISTINCT CONCAT('Invoice #',i.id,' = Status ',i.status) ORDER BY i.id SEPARATOR ', ') invoice_statuses,
                        MIN(m.created_at) mapped_at
                    FROM bills_offline bo
                    INNER JOIN admins a ON a.id=bo.admin_id
                    LEFT JOIN billing_entities be ON be.id=bo.billing_entity_id
                    INNER JOIN bills_offline_booking_mappings m ON m.bill_offline_id=bo.id AND m.service_type='$safeMapping' AND m.is_active=1
                    INNER JOIN $bookingTable b ON b.id=m.booking_id
                    LEFT JOIN $invoiceTable i ON i.booking_id=b.id
                    WHERE bo.admin_id='$adminId' AND bo.is_deleted=0 AND bo.system_generated=0 AND b.is_deleted=0
                    GROUP BY bo.id,a.corporate_name,be.entity_name,b.id,b.reference_no,b.$bookingDate,b.$serviceDate,b.$assignDate";
            }
            $conditions = array();
            if ($billId > 0) $conditions[] = "source.bill_id='$billId'";
            else {
                $conditions[] = "source.report_date>='$safeFrom'";
                $conditions[] = "source.report_date<='$safeTo'";
                if (!in_array($category, array("all", "closing_balance"), true)) {
                    $safeCategory = mysqli_real_escape_string($this->db, $category);
                    $conditions[] = "source.ledger_category='$safeCategory'";
                }
            }
            $query = mysqli_query($this->db, "SELECT source.* FROM (".implode(" UNION ALL ", $parts).") source
                WHERE ".implode(" AND ", $conditions)." ORDER BY source.report_date DESC,source.bill_id DESC,source.booking_id DESC");
            if (!$query) throw new Exception("Unable to load bill booking report: ".mysqli_error($this->db));
            while ($row = mysqli_fetch_assoc($query)) $rows[] = $row;
        }

        $total = 0;
        foreach ($rows as $row) $total += (float)$row["amount"];
        return array(
            "bill"=>$bill,
            "filters"=>array("bill_id"=>$billId, "category"=>$category, "date_type"=>$dateType,
                "service_type"=>$serviceType, "from_date"=>$from, "to_date"=>$to),
            "summary"=>array("row_count"=>count($rows), "total_amount"=>$total),
            "rows"=>$rows
        );
    }

    private function csvCell($value)
    {
        $value = (string)$value;
        if ($value !== "" && in_array($value[0], array("=", "+", "-", "@"), true)) $value = "'".$value;
        return '"'.str_replace('"', '""', $value).'"';
    }

    private function outputBillBookingCsv($report)
    {
        $headers = array("Client", "Billing Entity", "Category", "Report Date", "Service Date", "Assign Date",
            "Service", "Booking Reference", "Booking ID", "Bill Reference", "Tax Invoice",
            "Reimbursement Invoice", "Amount", "Service Invoice Status", "Mapped On");
        $lines = array(implode(",", array_map(array($this, "csvCell"), $headers)));
        foreach ($report["rows"] as $row) {
            $values = array($row["corporate_name"], $row["entity_name"], $row["bill_stage"], $row["report_date"],
                $row["service_date"], $row["assign_date"], $row["service_type"], $row["booking_reference"],
                $row["booking_id"], $row["bill_reference_no"], $row["tax_invoice_id"],
                $row["reimbursement_invoice_id"], $row["amount"], $row["invoice_statuses"], $row["mapped_at"]);
            $lines[] = implode(",", array_map(array($this, "csvCell"), $values));
        }
        $reportCategory = isset($report["filters"]["category"])
            ? $report["filters"]["category"]
            : "bill-booking";
        $filePrefix = $reportCategory === "unbilled_not_sent"
            ? "unbilled-not-sent"
            : "bill-booking-report";
        header("Content-Type: text/csv; charset=utf-8");
        header('Content-Disposition: attachment; filename="'.$filePrefix.'-'.date("Y-m-d").'.csv"');
        echo "\xEF\xBB\xBF".implode("\r\n", $lines);
        exit;
    }

    private function billbookingreport()
    {
        $admin = $this->authenticate();
        $report = $this->billBookingReportData((int)$admin["admin_id"]);
        $format = isset($this->_request["format"])
            ? strtolower(trim((string)$this->_request["format"]))
            : "json";

        if (empty($report["rows"])) {
            // A browser download must not unexpectedly render a JSON error.
            // Return a valid CSV containing the no-result message instead.
            if ($format === "csv") {
                $category = isset($report["filters"]["category"])
                    ? $report["filters"]["category"]
                    : "bill-booking";
                $filePrefix = $category === "unbilled_not_sent"
                    ? "unbilled-not-sent"
                    : "bill-booking-report";
                header("Content-Type: text/csv; charset=utf-8");
                header('Content-Disposition: attachment; filename="'.$filePrefix.'-'.date("Y-m-d").'.csv"');
                echo "\xEF\xBB\xBF".$this->csvCell("No Result Found for selected filters.")."\r\n";
                exit;
            }
            $this->fail("No Result Found for selected filters.", 404);
        }

        if ($format === "csv") $this->outputBillBookingCsv($report);
        $report["client"] = $this->clientProfile($admin);
        $this->ok($report);
    }

    private function downloadbillbookingreport()
    {
        // This endpoint is consumed as an API, so return the standard
        // billing-client JSON envelope instead of streaming a CSV file.
        $admin = $this->authenticate();
        $report = $this->billBookingReportData((int)$admin["admin_id"]);
        if (empty($report["rows"])) $this->fail("No Result Found");

        $report["client"] = $this->clientProfile($admin);
        $this->ok($report);
    }

    /**
     * Dedicated endpoints used by the client portal's "Unbilled Not Sent"
     * tab. Keeping the category server-side prevents a caller from changing
     * the tab request into a different billing report accidentally.
     */
    private function unbillednotsent()
    {
        $this->_request["category"] = "unbilled_not_sent";
        $this->_request["format"] = "json";
        $this->billbookingreport();
    }

    private function downloadunbillednotsent()
    {
        $this->_request["category"] = "unbilled_not_sent";
        $this->_request["format"] = "csv";
        $this->billbookingreport();
    }

    private function dashboard()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $bills = $this->billRows($adminId);
        $receipts = $this->receiptRows($adminId);
        $ledger = $this->ledgerRows($adminId);
        $this->ok(array("client"=>$this->clientProfile($admin), "summary"=>$this->summary($bills,$receipts,$ledger)));
    }

    private function allbill()
    {
        $admin = $this->authenticate();
        $adminId = (int)$admin["admin_id"];
        $bills = $this->billRows($adminId, true, true);
        $receipts = $this->receiptRows($adminId);
        $ledger = $this->ledgerRows($adminId);
        $this->ok(array(
            "client"=>$this->clientProfile($admin),
            "summary"=>$this->summary($bills,$receipts,$ledger),
            "ledger"=>$ledger,
            "bills"=>$bills,
            "receipts"=>$receipts
        ));
    }

    public function processApi()
    {
        $function = strtolower(trim(str_replace("/", "", isset($_REQUEST["request"]) ? $_REQUEST["request"] : "")));
        $allowed = array("allbill", "dashboard", "ledger", "bills", "receipts", "billingentity", "billingentities",
            "balancereconciliationhistory", "getopeningbalancelogs", "billbookingreport", "downloadbillbookingreport",
            "unbillednotsent", "downloadunbillednotsent", "downloadclientreceipts", "downloadclientledger");
        if (!in_array($function, $allowed, true)) $this->fail("Endpoint not found.", 404);
        try {
            $this->$function();
        } catch (Exception $e) {
            $this->fail($e->getMessage());
        }
    }
}

$api = new BillingClient();
$api->processApi();
