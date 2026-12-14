<?php

ini_set('memory_limit', '-1');
set_time_limit(1800);
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
require_once "../Rest.inc.php";

class ClientLedgerReconciliation extends REST
{
    public $data = "";
    private $db = null;

    public function __construct()
    {
        parent::__construct();
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if (!$this->db || !mysqli_select_db($this->db, DB)) {
            throw new Exception('Unable to connect to the ledger database.');
        }
    }

    public function __destruct()
    {
        if ($this->db) {
            mysqli_close($this->db);
        }
    }

    public function processApi()
    {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0) {
            $this->$func();
        } else {
            $this->response('', 404);
        }
    }

    private function getClientLedgerReconciliation()
    {
        $token_id = $this->_request['access_token'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        $client_id = (int) $this->_request['client_id'];
        $billing_entity_id = isset($this->_request['billing_entity_id'])
            ? (int) $this->_request['billing_entity_id'] : -1;

        try {
            $actor_id = $this->checkTaxivaxiAdmin($token_id);
            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            $minimum_date = new DateTime('2026-04-01');
            if (!$from || !$to || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to
                || $from < $minimum_date) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'The reconciliation period must start on or after 01/04/2026.'
                )), 200);
                return;
            }

            $scope = " AND (
                (b.status IN (0, 1)
                    AND b.created >= '$from_date 00:00:00'
                    AND b.created < DATE_ADD('$to_date', INTERVAL 1 DAY))
                OR (b.status NOT IN (0, 1)
                    AND b.bill_generated_at >= '$from_date 00:00:00'
                    AND b.bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY))
            )";
            $payment_scope = " AND (
                (scoped_bill.status IN (0, 1)
                    AND scoped_bill.created >= '$from_date 00:00:00'
                    AND scoped_bill.created < DATE_ADD('$to_date', INTERVAL 1 DAY))
                OR (scoped_bill.status NOT IN (0, 1)
                    AND scoped_bill.bill_generated_at >= '$from_date 00:00:00'
                    AND scoped_bill.bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY))
            )";
            if ($client_id > 0) {
                $scope .= " AND b.admin_id = '$client_id'";
                $payment_scope .= " AND scoped_bill.admin_id = '$client_id'";
            }
            if ($billing_entity_id >= 0) {
                $scope .= " AND COALESCE(b.billing_entity_id, 0) = '$billing_entity_id'";
                $payment_scope .= " AND COALESCE(scoped_bill.billing_entity_id, 0) = '$billing_entity_id'";
            }

            $query = "SELECT
                    b.id AS bill_id,
                    b.admin_id,
                    COALESCE(b.billing_entity_id, 0) AS billing_entity_id,
                    a.corporate_name,
                    CASE WHEN COALESCE(b.billing_entity_id, 0) = 0
                        THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name,
                    b.tax_invoice_id,
                    b.bill_reference_no,
                    b.bill_generated_at,
                    b.status,
                    b.taxi_booking_ids,
                    b.bus_booking_ids,
                    b.train_booking_ids,
                    b.flight_booking_ids,
                    b.hotel_booking_ids,
                    COALESCE(b.bill_amount, 0) AS bill_amount,
                    COALESCE(b.payment_amount_received, 0) AS cumulative_paid,
                    COALESCE(b.payment_tds, 0) AS cumulative_tds,
                    COALESCE(pay.log_paid, 0) AS log_paid,
                    COALESCE(pay.log_tds, 0) AS log_tds,
                    COALESCE(pay.asof_paid, 0) AS asof_paid,
                    COALESCE(pay.asof_tds, 0) AS asof_tds,
                    pay.first_payment_date
                FROM bills_offline b
                INNER JOIN admins a ON a.id = b.admin_id
                LEFT JOIN billing_entities be ON be.id = b.billing_entity_id
                LEFT JOIN (
                    SELECT
                        p.bill_offline_id,
                        SUM(COALESCE(p.payment_amount_received, 0)) AS log_paid,
                        SUM(COALESCE(p.payment_tds, 0)) AS log_tds,
                        SUM(CASE WHEN p.payment_date < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(p.payment_amount_received, 0) ELSE 0 END) AS asof_paid,
                        SUM(CASE WHEN p.payment_date < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(p.payment_tds, 0) ELSE 0 END) AS asof_tds,
                        MIN(p.payment_date) AS first_payment_date
                    FROM bills_offline_payment_log p
                    INNER JOIN bills_offline scoped_bill ON scoped_bill.id = p.bill_offline_id
                    WHERE COALESCE(scoped_bill.is_deleted, 0) = 0 $payment_scope
                    GROUP BY p.bill_offline_id
                ) pay ON pay.bill_offline_id = b.id
                WHERE COALESCE(b.is_deleted, 0) = 0 $scope
                ORDER BY a.corporate_name, be.entity_name, b.bill_generated_at, b.id";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $bills = array();
            while ($bill = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $bills[] = $bill;
            }
            $booking_sub_totals = $this->getBookingSubTotals($bills);

            $issues = array();
            $checked_bills = count($bills);
            foreach ($bills as $bill) {
                $bill_amount = (float) $bill['bill_amount'];
                $cumulative_paid = (float) $bill['cumulative_paid'];
                $cumulative_tds = (float) $bill['cumulative_tds'];
                $log_paid = (float) $bill['log_paid'];
                $log_tds = (float) $bill['log_tds'];
                $asof_paid = (float) $bill['asof_paid'];
                $asof_tds = (float) $bill['asof_tds'];
                $booking_sub_total = isset($booking_sub_totals[(int) $bill['bill_id']])
                    ? (float) $booking_sub_totals[(int) $bill['bill_id']] : 0;
                $outstanding = $bill_amount - $asof_paid - $asof_tds;
                $current_outstanding = $bill_amount - $log_paid - $log_tds;
                $status = (int) $bill['status'];

                if (abs($cumulative_paid - $log_paid) > 1) {
                    $this->addIssue($issues, $bill, 'PAYMENT_LOG_MISMATCH', 'Critical',
                        $log_paid, $cumulative_paid,
                        'The cumulative payment stored on the bill does not match the sum of its payment-log entries.',
                        'Review the payment log and bill payment total before changing either value.');
                }
                if (abs($cumulative_tds - $log_tds) > 1) {
                    $this->addIssue($issues, $bill, 'TDS_LOG_MISMATCH', 'Critical',
                        $log_tds, $cumulative_tds,
                        'The cumulative TDS stored on the bill does not match the sum of its payment-log entries.',
                        'Verify every TDS entry and reconcile the cumulative TDS value.');
                }
                if (in_array($status, array(2, 3, 4), true)
                    && trim((string) $bill['tax_invoice_id']) === '') {
                    $this->addIssue($issues, $bill, 'MISSING_TAX_INVOICE', 'Critical',
                        null, null,
                        'This bill is in a billed or paid status but has no tax invoice number.',
                        'Confirm invoice generation and attach the correct tax invoice number.');
                }
                if (in_array($status, array(0, 1), true)
                    && trim((string) $bill['tax_invoice_id']) !== '') {
                    $this->addIssue($issues, $bill, 'UNBILLED_WITH_TAX_INVOICE', 'Warning',
                        null, null,
                        'An unbilled record already contains a tax invoice number.',
                        'Review whether the bill status or tax invoice number is incorrect.');
                }
                if ((int) $bill['billing_entity_id'] === 0) {
                    $this->addIssue($issues, $bill, 'MISSING_BILLING_ENTITY', 'Warning',
                        null, null,
                        'No billing entity is assigned to this bill.',
                        'Assign the correct billing entity after verifying the client GST registration.');
                }
                if (!empty($bill['first_payment_date']) && !empty($bill['bill_generated_at'])
                    && strtotime($bill['first_payment_date']) < strtotime(date('Y-m-d', strtotime($bill['bill_generated_at'])))) {
                    $this->addIssue($issues, $bill, 'PAYMENT_BEFORE_BILL', 'Critical',
                        null, null,
                        'A payment entry is dated earlier than the bill generation date.',
                        'Verify the payment date and the invoice generation date.');
                }
                if ($status === 4 && abs($current_outstanding) > 1) {
                    $this->addIssue($issues, $bill, 'FULLY_PAID_STATUS_MISMATCH', 'Critical',
                        0, $current_outstanding,
                        'The bill is marked fully paid but still has a non-zero calculated balance.',
                        'Reconcile payment and TDS logs before correcting the payment status.');
                }
                if ($status === 3 && $current_outstanding <= 1) {
                    $this->addIssue($issues, $bill, 'PARTIAL_STATUS_MISMATCH', 'Warning',
                        0, $current_outstanding,
                        'The bill is marked partially paid although its calculated balance is zero or negative.',
                        'Review the payment status after verifying payment and TDS entries.');
                }
                if ($booking_sub_total > 0 && $bill_amount > 0
                    && abs($bill_amount - $booking_sub_total) > 1) {
                    $this->addIssue($issues, $bill, 'BOOKING_SUBTOTAL_MISMATCH', 'Critical',
                        $booking_sub_total, $bill_amount,
                        'The bill amount does not match the total of the linked booking invoice subtotals.',
                        'Open the linked bookings and verify inclusions, exclusions and invoice subtotals.');
                }
                if ($bill_amount > 0 && $booking_sub_total <= 0) {
                    $this->addIssue($issues, $bill, 'NO_LINKED_BOOKINGS', 'Warning',
                        $bill_amount, 0,
                        'No linked booking invoice subtotal was found for this bill.',
                        'Verify each booking offline bill ID and confirm that the expected bookings are attached.');
                }
                if ($current_outstanding < -1) {
                    $this->addIssue($issues, $bill, 'EXCESS_PAYMENT_OR_TDS', 'Critical',
                        0, $current_outstanding,
                        'Payments and TDS exceed the bill amount, resulting in a negative balance.',
                        'Review payment and TDS entries for duplication or incorrect allocation.');
                }

                if (in_array($status, array(2, 3), true) && $outstanding > 1) {
                    $age_days = (int) floor((strtotime($to_date) - strtotime(date('Y-m-d', strtotime($bill['bill_generated_at'])))) / 86400);
                    if ($age_days > 90) {
                        $this->addIssue($issues, $bill, 'OVERDUE_OVER_90_DAYS', 'Critical',
                            0, $outstanding,
                            'This invoice has an outstanding balance and is more than 90 days old as of the selected To Date.',
                            'Prioritize collection follow-up and confirm whether any payment remains unposted.');
                    } elseif ($age_days > 30) {
                        $this->addIssue($issues, $bill, 'OVERDUE_OVER_30_DAYS', 'Warning',
                            0, $outstanding,
                            'This invoice has an outstanding balance and is more than 30 days old as of the selected To Date.',
                            'Schedule a collection follow-up and verify the expected payment date.');
                    }
                }
            }

            $this->addDuplicateIssues($issues, 'tax_invoice_id', 'DUPLICATE_TAX_INVOICE',
                'The same tax invoice number is assigned to multiple bills.',
                'Verify the invoice numbers and correct the duplicate assignment.', $scope);
            $this->addDuplicateIssues($issues, 'bill_reference_no', 'DUPLICATE_BILL_REFERENCE',
                'The same bill reference number is assigned to multiple bills.',
                'Verify the bill references and correct the duplicate assignment.', $scope);

            $severity_counts = array('Critical' => 0, 'Warning' => 0, 'Information' => 0);
            foreach ($issues as $index => &$issue) {
                $issue['issue_id'] = $index + 1;
                $severity_counts[$issue['severity']]++;
            }
            unset($issue);

            $run_id = $this->persistRun(
                $from_date, $to_date, $client_id, $billing_entity_id, $checked_bills,
                $issues, $severity_counts, $actor_id
            );
            $response = $this->buildRunResponse($run_id);
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function getClientLedgerReconciliationRun()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $run_id = isset($this->_request['run_id']) ? (int) $this->_request['run_id'] : 0;
        try {
            $this->checkTaxivaxiAdmin($token_id);
            if ($run_id <= 0) {
                throw new Exception('Invalid reconciliation run.');
            }
            $this->response($this->json($this->buildRunResponse($run_id)), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function getClientLedgerReconciliationHistory()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $from_date = isset($this->_request['from_date']) ? $this->_request['from_date'] : '2026-04-01';
        $to_date = isset($this->_request['to_date']) ? $this->_request['to_date'] : date('Y-m-d');
        $client_id = isset($this->_request['client_id']) ? (int) $this->_request['client_id'] : 0;
        try {
            $this->checkTaxivaxiAdmin($token_id);
            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            if (!$from || !$to || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to) {
                throw new Exception('Please select a valid run-history date range.');
            }
            $client_scope = $client_id > 0 ? " AND r.client_id = '$client_id'" : '';
            $query = "SELECT r.*, runner.username AS run_by_name,
                    CASE WHEN r.client_id = 0 THEN 'All Companies'
                        ELSE COALESCE(a.corporate_name, 'Unknown Company') END AS scope_company,
                    CASE WHEN r.billing_entity_id = -1 THEN 'All Billing Entities'
                        WHEN r.billing_entity_id = 0 THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Unknown Billing Entity') END AS scope_entity,
                    COALESCE(w.open_count, 0) AS open_count,
                    COALESCE(w.in_review_count, 0) AS in_review_count,
                    COALESCE(w.resolved_count, 0) AS resolved_count,
                    COALESCE(w.ignored_count, 0) AS ignored_count,
                    COALESCE(w.recurring_count, 0) AS recurring_count,
                    COALESCE(v.passed_count, 0) AS verification_passed,
                    COALESCE(v.failed_count, 0) AS verification_failed
                FROM client_ledger_reconciliation_runs r
                LEFT JOIN taxivaxi_admins runner ON runner.id = r.run_by
                LEFT JOIN admins a ON a.id = r.client_id
                LEFT JOIN billing_entities be ON be.id = r.billing_entity_id
                LEFT JOIN (
                    SELECT run_id,
                        SUM(workflow_status = 'Open') AS open_count,
                        SUM(workflow_status = 'In Review') AS in_review_count,
                        SUM(workflow_status = 'Resolved') AS resolved_count,
                        SUM(workflow_status = 'Ignored') AS ignored_count,
                        SUM(recurrence_count > 0) AS recurring_count
                    FROM client_ledger_reconciliation_issues GROUP BY run_id
                ) w ON w.run_id = r.id
                LEFT JOIN (
                    SELECT verified_run_id,
                        SUM(verification_status = 'Passed') AS passed_count,
                        SUM(verification_status = 'Failed') AS failed_count
                    FROM client_ledger_reconciliation_issues
                    WHERE verified_run_id IS NOT NULL GROUP BY verified_run_id
                ) v ON v.verified_run_id = r.id
                WHERE r.created_at >= '$from_date 00:00:00'
                    AND r.created_at < DATE_ADD('$to_date', INTERVAL 1 DAY) $client_scope
                ORDER BY r.id DESC LIMIT 1000";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception('Reconciliation history is unavailable. Please apply the reconciliation database migration.');
            }
            $runs = array();
            while ($run = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                foreach (array('id', 'client_id', 'billing_entity_id', 'checked_bills', 'issue_count',
                    'reconciled_bills', 'critical_count', 'warning_count', 'information_count',
                    'open_count', 'in_review_count', 'resolved_count', 'ignored_count',
                    'recurring_count', 'verification_passed', 'verification_failed') as $field) {
                    $run[$field] = (int) $run[$field];
                }
                $run['issue_delta'] = null;
                $run['critical_delta'] = null;
                $run['trend'] = 'No comparison';
                $closed = $run['resolved_count'] + $run['ignored_count'];
                $run['closure_rate'] = $run['issue_count'] > 0
                    ? round(($closed / $run['issue_count']) * 100, 1) : 100;
                $runs[] = $run;
            }

            $next_by_scope = array();
            for ($index = count($runs) - 1; $index >= 0; $index--) {
                $scope_key = $runs[$index]['from_date'] . '|' . $runs[$index]['to_date'] . '|'
                    . $runs[$index]['client_id'] . '|' . $runs[$index]['billing_entity_id'];
                if (isset($next_by_scope[$scope_key])) {
                    $previous = $runs[$next_by_scope[$scope_key]];
                    $runs[$index]['issue_delta'] = $runs[$index]['issue_count'] - $previous['issue_count'];
                    $runs[$index]['critical_delta'] = $runs[$index]['critical_count'] - $previous['critical_count'];
                    if ($runs[$index]['issue_delta'] < 0) {
                        $runs[$index]['trend'] = 'Improving';
                    } elseif ($runs[$index]['issue_delta'] > 0) {
                        $runs[$index]['trend'] = 'Worsening';
                    } else {
                        $runs[$index]['trend'] = 'Stable';
                    }
                }
                $next_by_scope[$scope_key] = $index;
            }

            $companies = array();
            $company_sql = mysqli_query($this->db, "SELECT DISTINCT a.id, a.corporate_name
                FROM client_ledger_reconciliation_runs r
                INNER JOIN admins a ON a.id = r.client_id ORDER BY a.corporate_name");
            while ($company_sql && $company = mysqli_fetch_array($company_sql, MYSQLI_ASSOC)) {
                $companies[] = $company;
            }
            $summary = array('run_count' => count($runs), 'issue_count' => 0,
                'critical_count' => 0, 'verification_passed' => 0, 'verification_failed' => 0);
            foreach ($runs as $run) {
                $summary['issue_count'] += $run['issue_count'];
                $summary['critical_count'] += $run['critical_count'];
                $summary['verification_passed'] += $run['verification_passed'];
                $summary['verification_failed'] += $run['verification_failed'];
            }
            $schedules = array();
            $schedule_sql = mysqli_query($this->db, "SELECT s.*, creator.username AS created_by_name,
                    CASE WHEN s.client_id = 0 THEN 'All Companies' ELSE COALESCE(a.corporate_name, 'Unknown Company') END AS company_name,
                    CASE WHEN s.billing_entity_id = -1 THEN 'All Billing Entities'
                        WHEN s.billing_entity_id = 0 THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Unknown Billing Entity') END AS entity_name
                FROM client_ledger_reconciliation_schedules s
                LEFT JOIN taxivaxi_admins creator ON creator.id = s.created_by
                LEFT JOIN admins a ON a.id = s.client_id
                LEFT JOIN billing_entities be ON be.id = s.billing_entity_id
                ORDER BY s.is_active DESC, s.next_run_at, s.id DESC");
            while ($schedule_sql && $schedule = mysqli_fetch_array($schedule_sql, MYSQLI_ASSOC)) {
                $schedules[] = $schedule;
            }
            $schedule_logs = array();
            $log_sql = mysqli_query($this->db, "SELECT l.*, s.schedule_name, r.run_code
                FROM client_ledger_reconciliation_schedule_logs l
                INNER JOIN client_ledger_reconciliation_schedules s ON s.id = l.schedule_id
                LEFT JOIN client_ledger_reconciliation_runs r ON r.id = l.run_id
                ORDER BY l.id DESC LIMIT 100");
            while ($log_sql && $log = mysqli_fetch_array($log_sql, MYSQLI_ASSOC)) {
                $schedule_logs[] = $log;
            }
            $filter_data = $this->getFilterData();
            $this->response($this->json(array('success' => "1", 'error' => '', 'response' => array(
                'Runs' => $runs, 'Companies' => $filter_data['Companies'],
                'BillingEntities' => $filter_data['BillingEntities'], 'Summary' => $summary,
                'Schedules' => $schedules, 'ScheduleLogs' => $schedule_logs
            ))), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function saveClientLedgerReconciliationSchedule()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        try {
            $actor_id = $this->checkTaxivaxiAdmin($token_id);
            $id = isset($this->_request['schedule_id']) ? (int) $this->_request['schedule_id'] : 0;
            $name = trim($this->_request['schedule_name']);
            $frequency = trim($this->_request['frequency']);
            $run_time = trim($this->_request['run_time']);
            $period_type = trim($this->_request['period_type']);
            $client_id = (int) $this->_request['client_id'];
            $billing_entity_id = (int) $this->_request['billing_entity_id'];
            $day_of_week = isset($this->_request['day_of_week']) ? (int) $this->_request['day_of_week'] : 1;
            $day_of_month = isset($this->_request['day_of_month']) ? (int) $this->_request['day_of_month'] : 1;
            $recipients = trim($this->_request['notification_recipients']);
            $overdue_days = max((int) $this->_request['overdue_days'], 1);
            if ($name === '' || !in_array($frequency, array('Daily', 'Weekly', 'Monthly'), true)
                || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $run_time)
                || !in_array($period_type, array('ledger_to_date', 'month_to_date'), true)
                || $day_of_week < 0 || $day_of_week > 6 || $day_of_month < 1 || $day_of_month > 28) {
                throw new Exception('Please enter valid schedule details.');
            }
            $valid_recipients = array();
            foreach (preg_split('/[,;\s]+/', $recipients) as $email) {
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $valid_recipients[] = strtolower($email);
                }
            }
            if (empty($valid_recipients)) {
                throw new Exception('Please enter at least one valid notification email address.');
            }
            if ($billing_entity_id >= 0) {
                $entity_scope = $client_id > 0 ? " AND admin_id='$client_id'" : '';
                $entity_sql = mysqli_query($this->db, "SELECT id FROM billing_entities
                    WHERE id='$billing_entity_id' $entity_scope LIMIT 1");
                if (!$entity_sql || mysqli_num_rows($entity_sql) === 0) {
                    throw new Exception('Please select a billing entity belonging to the selected company.');
                }
            }
            $recipients = implode(',', array_unique($valid_recipients));
            $next_run = $this->calculateNextScheduleRun($frequency, $run_time, $day_of_week, $day_of_month);
            $values = "schedule_name='" . $this->escape($name) . "', frequency='" . $this->escape($frequency) . "',
                day_of_week='$day_of_week', day_of_month='$day_of_month', run_time='" . $this->escape($run_time) . "',
                period_type='" . $this->escape($period_type) . "', client_id='$client_id',
                billing_entity_id='$billing_entity_id', notification_recipients='" . $this->escape($recipients) . "',
                notify_critical='" . $this->boolRequest('notify_critical') . "',
                notify_assigned='" . $this->boolRequest('notify_assigned') . "',
                notify_overdue='" . $this->boolRequest('notify_overdue') . "',
                send_management_summary='" . $this->boolRequest('send_management_summary') . "',
                overdue_days='$overdue_days', next_run_at='" . $this->escape($next_run) . "', updated_at=NOW()";
            if ($id > 0) {
                $sql = mysqli_query($this->db, "UPDATE client_ledger_reconciliation_schedules SET $values WHERE id='$id'");
            } else {
                $sql = mysqli_query($this->db, "INSERT INTO client_ledger_reconciliation_schedules SET
                    $values, is_active=1, created_by='$actor_id', created_at=NOW()");
                $id = (int) mysqli_insert_id($this->db);
            }
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
            $this->response($this->json(array('success' => "1", 'error' => '', 'response' => array('schedule_id' => $id))), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function toggleClientLedgerReconciliationSchedule()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        try {
            $this->checkTaxivaxiAdmin($token_id);
            $id = (int) $this->_request['schedule_id'];
            $is_active = (int) $this->_request['is_active'] === 1 ? 1 : 0;
            if ($id <= 0 || !mysqli_query($this->db, "UPDATE client_ledger_reconciliation_schedules
                SET is_active='$is_active', updated_at=NOW() WHERE id='$id'")) {
                throw new Exception('Unable to update the schedule status.');
            }
            $this->response($this->json(array('success' => "1", 'error' => '')), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function calculateNextScheduleRun($frequency, $run_time, $day_of_week, $day_of_month)
    {
        $now = new DateTime();
        $candidate = new DateTime($now->format('Y-m-d') . ' ' . $run_time . ':00');
        if ($frequency === 'Daily') {
            if ($candidate <= $now) { $candidate->modify('+1 day'); }
        } elseif ($frequency === 'Weekly') {
            while ((int) $candidate->format('w') !== (int) $day_of_week || $candidate <= $now) {
                $candidate->modify('+1 day');
            }
        } else {
            $candidate->setDate((int) $candidate->format('Y'), (int) $candidate->format('m'), $day_of_month);
            if ($candidate <= $now) { $candidate->modify('first day of next month')->setDate((int) $candidate->format('Y'), (int) $candidate->format('m'), $day_of_month); }
        }
        return $candidate->format('Y-m-d H:i:s');
    }

    private function boolRequest($key)
    {
        return isset($this->_request[$key]) && (int) $this->_request[$key] === 1 ? 1 : 0;
    }

    private function updateClientLedgerReconciliationIssue()
    {
        $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
        $issue_id = isset($this->_request['issue_id']) ? (int) $this->_request['issue_id'] : 0;
        $status = isset($this->_request['workflow_status']) ? trim($this->_request['workflow_status']) : '';
        $assigned_to = isset($this->_request['assigned_to']) ? (int) $this->_request['assigned_to'] : 0;
        $remarks = isset($this->_request['resolution_remark']) ? trim($this->_request['resolution_remark']) : '';
        try {
            $actor_id = $this->checkTaxivaxiAdmin($token_id);
            $allowed_statuses = array('Open', 'In Review', 'Resolved', 'Ignored');
            if ($issue_id <= 0 || !in_array($status, $allowed_statuses, true)) {
                throw new Exception('Invalid issue update request.');
            }
            if (($status === 'Resolved' || $status === 'Ignored') && $remarks === '') {
                throw new Exception('Resolution remarks are required for resolved or ignored issues.');
            }
            if ($assigned_to > 0 && !$this->isValidAssignee($assigned_to)) {
                throw new Exception('Please select a valid active assignee.');
            }

            $sql = mysqli_query($this->db, "SELECT * FROM client_ledger_reconciliation_issues
                WHERE id = '$issue_id' LIMIT 1");
            if (!$sql || mysqli_num_rows($sql) === 0) {
                throw new Exception('Reconciliation issue not found.');
            }
            $issue = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $old_status = $issue['workflow_status'];
            $old_assigned_to = (int) $issue['assigned_to'];
            $assigned_sql = $assigned_to > 0 ? "'$assigned_to'" : 'NULL';
            $resolved_by_sql = $status === 'Resolved' ? "'$actor_id'" : 'NULL';
            $resolved_at_sql = $status === 'Resolved' ? 'NOW()' : 'NULL';
            $verification_status = $status === 'Resolved' ? 'Pending' : 'Pending';
            $remarks_sql = $this->escape($remarks);

            mysqli_begin_transaction($this->db);
            $update = mysqli_query($this->db, "UPDATE client_ledger_reconciliation_issues SET
                workflow_status = '" . $this->escape($status) . "',
                assigned_to = $assigned_sql,
                resolution_remark = '$remarks_sql',
                resolved_by = $resolved_by_sql,
                resolved_at = $resolved_at_sql,
                verification_status = '$verification_status',
                verified_at = NULL,
                verified_run_id = NULL,
                updated_at = NOW()
                WHERE id = '$issue_id'");
            if (!$update) {
                throw new Exception(mysqli_error($this->db));
            }
            $this->insertAction(
                $issue_id, 'Workflow Update', $old_status, $status,
                $old_assigned_to, $assigned_to, $remarks, $actor_id
            );
            mysqli_commit($this->db);
            $this->response($this->json(array(
                'success' => "1", 'error' => '', 'response' => array('run_id' => (int) $issue['run_id'])
            )), 200);
        } catch (Exception $e) {
            if ($this->db) {
                mysqli_rollback($this->db);
            }
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function persistRun($from_date, $to_date, $client_id, $billing_entity_id,
        $checked_bills, &$issues, $severity_counts, $actor_id)
    {
        $previous_run_id = 0;
        $previous_issues = array();
        $previous_sql = mysqli_query($this->db, "SELECT id FROM client_ledger_reconciliation_runs
            WHERE from_date = '" . $this->escape($from_date) . "'
                AND to_date = '" . $this->escape($to_date) . "'
                AND client_id = '" . (int) $client_id . "'
                AND billing_entity_id = '" . (int) $billing_entity_id . "'
            ORDER BY id DESC LIMIT 1");
        if (!$previous_sql) {
            throw new Exception('Reconciliation tables are unavailable. Please run public_html/database/client_ledger_reconciliation.sql.');
        }
        if (mysqli_num_rows($previous_sql) > 0) {
            $previous_run_id = (int) mysqli_fetch_array($previous_sql, MYSQLI_ASSOC)['id'];
            $issue_sql = mysqli_query($this->db, "SELECT * FROM client_ledger_reconciliation_issues
                WHERE run_id = '$previous_run_id'");
            while ($issue_sql && $row = mysqli_fetch_array($issue_sql, MYSQLI_ASSOC)) {
                $previous_issues[$row['fingerprint']] = $row;
            }
        }

        $affected_bills = $this->countAffectedBills($issues);
        $reconciled_bills = max($checked_bills - $affected_bills, 0);
        mysqli_begin_transaction($this->db);
        try {
            $run_code = 'RCN-' . date('Ymd-His') . '-' . strtoupper(substr(sha1(uniqid('', true)), 0, 6));
            $insert_run = mysqli_query($this->db, "INSERT INTO client_ledger_reconciliation_runs
                (run_code, from_date, to_date, client_id, billing_entity_id, checked_bills,
                 issue_count, reconciled_bills, critical_count, warning_count, information_count,
                 run_by, created_at)
                VALUES ('" . $this->escape($run_code) . "', '" . $this->escape($from_date) . "', '" . $this->escape($to_date) . "',
                    '" . (int) $client_id . "', '" . (int) $billing_entity_id . "', '" . (int) $checked_bills . "',
                    '" . count($issues) . "', '" . (int) $reconciled_bills . "',
                    '" . (int) $severity_counts['Critical'] . "', '" . (int) $severity_counts['Warning'] . "',
                    '" . (int) $severity_counts['Information'] . "', '" . (int) $actor_id . "', NOW())");
            if (!$insert_run) {
                throw new Exception(mysqli_error($this->db));
            }
            $run_id = (int) mysqli_insert_id($this->db);

            $detected = array();
            foreach ($issues as &$issue) {
                $fingerprint = sha1($issue['check_code'] . '|' . (int) $issue['bill_id']);
                $detected[$fingerprint] = true;
                $old = isset($previous_issues[$fingerprint]) ? $previous_issues[$fingerprint] : null;
                $workflow_status = $old ? $old['workflow_status'] : 'Open';
                $assigned_to = $old ? (int) $old['assigned_to'] : 0;
                $resolution_remark = $old ? $old['resolution_remark'] : '';
                $recurrence_count = $old ? ((int) $old['recurrence_count'] + 1) : 0;
                if ($old && $old['workflow_status'] === 'Resolved') {
                    $workflow_status = 'Open';
                    $resolution_remark = '';
                }

                $assigned_sql = $assigned_to > 0 ? "'$assigned_to'" : 'NULL';
                $expected_sql = $this->nullableNumber($issue['expected_amount']);
                $actual_sql = $this->nullableNumber($issue['actual_amount']);
                $difference_sql = $this->nullableNumber($issue['difference_amount']);
                $bill_date_sql = empty($issue['bill_generated_at'])
                    ? 'NULL' : "'" . $this->escape($issue['bill_generated_at']) . "'";
                $tax_invoice_sql = $this->nullableString($issue['tax_invoice_id']);
                $reference_sql = $this->nullableString($issue['bill_reference_no']);

                $insert_issue = mysqli_query($this->db, "INSERT INTO client_ledger_reconciliation_issues
                    (run_id, fingerprint, check_code, severity, bill_id, admin_id, billing_entity_id,
                     corporate_name, entity_name, tax_invoice_id, bill_reference_no, bill_generated_at,
                     expected_amount, actual_amount, difference_amount, explanation, recommended_action,
                     workflow_status, assigned_to, resolution_remark, verification_status,
                     recurrence_count, created_at, updated_at)
                    VALUES ('$run_id', '$fingerprint', '" . $this->escape($issue['check_code']) . "',
                        '" . $this->escape($issue['severity']) . "', '" . (int) $issue['bill_id'] . "',
                        '" . (int) $issue['admin_id'] . "', '" . (int) $issue['billing_entity_id'] . "',
                        '" . $this->escape($issue['corporate_name']) . "', '" . $this->escape($issue['entity_name']) . "',
                        $tax_invoice_sql, $reference_sql, $bill_date_sql, $expected_sql, $actual_sql,
                        $difference_sql, '" . $this->escape($issue['explanation']) . "',
                        '" . $this->escape($issue['recommended_action']) . "',
                        '" . $this->escape($workflow_status) . "', $assigned_sql,
                        '" . $this->escape($resolution_remark) . "', 'Pending',
                        '" . (int) $recurrence_count . "', NOW(), NOW())");
                if (!$insert_issue) {
                    throw new Exception(mysqli_error($this->db));
                }
                $issue_id = (int) mysqli_insert_id($this->db);
                $action_type = $old ? 'Recurring Detection' : 'Detected';
                $this->insertAction($issue_id, $action_type, null, $workflow_status,
                    0, $assigned_to, '', $actor_id);
            }
            unset($issue);

            foreach ($previous_issues as $fingerprint => $old) {
                if ($old['workflow_status'] !== 'Resolved') {
                    continue;
                }
                $verification = isset($detected[$fingerprint]) ? 'Failed' : 'Passed';
                $old_issue_id = (int) $old['id'];
                if (!mysqli_query($this->db, "UPDATE client_ledger_reconciliation_issues SET
                    verification_status = '$verification', verified_at = NOW(),
                    verified_run_id = '$run_id', updated_at = NOW() WHERE id = '$old_issue_id'")) {
                    throw new Exception(mysqli_error($this->db));
                }
                $this->insertAction($old_issue_id, 'Verification ' . $verification,
                    'Resolved', 'Resolved', (int) $old['assigned_to'], (int) $old['assigned_to'],
                    $verification === 'Passed'
                        ? 'The issue was not detected in the new reconciliation run.'
                        : 'The issue was detected again and has been reopened in the new run.',
                    $actor_id);
            }
            mysqli_commit($this->db);
            return $run_id;
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            throw $e;
        }
    }

    private function buildRunResponse($run_id)
    {
        $run_sql = mysqli_query($this->db, "SELECT r.*, ta.username AS run_by_name
            FROM client_ledger_reconciliation_runs r
            LEFT JOIN taxivaxi_admins ta ON ta.id = r.run_by
            WHERE r.id = '" . (int) $run_id . "' LIMIT 1");
        if (!$run_sql) {
            throw new Exception('Reconciliation tables are unavailable. Please run public_html/database/client_ledger_reconciliation.sql.');
        }
        if (mysqli_num_rows($run_sql) === 0) {
            throw new Exception('Reconciliation run not found.');
        }
        $run = mysqli_fetch_array($run_sql, MYSQLI_ASSOC);

        $issues = array();
        $issue_ids = array();
        $fingerprint_issue_ids = array();
        $workflow_counts = array('Open' => 0, 'In Review' => 0, 'Resolved' => 0, 'Ignored' => 0);
        $issue_sql = mysqli_query($this->db, "SELECT i.*,
                assignee.username AS assigned_to_name, resolver.username AS resolved_by_name
            FROM client_ledger_reconciliation_issues i
            LEFT JOIN taxivaxi_admins assignee ON assignee.id = i.assigned_to
            LEFT JOIN taxivaxi_admins resolver ON resolver.id = i.resolved_by
            WHERE i.run_id = '" . (int) $run_id . "' ORDER BY i.id");
        if (!$issue_sql) {
            throw new Exception(mysqli_error($this->db));
        }
        while ($issue = mysqli_fetch_array($issue_sql, MYSQLI_ASSOC)) {
            foreach (array('id', 'bill_id', 'admin_id', 'billing_entity_id', 'assigned_to',
                'resolved_by', 'verified_run_id', 'recurrence_count') as $integer_field) {
                $issue[$integer_field] = (int) $issue[$integer_field];
            }
            foreach (array('expected_amount', 'actual_amount', 'difference_amount') as $amount_field) {
                $issue[$amount_field] = $issue[$amount_field] === null ? null : (float) $issue[$amount_field];
            }
            $issue['History'] = array();
            $issue_ids[] = (int) $issue['id'];
            $fingerprint_issue_ids[$issue['fingerprint']] = (int) $issue['id'];
            if (isset($workflow_counts[$issue['workflow_status']])) {
                $workflow_counts[$issue['workflow_status']]++;
            }
            $issues[(int) $issue['id']] = $issue;
        }

        if (!empty($fingerprint_issue_ids)) {
            $fingerprint_values = array();
            foreach (array_keys($fingerprint_issue_ids) as $fingerprint) {
                $fingerprint_values[] = "'" . $this->escape($fingerprint) . "'";
            }
            $history_sql = mysqli_query($this->db, "SELECT h.*, source.fingerprint, r.run_code,
                    actor.username AS action_by_name,
                    old_owner.username AS old_assigned_to_name, new_owner.username AS new_assigned_to_name
                FROM client_ledger_reconciliation_actions h
                INNER JOIN client_ledger_reconciliation_issues source ON source.id = h.issue_id
                INNER JOIN client_ledger_reconciliation_runs r ON r.id = source.run_id
                LEFT JOIN taxivaxi_admins actor ON actor.id = h.action_by
                LEFT JOIN taxivaxi_admins old_owner ON old_owner.id = h.old_assigned_to
                LEFT JOIN taxivaxi_admins new_owner ON new_owner.id = h.new_assigned_to
                WHERE source.fingerprint IN (" . implode(',', $fingerprint_values) . ") ORDER BY h.id DESC");
            while ($history_sql && $history = mysqli_fetch_array($history_sql, MYSQLI_ASSOC)) {
                $issue_id = isset($fingerprint_issue_ids[$history['fingerprint']])
                    ? $fingerprint_issue_ids[$history['fingerprint']] : 0;
                if (isset($issues[$issue_id])) {
                    $issues[$issue_id]['History'][] = $history;
                }
            }
        }

        $verification_counts = array('Passed' => 0, 'Failed' => 0);
        $verification_sql = mysqli_query($this->db, "SELECT verification_status, COUNT(*) AS total
            FROM client_ledger_reconciliation_issues
            WHERE verified_run_id = '" . (int) $run_id . "'
                AND verification_status IN ('Passed', 'Failed') GROUP BY verification_status");
        while ($verification_sql && $verification = mysqli_fetch_array($verification_sql, MYSQLI_ASSOC)) {
            $verification_counts[$verification['verification_status']] = (int) $verification['total'];
        }

        $assignees = array();
        $assignee_sql = mysqli_query($this->db, "SELECT id, username, email FROM taxivaxi_admins
            WHERE status = 1 ORDER BY username");
        while ($assignee_sql && $assignee = mysqli_fetch_array($assignee_sql, MYSQLI_ASSOC)) {
            $assignees[] = $assignee;
        }
        $filter_data = $this->getFilterData();
        return array(
            'success' => "1",
            'error' => '',
            'response' => array(
                'run_db_id' => (int) $run['id'],
                'run_id' => $run['run_code'],
                'generated_at' => $run['created_at'],
                'run_by_name' => $run['run_by_name'],
                'from_date' => $run['from_date'],
                'to_date' => $run['to_date'],
                'checked_bills' => (int) $run['checked_bills'],
                'issue_count' => (int) $run['issue_count'],
                'reconciled_bills' => (int) $run['reconciled_bills'],
                'severity_counts' => array(
                    'Critical' => (int) $run['critical_count'],
                    'Warning' => (int) $run['warning_count'],
                    'Information' => (int) $run['information_count']
                ),
                'workflow_counts' => $workflow_counts,
                'verification_counts' => $verification_counts,
                'Issues' => array_values($issues),
                'Companies' => $filter_data['Companies'],
                'BillingEntities' => $filter_data['BillingEntities'],
                'Assignees' => $assignees
            )
        );
    }

    private function insertAction($issue_id, $action_type, $old_status, $new_status,
        $old_assigned_to, $new_assigned_to, $remarks, $actor_id)
    {
        $old_status_sql = $this->nullableString($old_status);
        $new_status_sql = $this->nullableString($new_status);
        $old_assigned_sql = $old_assigned_to > 0 ? "'" . (int) $old_assigned_to . "'" : 'NULL';
        $new_assigned_sql = $new_assigned_to > 0 ? "'" . (int) $new_assigned_to . "'" : 'NULL';
        $sql = mysqli_query($this->db, "INSERT INTO client_ledger_reconciliation_actions
            (issue_id, action_type, old_status, new_status, old_assigned_to, new_assigned_to,
             remarks, action_by, created_at)
            VALUES ('" . (int) $issue_id . "', '" . $this->escape($action_type) . "',
                $old_status_sql, $new_status_sql, $old_assigned_sql, $new_assigned_sql,
                '" . $this->escape($remarks) . "', '" . (int) $actor_id . "', NOW())");
        if (!$sql) {
            throw new Exception(mysqli_error($this->db));
        }
    }

    private function isValidAssignee($assignee_id)
    {
        $sql = mysqli_query($this->db, "SELECT id FROM taxivaxi_admins
            WHERE id = '" . (int) $assignee_id . "' AND status = 1 LIMIT 1");
        return $sql && mysqli_num_rows($sql) > 0;
    }

    private function nullableNumber($value)
    {
        return $value === null ? 'NULL' : "'" . (float) $value . "'";
    }

    private function nullableString($value)
    {
        return $value === null || $value === '' ? 'NULL' : "'" . $this->escape($value) . "'";
    }

    private function escape($value)
    {
        return mysqli_real_escape_string($this->db, (string) $value);
    }

    private function getBookingSubTotals($bills)
    {
        $totals = array();
        if (empty($bills)) {
            return $totals;
        }

        $services = array(
            'taxi' => array('bill_field' => 'taxi_booking_ids', 'invoice_table' => 'invoice'),
            'bus' => array('bill_field' => 'bus_booking_ids', 'invoice_table' => 'bus_invoice'),
            'train' => array('bill_field' => 'train_booking_ids', 'invoice_table' => 'train_invoice'),
            'flight' => array('bill_field' => 'flight_booking_ids', 'invoice_table' => 'flight_invoice'),
            'hotel' => array('bill_field' => 'hotel_booking_ids', 'invoice_table' => 'hotel_invoice')
        );
        $booking_bill_map = array();
        $fallback_bill_ids = array();

        foreach ($bills as $bill) {
            $bill_id = (int) $bill['bill_id'];
            $totals[$bill_id] = 0;
            $has_stored_booking_ids = false;
            foreach ($services as $service_key => $service) {
                $raw_ids = isset($bill[$service['bill_field']]) ? $bill[$service['bill_field']] : '';
                $booking_ids = preg_split('/[^0-9]+/', (string) $raw_ids, -1, PREG_SPLIT_NO_EMPTY);
                foreach (array_unique($booking_ids) as $booking_id) {
                    $booking_id = (int) $booking_id;
                    if ($booking_id <= 0) {
                        continue;
                    }
                    $has_stored_booking_ids = true;
                    if (!isset($booking_bill_map[$service_key][$booking_id])) {
                        $booking_bill_map[$service_key][$booking_id] = array();
                    }
                    $booking_bill_map[$service_key][$booking_id][$bill_id] = true;
                }
            }
            if (!$has_stored_booking_ids) {
                $fallback_bill_ids[] = $bill_id;
            }
        }

        foreach ($services as $service_key => $service) {
            if (empty($booking_bill_map[$service_key])) {
                continue;
            }
            $invoice_table = $service['invoice_table'];
            foreach (array_chunk(array_keys($booking_bill_map[$service_key]), 1000) as $booking_ids) {
                $query = "SELECT booking_id, MAX(COALESCE(sub_total, 0)) AS booking_sub_total
                    FROM $invoice_table
                    WHERE booking_id IN (" . implode(',', array_map('intval', $booking_ids)) . ")
                    GROUP BY booking_id";
                $sql = mysqli_query($this->db, $query);
                if (!$sql) {
                    throw new Exception(mysqli_error($this->db));
                }
                while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = (int) $row['booking_id'];
                    $booking_sub_total = (float) $row['booking_sub_total'];
                    foreach (array_keys($booking_bill_map[$service_key][$booking_id]) as $bill_id) {
                        $totals[(int) $bill_id] += $booking_sub_total;
                    }
                }
            }
        }

        if (!empty($fallback_bill_ids)) {
            foreach ($this->getLegacyBookingSubTotals($fallback_bill_ids) as $bill_id => $total) {
                $totals[(int) $bill_id] = (float) $total;
            }
        }
        return $totals;
    }

    private function getLegacyBookingSubTotals($bill_ids)
    {
        $totals = array();
        $services = array(
            array('bookings', 'invoice'),
            array('bus_bookings', 'bus_invoice'),
            array('train_bookings', 'train_invoice'),
            array('flight_bookings', 'flight_invoice'),
            array('hotel_bookings', 'hotel_invoice')
        );
        foreach (array_chunk(array_unique($bill_ids), 500) as $chunk) {
            $id_rows = array();
            foreach ($chunk as $bill_id) {
                $id_rows[] = 'SELECT ' . (int) $bill_id . ' AS bill_id';
            }
            $id_query = implode(' UNION ALL ', $id_rows);
            $service_queries = array();
            foreach ($services as $service) {
                $booking_table = $service[0];
                $invoice_table = $service[1];
                $service_queries[] = "SELECT ids.bill_id, COALESCE(inv.sub_total, 0) AS booking_sub_total
                    FROM ($id_query) ids
                    INNER JOIN $booking_table bk
                        ON FIND_IN_SET(ids.bill_id, REPLACE(IFNULL(bk.offline_bill_id, ''), ' ', '')) > 0
                    LEFT JOIN (
                        SELECT booking_id, MAX(COALESCE(sub_total, 0)) AS sub_total
                        FROM $invoice_table GROUP BY booking_id
                    ) inv ON inv.booking_id = bk.id";
            }

            $query = 'SELECT linked.bill_id, SUM(linked.booking_sub_total) AS booking_sub_total FROM ('
                . implode(' UNION ALL ', $service_queries)
                . ') linked GROUP BY linked.bill_id';
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $totals[(int) $row['bill_id']] = (float) $row['booking_sub_total'];
            }
        }
        return $totals;
    }

    private function countAffectedBills($issues)
    {
        $bill_ids = array();
        foreach ($issues as $issue) {
            $bill_ids[(int) $issue['bill_id']] = true;
        }
        return count($bill_ids);
    }

    private function addIssue(&$issues, $bill, $check_code, $severity, $expected, $actual, $explanation, $action)
    {
        $issues[] = array(
            'check_code' => $check_code,
            'severity' => $severity,
            'bill_id' => (int) $bill['bill_id'],
            'admin_id' => (int) $bill['admin_id'],
            'billing_entity_id' => (int) $bill['billing_entity_id'],
            'corporate_name' => $bill['corporate_name'],
            'entity_name' => $bill['entity_name'],
            'tax_invoice_id' => $bill['tax_invoice_id'],
            'bill_reference_no' => $bill['bill_reference_no'],
            'bill_generated_at' => $bill['bill_generated_at'],
            'expected_amount' => $expected === null ? null : (float) $expected,
            'actual_amount' => $actual === null ? null : (float) $actual,
            'difference_amount' => ($expected === null || $actual === null)
                ? null : (float) $actual - (float) $expected,
            'explanation' => $explanation,
            'recommended_action' => $action
        );
    }

    private function addDuplicateIssues(&$issues, $column, $check_code, $explanation, $action, $scope)
    {
        $allowed_columns = array('tax_invoice_id', 'bill_reference_no');
        if (!in_array($column, $allowed_columns, true)) {
            return;
        }
        $query = "SELECT
                MIN(b.id) AS bill_id,
                MIN(b.admin_id) AS admin_id,
                MIN(COALESCE(b.billing_entity_id, 0)) AS billing_entity_id,
                MIN(a.corporate_name) AS corporate_name,
                MIN(COALESCE(be.entity_name, 'Not Specified')) AS entity_name,
                GROUP_CONCAT(b.id ORDER BY b.id) AS duplicate_bill_ids,
                MIN(b.tax_invoice_id) AS tax_invoice_id,
                MIN(b.bill_reference_no) AS bill_reference_no,
                MIN(b.bill_generated_at) AS bill_generated_at,
                COUNT(*) AS duplicate_count
            FROM bills_offline b
            INNER JOIN admins a ON a.id = b.admin_id
            LEFT JOIN billing_entities be ON be.id = b.billing_entity_id
            WHERE COALESCE(b.is_deleted, 0) = 0
                AND b.$column IS NOT NULL AND TRIM(b.$column) <> '' $scope
            GROUP BY b.$column
            HAVING COUNT(*) > 1";
        $sql = mysqli_query($this->db, $query);
        if (!$sql) {
            throw new Exception(mysqli_error($this->db));
        }
        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $row['entity_name'] = (int) $row['billing_entity_id'] === 0
                ? 'Company-level / Not Specified' : $row['entity_name'];
            $this->addIssue($issues, $row, $check_code, 'Critical', null, null,
                $explanation . ' Bill IDs: ' . $row['duplicate_bill_ids'] . '.', $action);
        }
    }

    private function getFilterData()
    {
        $companies = array();
        $company_sql = mysqli_query($this->db, "SELECT DISTINCT a.id, a.corporate_name
            FROM admins a
            INNER JOIN bills_offline b ON b.admin_id = a.id
            WHERE COALESCE(b.is_deleted, 0) = 0
                AND ((b.status IN (0, 1) AND b.created >= '2026-04-01 00:00:00')
                    OR (b.status NOT IN (0, 1)
                        AND b.bill_generated_at >= '2026-04-01 00:00:00'))
            ORDER BY a.corporate_name");
        while ($company_sql && $row = mysqli_fetch_array($company_sql, MYSQLI_ASSOC)) {
            $companies[] = $row;
        }

        $entities = array();
        $entity_sql = mysqli_query($this->db, "SELECT DISTINCT
                b.admin_id, COALESCE(b.billing_entity_id, 0) AS id,
                CASE WHEN COALESCE(b.billing_entity_id, 0) = 0
                    THEN 'Company-level / Not Specified'
                    ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name
            FROM bills_offline b
            LEFT JOIN billing_entities be ON be.id = b.billing_entity_id
            WHERE COALESCE(b.is_deleted, 0) = 0
                AND ((b.status IN (0, 1) AND b.created >= '2026-04-01 00:00:00')
                    OR (b.status NOT IN (0, 1)
                        AND b.bill_generated_at >= '2026-04-01 00:00:00'))
            ORDER BY entity_name");
        while ($entity_sql && $row = mysqli_fetch_array($entity_sql, MYSQLI_ASSOC)) {
            $entities[] = $row;
        }
        return array('Companies' => $companies, 'BillingEntities' => $entities);
    }

    private function checkTaxivaxiAdmin($token_id)
    {
        if ($this->get_request_method() != "POST") {
            $this->response($this->json(array('success' => "0", 'error' => "Method Not Acceptable")), 406);
        }
        if (empty($token_id)) {
            $this->response($this->json(array('success' => "0", 'error' => "Access Token Empty")), 200);
        }
        $sql = mysqli_query($this->db,
            "SELECT taxivaxi_admin_id FROM taxivaxi_admins_access_tokens WHERE access_token = '"
            . mysqli_real_escape_string($this->db, $token_id) . "'");
        if ($sql && mysqli_num_rows($sql) > 0) {
            $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            return $user['taxivaxi_admin_id'];
        }
        $this->response($this->json(array('success' => "0", 'error' => "Access Token Invalid")), 200);
    }

    private function json($data)
    {
        return is_array($data) ? json_encode($data) : null;
    }
}

$api = new ClientLedgerReconciliation();
$api->processApi();
