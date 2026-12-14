<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=utf-8");
error_reporting(E_ERROR | E_PARSE);
require_once("../db.php");
require_once("../Rest.inc.php");

class ClientReceipts extends REST
{
    private $db;

    public function __construct()
    {
        parent::__construct();
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD, DB);
        mysqli_set_charset($this->db, "utf8mb4");
    }

    public function __destruct() { if ($this->db) mysqli_close($this->db); }
    private function out($data) { $this->response(json_encode($data), 200); }
    private function ok($response = array(), $message = "") { $this->out(array("success"=>"1","message"=>$message,"response"=>$response)); }
    private function fail($message) { $this->out(array("success"=>"0","error"=>$message)); }
    private function val($key, $default = null) { return isset($this->_request[$key]) ? $this->_request[$key] : $default; }

    private function ensureReceiptAdjustmentColumns()
    {
        $columns=array(
            "other_amount"=>"DECIMAL(15,2) NOT NULL DEFAULT 0",
            "advance_tds"=>"DECIMAL(15,2) NOT NULL DEFAULT 0","advance_other"=>"DECIMAL(15,2) NOT NULL DEFAULT 0",
            "on_account_tds"=>"DECIMAL(15,2) NOT NULL DEFAULT 0","on_account_other"=>"DECIMAL(15,2) NOT NULL DEFAULT 0",
            "opening_balance_tds"=>"DECIMAL(15,2) NOT NULL DEFAULT 0","opening_balance_other"=>"DECIMAL(15,2) NOT NULL DEFAULT 0"
        );
        foreach($columns as $column=>$definition){
            $check=mysqli_query($this->db,"SHOW COLUMNS FROM client_receipts LIKE '$column'");
            if(!$check)throw new Exception("Unable to verify receipt adjustment fields: ".mysqli_error($this->db));
            if(!mysqli_num_rows($check)&&!mysqli_query($this->db,"ALTER TABLE client_receipts ADD `$column` $definition"))
                throw new Exception("Unable to add receipt adjustment field $column: ".mysqli_error($this->db));
        }
    }

    private function user()
    {
        if ($this->get_request_method() !== "POST") $this->fail("Method Not Acceptable");
        $token = mysqli_real_escape_string($this->db, (string) $this->val("access_token", ""));
        $q = mysqli_query($this->db, "SELECT taxivaxi_admin_id FROM taxivaxi_admins_access_tokens WHERE access_token='$token' LIMIT 1");
        if (!$q || mysqli_num_rows($q) !== 1) $this->fail("Access Token Invalid");
        $row = mysqli_fetch_assoc($q);
        return (int) $row["taxivaxi_admin_id"];
    }

    private function financialYear()
    {
        return date("n") >= 4 ? (int) date("y") : (int) date("y", strtotime("-1 year"));
    }

    private function financialYearForDate($date)
    {
        $timestamp=strtotime($date);
        if(!$timestamp)$timestamp=time();
        return (int)date("n",$timestamp)>=4
            ? (int)date("y",$timestamp)
            : (int)date("y",strtotime("-1 year",$timestamp));
    }

    private function receiptStatus($amount, $mapped)
    {
        if ($mapped <= 0) return "pending_mapping";
        return $mapped + 0.001 >= $amount ? "fully_mapped" : "partially_mapped";
    }

    private function receiptAllocatedAmount($receipt)
    {
        return round((float)$receipt["mapped_amount"]+(float)$receipt["advance_amount"]+(float)$receipt["on_account_amount"]+(float)$receipt["opening_balance_amount"],2);
    }

    private function updateBillStatus($billId)
    {
        $billId = (int) $billId;
        $q = mysqli_query($this->db, "SELECT bill_amount,payment_amount_received,payment_tds,COALESCE(payment_other,0) payment_other FROM bills_offline WHERE id='$billId' AND COALESCE(system_generated,0)=0 FOR UPDATE");
        if (!$q || !mysqli_num_rows($q)) throw new Exception("Bill not found.");
        $bill = mysqli_fetch_assoc($q);
        $paid = (float)$bill["payment_amount_received"] + (float)$bill["payment_tds"] + (float)$bill["payment_other"];
        $pending = max(0, (float)$bill["bill_amount"] - $paid);
        $status = ($pending <= 10) ? 4 : (($paid > 0) ? 3 : 2);
        $paymentStatus = ($status === 4) ? 1 : (($status === 3) ? 2 : 0);
        $diff = ($status === 4) ? 0 : $pending;
        if (!mysqli_query($this->db, "UPDATE bills_offline SET status='$status',payment_status='$paymentStatus',payment_diff='$diff' WHERE id='$billId'"))
            throw new Exception(mysqli_error($this->db));
        return array("status"=>$status,"pending_amount"=>$pending);
    }

    private function reconcileBillLedger($clientId, $entityId, $financialYear)
    {
        $start=sprintf("20%02d-04-01 00:00:00",$financialYear);
        $end=sprintf("20%02d-04-01 00:00:00",($financialYear+1)%100);
        $q=mysqli_query($this->db,"SELECT id,opening_balance FROM bill_offline_admin_opening_balance
            WHERE admin_id='$clientId' AND billing_entity_id='$entityId' AND selected_year='$financialYear' FOR UPDATE");
        if(!$q) throw new Exception("Unable to read client ledger: ".mysqli_error($this->db));
        if(!mysqli_num_rows($q)){
            if(!mysqli_query($this->db,"INSERT INTO bill_offline_admin_opening_balance
                (admin_id,balance,opening_balance,billing_entity_id,selected_year)
                VALUES ('$clientId','0','0','$entityId','$financialYear')"))
                throw new Exception("Unable to create client ledger: ".mysqli_error($this->db));
            $ledger=array("id"=>mysqli_insert_id($this->db),"opening_balance"=>0);
        }else{
            $ledger=mysqli_fetch_assoc($q);
        }
        $closing=(float)$ledger["opening_balance"];
        $bills=mysqli_query($this->db,"SELECT id,bill_amount FROM bills_offline
            WHERE admin_id='$clientId' AND billing_entity_id='$entityId' AND is_deleted=0 AND COALESCE(system_generated,0)=0
              AND bill_date>='$start' AND bill_date<'$end'
              AND status IN (1,2,3,4,6,7,11)
            ORDER BY bill_date,id FOR UPDATE");
        $ledgerUpdates=array();
        while($bill=mysqli_fetch_assoc($bills)){
            $opening=$closing;
            $closing=round($opening+(float)$bill["bill_amount"],2);
            $ledgerUpdates[]=array("id"=>(int)$bill["id"],"opening"=>$opening,"closing"=>$closing);
        }
        foreach(array_chunk($ledgerUpdates,250) as $updateChunk){
            $ids=array(); $openingCases=array(); $closingCases=array();
            foreach($updateChunk as $update){
                $id=$update["id"]; $ids[]=$id;
                $openingCases[]="WHEN $id THEN {$update["opening"]}";
                $closingCases[]="WHEN $id THEN {$update["closing"]}";
            }
            $idList=implode(",",$ids);
            if(!mysqli_query($this->db,"UPDATE bills_offline SET
                opening_balance=CASE id ".implode(" ",$openingCases)." END,
                closing_balance=CASE id ".implode(" ",$closingCases)." END
                WHERE id IN ($idList)"))throw new Exception("Unable to update bill closing balances: ".mysqli_error($this->db));
        }
        $paymentQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(COALESCE(NULLIF(p.payment_total_amount,0),
                COALESCE(p.payment_amount_received,0)+COALESCE(p.payment_tds,0))),0) direct_payments
            FROM bills_offline_payment_log p
            INNER JOIN bills_offline b ON b.id=p.bill_offline_id
            WHERE b.admin_id='$clientId' AND b.billing_entity_id='$entityId' AND b.is_deleted=0
              AND COALESCE(b.system_generated,0)=0
              AND NOT EXISTS (
                  SELECT 1 FROM client_receipt_invoice_mapping m
                  INNER JOIN client_receipts r ON r.id=m.receipt_id
                  WHERE m.bill_offline_id=p.bill_offline_id AND r.transaction_date=p.payment_date
                    AND p.payment_reference_no=IF(NULLIF(r.reference_number,'') IS NULL,r.receipt_number,r.reference_number)
              )");
        if(!$paymentQuery) throw new Exception("Unable to calculate direct payments: ".mysqli_error($this->db));
        $directPayments=(float)mysqli_fetch_assoc($paymentQuery)["direct_payments"];
        /* Amount explicitly applied to the brought-forward balance has already
         * reduced opening_balance.  Do not subtract that portion again here. */
        $receiptQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(amount_received
                -opening_balance_amount-COALESCE(opening_balance_tds,0)-COALESCE(opening_balance_other,0)),0) receipt_total
            FROM client_receipts
            WHERE client_id='$clientId' AND billing_entity_id='$entityId' AND status<>'cancelled'
              AND transaction_date>='$start' AND transaction_date<'$end'");
        if(!$receiptQuery) throw new Exception("Unable to calculate client receipts: ".mysqli_error($this->db));
        $receiptTotal=(float)mysqli_fetch_assoc($receiptQuery)["receipt_total"];
        $ledgerClosing=round($closing-$directPayments-$receiptTotal,2);
        if(!mysqli_query($this->db,"UPDATE bill_offline_admin_opening_balance SET balance='$ledgerClosing' WHERE id='{$ledger["id"]}'"))
            throw new Exception("Unable to update client closing balance: ".mysqli_error($this->db));
    }

    private function reconcileAllBillLedgers($clientId, $entityId, $ensureFinancialYear = null)
    {
        $clientId=(int)$clientId;$entityId=(int)$entityId;
        $reconciled=array();
        if($ensureFinancialYear!==null){
            $ensureFinancialYear=(int)$ensureFinancialYear;
            $this->reconcileBillLedger($clientId,$entityId,$ensureFinancialYear);
            $reconciled[$ensureFinancialYear]=true;
        }
        $years=mysqli_query($this->db,"SELECT selected_year FROM bill_offline_admin_opening_balance
            WHERE admin_id='$clientId' AND billing_entity_id='$entityId' ORDER BY selected_year");
        if(!$years)throw new Exception("Unable to read client ledger years: ".mysqli_error($this->db));
        while($row=mysqli_fetch_assoc($years)){
            $year=(int)$row["selected_year"];
            if(isset($reconciled[$year]))continue;
            $this->reconcileBillLedger($clientId,$entityId,$year);
            $reconciled[$year]=true;
        }
    }

    private function logAction($receiptId, $action, $userId, $remarks = "", $old = null, $new = null)
    {
        $action = mysqli_real_escape_string($this->db, $action);
        $remarks = mysqli_real_escape_string($this->db, $remarks);
        $old = mysqli_real_escape_string($this->db, json_encode($old));
        $new = mysqli_real_escape_string($this->db, json_encode($new));
        $ip = mysqli_real_escape_string($this->db, isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "");
        mysqli_query($this->db, "INSERT INTO client_receipt_logs
            (receipt_id,action,old_value,new_value,remarks,performed_by,ip_address)
            VALUES ('$receiptId','$action','$old','$new','$remarks','$userId','$ip')");
    }

    private function ensureOpeningBalanceLogTable()
    {
        if (!mysqli_query($this->db, "CREATE TABLE IF NOT EXISTS bill_offline_opening_balance_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, ledger_id BIGINT UNSIGNED NOT NULL,
            admin_id BIGINT UNSIGNED NOT NULL, billing_entity_id BIGINT UNSIGNED NOT NULL,
            financial_year SMALLINT UNSIGNED NOT NULL, action VARCHAR(50) NOT NULL,
            source VARCHAR(50) NOT NULL DEFAULT 'opening_balance', source_id BIGINT UNSIGNED NULL,
            opening_balance_before DECIMAL(15,2) NOT NULL DEFAULT 0, opening_balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
            closing_balance_before DECIMAL(15,2) NOT NULL DEFAULT 0, closing_balance_after DECIMAL(15,2) NOT NULL DEFAULT 0,
            comment TEXT NULL, details LONGTEXT NULL, performed_by BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id),
            KEY idx_opening_ledger(ledger_id,created_at), KEY idx_opening_client_entity(admin_id,billing_entity_id,financial_year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) throw new Exception("Unable to prepare opening balance audit logs: ".mysqli_error($this->db));
    }

    private function logOpeningBalanceReceiptAction($clientId, $entityId, $financialYear, $receiptId, $action, $amount, $comment, $userId, $closingBefore, $openingBefore = null)
    {
        $this->ensureOpeningBalanceLogTable();
        $ledgerQuery=mysqli_query($this->db,"SELECT id,opening_balance,balance FROM bill_offline_admin_opening_balance
            WHERE admin_id='".(int)$clientId."' AND billing_entity_id='".(int)$entityId."' AND selected_year='".(int)$financialYear."' LIMIT 1");
        if(!$ledgerQuery||!mysqli_num_rows($ledgerQuery))throw new Exception("Opening balance ledger not found after receipt reconciliation.");
        $ledger=mysqli_fetch_assoc($ledgerQuery);
        $action=mysqli_real_escape_string($this->db,$action);$comment=mysqli_real_escape_string($this->db,$comment);
        $details=mysqli_real_escape_string($this->db,json_encode(array('receipt_id'=>(int)$receiptId,'against_opening_balance_amount'=>round((float)$amount,2))));
        if(!mysqli_query($this->db,"INSERT INTO bill_offline_opening_balance_logs
            (ledger_id,admin_id,billing_entity_id,financial_year,action,source,source_id,opening_balance_before,opening_balance_after,
             closing_balance_before,closing_balance_after,comment,details,performed_by) VALUES
            ('{$ledger['id']}','".(int)$clientId."','".(int)$entityId."','".(int)$financialYear."','$action','client_receipt','".(int)$receiptId."',
             '".round($openingBefore===null?(float)$ledger['opening_balance']:(float)$openingBefore,2)."','{$ledger['opening_balance']}','".round((float)$closingBefore,2)."','{$ledger['balance']}','$comment','$details','".(int)$userId."')"))
            throw new Exception("Unable to save receipt opening balance audit log: ".mysqli_error($this->db));
    }

    /* A receipt against opening balance changes the brought-forward amount
     * itself. $delta is positive when applying a receipt and negative when it
     * is removed/edited down.  The row lock keeps concurrent receipts safe. */
    private function adjustLedgerOpeningBalance($clientId, $entityId, $financialYear, $delta)
    {
        $clientId=(int)$clientId; $entityId=(int)$entityId; $financialYear=(int)$financialYear;
        $delta=round((float)$delta,2);
        $q=mysqli_query($this->db,"SELECT id,opening_balance,balance FROM bill_offline_admin_opening_balance
            WHERE admin_id='$clientId' AND billing_entity_id='$entityId' AND selected_year='$financialYear' FOR UPDATE");
        if(!$q)throw new Exception("Unable to read opening balance ledger: ".mysqli_error($this->db));
        if(!mysqli_num_rows($q)){
            if(!mysqli_query($this->db,"INSERT INTO bill_offline_admin_opening_balance
                (admin_id,balance,opening_balance,billing_entity_id,selected_year) VALUES ('$clientId','0','0','$entityId','$financialYear')"))
                throw new Exception("Unable to create opening balance ledger: ".mysqli_error($this->db));
            $q=mysqli_query($this->db,"SELECT id,opening_balance,balance FROM bill_offline_admin_opening_balance WHERE id='".mysqli_insert_id($this->db)."' FOR UPDATE");
        }
        $ledger=mysqli_fetch_assoc($q); $before=(float)$ledger['opening_balance'];
        /* Opening balance can legitimately become negative: it represents a
         * client credit/excess collection carried into the ledger. */
        $after=round($before-$delta,2);
        if(!mysqli_query($this->db,"UPDATE bill_offline_admin_opening_balance SET opening_balance='$after' WHERE id='{$ledger['id']}'"))
            throw new Exception("Unable to update opening balance: ".mysqli_error($this->db));
        $ledger['opening_balance_before']=$before; $ledger['opening_balance_after']=$after;
        return $ledger;
    }

    public function processApi()
    {
        $func = strtolower(trim(str_replace("/", "", isset($_REQUEST["request"]) ? $_REQUEST["request"] : "")));
        if ($func && method_exists($this, $func)) {
            try {
                if(in_array($func,array("createreceipt","mapreceipt","unmapreceipt","updatereceiptmapping","updatereceiptallocation","updatereceiptamount","cancelreceipt"),true))
                    $this->ensureReceiptAdjustmentColumns();
                $this->$func();
            } catch (Exception $e) {
                $this->fail($e->getMessage());
            }
        }
        $this->response("", 404);
    }

    private function metadata()
    {
        $this->user();
        $clients = array(); $modes = array();
        mysqli_query($this->db, "INSERT INTO receipt_payment_modes (code,name,is_active) VALUES
            ('razorpay','Razorpay',1),('payu','PayU',1)
            ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1");
        $q = mysqli_query($this->db, "SELECT id,corporate_name FROM admins WHERE is_deleted=0 ORDER BY corporate_name");
        while ($r = mysqli_fetch_assoc($q)) $clients[] = $r;
        $q = mysqli_query($this->db, "SELECT id,code,name FROM receipt_payment_modes WHERE is_active=1 ORDER BY id");
        while ($r = mysqli_fetch_assoc($q)) $modes[] = $r;
        $this->ok(array("clients"=>$clients,"payment_modes"=>$modes));
    }

    private function entities()
    {
        $this->user();
        $clientId = (int) $this->val("client_id");
        $data = array();
        $q = mysqli_query($this->db, "SELECT id,entity_name FROM billing_entities WHERE admin_id='$clientId' AND is_deleted=0 ORDER BY entity_name");
        while ($r = mysqli_fetch_assoc($q)) $data[] = $r;
        $this->ok($data);
    }

    private function currentopeningbalance()
    {
        $this->user();
        $clientId=(int)$this->val("client_id");
        $entityId=(int)$this->val("billing_entity_id");
        $transactionDate=(string)$this->val("transaction_date",date("Y-m-d"));
        if(!$clientId||!$entityId)$this->fail("Client and billing entity are required.");
        if(!strtotime($transactionDate))$this->fail("A valid transaction date is required.");
        $entity=mysqli_query($this->db,"SELECT id FROM billing_entities
            WHERE id='$entityId' AND admin_id='$clientId' AND is_deleted=0 LIMIT 1");
        if(!$entity||!mysqli_num_rows($entity))$this->fail("Billing entity does not belong to the selected client.");
        $financialYear=$this->financialYearForDate($transactionDate);
        $q=mysqli_query($this->db,"SELECT opening_balance FROM bill_offline_admin_opening_balance
            WHERE admin_id='$clientId' AND billing_entity_id='$entityId' AND selected_year='$financialYear' LIMIT 1");
        if(!$q)$this->fail("Unable to load the current opening balance: ".mysqli_error($this->db));
        $openingBalance=mysqli_num_rows($q)?(float)mysqli_fetch_assoc($q)["opening_balance"]:0;
        $this->ok(array(
            "financial_year"=>$financialYear,
            "financial_year_label"=>sprintf("20%02d-%02d",$financialYear,($financialYear+1)%100),
            "opening_balance"=>round($openingBalance,2)
        ));
    }

    private function createeligibleinvoices()
    {
        $this->user();
        $clientId=(int)$this->val("client_id");
        $entityId=(int)$this->val("billing_entity_id");
        if(!$clientId||!$entityId)$this->fail("Client and billing entity are required.");
        $q=mysqli_query($this->db,"SELECT b.id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,b.bill_amount,
            COALESCE(b.payment_amount_received,0) payment_amount_received,COALESCE(b.payment_tds,0) payment_tds,
            COALESCE(b.payment_other,0) payment_other,
            GREATEST(b.bill_amount-COALESCE(b.payment_amount_received,0)-COALESCE(b.payment_tds,0)-COALESCE(b.payment_other,0),0) pending_amount
            FROM bills_offline b
            WHERE b.admin_id='$clientId' AND b.billing_entity_id='$entityId'
              AND b.is_deleted=0 AND COALESCE(b.system_generated,0)=0 AND b.status IN (2,3)
            HAVING pending_amount>0
            ORDER BY b.bill_date,b.id LIMIT 500");
        if(!$q)$this->fail(mysqli_error($this->db));
        $rows=array();while($row=mysqli_fetch_assoc($q))$rows[]=$row;
        $this->ok($rows);
    }

    private function dashboard()
    {
        $this->user();
        $q = mysqli_query($this->db, "SELECT
            COUNT(*) total_receipts,
            SUM(receipt_date=CURDATE() AND status<>'cancelled') todays_receipts,
            COALESCE(SUM(IF(status<>'cancelled',LEAST(advance_amount,GREATEST(amount_received-mapped_amount,0)),0)),0) advance_amount,
            COALESCE(SUM(IF(status<>'cancelled',on_account_amount,0)),0) on_account_amount,
            COALESCE(SUM(IF(status<>'cancelled',opening_balance_amount,0)),0) opening_balance_amount,
            COALESCE(SUM(IF(status<>'cancelled',mapped_amount,0)),0) mapped_amount,
            COALESCE(SUM(IF(status<>'cancelled',GREATEST(amount_received-mapped_amount-advance_amount-on_account_amount-opening_balance_amount,0),0)),0) pending_mapping_amount,
            COALESCE(SUM(IF(status='cancelled',amount_received,0)),0) cancelled_amount,
            COALESCE(SUM(IF(status<>'cancelled' AND YEAR(receipt_date)=YEAR(CURDATE()) AND MONTH(receipt_date)=MONTH(CURDATE()),amount_received,0)),0) this_month_collection
            FROM client_receipts");
        $this->ok(mysqli_fetch_assoc($q));
    }

    private function createreceipt()
    {
        $userId = $this->user();
        $clientId=(int)$this->val("client_id"); $entityId=(int)$this->val("billing_entity_id");
        $modeId=(int)$this->val("payment_mode_id");
        $modeCode=mysqli_real_escape_string($this->db,strtolower(trim((string)$this->val("payment_mode_code",""))));
        if($modeCode!==""){
            $modeLookup=mysqli_query($this->db,"SELECT id FROM receipt_payment_modes WHERE code='$modeCode' AND is_active=1 LIMIT 1");
            if($modeLookup&&mysqli_num_rows($modeLookup))$modeId=(int)mysqli_fetch_assoc($modeLookup)["id"];
        }
        $amount=round((float)$this->val("amount_received"),2);
        $tds=round((float)$this->val("tds_amount",0),2); $receiptDate=$this->val("receipt_date");
        $transactionDate=$this->val("transaction_date"); $type=$this->val("receipt_type");
        $receiptTypes=json_decode((string)$this->val("receipt_types","[]"),true);
        if(!is_array($receiptTypes)||!count($receiptTypes))$receiptTypes=array($type);
        $receiptTypes=array_values(array_unique(array_intersect($receiptTypes,array("against_invoice","advance","on_account","against_opening_balance"))));
        $hasAgainst=in_array("against_invoice",$receiptTypes,true);
        $hasAdvance=in_array("advance",$receiptTypes,true);
        $hasOnAccount=in_array("on_account",$receiptTypes,true);
        $hasOpeningBalance=in_array("against_opening_balance",$receiptTypes,true);
        $advanceAmount=round((float)$this->val("advance_amount",0),2);
        $onAccountAmount=round((float)$this->val("on_account_amount",0),2);
        $openingBalanceAmount=round((float)$this->val("opening_balance_amount",0),2);
        $advanceTds=round((float)$this->val("advance_tds",0),2); $advanceOther=round((float)$this->val("advance_other",0),2);
        $onAccountTds=round((float)$this->val("on_account_tds",0),2); $onAccountOther=round((float)$this->val("on_account_other",0),2);
        $openingBalanceTds=round((float)$this->val("opening_balance_tds",0),2); $openingBalanceOther=round((float)$this->val("opening_balance_other",0),2);
        $allocations=json_decode((string)$this->val("bill_allocations","[]"),true);
        if(!is_array($allocations))$this->fail("Invalid bill allocation data.");
        if(!$clientId)$this->fail("Client is required.");
        if(!$entityId)$this->fail("Billing entity is required.");
        if(!$modeId)$this->fail("Please select a valid Payment Mode.");
        $validMode=mysqli_query($this->db,"SELECT id FROM receipt_payment_modes WHERE id='$modeId' AND is_active=1 LIMIT 1");
        if(!$validMode||!mysqli_num_rows($validMode))$this->fail("Selected Payment Mode is invalid or inactive. Please select it again.");
        if($amount<=0)$this->fail("Receipt Amount must be greater than zero.");
        if($tds<0)$this->fail("TDS Amount cannot be negative.");
        if(!count($receiptTypes))$this->fail("Select at least one receipt type.");
        $type=$hasAgainst?"against_invoice":($hasAdvance?"advance":($hasOnAccount?"on_account":"against_opening_balance"));
        if($hasAgainst && !count($allocations)) $this->fail("At least one billing reference is required for an Against Invoice receipt.");
        if(!$hasAgainst&&count($allocations))$this->fail("Bill allocations are only allowed with Against Invoice.");
        if(!$hasAdvance&&$advanceAmount>0)$this->fail("Advance amount is only allowed when Advance is selected.");
        if(!$hasOnAccount&&$onAccountAmount>0)$this->fail("On Account amount is only allowed when On Account is selected.");
        if($hasAdvance&&$advanceAmount<=0)$this->fail("Enter a positive Advance Amount.");
        if($hasOnAccount&&$onAccountAmount<=0)$this->fail("Enter a positive On Account Amount.");
        if(!$hasOpeningBalance&&$openingBalanceAmount>0)$this->fail("Opening Balance amount is only allowed when Against Opening Balance is selected.");
        if($hasOpeningBalance&&$openingBalanceAmount<=0)$this->fail("Enter a positive Against Opening Balance Amount.");
        $typeAdjustments=array(
            "Advance"=>array($hasAdvance,$advanceAmount,$advanceTds,$advanceOther),
            "On Account"=>array($hasOnAccount,$onAccountAmount,$onAccountTds,$onAccountOther),
            "Against Opening Balance"=>array($hasOpeningBalance,$openingBalanceAmount,$openingBalanceTds,$openingBalanceOther)
        );
        foreach($typeAdjustments as $label=>$adjustment){
            if(!$adjustment[0]&&abs($adjustment[2]+$adjustment[3])>0.001)$this->fail("$label adjustments require the matching receipt type.");
            if($adjustment[2]<0)$this->fail("$label TDS cannot be negative.");
            if($adjustment[0]&&$adjustment[1]+$adjustment[2]+$adjustment[3]<=0)$this->fail("$label Payment + TDS + Other must be greater than zero.");
        }
        $allocationOther=0;
        if($hasAgainst){
            $allocationAmount=0; $allocationTds=0; $allocationOther=0; $seenBills=array();
            foreach($allocations as $allocation){
                $allocationBillId=isset($allocation["bill_offline_id"])?(int)$allocation["bill_offline_id"]:0;
                $mappedAmount=isset($allocation["amount"])?round((float)$allocation["amount"],2):0;
                $mappedTds=isset($allocation["tds"])?round((float)$allocation["tds"],2):0;
                $mappedOther=isset($allocation["other"])?round((float)$allocation["other"],2):0;
                if(!$allocationBillId||$mappedAmount<=0||$mappedTds<0)$this->fail("Every selected bill requires a positive Amount Received and valid TDS.");
                if(isset($seenBills[$allocationBillId]))$this->fail("A billing reference cannot be selected more than once.");
                $seenBills[$allocationBillId]=true; $allocationAmount+=$mappedAmount; $allocationTds+=$mappedTds; $allocationOther+=$mappedOther;
            }
            $allocationAmount=round($allocationAmount,2); $tds=round($allocationTds+$tds,2);
        }
        $tds=round($tds+$advanceTds+$onAccountTds+$openingBalanceTds,2);
        $other=round($allocationOther+$advanceOther+$onAccountOther+$openingBalanceOther,2);
        // Allocations may be lower than the receipt amount; the difference is
        // retained as unallocated and can be mapped later. Never over-allocate.
        $totalAllocated=round(($hasAgainst?$allocationAmount:0)+$advanceAmount+$onAccountAmount+$openingBalanceAmount+$tds+$other,2);
        $allocationDifference=round($totalAllocated-$amount,2);
        if($allocationDifference>0.001)
            $this->fail("Payment + TDS + Other allocations ".number_format($totalAllocated,2)." are greater than Receipt Amount ".number_format($amount,2)." by ".number_format($allocationDifference,2).". Please reduce the allocation.");
        $storedAdvanceAmount=$hasAdvance?$advanceAmount:0;
        $storedOnAccountAmount=$hasOnAccount?$onAccountAmount:0;
        $storedOpeningBalanceAmount=$hasOpeningBalance?$openingBalanceAmount:0;
        if (!$receiptDate || !$transactionDate || $transactionDate > date("Y-m-d")) $this->fail("Transaction date cannot be in the future.");
        if(!trim((string)$this->val("remarks","")))$this->fail("Remarks are compulsory.");
        $upload=null; $extension=""; $mime="";
        if(isset($_FILES["receipt_document"])&&$_FILES["receipt_document"]["error"]!==UPLOAD_ERR_NO_FILE){
            if($_FILES["receipt_document"]["error"]!==UPLOAD_ERR_OK)$this->fail("Unable to upload receipt document.");
            $upload=$_FILES["receipt_document"];
            if((int)$upload["size"]>5*1024*1024)$this->fail("Receipt document must not exceed 5 MB.");
            $extension=strtolower(pathinfo($upload["name"],PATHINFO_EXTENSION));
            $allowed=array("pdf"=>"application/pdf","jpg"=>"image/jpeg","jpeg"=>"image/jpeg","png"=>"image/png");
            if(!isset($allowed[$extension]))$this->fail("Only PDF, JPG and PNG receipt documents are allowed.");
            $mime=function_exists("mime_content_type")?mime_content_type($upload["tmp_name"]):$upload["type"];
            if($mime!==$allowed[$extension])$this->fail("The uploaded receipt document type is invalid.");
        }
        $valid = mysqli_query($this->db, "SELECT id FROM billing_entities WHERE id='$entityId' AND admin_id='$clientId' AND is_deleted=0");
        if (!$valid || !mysqli_num_rows($valid)) $this->fail("Billing entity does not belong to the selected client.");

        $savedFile="";
        if($hasOpeningBalance)$this->ensureOpeningBalanceLogTable();
        try {
            mysqli_begin_transaction($this->db);
            /* Keep the receipt and the opening-balance ledger in the FY of
             * the bank transaction, including back-dated receipt entry. */
            $fy=$this->financialYearForDate($transactionDate);
            $q=mysqli_query($this->db,"SELECT COALESCE(MAX(sequence_number),0)+1 seq FROM client_receipts WHERE financial_year='$fy' FOR UPDATE");
            $seq=(int)mysqli_fetch_assoc($q)["seq"];
            $number=sprintf("RCPT/%02d-%02d/%06d",$fy,($fy+1)%100,$seq);
            $fields=array("reference_number","cheque_number","utr_number","bank_name","currency","remarks");
            $v=array(); foreach($fields as $f) $v[$f]=mysqli_real_escape_string($this->db,(string)$this->val($f,$f==="currency"?"INR":""));
            $type=mysqli_real_escape_string($this->db,$type); $receiptDate=mysqli_real_escape_string($this->db,$receiptDate);
            $transactionDate=mysqli_real_escape_string($this->db,$transactionDate);
            $sql="INSERT INTO client_receipts (receipt_number,financial_year,sequence_number,receipt_date,client_id,billing_entity_id,
                receipt_type,payment_mode_id,reference_number,cheque_number,utr_number,bank_name,transaction_date,amount_received,advance_amount,on_account_amount,opening_balance_amount,
                tds_amount,other_amount,advance_tds,advance_other,on_account_tds,on_account_other,opening_balance_tds,opening_balance_other,currency,remarks,created_by) VALUES
                ('$number','$fy','$seq','$receiptDate','$clientId','$entityId','$type','$modeId','{$v["reference_number"]}',
                '{$v["cheque_number"]}','{$v["utr_number"]}','{$v["bank_name"]}','$transactionDate','$amount','$storedAdvanceAmount','$storedOnAccountAmount','$storedOpeningBalanceAmount','$tds','$other',
                '$advanceTds','$advanceOther','$onAccountTds','$onAccountOther','$openingBalanceTds','$openingBalanceOther',
                '{$v["currency"]}','{$v["remarks"]}','$userId')";
            if (!mysqli_query($this->db,$sql)) throw new Exception(mysqli_error($this->db));
            $id=mysqli_insert_id($this->db);

            if($upload){
                $uploadDir=dirname(__DIR__,2)."/uploads/client-receipts";
                if(!is_dir($uploadDir)&&!mkdir($uploadDir,0755,true))throw new Exception("Unable to create receipt upload directory.");
                $safeOriginal=preg_replace('/[^A-Za-z0-9._-]/','_',basename($upload["name"]));
                $storedName="receipt_".$id."_".bin2hex(random_bytes(6)).".".$extension;
                $savedFile=$uploadDir."/".$storedName;
                if(!move_uploaded_file($upload["tmp_name"],$savedFile))throw new Exception("Unable to upload receipt document.");
                $documentName=mysqli_real_escape_string($this->db,$safeOriginal);
                $documentUrl=mysqli_real_escape_string($this->db,"/uploads/client-receipts/".$storedName);
                $documentMime=mysqli_real_escape_string($this->db,$mime);
                if(!mysqli_query($this->db,"INSERT INTO client_receipt_documents(receipt_id,document_name,document_url,mime_type,uploaded_by)
                    VALUES('$id','$documentName','$documentUrl','$documentMime','$userId')"))throw new Exception("Unable to save receipt document: ".mysqli_error($this->db));
            }

            $billResults=array(); $billFinancialYears=array();
            if($hasAgainst){
                $modeQuery=mysqli_query($this->db,"SELECT name FROM receipt_payment_modes WHERE id='$modeId'");
                $mode=mysqli_real_escape_string($this->db,mysqli_fetch_assoc($modeQuery)["name"]);
                $paymentReference=mysqli_real_escape_string($this->db,$v["reference_number"]?$v["reference_number"]:$number);
                $mappedSoFar=0;
                foreach($allocations as $allocation){
                    $billId=(int)$allocation["bill_offline_id"]; $mappedAmount=round((float)$allocation["amount"],2); $mappedTds=round((float)$allocation["tds"],2);
                    $mappedOther=isset($allocation["other"])?round((float)$allocation["other"],2):0;
                    $billQuery=mysqli_query($this->db,"SELECT id,bill_reference_no,bill_amount,payment_amount_received,payment_tds,COALESCE(payment_other,0) payment_other,created FROM bills_offline
                        WHERE id='$billId' AND admin_id='$clientId' AND billing_entity_id='$entityId' AND is_deleted=0
                          AND COALESCE(system_generated,0)=0 AND status IN (2,3) FOR UPDATE");
                    if(!$billQuery||!mysqli_num_rows($billQuery))throw new Exception("One of the selected billing references is no longer eligible.");
                    $bill=mysqli_fetch_assoc($billQuery); $pending=(float)$bill["bill_amount"]-(float)$bill["payment_amount_received"]-(float)$bill["payment_tds"]-(float)$bill["payment_other"];
                    $enteredNet=round($mappedAmount+$mappedTds+$mappedOther,2);
                    if($enteredNet>$pending+0.001)throw new Exception($bill["bill_reference_no"].": Entered allocation ".number_format($enteredNet,2)." is greater than invoice pending amount ".number_format(max(0,$pending),2).". Reduce Amount Received, TDS or Other adjustment.");
                    if(($mappedAmount+$mappedTds+$mappedOther)<-0.001)throw new Exception("Net allocation cannot be negative for ".$bill["bill_reference_no"].".");
                    if(!mysqli_query($this->db,"INSERT INTO client_receipt_invoice_mapping(receipt_id,bill_offline_id,mapped_amount,mapped_tds,mapped_other,mapped_by)
                        VALUES('$id','$billId','$mappedAmount','$mappedTds','$mappedOther','$userId')"))throw new Exception(mysqli_error($this->db));
                    $netMappedAmount=$mappedAmount+$mappedTds+$mappedOther;
                    $mappingId=mysqli_insert_id($this->db); $balanceBefore=$amount-$mappedSoFar; $mappedSoFar+=$mappedAmount;
                    if(!mysqli_query($this->db,"UPDATE bills_offline SET payment_amount_received=COALESCE(payment_amount_received,0)+'$mappedAmount',
                        payment_tds=COALESCE(payment_tds,0)+'$mappedTds',payment_other=COALESCE(payment_other,0)+'$mappedOther',payment_date='$transactionDate',payment_mode='$mode',payment_reference_no='$paymentReference',
                        payment_modified_by='$userId',payment_modified_at=NOW() WHERE id='$billId'"))throw new Exception("Unable to update mapped bill payment: ".mysqli_error($this->db));
                    mysqli_query($this->db,"INSERT INTO bills_offline_payment_log(bill_offline_id,payment_date,payment_mode,payment_amount_received,payment_tds,payment_total_amount,payment_reference_no,created_by)
                        VALUES('$billId','$transactionDate','$mode','$mappedAmount','$mappedTds','".($mappedAmount+$mappedTds+$mappedOther)."','$paymentReference','$userId')");
                    $billResults[$billId]=$this->updateBillStatus($billId); $billFinancialYears[$this->financialYearForDate($bill["created"])]=true;
                    mysqli_query($this->db,"INSERT INTO receipt_adjustment_history(receipt_id,mapping_id,adjustment_type,amount,balance_before,balance_after,performed_by)
                        VALUES('$id','$mappingId','mapped','$mappedAmount','$balanceBefore','".($balanceBefore-$mappedAmount)."','$userId')");
                    mysqli_query($this->db,"INSERT INTO bills_offline_balance_logs(bill_offline_id,admin_id,action_by,balance,created_by)
                        VALUES('$billId','$clientId','payment','".($mappedAmount+$mappedTds+$mappedOther)."','$userId')");
                    $this->logAction($id,"mapped",$userId,"Mapped during creation to ".$bill["bill_reference_no"],null,array("bill_offline_id"=>$billId,"amount"=>$mappedAmount,"tds"=>$mappedTds,"other"=>$mappedOther));
                }
                $status=$this->receiptStatus($amount,$mappedSoFar+$storedAdvanceAmount+$storedOnAccountAmount+$storedOpeningBalanceAmount+$tds+$other);
                if(!mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='$mappedSoFar',status='$status',updated_by='$userId' WHERE id='$id'"))throw new Exception(mysqli_error($this->db));
            }else{
                $status=$this->receiptStatus($amount,$storedAdvanceAmount+$storedOnAccountAmount+$storedOpeningBalanceAmount+$tds+$other);
                if(!mysqli_query($this->db,"UPDATE client_receipts SET status='$status',updated_by='$userId' WHERE id='$id'"))throw new Exception(mysqli_error($this->db));
            }
            $this->logAction($id,"created",$userId,$v["remarks"],null,array("receipt_number"=>$number,"amount"=>$amount,"opening_balance_amount"=>$storedOpeningBalanceAmount));
            $closingBefore=0;
            $ledgerBefore=mysqli_query($this->db,"SELECT balance FROM bill_offline_admin_opening_balance
                WHERE admin_id='$clientId' AND billing_entity_id='$entityId' AND selected_year='$fy' LIMIT 1");
            if($ledgerBefore&&mysqli_num_rows($ledgerBefore))$closingBefore=(float)mysqli_fetch_assoc($ledgerBefore)["balance"];
            $openingAdjustment=null;
            $openingBalanceSettlement=round($storedOpeningBalanceAmount+$openingBalanceTds+$openingBalanceOther,2);
            if($openingBalanceSettlement>0)$openingAdjustment=$this->adjustLedgerOpeningBalance($clientId,$entityId,$fy,$openingBalanceSettlement);
            $this->reconcileAllBillLedgers($clientId,$entityId,$fy);
            if($openingBalanceSettlement>0)$this->logOpeningBalanceReceiptAction($clientId,$entityId,$fy,$id,
                "receipt_applied_against_opening_balance",$openingBalanceSettlement,$v["remarks"],$userId,$closingBefore,$openingAdjustment['opening_balance_before']);
            mysqli_commit($this->db);
            $this->ok(array("id"=>$id,"receipt_number"=>$number,"bill_statuses"=>$billResults),
                $hasAgainst?"Receipt created and allocated successfully.":"Receipt created successfully.");
        } catch(Exception $e) {
            mysqli_rollback($this->db);
            if($savedFile&&is_file($savedFile))unlink($savedFile);
            $this->fail($e->getMessage());
        }
    }

    private function receiptlist()
    {
        $this->user();
        $where=array("1=1");
        foreach(array("client_id","billing_entity_id","payment_mode_id") as $f) if($this->val($f)) $where[]="r.$f=".(int)$this->val($f);
        foreach(array("receipt_type","status") as $f) if($this->val($f)) $where[]="r.$f='".mysqli_real_escape_string($this->db,$this->val($f))."'";
        if($this->val("search")) { $s=mysqli_real_escape_string($this->db,$this->val("search")); $where[]="(r.receipt_number LIKE '%$s%' OR r.reference_number LIKE '%$s%' OR r.utr_number LIKE '%$s%')"; }
        $page=1;
        $q=mysqli_query($this->db,"SELECT r.*,a.corporate_name,be.entity_name,pm.name payment_mode,
            COALESCE((SELECT d.document_url FROM client_receipt_documents d WHERE d.receipt_id=r.id AND d.is_deleted=0 ORDER BY d.id DESC LIMIT 1),'') document_url,
            COALESCE(ms.advance_mapped_amount,0) advance_mapped_amount,
            COALESCE(ms.on_account_mapped_amount,0) on_account_mapped_amount,
            COALESCE(ms.opening_balance_mapped_amount,0) opening_balance_mapped_amount,
            GREATEST(r.amount_received-COALESCE(ms.net_mapped_amount,0)
                -r.advance_amount-COALESCE(r.advance_tds,0)-COALESCE(r.advance_other,0)
                -r.on_account_amount-COALESCE(r.on_account_tds,0)-COALESCE(r.on_account_other,0)
                -r.opening_balance_amount-COALESCE(r.opening_balance_tds,0)-COALESCE(r.opening_balance_other,0),0) available_amount
            FROM client_receipts r
            LEFT JOIN admins a ON a.id=r.client_id
            LEFT JOIN billing_entities be ON be.id=r.billing_entity_id
            LEFT JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
            LEFT JOIN (
                SELECT receipt_id,
                    SUM(mapped_amount+mapped_tds+COALESCE(mapped_other,0)) net_mapped_amount,
                    SUM(CASE WHEN allocation_source='advance' THEN mapped_amount ELSE 0 END) advance_mapped_amount,
                    SUM(CASE WHEN allocation_source='on_account' THEN mapped_amount ELSE 0 END) on_account_mapped_amount
                    ,SUM(CASE WHEN allocation_source='opening_balance' THEN mapped_amount ELSE 0 END) opening_balance_mapped_amount
                FROM client_receipt_invoice_mapping WHERE is_active=1 GROUP BY receipt_id
            ) ms ON ms.receipt_id=r.id WHERE ".implode(" AND ",$where)."
            ORDER BY r.receipt_date DESC,r.id DESC");
        $rows=array(); while($r=mysqli_fetch_assoc($q))$rows[]=$r;
        $this->ok(array("rows"=>$rows,"page"=>$page,"limit"=>null,"total"=>count($rows)));
    }

    private function eligibleinvoices()
    {
        $this->user();
        $receiptId=(int)$this->val("receipt_id"); $search=mysqli_real_escape_string($this->db,(string)$this->val("search",""));
        $q=mysqli_query($this->db,"SELECT client_id,billing_entity_id FROM client_receipts WHERE id='$receiptId' AND status<>'cancelled'");
        if(!$q||!mysqli_num_rows($q))$this->fail("Active receipt not found.");
        $receipt=mysqli_fetch_assoc($q);
        $filter=$search!==""?" AND (b.bill_reference_no LIKE '%$search%' OR b.tax_invoice_id LIKE '%$search%' OR b.reimbursement_invoice_id LIKE '%$search%')":"";
        $q=mysqli_query($this->db,"SELECT b.id,b.bill_reference_no,b.tax_invoice_id,b.reimbursement_invoice_id,b.bill_date,b.bill_amount,
            b.payment_amount_received,b.payment_tds,COALESCE(b.payment_other,0) payment_other,
            GREATEST(b.bill_amount-COALESCE(b.payment_amount_received,0)-COALESCE(b.payment_tds,0)-COALESCE(b.payment_other,0),0) pending_amount
            FROM bills_offline b
            WHERE b.admin_id='{$receipt["client_id"]}' AND b.billing_entity_id='{$receipt["billing_entity_id"]}'
              AND b.is_deleted=0 AND COALESCE(b.system_generated,0)=0 AND b.status IN (2,3) $filter
            HAVING pending_amount>0 ORDER BY b.bill_date,b.id LIMIT 100");
        if(!$q)$this->fail(mysqli_error($this->db));
        $rows=array();while($r=mysqli_fetch_assoc($q))$rows[]=$r;
        $this->ok($rows);
    }

    private function receiptdetails()
    {
        $this->user(); $receiptId=(int)$this->val("receipt_id");
        $mappingSource=(string)$this->val("allocation_source","");
        if(!in_array($mappingSource,array("","unallocated","advance","on_account","opening_balance"),true))$this->fail("Invalid mapping source.");
        $sourceWhere=$mappingSource!==""?" AND COALESCE(m.allocation_source,'unallocated')='".mysqli_real_escape_string($this->db,$mappingSource)."'":"";
        $q=mysqli_query($this->db,"SELECT r.*,a.corporate_name,be.entity_name,pm.name payment_mode,
            COALESCE(ms.advance_mapped_amount,0) advance_mapped_amount,
            COALESCE(ms.on_account_mapped_amount,0) on_account_mapped_amount,
            COALESCE(ms.opening_balance_mapped_amount,0) opening_balance_mapped_amount,
            r.advance_amount+COALESCE(ms.advance_mapped_amount,0) advance_reference_amount,
            r.on_account_amount+COALESCE(ms.on_account_mapped_amount,0) on_account_reference_amount,
            r.opening_balance_amount+COALESCE(ms.opening_balance_mapped_amount,0) opening_balance_reference_amount,
            GREATEST(r.amount_received-COALESCE(ms.net_mapped_amount,0)
                -r.advance_amount-COALESCE(r.advance_tds,0)-COALESCE(r.advance_other,0)
                -r.on_account_amount-COALESCE(r.on_account_tds,0)-COALESCE(r.on_account_other,0)
                -r.opening_balance_amount-COALESCE(r.opening_balance_tds,0)-COALESCE(r.opening_balance_other,0),0) available_amount
            FROM client_receipts r JOIN admins a ON a.id=r.client_id JOIN billing_entities be ON be.id=r.billing_entity_id
            JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
            LEFT JOIN (
                SELECT receipt_id,
                    SUM(mapped_amount+mapped_tds+COALESCE(mapped_other,0)) net_mapped_amount,
                    SUM(CASE WHEN allocation_source='advance' THEN mapped_amount ELSE 0 END) advance_mapped_amount,
                    SUM(CASE WHEN allocation_source='on_account' THEN mapped_amount ELSE 0 END) on_account_mapped_amount
                    ,SUM(CASE WHEN allocation_source='opening_balance' THEN mapped_amount ELSE 0 END) opening_balance_mapped_amount
                FROM client_receipt_invoice_mapping WHERE is_active=1 GROUP BY receipt_id
            ) ms ON ms.receipt_id=r.id WHERE r.id='$receiptId'");
        if(!$q||!mysqli_num_rows($q))$this->fail("Receipt not found.");
        $receipt=mysqli_fetch_assoc($q);
        $q=mysqli_query($this->db,"SELECT m.id mapping_id,m.id id,m.bill_offline_id,m.mapped_amount,m.mapped_tds,COALESCE(m.mapped_other,0) mapped_other,
            COALESCE(m.allocation_source,'unallocated') allocation_source,m.mapped_at,
            b.bill_reference_no,b.tax_invoice_id,b.bill_amount,b.status bill_status,
            GREATEST(b.bill_amount-COALESCE(b.payment_amount_received,0)-COALESCE(b.payment_tds,0)-COALESCE(b.payment_other,0),0) bill_pending_amount
            FROM client_receipt_invoice_mapping m JOIN bills_offline b ON b.id=m.bill_offline_id
            WHERE m.receipt_id='$receiptId' AND m.is_active=1 AND COALESCE(b.system_generated,0)=0 $sourceWhere ORDER BY m.mapped_at,m.id");
        if(!$q)$this->fail("Unable to load receipt allocations: ".mysqli_error($this->db));
        $mappings=array();while($r=mysqli_fetch_assoc($q))$mappings[]=$r;
        $mappedTdsQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_tds),0) mapped_tds
            FROM client_receipt_invoice_mapping WHERE receipt_id='$receiptId' AND is_active=1");
        $mappedTds=$mappedTdsQuery?(float)mysqli_fetch_assoc($mappedTdsQuery)["mapped_tds"]:0;
        $receipt["available_tds"]=max(0,(float)$receipt["tds_amount"]-$mappedTds);
        $documents=array();
        $q=mysqli_query($this->db,"SELECT id,document_name,document_url,mime_type,created_at
            FROM client_receipt_documents WHERE receipt_id='$receiptId' AND is_deleted=0 ORDER BY id");
        while($document=mysqli_fetch_assoc($q))$documents[]=$document;
        $this->ok(array("receipt"=>$receipt,"mappings"=>$mappings,"documents"=>$documents,"mapping_source"=>$mappingSource));
    }

    private function mapreceipt()
    {
        $userId=$this->user(); $receiptId=(int)$this->val("receipt_id"); $billId=(int)$this->val("bill_offline_id");
        $amount=round((float)$this->val("amount"),2); $tds=0;
        $allocationSource=(string)$this->val("allocation_source","unallocated");
        if(!in_array($allocationSource,array("unallocated","advance","on_account","opening_balance"),true))$this->fail("Invalid allocation source.");
        if(!$receiptId||!$billId||$amount<=0)$this->fail("Receipt, invoice and positive mapping amount are required.");
        try {
            mysqli_begin_transaction($this->db);
            $q=mysqli_query($this->db,"SELECT r.*,pm.name payment_mode_name FROM client_receipts r
                JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id WHERE r.id='$receiptId' AND r.status<>'cancelled' FOR UPDATE");
            if(!mysqli_num_rows($q))throw new Exception("Active receipt not found.");
            $r=mysqli_fetch_assoc($q); $unallocated=max(0,(float)$r["amount_received"]-$this->receiptAllocatedAmount($r));
            $available=$allocationSource==="advance"?(float)$r["advance_amount"]:($allocationSource==="on_account"?(float)$r["on_account_amount"]:($allocationSource==="opening_balance"?(float)$r["opening_balance_amount"]:$unallocated));
            if($amount>$available+0.001)throw new Exception("Mapping Amount ".number_format($amount,2)." is greater than available ".ucwords(str_replace("_"," ",$allocationSource))." amount ".number_format($available,2)." by ".number_format($amount-$available,2).".");
            $mappedTdsQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_tds),0) mapped_tds FROM client_receipt_invoice_mapping WHERE receipt_id='$receiptId' AND is_active=1");
            $mappedTds=(float)mysqli_fetch_assoc($mappedTdsQuery)["mapped_tds"];
            if($tds>((float)$r["tds_amount"]-$mappedTds)+0.001)throw new Exception("TDS mapping exceeds available receipt TDS.");
            $q=mysqli_query($this->db,"SELECT id,bill_reference_no,bill_amount,payment_amount_received,payment_tds,COALESCE(payment_other,0) payment_other,status,created FROM bills_offline
                WHERE id='$billId' AND admin_id='{$r["client_id"]}' AND billing_entity_id='{$r["billing_entity_id"]}'
                  AND is_deleted=0 AND COALESCE(system_generated,0)=0 AND status IN (2,3) FOR UPDATE");
            if(!mysqli_num_rows($q))throw new Exception("Eligible invoice not found.");
            $b=mysqli_fetch_assoc($q); $pending=(float)$b["bill_amount"]-(float)$b["payment_amount_received"]-(float)$b["payment_tds"]-(float)$b["payment_other"];
            if(($amount+$tds)>$pending+0.001)throw new Exception("Allocation ".number_format($amount+$tds,2)." is greater than invoice pending amount ".number_format(max(0,$pending),2)." by ".number_format(($amount+$tds)-$pending,2).".");
            // The same bill can receive separate invoice, Advance and On Account
            // allocations. Each insert gets its own mapping id and is managed alone.
            if(!mysqli_query($this->db,"INSERT INTO client_receipt_invoice_mapping(receipt_id,bill_offline_id,mapped_amount,mapped_tds,allocation_source,mapped_by)
                VALUES('$receiptId','$billId','$amount','$tds','$allocationSource','$userId')"))throw new Exception(mysqli_error($this->db));
            $mappingId=mysqli_insert_id($this->db); $newMapped=(float)$r["mapped_amount"]+$amount;
            $newAdvance=(float)$r["advance_amount"]-($allocationSource==="advance"?$amount:0);
            $newOnAccount=(float)$r["on_account_amount"]-($allocationSource==="on_account"?$amount:0);
            $newOpeningBalance=(float)$r["opening_balance_amount"]-($allocationSource==="opening_balance"?$amount:0);
            $status=$this->receiptStatus((float)$r["amount_received"],$newMapped+$newAdvance+$newOnAccount+$newOpeningBalance);
            mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='$newMapped',advance_amount='$newAdvance',on_account_amount='$newOnAccount',opening_balance_amount='$newOpeningBalance',status='$status',updated_by='$userId' WHERE id='$receiptId'");
            $reference=mysqli_real_escape_string($this->db,$r["reference_number"]?$r["reference_number"]:$r["receipt_number"]);
            $mode=mysqli_real_escape_string($this->db,$r["payment_mode_name"]);
            if(!mysqli_query($this->db,"UPDATE bills_offline SET payment_amount_received=COALESCE(payment_amount_received,0)+'$amount',
                payment_tds=COALESCE(payment_tds,0)+'$tds',payment_date='{$r["transaction_date"]}',payment_mode='$mode',
                payment_reference_no='$reference',payment_modified_by='$userId',payment_modified_at=NOW() WHERE id='$billId'"))
                throw new Exception("Unable to update mapped bill payment: ".mysqli_error($this->db));
            mysqli_query($this->db,"INSERT INTO bills_offline_payment_log
                (bill_offline_id,payment_date,payment_mode,payment_amount_received,payment_tds,payment_total_amount,payment_reference_no,created_by)
                VALUES('$billId','{$r["transaction_date"]}','$mode','$amount','$tds','".($amount+$tds)."','$reference','$userId')");
            $billResult=$this->updateBillStatus($billId);
            mysqli_query($this->db,"INSERT INTO receipt_adjustment_history(receipt_id,mapping_id,adjustment_type,amount,balance_before,balance_after,performed_by)
                VALUES('$receiptId','$mappingId','mapped','$amount','$available','".($available-$amount)."','$userId')");
            mysqli_query($this->db,"INSERT INTO bills_offline_balance_logs(bill_offline_id,admin_id,action_by,balance,created_by)
                VALUES('$billId','{$r["client_id"]}','payment','".($amount+$tds)."','$userId')");
            $receiptFinancialYear=(int)$r["financial_year"];
            $billFinancialYear=$this->financialYearForDate($b["created"]);
            $this->reconcileAllBillLedgers((int)$r["client_id"],(int)$r["billing_entity_id"],$receiptFinancialYear);
            $this->logAction($receiptId,"mapped",$userId,"Mapped to ".$b["bill_reference_no"],null,array("amount"=>$amount,"tds"=>$tds));
            mysqli_commit($this->db); $this->ok(array("available_amount"=>$available-$amount,"receipt_status"=>$status,
                "bill_status"=>$billResult["status"],"bill_pending_amount"=>$billResult["pending_amount"]),"Receipt mapped and billing status updated.");
        } catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }

    private function unmapreceipt()
    {
        $userId=$this->user();$mappingId=(int)$this->val("mapping_id",0);
        $receiptId=(int)$this->val("receipt_id",0);$billId=(int)$this->val("bill_offline_id",0);
        $reason=mysqli_real_escape_string($this->db,(string)$this->val("reason","Mapping reversed"));
        if(!$mappingId)$this->fail("Mapping ID is missing. Please refresh the receipt list and try again.");
        try{
            mysqli_begin_transaction($this->db);
            $identityWhere="m.id='$mappingId'";
            if($receiptId)$identityWhere.=" AND m.receipt_id='$receiptId'";
            if($billId)$identityWhere.=" AND m.bill_offline_id='$billId'";
            $q=mysqli_query($this->db,"SELECT m.*,r.client_id,r.billing_entity_id,r.financial_year,r.amount_received,r.mapped_amount,
                    b.created bill_created
                FROM client_receipt_invoice_mapping m JOIN client_receipts r ON r.id=m.receipt_id
                JOIN bills_offline b ON b.id=m.bill_offline_id
                WHERE $identityWhere AND m.is_active=1 AND r.status<>'cancelled'
                  AND COALESCE(b.system_generated,0)=0 FOR UPDATE");
            if(!$q||!mysqli_num_rows($q))throw new Exception("Active mapping not found.");
            $m=mysqli_fetch_assoc($q);
            $mappingId=(int)$m["id"];
            $receiptRow=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_amount
                FROM client_receipt_invoice_mapping WHERE receipt_id='{$m["receipt_id"]}' AND is_active=1 FOR UPDATE");
            if(!$receiptRow)throw new Exception("Unable to recalculate the receipt bank allocation.");
            $currentReceiptMapped=(float)mysqli_fetch_assoc($receiptRow)["mapped_amount"];
            $mappingNetAmount=(float)$m["mapped_amount"]+(float)$m["mapped_tds"]+(float)$m["mapped_other"];
            $mappingBankAmount=(float)$m["mapped_amount"];
            $actualReceiptAfter=max(0,$currentReceiptMapped-$mappingBankAmount);
            $receiptBucketsQuery=mysqli_query($this->db,"SELECT advance_amount,on_account_amount,opening_balance_amount FROM client_receipts WHERE id='{$m["receipt_id"]}'");
            $receiptBuckets=mysqli_fetch_assoc($receiptBucketsQuery);
            $allocationSource=isset($m["allocation_source"])?$m["allocation_source"]:"unallocated";
            $restoredAdvance=(float)$receiptBuckets["advance_amount"]+($allocationSource==="advance"?$mappingBankAmount:0);
            $restoredOnAccount=(float)$receiptBuckets["on_account_amount"]+($allocationSource==="on_account"?$mappingBankAmount:0);
            $restoredOpeningBalance=(float)$receiptBuckets["opening_balance_amount"]+($allocationSource==="opening_balance"?$mappingBankAmount:0);
            $availableBefore=max(0,(float)$m["amount_received"]-$currentReceiptMapped-(float)$receiptBuckets["advance_amount"]-(float)$receiptBuckets["on_account_amount"]-(float)$receiptBuckets["opening_balance_amount"]);
            $availableAfter=max(0,(float)$m["amount_received"]-$actualReceiptAfter-$restoredAdvance-$restoredOnAccount-$restoredOpeningBalance);
            $status=$this->receiptStatus((float)$m["amount_received"],$actualReceiptAfter+$restoredAdvance+$restoredOnAccount+$restoredOpeningBalance);
            if(!mysqli_query($this->db,"UPDATE client_receipt_invoice_mapping SET is_active=0,reversed_by='$userId',reversed_at=NOW(),reversal_reason='$reason'
                    WHERE id='$mappingId' AND is_active=1") || mysqli_affected_rows($this->db)!==1)
                throw new Exception("The selected allocation could not be removed. Please refresh and try again.");
            $activeCashQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_cash
                FROM client_receipt_invoice_mapping WHERE receipt_id='{$m["receipt_id"]}' AND is_active=1 FOR UPDATE");
            if(!$activeCashQuery)throw new Exception("Unable to recalculate the receipt bank allocation.");
            $actualReceiptAfter=(float)mysqli_fetch_assoc($activeCashQuery)["mapped_cash"];
            $availableAfter=max(0,(float)$m["amount_received"]-$actualReceiptAfter-$restoredAdvance-$restoredOnAccount-$restoredOpeningBalance);
            $status=$this->receiptStatus((float)$m["amount_received"],$actualReceiptAfter+$restoredAdvance+$restoredOnAccount+$restoredOpeningBalance);
            mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='$actualReceiptAfter',advance_amount='$restoredAdvance',on_account_amount='$restoredOnAccount',opening_balance_amount='$restoredOpeningBalance',
                tds_amount=GREATEST(COALESCE(tds_amount,0)-'{$m["mapped_tds"]}',0),status='$status',updated_by='$userId' WHERE id='{$m["receipt_id"]}'");
            mysqli_query($this->db,"UPDATE bills_offline SET payment_amount_received=GREATEST(COALESCE(payment_amount_received,0)-'{$m["mapped_amount"]}',0),
                payment_tds=GREATEST(COALESCE(payment_tds,0)-'{$m["mapped_tds"]}',0),
                payment_other=COALESCE(payment_other,0)-COALESCE('{$m["mapped_other"]}',0),payment_modified_by='$userId',payment_modified_at=NOW()
                WHERE id='{$m["bill_offline_id"]}'");
            $billResult=$this->updateBillStatus((int)$m["bill_offline_id"]);
            mysqli_query($this->db,"INSERT INTO receipt_adjustment_history(receipt_id,mapping_id,adjustment_type,amount,balance_before,balance_after,performed_by,remarks)
                VALUES('{$m["receipt_id"]}','$mappingId','unmapped','$mappingBankAmount','$availableBefore','$availableAfter','$userId','$reason')");
            $receiptFinancialYear=(int)$m["financial_year"];
            $billFinancialYear=$this->financialYearForDate($m["bill_created"]);
            $this->reconcileAllBillLedgers((int)$m["client_id"],(int)$m["billing_entity_id"],$receiptFinancialYear);
            $this->logAction((int)$m["receipt_id"],"unmapped",$userId,$reason,null,array("mapping_id"=>$mappingId));
            mysqli_commit($this->db);$this->ok(array("receipt_status"=>$status,"bill_status"=>$billResult["status"]),"Mapping reversed and billing status updated.");
        }catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }

    private function updatereceiptmapping()
    {
        $userId=$this->user();$mappingId=(int)$this->val("mapping_id",0);
        $receiptId=(int)$this->val("receipt_id",0);$billId=(int)$this->val("bill_offline_id",0);
        $amount=round((float)$this->val("amount"),2);
        $tds=round((float)$this->val("tds",0),2);
        $other=round((float)$this->val("other",0),2);
        $newNet=round($amount+$tds+$other,2);
        if(!$mappingId)$this->fail("Mapping ID is missing. Please refresh the receipt list and try again.");
        if($amount<0||$tds<0)$this->fail("Amount Received and TDS cannot be negative.");
        if($newNet<=0)$this->fail("Net Allocation is zero or negative. Enter a positive net value, or use Remove to reverse this mapping.");
        try{
            mysqli_begin_transaction($this->db);
            $identityWhere="m.id='$mappingId'";
            if($receiptId)$identityWhere.=" AND m.receipt_id='$receiptId'";
            if($billId)$identityWhere.=" AND m.bill_offline_id='$billId'";
            $q=mysqli_query($this->db,"SELECT m.*,m.mapped_amount mapping_cash,m.mapped_tds mapping_tds,
                    COALESCE(m.mapped_other,0) mapping_other,r.client_id,r.billing_entity_id,r.financial_year,r.amount_received,
                    r.mapped_amount receipt_mapped_amount,r.advance_amount,r.on_account_amount,r.opening_balance_amount,r.tds_amount,r.transaction_date,r.reference_number,r.receipt_number,
                    pm.name payment_mode_name,b.bill_reference_no,b.bill_amount,b.payment_amount_received,
                    b.payment_tds,COALESCE(b.payment_other,0) payment_other,b.created bill_created
                FROM client_receipt_invoice_mapping m
                JOIN client_receipts r ON r.id=m.receipt_id
                JOIN receipt_payment_modes pm ON pm.id=r.payment_mode_id
                JOIN bills_offline b ON b.id=m.bill_offline_id
                WHERE $identityWhere AND m.is_active=1 AND r.status<>'cancelled'
                  AND COALESCE(b.system_generated,0)=0 FOR UPDATE");
            if(!$q||!mysqli_num_rows($q))throw new Exception("Active mapping not found.");
            $m=mysqli_fetch_assoc($q);
            $mappingId=(int)$m["id"];
            $oldAmount=(float)$m["mapping_cash"];$oldTds=(float)$m["mapping_tds"];$oldOther=(float)$m["mapping_other"];
            $oldNet=round($oldAmount+$oldTds+$oldOther,2);
            $receiptQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_amount
                FROM client_receipt_invoice_mapping WHERE receipt_id='{$m["receipt_id"]}' AND is_active=1 FOR UPDATE");
            if(!$receiptQuery)throw new Exception("Unable to lock receipt.");
            $currentReceiptMapped=(float)mysqli_fetch_assoc($receiptQuery)["mapped_amount"];
            $availableBefore=round((float)$m["amount_received"]-$currentReceiptMapped-(float)$m["advance_amount"]-(float)$m["on_account_amount"]-(float)$m["opening_balance_amount"],2);
            $allocationSource=isset($m["allocation_source"])?$m["allocation_source"]:"unallocated";
            $sourceAvailable=$allocationSource==="advance"?(float)$m["advance_amount"]+$oldAmount:($allocationSource==="on_account"?(float)$m["on_account_amount"]+$oldAmount:($allocationSource==="opening_balance"?(float)$m["opening_balance_amount"]+$oldAmount:$availableBefore+$oldAmount));
            if($amount>$sourceAvailable+0.001)throw new Exception("Edited Payment Received ".number_format($amount,2)." is greater than the maximum available ".ucwords(str_replace("_"," ",$allocationSource))." bank amount ".number_format($sourceAvailable,2)." by ".number_format($amount-$sourceAvailable,2).".");
            $billPending=max(0,round((float)$m["bill_amount"]-(float)$m["payment_amount_received"]-(float)$m["payment_tds"]-(float)$m["payment_other"],2));
            $maximumInvoiceNet=round($billPending+$oldNet,2);
            if($newNet>$maximumInvoiceNet+0.001)throw new Exception("Edited net allocation ".number_format($newNet,2)." exceeds this invoice's maximum allowed allocation ".number_format($maximumInvoiceNet,2)." (current pending ".number_format($billPending,2)." + existing mapping ".number_format($oldNet,2).").");
            $newReceiptMapped=round(max(0,$currentReceiptMapped-$oldAmount+$amount),2);
            $sourceDelta=round($amount-$oldAmount,2);
            $newAdvance=(float)$m["advance_amount"]-($allocationSource==="advance"?$sourceDelta:0);
            $newOnAccount=(float)$m["on_account_amount"]-($allocationSource==="on_account"?$sourceDelta:0);
            $newOpeningBalance=(float)$m["opening_balance_amount"]-($allocationSource==="opening_balance"?$sourceDelta:0);
            $status=$this->receiptStatus((float)$m["amount_received"],$newReceiptMapped+$newAdvance+$newOnAccount+$newOpeningBalance);
            $amountDelta=round($amount-$oldAmount,2);$tdsDelta=round($tds-$oldTds,2);$otherDelta=round($other-$oldOther,2);
            if(!mysqli_query($this->db,"UPDATE client_receipt_invoice_mapping SET mapped_amount='$amount',mapped_tds='$tds',mapped_other='$other'
                    WHERE id='$mappingId' AND is_active=1") || mysqli_affected_rows($this->db)>1)
                throw new Exception("Unable to update mapping: ".mysqli_error($this->db));
            $savedMappingQuery=mysqli_query($this->db,"SELECT mapped_amount,mapped_tds,COALESCE(mapped_other,0) mapped_other
                FROM client_receipt_invoice_mapping WHERE id='$mappingId' AND is_active=1 FOR UPDATE");
            if(!$savedMappingQuery||!mysqli_num_rows($savedMappingQuery))throw new Exception("Unable to verify the updated invoice mapping.");
            $savedMapping=mysqli_fetch_assoc($savedMappingQuery);
            if(abs((float)$savedMapping["mapped_amount"]-$amount)>0.001||abs((float)$savedMapping["mapped_tds"]-$tds)>0.001||abs((float)$savedMapping["mapped_other"]-$other)>0.001)
                throw new Exception("Invoice mapping values were not saved correctly. Please try again.");
            $activeCashQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_cash
                FROM client_receipt_invoice_mapping WHERE receipt_id='{$m["receipt_id"]}' AND is_active=1 FOR UPDATE");
            if(!$activeCashQuery)throw new Exception("Unable to recalculate the receipt bank allocation.");
            $newReceiptMapped=(float)mysqli_fetch_assoc($activeCashQuery)["mapped_cash"];
            $status=$this->receiptStatus((float)$m["amount_received"],$newReceiptMapped+$newAdvance+$newOnAccount+$newOpeningBalance);
            if(!mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='$newReceiptMapped',advance_amount='$newAdvance',on_account_amount='$newOnAccount',opening_balance_amount='$newOpeningBalance',
                    tds_amount=GREATEST(COALESCE(tds_amount,0)+'$tdsDelta',0),status='$status',updated_by='$userId' WHERE id='{$m["receipt_id"]}'"))
                throw new Exception("Unable to update receipt totals: ".mysqli_error($this->db));
            $mode=mysqli_real_escape_string($this->db,$m["payment_mode_name"]);
            $reference=mysqli_real_escape_string($this->db,$m["reference_number"]?$m["reference_number"]:$m["receipt_number"]);
            if(!mysqli_query($this->db,"UPDATE bills_offline SET
                    payment_amount_received=GREATEST(COALESCE(payment_amount_received,0)+'$amountDelta',0),
                    payment_tds=GREATEST(COALESCE(payment_tds,0)+'$tdsDelta',0),
                    payment_other=COALESCE(payment_other,0)+'$otherDelta',payment_date='{$m["transaction_date"]}',
                    payment_mode='$mode',payment_reference_no='$reference',payment_modified_by='$userId',payment_modified_at=NOW()
                    WHERE id='{$m["bill_offline_id"]}'"))throw new Exception("Unable to update bill payment: ".mysqli_error($this->db));
            $billResult=$this->updateBillStatus((int)$m["bill_offline_id"]);
            $availableAfter=round((float)$m["amount_received"]-$newReceiptMapped-$newAdvance-$newOnAccount-$newOpeningBalance,2);
            $remarks=mysqli_real_escape_string($this->db,"Payment Received edited from $oldAmount to $amount; invoice settlement from $oldNet to $newNet");
            mysqli_query($this->db,"INSERT INTO receipt_adjustment_history(receipt_id,mapping_id,adjustment_type,amount,balance_before,balance_after,performed_by,remarks)
                VALUES('{$m["receipt_id"]}','$mappingId','mapped','$amount','$availableBefore','$availableAfter','$userId','$remarks')");
            mysqli_query($this->db,"INSERT INTO bills_offline_balance_logs(bill_offline_id,admin_id,action_by,balance,created_by)
                VALUES('{$m["bill_offline_id"]}','{$m["client_id"]}','payment','$newNet','$userId')");
            $receiptFinancialYear=(int)$m["financial_year"];$billFinancialYear=$this->financialYearForDate($m["bill_created"]);
            $this->reconcileAllBillLedgers((int)$m["client_id"],(int)$m["billing_entity_id"],$receiptFinancialYear);
            $this->logAction((int)$m["receipt_id"],"mapping_edited",$userId,"Edited mapping for ".$m["bill_reference_no"],
                array("amount"=>$oldAmount,"tds"=>$oldTds,"other"=>$oldOther),array("amount"=>$amount,"tds"=>$tds,"other"=>$other));
            mysqli_commit($this->db);
            $this->ok(array("mapping_id"=>$mappingId,"mapped_amount"=>(float)$savedMapping["mapped_amount"],
                "mapped_tds"=>(float)$savedMapping["mapped_tds"],"mapped_other"=>(float)$savedMapping["mapped_other"],
                "net_allocated"=>$newNet,"available_amount"=>$availableAfter,"receipt_status"=>$status,"bill_status"=>$billResult["status"],
                "bill_pending_amount"=>$billResult["pending_amount"]),"Receipt mapping updated and all balances recalculated.");
        }catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }

    private function updatereceiptallocation()
    {
        $userId=$this->user();
        $receiptId=(int)$this->val("receipt_id");
        $allocationType=(string)$this->val("allocation_type","");
        $amount=round((float)$this->val("amount",0),2);
        $fields=array("advance"=>"advance_amount","on_account"=>"on_account_amount","opening_balance"=>"opening_balance_amount");
        if(!$receiptId||!isset($fields[$allocationType]))$this->fail("Invalid receipt allocation.");
        if($amount<0)$this->fail("Allocation amount cannot be negative.");
        $field=$fields[$allocationType];
        $reason=trim((string)$this->val("reason",""));
        if($allocationType==="opening_balance"&&$reason==="")$this->fail("A comment is required when changing an Against Opening Balance allocation.");
        if($allocationType==="opening_balance")$this->ensureOpeningBalanceLogTable();
        try{
            mysqli_begin_transaction($this->db);
            $q=mysqli_query($this->db,"SELECT id,amount_received,mapped_amount,advance_amount,on_account_amount,opening_balance_amount,client_id,billing_entity_id,financial_year,status
                FROM client_receipts WHERE id='$receiptId' AND status<>'cancelled' FOR UPDATE");
            if(!$q||!mysqli_num_rows($q))throw new Exception("Active receipt not found.");
            $receipt=mysqli_fetch_assoc($q);
            $activeCashQuery=mysqli_query($this->db,"SELECT COALESCE(SUM(mapped_amount),0) mapped_cash
                FROM client_receipt_invoice_mapping WHERE receipt_id='$receiptId' AND is_active=1 FOR UPDATE");
            if(!$activeCashQuery)throw new Exception("Unable to recalculate the receipt bank allocation.");
            $receipt["mapped_amount"]=(float)mysqli_fetch_assoc($activeCashQuery)["mapped_cash"];
            $oldAmount=(float)$receipt[$field];
            $closingBefore=0;$ledgerBefore=mysqli_query($this->db,"SELECT balance FROM bill_offline_admin_opening_balance
                WHERE admin_id='{$receipt["client_id"]}' AND billing_entity_id='{$receipt["billing_entity_id"]}' AND selected_year='{$receipt["financial_year"]}' LIMIT 1");
            if($ledgerBefore&&mysqli_num_rows($ledgerBefore))$closingBefore=(float)mysqli_fetch_assoc($ledgerBefore)["balance"];
            $otherBuckets=(float)$receipt["advance_amount"]+(float)$receipt["on_account_amount"]+(float)$receipt["opening_balance_amount"]-(float)$receipt[$field];
            $allocated=round((float)$receipt["mapped_amount"]+$otherBuckets+$amount,2);
            if($allocated>(float)$receipt["amount_received"]+0.001)
                throw new Exception("Total allocation ".number_format($allocated,2)." is greater than Receipt Amount ".number_format((float)$receipt["amount_received"],2)." by ".number_format($allocated-(float)$receipt["amount_received"],2).". Reduce the selected allocation amount.");
            $status=$this->receiptStatus((float)$receipt["amount_received"],$allocated);
            $openingAdjustment=null;
            if($allocationType==="opening_balance")$openingAdjustment=$this->adjustLedgerOpeningBalance((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],(int)$receipt["financial_year"],$amount-$oldAmount);
            if(!mysqli_query($this->db,"UPDATE client_receipts SET mapped_amount='{$receipt["mapped_amount"]}',$field='$amount',status='$status',updated_by='$userId' WHERE id='$receiptId'"))
                throw new Exception("Unable to update receipt allocation: ".mysqli_error($this->db));
            $this->reconcileAllBillLedgers((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],(int)$receipt["financial_year"]);
            $action=$amount<=0?"allocation_removed":"allocation_edited";
            $label=$allocationType==="advance"?"Advance":($allocationType==="on_account"?"On Account":"Against Opening Balance");
            $remarks=$label." allocation updated".($reason!==""?": ".$reason:"");
            $this->logAction($receiptId,$action,$userId,$remarks,array("amount"=>$oldAmount),array("amount"=>$amount));
            if($allocationType==="opening_balance")$this->logOpeningBalanceReceiptAction((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],
                (int)$receipt["financial_year"],$receiptId,$amount<=0?"receipt_opening_balance_removed":"receipt_opening_balance_updated",
                $amount,$remarks,$userId,$closingBefore,$openingAdjustment['opening_balance_before']);
            mysqli_commit($this->db);
            $available=round((float)$receipt["amount_received"]-$allocated,2);
            $this->ok(array("available_amount"=>$available,"receipt_status"=>$status,"allocation_amount"=>$amount),$label." allocation updated successfully.");
        }catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }

    private function updatereceiptamount()
    {
        $userId=$this->user();
        $receiptId=(int)$this->val("receipt_id",0);
        $amount=round((float)$this->val("amount_received",0),2);
        $reason=trim((string)$this->val("reason",""));
        if(!$receiptId||$amount<=0)$this->fail("Receipt and a positive Receipt Amount are required.");
        if($reason==="")$this->fail("Reason for changing the Receipt Amount is required.");
        try{
            mysqli_begin_transaction($this->db);
            $q=mysqli_query($this->db,"SELECT r.*,
                    COALESCE((SELECT SUM(COALESCE(m.mapped_amount,0)+COALESCE(m.mapped_tds,0)+COALESCE(m.mapped_other,0))
                        FROM client_receipt_invoice_mapping m WHERE m.receipt_id=r.id AND m.is_active=1),0) invoice_allocated
                FROM client_receipts r WHERE r.id='$receiptId' AND r.status<>'cancelled' FOR UPDATE");
            if(!$q||!mysqli_num_rows($q))throw new Exception("Active receipt not found.");
            $receipt=mysqli_fetch_assoc($q);
            $allocated=round((float)$receipt["invoice_allocated"]
                +(float)$receipt["advance_amount"]+(float)$receipt["advance_tds"]+(float)$receipt["advance_other"]
                +(float)$receipt["on_account_amount"]+(float)$receipt["on_account_tds"]+(float)$receipt["on_account_other"]
                +(float)$receipt["opening_balance_amount"]+(float)$receipt["opening_balance_tds"]+(float)$receipt["opening_balance_other"],2);
            if($amount<$allocated-0.001)throw new Exception("Receipt Amount cannot be less than the currently allocated amount ".number_format($allocated,2).". Remove or reduce allocations first.");
            $oldAmount=round((float)$receipt["amount_received"],2);
            $status=$this->receiptStatus($amount,$allocated);
            if(!mysqli_query($this->db,"UPDATE client_receipts SET amount_received='$amount',status='$status',updated_by='$userId' WHERE id='$receiptId'"))
                throw new Exception("Unable to update Receipt Amount: ".mysqli_error($this->db));
            $this->reconcileAllBillLedgers((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],(int)$receipt["financial_year"]);
            $this->logAction($receiptId,"receipt_amount_edited",$userId,$reason,array("amount_received"=>$oldAmount),array("amount_received"=>$amount,"unallocated_amount"=>round($amount-$allocated,2)));
            mysqli_commit($this->db);
            $this->ok(array("receipt_id"=>$receiptId,"amount_received"=>$amount,"allocated_amount"=>$allocated,
                "unallocated_amount"=>round($amount-$allocated,2),"receipt_status"=>$status),"Receipt Amount updated and ledger recalculated successfully.");
        }catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }

    private function cancelreceipt()
    {
        $userId=$this->user(); $id=(int)$this->val("receipt_id"); $reason=mysqli_real_escape_string($this->db,(string)$this->val("reason"));
        $this->ensureOpeningBalanceLogTable();
        try{
            mysqli_begin_transaction($this->db);
            $q=mysqli_query($this->db,"SELECT mapped_amount,opening_balance_amount,COALESCE(opening_balance_tds,0) opening_balance_tds,
                    COALESCE(opening_balance_other,0) opening_balance_other,client_id,billing_entity_id,financial_year
                FROM client_receipts WHERE id='$id' AND status<>'cancelled' FOR UPDATE");
            if(!$q||!mysqli_num_rows($q))throw new Exception("Active receipt not found.");
            $receipt=mysqli_fetch_assoc($q);
            if((float)$receipt["mapped_amount"]>0)throw new Exception("Unmap all invoices before cancelling this receipt.");
            $closingBefore=0;$ledgerBefore=mysqli_query($this->db,"SELECT balance FROM bill_offline_admin_opening_balance
                WHERE admin_id='{$receipt["client_id"]}' AND billing_entity_id='{$receipt["billing_entity_id"]}' AND selected_year='{$receipt["financial_year"]}' LIMIT 1");
            if($ledgerBefore&&mysqli_num_rows($ledgerBefore))$closingBefore=(float)mysqli_fetch_assoc($ledgerBefore)["balance"];
            if(!mysqli_query($this->db,"UPDATE client_receipts SET status='cancelled',cancelled_by='$userId',
                cancelled_at=NOW(),cancellation_reason='$reason' WHERE id='$id'"))
                throw new Exception(mysqli_error($this->db));
            $openingAdjustment=null;
            $openingSettlement=(float)$receipt["opening_balance_amount"]+(float)$receipt["opening_balance_tds"]+(float)$receipt["opening_balance_other"];
            if($openingSettlement>0)$openingAdjustment=$this->adjustLedgerOpeningBalance((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],(int)$receipt["financial_year"],-$openingSettlement);
            $this->logAction($id,"cancelled",$userId,$reason);
            $this->reconcileAllBillLedgers((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],(int)$receipt["financial_year"]);
            if($openingSettlement>0)$this->logOpeningBalanceReceiptAction((int)$receipt["client_id"],(int)$receipt["billing_entity_id"],
                (int)$receipt["financial_year"],$id,"receipt_opening_balance_cancelled",$openingSettlement,
                $reason,$userId,$closingBefore,$openingAdjustment['opening_balance_before']);
            mysqli_commit($this->db);
            $this->ok(array(),"Receipt cancelled and closing balance updated.");
        }catch(Exception $e){mysqli_rollback($this->db);$this->fail($e->getMessage());}
    }
}

$api = new ClientReceipts();
$api->processApi();
