<?php

ini_set('memory_limit', '-1');
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
require_once "../Rest.inc.php";

class ClientLedger extends REST
{
    public $data = "";
    private $db = null;

    public function __construct()
    {
        parent::__construct();
        $this->dbConnect();
    }

    public function __destruct()
    {
        $this->dbClose();
    }

    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db) {
            mysqli_select_db($this->db, DB);
        }
    }

    private function dbClose()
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

    private function getClientLedger()
    {
        $token_id = $this->_request['access_token'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];

        try {
            $this->checkTaxivaxiAdmin($token_id);

            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            $minimum_date = new DateTime('2026-04-01');

            if (!$from || !$to || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to
                || $from < $minimum_date) {
                $response = array(
                    'success' => "0",
                    'error' => 'The ledger date range must start on or after 01/04/2026.'
                );
                $this->response($this->json($response), 200);
                return;
            }

            $pending_cf_query = $this->getPendingBookingAmountsQuery(
                '2026-04-01 00:00:00',
                $from_date . ' 00:00:00'
            );
            $pending_period_query = $this->getPendingBookingAmountsQuery(
                $from_date . ' 00:00:00',
                date('Y-m-d 00:00:00', strtotime($to_date . ' +1 day'))
            );

            $query = "SELECT
                    a.id AS admin_id,
                    a.corporate_name,
                    entity_rows.billing_entity_id,
                    CASE WHEN entity_rows.billing_entity_id = 0
                        THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name,
                    CASE WHEN entity_rows.billing_entity_id = 0
                        THEN COALESCE(balances.opening_balance, 0) ELSE 0 END AS base_opening_balance,
                    COALESCE(bill_cf.amount_billed, 0)
                        + COALESCE(pending_cf.amount_pending_bill, 0)
                        + COALESCE(bill_cf.amount_unverified, 0)
                        + COALESCE(bill_cf.amount_verified, 0)
                        - COALESCE(bill_cf.amount_paid, 0) - COALESCE(bill_cf.amount_tds, 0)
                        AS carry_forward_amount,
                    CASE WHEN entity_rows.billing_entity_id = 0
                        THEN COALESCE(balances.opening_balance, 0) ELSE 0 END
                        + COALESCE(bill_cf.amount_billed, 0)
                        + COALESCE(pending_cf.amount_pending_bill, 0)
                        + COALESCE(bill_cf.amount_unverified, 0)
                        + COALESCE(bill_cf.amount_verified, 0)
                        - COALESCE(bill_cf.amount_paid, 0) - COALESCE(bill_cf.amount_tds, 0)
                        AS opening_balance,
                    COALESCE(bill_period.amount_billed, 0) AS amount_billed,
                    COALESCE(pending_period.amount_pending_bill, 0) AS amount_pending_bill,
                    COALESCE(bill_period.amount_unverified, 0) AS amount_unverified,
                    COALESCE(bill_period.amount_verified, 0) AS amount_verified,
                    COALESCE(pending_period.amount_pending_bill, 0)
                        + COALESCE(bill_period.amount_unverified, 0)
                        + COALESCE(bill_period.amount_verified, 0) AS amount_unbilled,
                    COALESCE(bill_period.amount_paid, 0) AS amount_paid,
                    COALESCE(bill_period.amount_tds, 0) AS amount_tds,
                    COALESCE(ageing.age_0_30, 0) AS age_0_30,
                    COALESCE(ageing.age_31_60, 0) AS age_31_60,
                    COALESCE(ageing.age_61_90, 0) AS age_61_90,
                    COALESCE(ageing.age_91_180, 0) AS age_91_180,
                    COALESCE(ageing.age_181_plus, 0) AS age_181_plus
                FROM admins a
                INNER JOIN (
                    SELECT admin_id, id AS billing_entity_id
                    FROM billing_entities
                    UNION
                    SELECT DISTINCT admin_id, COALESCE(billing_entity_id, 0) AS billing_entity_id
                    FROM bills_offline
                    WHERE COALESCE(is_deleted, 0) = 0
                        AND (
                            (status IN (0, 1) AND created >= '2026-04-01 00:00:00')
                            OR (status NOT IN (0, 1)
                                AND bill_generated_at >= '2026-04-01 00:00:00')
                        )
                    UNION
                    SELECT pending_entities.admin_id, pending_entities.billing_entity_id
                    FROM ($pending_period_query) pending_entities
                    UNION
                    SELECT pending_entities_cf.admin_id, pending_entities_cf.billing_entity_id
                    FROM ($pending_cf_query) pending_entities_cf
                    UNION
                    SELECT admin_id, 0
                    FROM bill_offline_admin_opening_balance
                    WHERE selected_year = 26
                ) entity_rows ON entity_rows.admin_id = a.id
                LEFT JOIN (
                    SELECT admin_id, MAX(COALESCE(balance, 0)) AS opening_balance
                    FROM bill_offline_admin_opening_balance
                    WHERE selected_year = 26
                    GROUP BY admin_id
                ) balances ON balances.admin_id = a.id
                LEFT JOIN billing_entities be ON be.id = entity_rows.billing_entity_id
                LEFT JOIN (
                    SELECT
                        b.admin_id,
                        COALESCE(b.billing_entity_id, 0) AS billing_entity_id,
                        SUM(CASE WHEN b.status = 2
                            AND b.bill_generated_at >= '2026-04-01 00:00:00'
                            AND b.bill_generated_at < '$from_date 00:00:00'
                            THEN COALESCE(b.bill_amount, 0) ELSE 0 END) AS amount_billed,
                        SUM(CASE WHEN b.status = 0
                            AND b.created >= '2026-04-01 00:00:00'
                            AND b.created < '$from_date 00:00:00'
                            THEN COALESCE(b.bill_amount, 0) ELSE 0 END) AS amount_unverified,
                        SUM(CASE WHEN b.status = 1
                            AND b.created >= '2026-04-01 00:00:00'
                            AND b.created < '$from_date 00:00:00'
                            THEN COALESCE(b.bill_amount, 0) ELSE 0 END) AS amount_verified,
                        SUM(CASE WHEN b.bill_generated_at >= '2026-04-01 00:00:00'
                            AND b.bill_generated_at < '$from_date 00:00:00'
                            THEN COALESCE(b.payment_amount_received, 0) ELSE 0 END) AS amount_paid,
                        SUM(CASE WHEN b.bill_generated_at >= '2026-04-01 00:00:00'
                            AND b.bill_generated_at < '$from_date 00:00:00'
                            THEN COALESCE(b.payment_tds, 0) ELSE 0 END) AS amount_tds
                    FROM bills_offline b
                    WHERE COALESCE(b.is_deleted, 0) = 0
                        AND (
                            (b.created >= '2026-04-01 00:00:00'
                                AND b.created < '$from_date 00:00:00')
                            OR (b.bill_generated_at >= '2026-04-01 00:00:00'
                                AND b.bill_generated_at < '$from_date 00:00:00')
                        )
                    GROUP BY b.admin_id, COALESCE(b.billing_entity_id, 0)
                ) bill_cf ON bill_cf.admin_id = a.id
                    AND bill_cf.billing_entity_id = entity_rows.billing_entity_id
                LEFT JOIN ($pending_cf_query) pending_cf ON pending_cf.admin_id = a.id
                    AND pending_cf.billing_entity_id = entity_rows.billing_entity_id
                LEFT JOIN (
                    SELECT
                        admin_id,
                        COALESCE(billing_entity_id, 0) AS billing_entity_id,
                        SUM(CASE WHEN status = 2
                            AND bill_generated_at >= '$from_date 00:00:00'
                            AND bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(bill_amount, 0) ELSE 0 END) AS amount_billed,
                        SUM(CASE WHEN status = 0
                            AND created >= '$from_date 00:00:00'
                            AND created < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(bill_amount, 0) ELSE 0 END) AS amount_unverified,
                        SUM(CASE WHEN status = 1
                            AND created >= '$from_date 00:00:00'
                            AND created < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(bill_amount, 0) ELSE 0 END) AS amount_verified,
                        SUM(CASE WHEN bill_generated_at >= '$from_date 00:00:00'
                            AND bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(payment_amount_received, 0) ELSE 0 END) AS amount_paid,
                        SUM(CASE WHEN bill_generated_at >= '$from_date 00:00:00'
                            AND bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            THEN COALESCE(payment_tds, 0) ELSE 0 END) AS amount_tds
                    FROM bills_offline
                    WHERE COALESCE(is_deleted, 0) = 0
                        AND (
                            (created >= '$from_date 00:00:00'
                                AND created < DATE_ADD('$to_date', INTERVAL 1 DAY))
                            OR (bill_generated_at >= '$from_date 00:00:00'
                                AND bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY))
                        )
                    GROUP BY admin_id, COALESCE(billing_entity_id, 0)
                ) bill_period ON bill_period.admin_id = a.id
                    AND bill_period.billing_entity_id = entity_rows.billing_entity_id
                LEFT JOIN ($pending_period_query) pending_period ON pending_period.admin_id = a.id
                    AND pending_period.billing_entity_id = entity_rows.billing_entity_id
                LEFT JOIN (
                    SELECT
                        aged.admin_id,
                        aged.billing_entity_id,
                        SUM(CASE WHEN aged.age_days BETWEEN 0 AND 30 THEN aged.outstanding ELSE 0 END) AS age_0_30,
                        SUM(CASE WHEN aged.age_days BETWEEN 31 AND 60 THEN aged.outstanding ELSE 0 END) AS age_31_60,
                        SUM(CASE WHEN aged.age_days BETWEEN 61 AND 90 THEN aged.outstanding ELSE 0 END) AS age_61_90,
                        SUM(CASE WHEN aged.age_days BETWEEN 91 AND 180 THEN aged.outstanding ELSE 0 END) AS age_91_180,
                        SUM(CASE WHEN aged.age_days > 180 THEN aged.outstanding ELSE 0 END) AS age_181_plus
                    FROM (
                        SELECT
                            b.id,
                            b.admin_id,
                            COALESCE(b.billing_entity_id, 0) AS billing_entity_id,
                            GREATEST(COALESCE(b.bill_amount, 0)
                                - COALESCE(b.payment_amount_received, 0)
                                - COALESCE(b.payment_tds, 0), 0) AS outstanding,
                            GREATEST(DATEDIFF('$to_date', DATE(b.bill_generated_at)), 0) AS age_days
                        FROM bills_offline b
                        WHERE COALESCE(b.is_deleted, 0) = 0
                            AND b.bill_generated_at >= '2026-04-01 00:00:00'
                            AND b.bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY)
                            AND b.status = 2
                    ) aged
                    WHERE aged.outstanding > 0
                    GROUP BY aged.admin_id, aged.billing_entity_id
                ) ageing ON ageing.admin_id = a.id
                    AND ageing.billing_entity_id = entity_rows.billing_entity_id
                ORDER BY a.corporate_name ASC, be.entity_name ASC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $result = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $row['base_opening_balance'] = (float) $row['base_opening_balance'];
                $row['carry_forward_amount'] = (float) $row['carry_forward_amount'];
                $row['opening_balance'] = (float) $row['opening_balance'];
                $row['amount_billed'] = (float) $row['amount_billed'];
                $row['amount_pending_bill'] = (float) $row['amount_pending_bill'];
                $row['amount_unverified'] = (float) $row['amount_unverified'];
                $row['amount_verified'] = (float) $row['amount_verified'];
                $row['amount_unbilled'] = (float) $row['amount_unbilled'];
                $row['amount_paid'] = (float) $row['amount_paid'];
                $row['amount_tds'] = (float) $row['amount_tds'];
                foreach (array('age_0_30', 'age_31_60', 'age_61_90', 'age_91_180', 'age_181_plus') as $age_key) {
                    $row[$age_key] = (float) $row[$age_key];
                }
                $row['outstanding_amount'] = $row['opening_balance']
                    + $row['amount_billed']
                    + $row['amount_unbilled']
                    - $row['amount_paid']
                    - $row['amount_tds'];
                $result[] = $row;
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'Clients' => $result,
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'generated_at' => date('Y-m-d H:i:s')
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getClientLedgerBills()
    {
        $token_id = $this->_request['access_token'];
        $client_id = (int) $this->_request['client_id'];
        $billing_entity_id = (int) $this->_request['billing_entity_id'];
        $amount_type = $this->_request['amount_type'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];

        try {
            $this->checkTaxivaxiAdmin($token_id);

            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            $minimum_date = new DateTime('2026-04-01');
            $valid_amount_type = in_array(
                $amount_type,
                array('billed', 'unbilled', 'unverified', 'verified', 'paid', 'tds'),
                true
            );

            if (!$client_id || !$valid_amount_type || !$from || !$to
                || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to
                || $from < $minimum_date) {
                $response = array('success' => "0", 'error' => 'Invalid ledger bill request.');
                $this->response($this->json($response), 200);
                return;
            }

            if ($amount_type === 'billed') {
                $amount_condition = 'b.status = 2';
            } elseif ($amount_type === 'unbilled') {
                $amount_condition = 'b.status IN (0, 1)';
            } elseif ($amount_type === 'unverified') {
                $amount_condition = 'b.status = 0';
            } elseif ($amount_type === 'verified') {
                $amount_condition = 'b.status = 1';
            } elseif ($amount_type === 'paid') {
                $amount_condition = 'COALESCE(b.payment_amount_received, 0) <> 0';
            } else {
                $amount_condition = 'COALESCE(b.payment_tds, 0) <> 0';
            }
            $date_column = in_array($amount_type, array('unbilled', 'unverified', 'verified'), true)
                ? 'b.created' : 'b.bill_generated_at';

            $query = "SELECT
                    b.id,
                    NULL AS payment_log_id,
                    b.tax_invoice_id,
                    b.bill_reference_no,
                    b.bill_generated_at,
                    b.created,
                    $date_column AS ledger_date,
                    b.payment_date,
                    b.payment_reference_no,
                    b.bill_amount,
                    COALESCE(b.payment_amount_received, 0) AS payment_amount_received,
                    COALESCE(b.payment_tds, 0) AS payment_tds,
                    b.status,
                    a.corporate_name,
                    CASE WHEN COALESCE(b.billing_entity_id, 0) = 0
                        THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name
                FROM bills_offline b
                INNER JOIN admins a ON a.id = b.admin_id
                LEFT JOIN billing_entities be ON be.id = b.billing_entity_id
                WHERE COALESCE(b.is_deleted, 0) = 0
                    AND b.admin_id = '$client_id'
                    AND COALESCE(b.billing_entity_id, 0) = '$billing_entity_id'
                    AND $amount_condition
                    AND $date_column >= '$from_date 00:00:00'
                    AND $date_column < DATE_ADD('$to_date', INTERVAL 1 DAY)
                ORDER BY $date_column ASC, b.id ASC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $result = array();
            $client_name = '';
            $entity_name = '';
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $row['bill_amount'] = (float) $row['bill_amount'];
                $row['payment_amount_received'] = (float) $row['payment_amount_received'];
                $row['payment_tds'] = (float) $row['payment_tds'];
                $client_name = $row['corporate_name'];
                $entity_name = $row['entity_name'];
                $result[] = $row;
            }

            if (!$client_name) {
                $client_sql = mysqli_query(
                    $this->db,
                    "SELECT a.corporate_name,
                        CASE WHEN '$billing_entity_id' = 0
                            THEN 'Company-level / Not Specified'
                            ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name
                    FROM admins a
                    LEFT JOIN billing_entities be ON be.id = '$billing_entity_id'
                    WHERE a.id = '$client_id' LIMIT 1"
                );
                if ($client_sql && mysqli_num_rows($client_sql) > 0) {
                    $client = mysqli_fetch_array($client_sql, MYSQLI_ASSOC);
                    $client_name = $client['corporate_name'];
                    $entity_name = $client['entity_name'];
                }
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'Bills' => $result,
                    'client_name' => $client_name,
                    'entity_name' => $entity_name,
                    'amount_type' => $amount_type,
                    'from_date' => $from_date,
                    'to_date' => $to_date
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getClientLedgerPendingBookings()
    {
        $token_id = $this->_request['access_token'];
        $client_id = (int) $this->_request['client_id'];
        $billing_entity_id = (int) $this->_request['billing_entity_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];

        try {
            $this->checkTaxivaxiAdmin($token_id);
            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            $minimum_date = new DateTime('2026-04-01');
            if (!$client_id || !$from || !$to
                || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to
                || $from < $minimum_date) {
                $this->response($this->json(array(
                    'success' => "0", 'error' => 'Invalid pending-booking request.'
                )), 200);
                return;
            }

            $pending_details_query = $this->getPendingBookingDetailsQuery(
                $from_date . ' 00:00:00',
                $to->modify('+1 day')->format('Y-m-d') . ' 00:00:00',
                $client_id,
                $billing_entity_id
            );
            $query = "SELECT pending.* FROM ($pending_details_query) pending
                ORDER BY pending.ledger_date, pending.service_name, pending.booking_id";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }
            $bookings = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $row['booking_amount'] = (float) $row['booking_amount'];
                $bookings[] = $row;
            }

            $context_sql = mysqli_query($this->db, "SELECT
                    a.corporate_name,
                    CASE WHEN '$billing_entity_id' = 0 THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name
                FROM admins a
                LEFT JOIN billing_entities be ON be.id = '$billing_entity_id'
                WHERE a.id = '$client_id' LIMIT 1");
            $context = $context_sql && mysqli_num_rows($context_sql)
                ? mysqli_fetch_array($context_sql, MYSQLI_ASSOC) : array();
            $this->response($this->json(array(
                'success' => "1",
                'error' => '',
                'response' => array(
                    'Bookings' => $bookings,
                    'client_name' => isset($context['corporate_name']) ? $context['corporate_name'] : '',
                    'entity_name' => isset($context['entity_name']) ? $context['entity_name'] : '',
                    'from_date' => $from_date,
                    'to_date' => $to_date
                )
            )), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function getClientLedgerTransactions()
    {
        $token_id = $this->_request['access_token'];
        $client_id = (int) $this->_request['client_id'];
        $billing_entity_id = (int) $this->_request['billing_entity_id'];
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];

        try {
            $this->checkTaxivaxiAdmin($token_id);

            $from = DateTime::createFromFormat('!Y-m-d', $from_date);
            $to = DateTime::createFromFormat('!Y-m-d', $to_date);
            $minimum_date = new DateTime('2026-04-01');
            if (!$client_id || !$from || !$to
                || $from->format('Y-m-d') !== $from_date
                || $to->format('Y-m-d') !== $to_date || $from > $to
                || $from < $minimum_date) {
                $this->response($this->json(array(
                    'success' => "0",
                    'error' => 'Invalid ledger statement request.'
                )), 200);
                return;
            }

            $name_query = "SELECT
                    a.corporate_name,
                    CASE WHEN '$billing_entity_id' = 0
                        THEN 'Company-level / Not Specified'
                        ELSE COALESCE(be.entity_name, 'Not Specified') END AS entity_name
                FROM admins a
                LEFT JOIN billing_entities be ON be.id = '$billing_entity_id'
                WHERE a.id = '$client_id' LIMIT 1";
            $name_sql = mysqli_query($this->db, $name_query);
            if (!$name_sql || mysqli_num_rows($name_sql) === 0) {
                throw new Exception('Client not found.');
            }
            $names = mysqli_fetch_array($name_sql, MYSQLI_ASSOC);

            $pending_opening_query = $this->getPendingBookingDetailsQuery(
                '2026-04-01 00:00:00',
                $from_date . ' 00:00:00',
                $client_id,
                $billing_entity_id
            );
            $opening_query = "SELECT
                    CASE WHEN '$billing_entity_id' = 0 THEN COALESCE((
                        SELECT MAX(balance)
                        FROM bill_offline_admin_opening_balance
                        WHERE admin_id = '$client_id' AND selected_year = 26
                    ), 0) ELSE 0 END
                    + COALESCE((
                        SELECT SUM(COALESCE(bill_amount, 0))
                        FROM bills_offline
                        WHERE COALESCE(is_deleted, 0) = 0
                            AND admin_id = '$client_id'
                            AND COALESCE(billing_entity_id, 0) = '$billing_entity_id'
                            AND (
                                (status IN (0, 1)
                                    AND created >= '2026-04-01 00:00:00'
                                    AND created < '$from_date 00:00:00')
                                OR (status = 2
                                    AND bill_generated_at >= '2026-04-01 00:00:00'
                                    AND bill_generated_at < '$from_date 00:00:00')
                            )
                    ), 0)
                    - COALESCE((
                        SELECT SUM(COALESCE(payment_amount_received, 0) + COALESCE(payment_tds, 0))
                        FROM bills_offline
                        WHERE COALESCE(is_deleted, 0) = 0
                            AND admin_id = '$client_id'
                            AND COALESCE(billing_entity_id, 0) = '$billing_entity_id'
                            AND bill_generated_at >= '2026-04-01 00:00:00'
                            AND bill_generated_at < '$from_date 00:00:00'
                    ), 0)
                    + COALESCE((
                        SELECT SUM(booking_amount)
                        FROM ($pending_opening_query) pending_opening
                    ), 0) AS opening_balance";
            $opening_sql = mysqli_query($this->db, $opening_query);
            if (!$opening_sql) {
                throw new Exception(mysqli_error($this->db));
            }
            $opening_row = mysqli_fetch_array($opening_sql, MYSQLI_ASSOC);
            $running_balance = (float) $opening_row['opening_balance'];

            $pending_period_query = $this->getPendingBookingDetailsQuery(
                $from_date . ' 00:00:00',
                $to->modify('+1 day')->format('Y-m-d') . ' 00:00:00',
                $client_id,
                $billing_entity_id
            );
            $query = "SELECT * FROM (
                    SELECT
                        DATE(pending.ledger_date) AS transaction_date,
                        500000000
                            + (CASE pending.service_name
                                WHEN 'Taxi' THEN 10000000
                                WHEN 'Bus' THEN 20000000
                                WHEN 'Train' THEN 30000000
                                WHEN 'Flight' THEN 40000000
                                ELSE 50000000 END)
                            + pending.booking_id AS sort_id,
                        0 AS bill_id,
                        'Pending Bill Creation' AS transaction_type,
                        pending.reference_no,
                        pending.booking_amount AS debit_amount,
                        0 AS payment_amount,
                        0 AS tds_amount,
                        '' AS payment_reference_no
                    FROM ($pending_period_query) pending

                    UNION ALL

                    SELECT
                        DATE(CASE WHEN b.status IN (0, 1)
                            THEN b.created ELSE b.bill_generated_at END) AS transaction_date,
                        b.id AS sort_id,
                        b.id AS bill_id,
                        CASE
                            WHEN b.status = 0 THEN 'Unverified'
                            WHEN b.status = 1 THEN 'Verified'
                            ELSE 'Invoice'
                        END AS transaction_type,
                        CASE WHEN b.status IN (0, 1) THEN b.bill_reference_no
                            ELSE COALESCE(NULLIF(b.tax_invoice_id, ''), b.bill_reference_no) END AS reference_no,
                        COALESCE(b.bill_amount, 0) AS debit_amount,
                        0 AS payment_amount,
                        0 AS tds_amount,
                        '' AS payment_reference_no
                    FROM bills_offline b
                    WHERE COALESCE(b.is_deleted, 0) = 0
                        AND b.admin_id = '$client_id'
                        AND COALESCE(b.billing_entity_id, 0) = '$billing_entity_id'
                        AND b.status IN (0, 1, 2)
                        AND (
                            (b.status IN (0, 1)
                                AND b.created >= '$from_date 00:00:00'
                                AND b.created < DATE_ADD('$to_date', INTERVAL 1 DAY))
                            OR (b.status = 2
                                AND b.bill_generated_at >= '$from_date 00:00:00'
                                AND b.bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY))
                        )

                    UNION ALL

                    SELECT
                        DATE(b.bill_generated_at) AS transaction_date,
                        1000000000 + b.id AS sort_id,
                        b.id AS bill_id,
                        'Receipt / TDS' AS transaction_type,
                        COALESCE(NULLIF(b.tax_invoice_id, ''), b.bill_reference_no) AS reference_no,
                        0 AS debit_amount,
                        COALESCE(b.payment_amount_received, 0) AS payment_amount,
                        COALESCE(b.payment_tds, 0) AS tds_amount,
                        COALESCE(b.payment_reference_no, '') AS payment_reference_no
                    FROM bills_offline b
                    WHERE COALESCE(b.is_deleted, 0) = 0
                        AND b.admin_id = '$client_id'
                        AND COALESCE(b.billing_entity_id, 0) = '$billing_entity_id'
                        AND (COALESCE(b.payment_amount_received, 0) <> 0
                            OR COALESCE(b.payment_tds, 0) <> 0)
                        AND b.bill_generated_at >= '$from_date 00:00:00'
                        AND b.bill_generated_at < DATE_ADD('$to_date', INTERVAL 1 DAY)
                ) transactions
                ORDER BY transaction_date ASC, sort_id ASC";
            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $transactions = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $row['debit_amount'] = (float) $row['debit_amount'];
                $row['payment_amount'] = (float) $row['payment_amount'];
                $row['tds_amount'] = (float) $row['tds_amount'];
                $running_balance += $row['debit_amount'] - $row['payment_amount'] - $row['tds_amount'];
                $row['running_balance'] = $running_balance;
                unset($row['sort_id']);
                $transactions[] = $row;
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'Transactions' => $transactions,
                    'client_name' => $names['corporate_name'],
                    'entity_name' => $names['entity_name'],
                    'opening_balance' => (float) $opening_row['opening_balance'],
                    'closing_balance' => $running_balance,
                    'from_date' => $from_date,
                    'to_date' => $to_date
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => "0", 'error' => $e->getMessage())), 200);
        }
    }

    private function getClientLedgerBookings()
    {
        $token_id = $this->_request['access_token'];
        $bill_id = (int) $this->_request['bill_id'];

        try {
            $this->checkTaxivaxiAdmin($token_id);

            if (!$bill_id) {
                $response = array('success' => "0", 'error' => 'Invalid bill request.');
                $this->response($this->json($response), 200);
                return;
            }

            $bill_sql = mysqli_query(
                $this->db,
                "SELECT b.id, b.tax_invoice_id, b.bill_reference_no, b.sub_total, b.bill_amount,
                    a.corporate_name
                FROM bills_offline b
                INNER JOIN admins a ON a.id = b.admin_id
                WHERE b.id = '$bill_id' AND COALESCE(b.is_deleted, 0) = 0
                LIMIT 1"
            );

            if (!$bill_sql || mysqli_num_rows($bill_sql) === 0) {
                $response = array('success' => "0", 'error' => 'Bill not found.');
                $this->response($this->json($response), 200);
                return;
            }

            $bill = mysqli_fetch_array($bill_sql, MYSQLI_ASSOC);
            $query = "SELECT * FROM (
                    SELECT
                        'Taxi' AS service_name,
                        b.id AS booking_id,
                        b.reference_no,
                        b.offline_bill_id,
                        b.booking_date,
                        b.pickup_datetime AS service_date,
                        CONCAT_WS(' - ', b.pickup_location, b.drop_location) AS itinerary,
                        COALESCE((SELECT MAX(i.sub_total) FROM invoice i WHERE i.booking_id = b.id), 0) AS booking_amount
                    FROM bookings b
                    WHERE FIND_IN_SET('$bill_id', REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')) > 0

                    UNION ALL

                    SELECT
                        'Bus' AS service_name,
                        b.id AS booking_id,
                        b.reference_no,
                        b.offline_bill_id,
                        b.booking_datetime AS booking_date,
                        b.pickup_datetime_taxivaxi AS service_date,
                        CONCAT_WS(' - ', b.pickup_city, b.drop_city) AS itinerary,
                        COALESCE((SELECT MAX(i.sub_total) FROM bus_invoice i WHERE i.booking_id = b.id), 0) AS booking_amount
                    FROM bus_bookings b
                    WHERE FIND_IN_SET('$bill_id', REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')) > 0

                    UNION ALL

                    SELECT
                        'Train' AS service_name,
                        b.id AS booking_id,
                        b.reference_no,
                        b.offline_bill_id,
                        b.booking_datetime AS booking_date,
                        b.pickup_datetime_taxivaxi AS service_date,
                        CONCAT_WS(' - ', b.from_city, b.to_city) AS itinerary,
                        COALESCE((SELECT MAX(i.sub_total) FROM train_invoice i WHERE i.booking_id = b.id), 0) AS booking_amount
                    FROM train_bookings b
                    WHERE FIND_IN_SET('$bill_id', REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')) > 0

                    UNION ALL

                    SELECT
                        'Flight' AS service_name,
                        b.id AS booking_id,
                        b.reference_no,
                        b.offline_bill_id,
                        b.booking_datetime AS booking_date,
                        b.departure_datetime_taxivaxi AS service_date,
                        CONCAT_WS(' - ', b.from_city, b.to_city) AS itinerary,
                        COALESCE((SELECT MAX(i.sub_total) FROM flight_invoice i WHERE i.booking_id = b.id), 0) AS booking_amount
                    FROM flight_bookings b
                    WHERE FIND_IN_SET('$bill_id', REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')) > 0

                    UNION ALL

                    SELECT
                        'Hotel' AS service_name,
                        b.id AS booking_id,
                        b.reference_no,
                        b.offline_bill_id,
                        b.booking_date,
                        b.arrival_datetime AS service_date,
                        CONCAT_WS(' - ', b.city, b.assigned_hotel) AS itinerary,
                        COALESCE((SELECT MAX(i.sub_total) FROM hotel_invoice i WHERE i.booking_id = b.id), 0) AS booking_amount
                    FROM hotel_bookings b
                    WHERE FIND_IN_SET('$bill_id', REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')) > 0
                ) ledger_bookings
                ORDER BY service_name ASC, service_date ASC, booking_id ASC";

            $sql = mysqli_query($this->db, $query);
            if (!$sql) {
                throw new Exception(mysqli_error($this->db));
            }

            $result = array();
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $row['booking_amount'] = (float) $row['booking_amount'];
                $result[] = $row;
            }

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => array(
                    'Bookings' => $result,
                    'Bill' => $bill
                )
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getPendingBookingAmountsQuery($from_datetime, $to_datetime)
    {
        $from_datetime = mysqli_real_escape_string($this->db, $from_datetime);
        $to_datetime = mysqli_real_escape_string($this->db, $to_datetime);
        $services = array(
            array('bookings', 'invoice', 'assign_date'),
            array('bus_bookings', 'bus_invoice', 'taxivaxi_assign_time'),
            array('train_bookings', 'train_invoice', 'taxivaxi_assign_time'),
            array('flight_bookings', 'flight_invoice', 'taxivaxi_assign_time'),
            array('hotel_bookings', 'hotel_invoice', 'arrival_datetime')
        );
        $queries = array();
        foreach ($services as $service) {
            $booking_table = $service[0];
            $invoice_table = $service[1];
            $date_column = $service[2];
            $queries[] = "SELECT
                    b.admin_id,
                    COALESCE(be.id, 0) AS billing_entity_id,
                    b.id AS booking_id,
                    MAX(COALESCE(i.sub_total, 0)) AS booking_amount
                FROM $booking_table b
                INNER JOIN $invoice_table i ON i.booking_id = b.id
                LEFT JOIN billing_entities be
                    ON be.admin_id = b.admin_id
                    AND be.entity_name = b.billing_entity
                WHERE b.is_assign = 1
                    AND i.status IN (1, 2, 3, 6, 7)
                    AND b.$date_column >= '$from_datetime'
                    AND b.$date_column < '$to_datetime'
                    AND NOT EXISTS (
                        SELECT 1
                        FROM bills_offline offline_bill
                        WHERE COALESCE(offline_bill.is_deleted, 0) = 0
                            AND FIND_IN_SET(
                                offline_bill.id,
                                REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')
                            ) > 0
                    )
                GROUP BY b.admin_id, COALESCE(be.id, 0), b.id";
        }

        return "SELECT
                pending.admin_id,
                pending.billing_entity_id,
                SUM(pending.booking_amount) AS amount_pending_bill
            FROM (" . implode(' UNION ALL ', $queries) . ") pending
            GROUP BY pending.admin_id, pending.billing_entity_id";
    }

    private function getPendingBookingDetailsQuery(
        $from_datetime,
        $to_datetime,
        $client_id,
        $billing_entity_id
    ) {
        $from_datetime = mysqli_real_escape_string($this->db, $from_datetime);
        $to_datetime = mysqli_real_escape_string($this->db, $to_datetime);
        $client_id = (int) $client_id;
        $billing_entity_id = (int) $billing_entity_id;
        $services = array(
            array('Taxi', 'bookings', 'invoice', 'assign_date', 'booking_date',
                'pickup_datetime', "CONCAT_WS(' - ', b.pickup_location, b.drop_location)"),
            array('Bus', 'bus_bookings', 'bus_invoice', 'taxivaxi_assign_time', 'booking_datetime',
                'pickup_datetime_taxivaxi', "CONCAT_WS(' - ', b.pickup_city, b.drop_city)"),
            array('Train', 'train_bookings', 'train_invoice', 'taxivaxi_assign_time', 'booking_datetime',
                'pickup_datetime_taxivaxi', "CONCAT_WS(' - ', b.from_city, b.to_city)"),
            array('Flight', 'flight_bookings', 'flight_invoice', 'taxivaxi_assign_time', 'booking_datetime',
                'departure_datetime_taxivaxi', "CONCAT_WS(' - ', b.from_city, b.to_city)"),
            array('Hotel', 'hotel_bookings', 'hotel_invoice', 'arrival_datetime', 'booking_date',
                'arrival_datetime', "CONCAT_WS(' - ', b.city, b.assigned_hotel)")
        );
        $queries = array();
        foreach ($services as $service) {
            $service_name = $service[0];
            $booking_table = $service[1];
            $invoice_table = $service[2];
            $date_column = $service[3];
            $booking_date_column = $service[4];
            $service_date_column = $service[5];
            $itinerary = $service[6];
            $queries[] = "SELECT
                    '$service_name' AS service_name,
                    b.id AS booking_id,
                    b.reference_no,
                    b.$date_column AS ledger_date,
                    b.$booking_date_column AS booking_date,
                    b.$service_date_column AS service_date,
                    $itinerary AS itinerary,
                    MAX(COALESCE(i.sub_total, 0)) AS booking_amount
                FROM $booking_table b
                INNER JOIN $invoice_table i ON i.booking_id = b.id
                LEFT JOIN billing_entities be
                    ON be.admin_id = b.admin_id
                    AND be.entity_name = b.billing_entity
                WHERE b.is_assign = 1
                    AND i.status IN (1, 2, 3, 6, 7)
                    AND b.admin_id = '$client_id'
                    AND COALESCE(be.id, 0) = '$billing_entity_id'
                    AND b.$date_column >= '$from_datetime'
                    AND b.$date_column < '$to_datetime'
                    AND NOT EXISTS (
                        SELECT 1 FROM bills_offline offline_bill
                        WHERE COALESCE(offline_bill.is_deleted, 0) = 0
                            AND FIND_IN_SET(
                                offline_bill.id,
                                REPLACE(IFNULL(b.offline_bill_id, ''), ' ', '')
                            ) > 0
                    )
                GROUP BY b.id, b.reference_no, b.$date_column,
                    b.$booking_date_column, b.$service_date_column";
        }

        return implode(' UNION ALL ', $queries);
    }

    private function checkTaxivaxiAdmin($token_id)
    {
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        }

        $sql = mysqli_query(
            $this->db,
            "SELECT taxivaxi_admin_id FROM taxivaxi_admins_access_tokens WHERE access_token = '"
            . mysqli_real_escape_string($this->db, $token_id) . "'"
        );

        if (mysqli_num_rows($sql) > 0) {
            $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            return $user['taxivaxi_admin_id'];
        }

        $response = array('success' => "0", 'error' => "Access Token Invalid");
        $this->response($this->json($response), 200);
    }

    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
}

$api = new ClientLedger();
$api->processApi();
