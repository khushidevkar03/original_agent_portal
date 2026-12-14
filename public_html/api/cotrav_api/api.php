<?php

header("Access-Control-Allow-Origin: *");
header('Cache-Control: no-store');
error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../Rest.inc.php';

class COTRAV extends REST
{
    public $data = '';
    private $db = null;
    private $authDb = null;

    public function __construct()
    {
        parent::__construct();
    }

    public function __destruct()
    {
        $this->dbClose();
    }

    private function dbConnect()
    {
        $config = require __DIR__ . '/db.php';
        $this->db = mysqli_init();
        mysqli_options($this->db, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        if (!@mysqli_real_connect($this->db, $config['DB_HOST'], $config['DB_USER'], $config['DB_PASSWORD'], $config['DB_NAME'], $config['DB_PORT'])) {
            throw new Exception('Cotrav database connection failed.');
        }
        mysqli_set_charset($this->db, 'utf8mb4');
    }

    private function dbClose()
    {
        if ($this->db) {
            mysqli_close($this->db);
        }
        if ($this->authDb) {
            mysqli_close($this->authDb);
        }
    }

    public function processApi()
    {
        $request = isset($_REQUEST['request']) ? $_REQUEST['request'] : '';
        $func = is_string($request) ? strtolower(trim(str_replace('/', '', $request))) : '';
        // Only expose API endpoints, never connection or authentication helpers.
        if ($func === 'getbookings') {
            $this->getBookings();
        } elseif ($func === 'getcontactenquiries') {
            $this->getContactEnquiries();
        } elseif ($func === 'downloadofferbookingdata' || $func === 'downloadcotravbookingdata') {
            $this->downloadOfferBookingData();
        } elseif ($func === 'resendofferbookingemail') {
            $this->resendOfferBookingEmail();
        } else {
            $this->response('', 404);
        }
    }

    public function checkTaxivaxiAdmin($token_id)
    {
        if ($this->get_request_method() !== 'POST') {
            $this->sendErrorResponse('Method Not Acceptable', 406);
        }
        if (empty($token_id) || !is_string($token_id)) {
            $this->sendErrorResponse('Access Token Empty');
        }
        // Admin access tokens belong to the corporate database, not cotravco_db.
        if (!defined('DB_SERVER') || !defined('DB_USER') || !defined('DB_PASSWORD') || !defined('DB')) {
            throw new Exception('Corporate database configuration is unavailable.');
        }
        $this->authDb = mysqli_init();
        mysqli_options($this->authDb, MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        if (!@mysqli_real_connect($this->authDb, DB_SERVER, DB_USER, DB_PASSWORD, DB)) {
            throw new Exception('Corporate database connection failed.');
        }
        $stmt = $this->executeQuery($this->authDb,
            'SELECT taxivaxi_admin_id FROM taxivaxi_admins_access_tokens WHERE access_token = ? LIMIT 1', array($token_id));
        $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$user) {
            $this->sendErrorResponse('Access Token Invalid');
        }
        return $user['taxivaxi_admin_id'];
    }

    private function executeQuery($db, $query, array $params = array())
    {
        $stmt = mysqli_prepare($db, $query);
        if (!$stmt) {
            throw new Exception('Unable to prepare Cotrav query.');
        }
        if ($params) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Unable to execute Cotrav query.');
        }
        return $stmt;
    }

    private function getContactEnquiries()
    {
        try {
            $token = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $this->checkTaxivaxiAdmin($token);
            $page = isset($this->_request['page']) ? filter_var($this->_request['page'], FILTER_VALIDATE_INT) : 1;
            $limit = isset($this->_request['limit']) ? filter_var($this->_request['limit'], FILTER_VALIDATE_INT) : 100;
            if ($page === false || $page < 1 || $page > 1000000 || $limit === false || $limit < 1 || $limit > 100) {
                $this->sendErrorResponse('Invalid pagination (limit: 1-100).');
            }
            $this->dbConnect();
            $stmt = $this->executeQuery($this->db, 'SELECT COUNT(*) AS total FROM website_contact_enquiries');
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            $total = (int) $row['total'];
            $pages = max(1, (int) ceil($total / $limit));
            $page = min($page, $pages);
            $offset = ($page - 1) * $limit;
            $stmt = $this->executeQuery($this->db,
                'SELECT id, reference, name, email, company, service, message, email_status, created_at
                FROM website_contact_enquiries ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset);
            $sql = mysqli_stmt_get_result($stmt);
            $enquiries = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $enquiries[] = $row;
            }
            mysqli_stmt_close($stmt);
            $this->response($this->json(array(
                'success' => '1', 'error' => '',
                'response' => array('access_token' => $token, 'Enquiries' => $enquiries,
                    'pagination' => array('page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => $pages)),
            )), 200);
        } catch (Throwable $e) {
            error_log('Cotrav contact enquiries: ' . $e->getMessage());
            $this->sendErrorResponse('Unable to load contact enquiries. Please check the Cotrav database connection and try again.');
        }
    }

    private function getBookings()
    {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $this->checkTaxivaxiAdmin($token_id);
            $page = isset($this->_request['page']) ? filter_var($this->_request['page'], FILTER_VALIDATE_INT) : 1;
            $limit = isset($this->_request['limit']) ? filter_var($this->_request['limit'], FILTER_VALIDATE_INT) : 50;
            $search = isset($this->_request['search']) ? $this->_request['search'] : '';
            $status = isset($this->_request['status']) ? $this->_request['status'] : '';
            if ($page === false || $page < 1 || $page > 1000000 || $limit === false || $limit < 1 || $limit > 100
                || !is_string($search) || !is_string($status) || strlen($search) > 255 || strlen($status) > 30) {
                $this->sendErrorResponse('Invalid filters or pagination (limit: 1-100).');
            }
            $this->dbConnect();
            $conditions = array();
            $params = array();
            if ($search !== '') {
                $conditions[] = "(reference LIKE ? ESCAPE '!' OR traveller_name LIKE ? ESCAPE '!' OR company LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR destination LIKE ? ESCAPE '!' OR offer_title LIKE ? ESCAPE '!' OR campaign LIKE ? ESCAPE '!')";
                $term = '%' . strtr($search, array('!' => '!!', '%' => '!%', '_' => '!_')) . '%';
                $params = array_fill(0, 8, $term);
            }
            if ($status !== '') {
                $conditions[] = 'status = ?';
                $params[] = $status;
            }
            $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
            $count = $this->executeQuery($this->db, 'SELECT COUNT(*) AS total FROM offers_bookings' . $where, $params);
            $countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($count));
            mysqli_stmt_close($count);
            $total = (int) $countRow['total'];
            $pages = max(1, (int) ceil($total / $limit));
            $page = min($page, $pages);
            $offset = ($page - 1) * $limit;
            $stmt = $this->executeQuery($this->db, 'SELECT id, reference, offer_slug, offer_title, destination, campaign,
                check_in, check_out, nights, adults, children, rooms, traveller_name, company, email, phone,
                addons, special_requests, nightly_rate, estimated_total, status, internal_notes, email_status,
                created_at, updated_at FROM offers_bookings' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset, $params);
            $result = mysqli_stmt_get_result($stmt);
            $bookings = array();
            while ($booking = mysqli_fetch_assoc($result)) {
                $bookings[] = $booking;
            }
            mysqli_stmt_close($stmt);
            $this->response($this->json(array(
                'success' => '1',
                'error' => '',
                'response' => array(
                    'access_token' => $token_id,
                    'Bookings' => $bookings,
                    'pagination' => array('page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => $pages),
                    'message' => '',
                ),
            )), 200);
        } catch (Exception $e) {
            error_log('Cotrav bookings API: ' . $e->getMessage());
            $this->sendErrorResponse('Unable to load Cotrav bookings. Please check the database connections and try again.');
        }
    }

    private function downloadOfferBookingData()
    {
        try {
            $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $this->checkTaxivaxiAdmin($token_id);
            $fromDate = isset($this->_request['from_date']) ? $this->_request['from_date'] : '';
            $toDate = isset($this->_request['to_date']) ? $this->_request['to_date'] : '';
            foreach (array('From' => $fromDate, 'To' => $toDate) as $label => $value) {
                $parsed = is_string($value) && $value !== '' ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
                if (!is_string($value) || ($value !== '' && (!$parsed || $parsed->format('Y-m-d') !== $value))) {
                    $this->sendErrorResponse('Invalid ' . $label . ' date. Please use YYYY-MM-DD.');
                }
            }
            if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
                $this->sendErrorResponse('From date must be on or before To date.');
            }
            $raw = isset($this->_request['booking_ids']) ? $this->_request['booking_ids'] : '';
            $ids = is_string($raw) ? json_decode($raw, true) : null;
            if (!is_array($ids) || !$ids) {
                $this->sendErrorResponse('No bookings selected for download.');
            }
            foreach ($ids as &$id) {
                $id = filter_var($id, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    $this->sendErrorResponse('Invalid booking selected.');
                }
            }
            unset($id);
            $ids = array_values(array_unique($ids));
            $this->dbConnect();
            $rows = array();
            // Bound each query size while supporting downloads across all table pages.
            foreach (array_chunk($ids, 500) as $chunk) {
                $stmt = $this->executeQuery($this->db,
                    'SELECT * FROM offers_bookings WHERE id IN (' . implode(',', array_fill(0, count($chunk), '?')) . ')', $chunk);
                $sql = mysqli_stmt_get_result($stmt);
                while ($row = mysqli_fetch_assoc($sql)) {
                    $rows[$row['id']] = $row;
                }
                mysqli_stmt_close($stmt);
            }
            $columns = array(
                'reference' => 'Booking Reference',
                'offer_title' => 'Offer', 'destination' => 'Destination', 'campaign' => 'Campaign',
                'traveller_name' => 'Traveller', 'company' => 'Company', 'email' => 'Email', 'phone' => 'Phone',
                'check_in' => 'Check In', 'check_out' => 'Check Out', 'nights' => 'Nights',
                'adults' => 'Adults', 'children' => 'Children', 'rooms' => 'Rooms',
                'nightly_rate' => 'Nightly Rate', 'estimated_total' => 'Estimated Total',
                'status' => 'Status', 'email_status' => 'Email Status', 'addons' => 'Add-ons',
                'special_requests' => 'Special Requests', 'internal_notes' => 'Internal Notes',
                'created_at' => 'Created At',
            );
            $numeric = array('nights', 'adults', 'children', 'rooms', 'nightly_rate', 'estimated_total');
            $result = array();
            foreach ($ids as $id) {
                if (!isset($rows[$id])) {
                    $this->sendErrorResponse('Bookings changed. Please refresh and try again.');
                }
                $row = $rows[$id];
                $createdDate = substr($row['created_at'], 0, 10);
                if (($fromDate !== '' && $createdDate < $fromDate) || ($toDate !== '' && $createdDate > $toDate)) {
                    continue;
                }
                $reportRow = array();
                foreach ($columns as $field => $label) {
                    $value = isset($row[$field]) ? $row[$field] : '';
                    if ($field === 'addons') {
                        $addons = json_decode((string) $value, true);
                        if (is_array($addons) && !array_filter($addons, 'is_array') && !array_filter($addons, 'is_object')) {
                            $value = implode(', ', $addons);
                        }
                    }
                    $isPhoneNumber = $field === 'phone' && preg_match('/^\+?[0-9][0-9 ()-]*$/', (string) $value);
                    if (!$isPhoneNumber && !(in_array($field, $numeric, true) && is_numeric($value)) && preg_match('/^[\s]*[=+@-]/', (string) $value)) {
                        $value = "'" . $value;
                    }
                    $reportRow[$label] = $value;
                }
                $result[] = $reportRow;
            }
            if (!$result) {
                $this->sendErrorResponse('No offer bookings found in the selected date range.');
            }
            $this->response($this->json(array(
                'success' => '1', 'error' => '',
                'response' => array('access_token' => $token_id, 'ReportData' => $result),
            )), 200);
        } catch (Exception $e) {
            error_log('Cotrav booking download: ' . $e->getMessage());
            $this->sendErrorResponse('Unable to download Cotrav booking data. Please try again.');
        }
    }


    private function resendOfferBookingEmail()
    {
        $lockName = null;
        try {
            $token = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
            $adminId = $this->checkTaxivaxiAdmin($token);
            $bookingId = isset($this->_request['booking_id'])
                ? filter_var($this->_request['booking_id'], FILTER_VALIDATE_INT) : false;
            if ($bookingId === false || $bookingId < 1) {
                throw new Exception('Invalid booking selected.');
            }
            $this->dbConnect();
            $name = 'cotrav-offer-email-' . $bookingId;
            $stmt = $this->executeQuery($this->db, 'SELECT GET_LOCK(?, 0) AS acquired', array($name));
            $lock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (empty($lock['acquired'])) {
                throw new Exception('An email retry is already in progress for this booking.');
            }
            $lockName = $name;
            // Read TIMESTAMP values consistently before formatting the original request time in IST.
            if (!mysqli_query($this->db, "SET time_zone = '+00:00'")) {
                throw new Exception('Unable to read the booking request time.');
            }
            $stmt = $this->executeQuery($this->db, 'SELECT * FROM offers_bookings WHERE id = ?', array($bookingId));
            $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$booking) {
                throw new Exception('Booking not found.');
            }
            if (!in_array($booking['email_status'], array('failed', 'partial'), true)) {
                throw new Exception('Only failed or partially sent booking emails can be resent. Please refresh the bookings.');
            }
            $settings = $this->offerBookingMailSettings();
            if (!filter_var($booking['email'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception('The booking has an invalid traveller email address.');
            }
            $sent = array('internal' => false, 'customer' => false);
            // Previous corporate retries record which email succeeded, so it is not sent twice.
            if ($booking['email_status'] === 'partial') {
                $stmt = $this->executeQuery($this->db,
                    "SELECT detail FROM offers_booking_events WHERE booking_id = ? AND action = 'email_resend' ORDER BY id DESC LIMIT 1", array($bookingId));
                $previous = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);
                $detail = $previous ? json_decode($previous['detail'], true) : null;
                if (is_array($detail) && isset($detail['internal'], $detail['customer'])
                    && is_bool($detail['internal']) && is_bool($detail['customer'])) {
                    $sent = array('internal' => $detail['internal'], 'customer' => $detail['customer']);
                }
            }
            $sent = $this->sendOfferBookingNotifications($booking, $settings, $sent);
            $status = $sent['internal'] && $sent['customer'] ? 'sent'
                : ($sent['internal'] || $sent['customer'] ? 'partial' : 'failed');
            $stmt = $this->executeQuery($this->db,
                'UPDATE offers_bookings SET email_status = ? WHERE id = ?', array($status, $bookingId));
            mysqli_stmt_close($stmt);
            try {
                $stmt = $this->executeQuery($this->db,
                    'INSERT INTO offers_booking_events (booking_id, actor, action, detail) VALUES (?, ?, ?, ?)',
                    array($bookingId, 'corporate-admin:' . $adminId, 'email_resend', $this->json($sent)));
                mysqli_stmt_close($stmt);
            } catch (Throwable $e) {
                error_log('Cotrav email retry history: ' . $e->getMessage());
            }
            $response = array(
                'success' => $status === 'sent' ? '1' : '0',
                'error' => $status === 'sent' ? '' : ($status === 'partial'
                    ? 'One booking email is still unsuccessful. You can retry the remaining email.'
                    : 'Both booking emails failed. Please check the mail settings and try again.'),
                'response' => array('booking_id' => $bookingId, 'email_status' => $status,
                    'message' => $status === 'sent' ? 'Booking emails resent successfully.' : ''),
            );
        } catch (Throwable $e) {
            error_log('Cotrav email retry: ' . $e->getMessage());
            $response = array('success' => '0', 'error' => $e->getMessage());
        } finally {
            if ($lockName !== null) {
                try {
                    $stmt = $this->executeQuery($this->db, 'SELECT RELEASE_LOCK(?)', array($lockName));
                    mysqli_stmt_close($stmt);
                } catch (Throwable $e) {
                    error_log('Cotrav email retry lock: ' . $e->getMessage());
                }
            }
        }
        $this->response($this->json($response), 200);
    }

    private function offerBookingMailSettings()
    {
        $keys = array('SMTP_HOST', 'SMTP_PORT', 'SMTP_ENCRYPTION', 'SMTP_USERNAME', 'SMTP_PASSWORD',
            'SMTP_ALLOW_ALIAS', 'COTRAV_ALERT_RECIPIENTS', 'COTRAV_MAIL_FROM', 'COTRAV_MAIL_BCC');
        $settings = array();
        foreach ($keys as $key) {
            $value = getenv($key);
            if ($value !== false) {
                $settings[$key] = $value;
            }
        }
        // Same configuration order as cotravco_main/offers, without bootstrapping its app.
        $website = getenv('COTRAV_WEBSITE_PATH') ?: dirname(__DIR__, 4) . '/cotravco_main';
        foreach (array($website . '/.env', $website . '/offers/.env') as $file) {
            if (!is_readable($file)) {
                continue;
            }
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                if (in_array($key, $keys, true)) {
                    $settings[$key] = trim($value, " \t\r\n\"'");
                }
            }
        }
        // Explicit Cotrav API settings take precedence over the website/environment values.
        $config = require __DIR__ . '/db.php';
        foreach ($keys as $key) {
            if (array_key_exists($key, $config)) {
                $settings[$key] = (string) $config[$key];
            }
        }
        $settings += array('SMTP_HOST' => 'smtp.gmail.com', 'SMTP_PORT' => '587',
            'SMTP_ENCRYPTION' => 'tls', 'SMTP_ALLOW_ALIAS' => '', 'COTRAV_MAIL_FROM' => 'noreply@cotrav.co',
            'COTRAV_MAIL_BCC' => 'ronalm0401@gmail.com', 'COTRAV_ALERT_RECIPIENTS' => '');
        $settings['recipients'] = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $settings['COTRAV_ALERT_RECIPIENTS'])),
            function ($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }
        )));
        $settings['bcc'] = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $settings['COTRAV_MAIL_BCC'])),
            function ($email) { return filter_var($email, FILTER_VALIDATE_EMAIL); }
        )));
        $settings['SMTP_ENCRYPTION'] = strtolower(trim($settings['SMTP_ENCRYPTION']));
        $settings['SMTP_USERNAME'] = trim(isset($settings['SMTP_USERNAME']) ? $settings['SMTP_USERNAME'] : '');
        $settings['SMTP_HOST'] = trim($settings['SMTP_HOST']);
        $settings['COTRAV_MAIL_FROM'] = trim($settings['COTRAV_MAIL_FROM']);
        $missing = array();
        foreach (array('SMTP_HOST', 'SMTP_USERNAME', 'SMTP_PASSWORD') as $key) {
            if (empty($settings[$key])) {
                $missing[] = $key;
            }
        }
        if (!$settings['recipients']) {
            $missing[] = 'COTRAV_ALERT_RECIPIENTS (internal booking recipients)';
        }
        if (!filter_var($settings['COTRAV_MAIL_FROM'], FILTER_VALIDATE_EMAIL)) {
            $missing[] = 'COTRAV_MAIL_FROM';
        }
        if (!in_array($settings['SMTP_ENCRYPTION'], array('tls', 'ssl'), true)) {
            $missing[] = 'SMTP_ENCRYPTION (tls or ssl)';
        }
        if ((int) $settings['SMTP_PORT'] < 1 || (int) $settings['SMTP_PORT'] > 65535) {
            $missing[] = 'SMTP_PORT';
        }
        if ($missing) {
            throw new Exception('Missing or invalid Cotrav mail settings in api/cotrav_api/db.php: ' . implode(', ', $missing) . '.');
        }
        if (strcasecmp($settings['COTRAV_MAIL_FROM'], $settings['SMTP_USERNAME']) !== 0
            && $settings['SMTP_ALLOW_ALIAS'] !== '1') {
            throw new Exception('The booking email sender must match the SMTP account or an authorized alias.');
        }
        return $settings;
    }

    private function sendOfferBookingMessage(array $settings, array $to, $subject, $body, $replyTo)
    {
        try {
            require_once __DIR__ . '/../phpMailer/Exception.php';
            require_once __DIR__ . '/../phpMailer/PHPMailer.php';
            require_once __DIR__ . '/../phpMailer/SMTP.php';
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $settings['SMTP_HOST'];
            $mail->Port = (int) $settings['SMTP_PORT'];
            $mail->SMTPAuth = true;
            $mail->Username = $settings['SMTP_USERNAME'];
            $mail->Password = $settings['SMTP_PASSWORD'];
            $mail->SMTPSecure = $settings['SMTP_ENCRYPTION'];
            $mail->Timeout = 20;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($settings['COTRAV_MAIL_FROM'], 'COTRAV');
            $mail->addReplyTo($replyTo);
            foreach ($to as $email) {
                $mail->addAddress($email);
            }
            foreach ($settings['bcc'] as $email) {
                if (!in_array($email, $to, true)) {
                    $mail->addBCC($email);
                }
            }
            $safe = htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $mail->isHTML(true);
            $mail->Subject = str_replace(array("\r", "\n"), ' ', $subject);
            // Same HTML card and plain-text alternative as the original booking notification.
            $mail->Body = '<!doctype html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
                . '<body style="margin:0;padding:24px 12px;background:#f7f6f3;font-family:Manrope,Arial,Helvetica,sans-serif;color:#1d2535">'
                . '<div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e5e2dc;border-radius:14px;overflow:hidden">'
                . '<div style="padding:32px 36px;font-family:Manrope,Arial,Helvetica,sans-serif;font-size:14px;line-height:1.8;white-space:pre-wrap">'
                . $safe . '</div></div></body></html>';
            $mail->AltBody = $body;
            return $mail->send();
        } catch (Throwable $e) {
            error_log('Cotrav booking email delivery: ' . $e->getMessage());
            return false;
        }
    }

    private function sendOfferBookingNotifications(array $booking, array $settings, array $sent)
    {
        $reference = $booking['reference'];
        $title = $booking['offer_title'];
        $email = $booking['email'];
        $name = $booking['traveller_name'];
        $total = (int) $booking['estimated_total'];
        $firstName = explode(' ', trim($name))[0] ?: 'there';
        $created = new DateTimeImmutable($booking['created_at'], new DateTimeZone('UTC'));
        $stamp = $created->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, h:i A');
        $details = $booking;
        $details['addons'] = json_decode($booking['addons'], true);
        if (!is_array($details['addons'])) {
            $details['addons'] = array();
        }
        $details['requests'] = $booking['special_requests'];
        $stay = $title;
        $destination = (string)($details['destination'] ?? '');
        $checkIn = (string)($details['check_in'] ?? '');
        $checkOut = (string)($details['check_out'] ?? '');
        $nights = ($checkIn && $checkOut) ? (int)(new DateTimeImmutable($checkIn))->diff(new DateTimeImmutable($checkOut))->days : 0;
        $rooms = (string)($details['rooms'] ?? '');
        $adults = (string)($details['adults'] ?? '');
        $children = (string)($details['children'] ?? '');
        $company = (string)($details['company'] ?? '');
        $phone = (string)($details['phone'] ?? '');
        $addons = implode(', ', $details['addons'] ?? []) ?: 'None';
        $requests = (string)($details['requests'] ?? '');
        // Display readable dates in emails; preserve ISO values for storage and calculations.
        $formatEmailDate = static function (string $date): string {
            if ($date === '') return '';
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            return $parsed && $parsed->format('Y-m-d') === $date
                ? $parsed->format('d M Y')
                : $date;
        };
        $checkInDisplay = $formatEmailDate($checkIn);
        $checkOutDisplay = $formatEmailDate($checkOut);
        $dates = $checkInDisplay.' to '.$checkOutDisplay;
        $estimate = 'INR '.number_format($total);
        $body = "New booking request from COTRAV Privileges\n\nReference: {$reference}\nReceived: {$stamp} IST\n\nSTAY\nProperty: {$stay} ({$destination})\nCheck-in: {$checkInDisplay}\nCheck-out: {$checkOutDisplay} ({$nights} nights)\nRooms: {$rooms}\nGuests: {$adults} adults, {$children} children\nShown estimate: {$estimate} (illustrative only)\n\nLEAD TRAVELLER\nName: {$name}\nCompany: {$company}\nWork email: {$email}\nPhone: {$phone}\n\nADD-ONS\n{$addons}\n\nSPECIAL REQUESTS\n{$requests}\n\nTerms acknowledged: Yes (original request; timestamp not stored)\n\nNext step: check availability and send the confirmation with final rate and inclusions. Reply to this email to reach the lead traveller directly.";
        $internal = $sent['internal'] || $this->sendOfferBookingMessage($settings, $settings['recipients'], '[Privileges request] '.$stay.' | '.$dates.' | '.$company.' | '.$reference, $body, $email);
        $ack = "Hi ".$firstName.",\n\nThank you for choosing COTRAV Privileges. Your request is with our team.\n\nYOUR REQUEST\n{$stay}, {$destination}\n{$checkInDisplay} to {$checkOutDisplay} ({$nights} nights)\n{$rooms} room(s), {$adults} adults, {$children} children\nAdd-ons: {$addons}\n\nReference: {$reference}\n\nWhat happens next\nWe are checking availability with the property now. Within one working day you will receive the final rate, inclusions and availability for your dates. Nothing is booked or charged until you approve that confirmation.\n\nAnything to add? Reply to this email.\n\nWarm regards,\nCOTRAV Privileges\nCurated for the COTRAV corporate community.\ncotrav.co/offers";
        $customer = $sent['customer'] || $this->sendOfferBookingMessage($settings, array($email), 'Your stay request: '.$stay.' | COTRAV Privileges', $ack, 'hotel@cotrav.co');
        return array('internal' => (bool) $internal, 'customer' => (bool) $customer);
    }


    private function sendErrorResponse($message, $status = 200)
    {
        $this->response($this->json(array('success' => '0', 'error' => $message)), $status);
    }

    private function json($data)
    {
        return json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    }
}

$api = new COTRAV();
$api->processApi();
