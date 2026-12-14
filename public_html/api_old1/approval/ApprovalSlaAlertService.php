<?php

class ApprovalSlaAlertService
{
    private $db;
    private $config;

    public function __construct($db, array $config = array())
    {
        $this->db = $db;
        $this->config = array_replace_recursive($this->defaultConfig(), $config);
        date_default_timezone_set($this->config['timezone']);
    }

    public function getAlerts(array $filters = array())
    {
        $this->ensureAlertLogTable();

        $page = max(1, (int)$this->getValue($filters, 'page', 1));
        $limit = (int)$this->getValue($filters, 'limit', $this->config['page_size_default']);
        if ($limit < 1 || $limit > (int)$this->config['page_size_max']) {
            $limit = (int)$this->config['page_size_default'];
        }
        $offset = ($page - 1) * $limit;

        $where = $this->buildAlertWhere($filters);
        $from = $this->getAlertFromSql();

        $countSql = mysqli_query($this->db, "SELECT COUNT(DISTINCT CONCAT(b.id, '-', IFNULL(fbf.id, 0))) AS total $from WHERE $where");
        $countRow = $countSql ? mysqli_fetch_array($countSql, MYSQLI_ASSOC) : array('total' => 0);
        $total = (int)$countRow['total'];

        $summary = $this->getSummary($from, $where);
        $rows = array();
        $sql = mysqli_query($this->db, "
            SELECT
                b.id AS booking_id,
                b.reference_no,
                b.assessment_code AS request_id,
                b.status,
                b.status_approver,
                b.status_auth_taxivaxi,
                b.approver_id,
                b.admin_id AS company_id,
                IFNULL(fbf.id, 0) AS flight_booking_flight_id,
                b.departure_date AS travel_date_raw,
                COALESCE(NULLIF(fbf.flight_name, ''), NULLIF(b.flight_name, '')) AS flight_name,
                COALESCE(NULLIF(fbf.flight_no, ''), NULLIF(b.flight_number, '')) AS flight_no,
                COALESCE(NULLIF(fbf.from_city, ''), NULLIF(b.from_city, '')) AS from_city,
                COALESCE(NULLIF(fbf.to_city, ''), NULLIF(b.to_city, '')) AS to_city,
                DATEDIFF(DATE(b.departure_date), CURDATE()) AS days_to_travel,
                a.corporate_name,
                u.user_name AS spoc_name,
                u.email AS spoc_email,
                GROUP_CONCAT(DISTINCT p.people_name ORDER BY p.people_name SEPARATOR ', ') AS employee_name,
                GROUP_CONCAT(DISTINCT p.people_contact ORDER BY p.people_name SEPARATOR ', ') AS employee_contact,
                COALESCE(NULLIF(sga.name, ''), NULLIF(ga.name, ''), '-') AS approver_name,
                COALESCE(NULLIF(sga.email, ''), NULLIF(ga.email, '')) AS approver_email,
                COALESCE(NULLIF(sga.contact_no, ''), NULLIF(ga.contact_no, '')) AS approver_contact,
                COUNT(DISTINCT CASE WHEN l.email_sent = 1 THEN l.id END) AS alert_count,
                MAX(l.alert_time) AS last_alert
            $from
            LEFT JOIN approval_sla_alert_logs l
                ON l.booking_id = b.id
                AND IFNULL(l.flight_booking_flight_id, 0) = IFNULL(fbf.id, 0)
            WHERE $where
            GROUP BY b.id, IFNULL(fbf.id, 0)
            ORDER BY DATE(b.departure_date) ASC, b.id ASC
            LIMIT $offset, $limit
        ");

        if (!$sql) {
            throw new Exception(mysqli_error($this->db));
        }

        while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            $rows[] = $this->decorateAlertRow($row);
        }

        return array(
            'Bookings' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'summary' => $summary,
        );
    }

    public function sendDueAlerts($limit = 200, $force = false)
    {
        $this->ensureAlertLogTable();

        if (empty($this->config['enabled'])) {
            return array('processed' => 0, 'sent' => 0, 'skipped' => 0, 'errors' => array());
        }

        $limit = max(1, min(500, (int)$limit));
        $payload = $this->getAlerts(array('page' => 1, 'limit' => $limit));
        $sent = 0;
        $skipped = 0;
        $errors = array();

        foreach ($payload['Bookings'] as $booking) {
            try {
                if (!$force && !$this->shouldSendReminder($booking)) {
                    $skipped++;
                    continue;
                }

                $emailSent = $this->sendEmailReminder($booking);
                $this->insertAlertLog($booking, $emailSent ? 1 : 0);
                if ($emailSent) {
                    $sent++;
                } else {
                    $skipped++;
                }
            } catch (Exception $e) {
                $errors[] = array(
                    'booking_id' => $booking['booking_id'],
                    'flight_booking_flight_id' => $booking['flight_booking_flight_id'],
                    'to' => 'sonali.magar@cotrav.co',
                    'from' => $this->config['from_email'],
                    'error' => $e->getMessage(),
                );
                error_log('[ApprovalSLA] To=sonali.magar@cotrav.co From=' . $this->config['from_email'] . ' Error=' . $e->getMessage());
            }
        }

        return array(
            'processed' => count($payload['Bookings']),
            'sent' => $sent,
            'skipped' => $skipped,
            'errors' => $errors,
        );
    }

    public function shouldSendReminder(array $booking)
    {
        $levelKey = $booking['sla_key'];
        $threshold = $this->config['thresholds'][$levelKey];
        $latest = $this->getLastAlertForLevel($booking['booking_id'], $booking['flight_booking_flight_id'], $booking['sla_level']);

        if (!$latest) {
            return true;
        }

        $interval = (int)$threshold['reminder_interval_minutes'];
        if ($interval <= 0) {
            return false;
        }

        return strtotime($latest) <= time() - ($interval * 60);
    }

    private function getSummary($from, $where)
    {
        $sql = mysqli_query($this->db, "
            SELECT
                COUNT(DISTINCT CONCAT(b.id, '-', IFNULL(fbf.id, 0))) AS pending_approval,
                COUNT(DISTINCT CASE WHEN l.sla_level = 'Medium' AND l.email_sent = 1 THEN l.id END) AS alert_24_hr,
                COUNT(DISTINCT CASE WHEN l.sla_level = 'High' AND l.email_sent = 1 THEN l.id END) AS alert_12_hr,
                COUNT(DISTINCT CASE WHEN l.sla_level = 'Critical' AND l.email_sent = 1 THEN l.id END) AS alert_6_hr,
                COUNT(DISTINCT CASE WHEN l.sla_level = 'Emergency' AND l.email_sent = 1 THEN l.id END) AS alert_2_hr,
                COUNT(DISTINCT CASE WHEN l.sla_level IN ('Critical', 'Emergency') AND l.email_sent = 1 THEN l.id END) AS critical
            $from
            LEFT JOIN approval_sla_alert_logs l
                ON l.booking_id = b.id
                AND IFNULL(l.flight_booking_flight_id, 0) = IFNULL(fbf.id, 0)
            WHERE $where
        ");

        $row = $sql ? mysqli_fetch_array($sql, MYSQLI_ASSOC) : array();
        return array(
            'pending_approval' => (int)$this->getValue($row, 'pending_approval', 0),
            'alert_24_hr' => (int)$this->getValue($row, 'alert_24_hr', 0),
            'alert_12_hr' => (int)$this->getValue($row, 'alert_12_hr', 0),
            'alert_6_hr' => (int)$this->getValue($row, 'alert_6_hr', 0),
            'alert_2_hr' => (int)$this->getValue($row, 'alert_2_hr', 0),
            'critical' => (int)$this->getValue($row, 'critical', 0),
        );
    }

    private function ensureAlertLogTable()
    {
        mysqli_query($this->db, "
            CREATE TABLE IF NOT EXISTS approval_sla_alert_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                booking_id INT NOT NULL,
                flight_booking_flight_id INT NULL,
                request_id VARCHAR(100) NULL,
                approver_id INT NULL,
                sla_level VARCHAR(30) NOT NULL,
                remaining_minutes INT NOT NULL,
                email_sent TINYINT(1) NOT NULL DEFAULT 0,
                sms_sent TINYINT(1) NOT NULL DEFAULT 0,
                whatsapp_sent TINYINT(1) NOT NULL DEFAULT 0,
                alert_time DATETIME NOT NULL,
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                KEY idx_approval_sla_booking_level (booking_id, flight_booking_flight_id, sla_level, email_sent, alert_time),
                KEY idx_approval_sla_alert_time (alert_time),
                KEY idx_approval_sla_approver (approver_id, alert_time)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
    }

    private function getAlertFromSql()
    {
        return "FROM flight_bookings b
            LEFT JOIN flight_booking_flights fbf ON fbf.booking_id = b.id
            LEFT JOIN admins a ON a.id = b.admin_id
            LEFT JOIN users u ON u.id = b.user_id
            LEFT JOIN `groups` g ON g.id = b.group_id
            LEFT JOIN subgroups sg ON sg.id = b.subgroup_id
            LEFT JOIN group_authenticater ga ON ga.id = g.authenticater_id
            LEFT JOIN subgroup_authenticater sga ON sga.id = sg.authenticater_id
            LEFT JOIN people_flight_bookings pfb ON pfb.booking_id = b.id AND IFNULL(pfb.is_cancelled, 0) = 0 AND IFNULL(pfb.is_rescheduled, 0) = 0
            LEFT JOIN people p ON p.id = pfb.people_id";
    }

    private function buildAlertWhere(array $filters)
    {
        $maxDays = $this->getMaxThresholdDays();
        $where = array(
            "DATE(b.departure_date) >= CURDATE()",
            "DATE(b.departure_date) <= DATE_ADD(CURDATE(), INTERVAL $maxDays DAY)",
            "IFNULL(b.is_cancelled, 0) = 0",
            "IFNULL(b.is_invoice, 0) = 0",
            "IFNULL(b.status_spoc, 0) = 1",
            "IFNULL(b.status_employee, 0) = 1",
            "IFNULL(b.status_approver, 0) IN (0, 4)",
            "IFNULL(b.status_auth_taxivaxi, 0) NOT IN (2, 3)",
            "LOWER(IFNULL(b.status, '')) NOT LIKE '%expired%'",
        );

        $filtersMap = array(
            'company' => 'a.id',
            'approver' => 'COALESCE(sga.name, ga.name)',
            'status' => 'b.status',
            'booking_id' => 'b.reference_no',
            'employee' => 'p.people_name',
        );

        foreach ($filtersMap as $key => $column) {
            if (trim((string)$this->getValue($filters, $key, '')) === '') {
                continue;
            }
            $value = mysqli_real_escape_string($this->db, trim((string)$filters[$key]));
            if ($key === 'company') {
                $where[] = "$column = '$value'";
            } else {
                $where[] = "$column LIKE '%$value%'";
            }
        }

        $priority = strtolower(trim((string)$this->getValue($filters, 'priority', '')));
        if ($priority !== '') {
            if ($priority === 'critical' || $priority === 'emergency') {
                $where[] = "DATE(b.departure_date) = CURDATE()";
            } elseif ($priority === 'high') {
                $where[] = "DATE(b.departure_date) = DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
            } elseif ($priority === 'medium') {
                $where[] = "DATEDIFF(DATE(b.departure_date), CURDATE()) BETWEEN 0 AND $maxDays";
            }
        }

        if (trim((string)$this->getValue($filters, 'travel_date', '')) !== '') {
            $travelDate = mysqli_real_escape_string($this->db, trim((string)$filters['travel_date']));
            $where[] = "DATE(b.departure_date) = '$travelDate'";
        }
        if (trim((string)$this->getValue($filters, 'date_from', '')) !== '') {
            $dateFrom = mysqli_real_escape_string($this->db, trim((string)$filters['date_from']));
            $where[] = "DATE(b.departure_date) >= '$dateFrom'";
        }
        if (trim((string)$this->getValue($filters, 'date_to', '')) !== '') {
            $dateTo = mysqli_real_escape_string($this->db, trim((string)$filters['date_to']));
            $where[] = "DATE(b.departure_date) <= '$dateTo'";
        }

        return implode(' AND ', $where);
    }

    private function decorateAlertRow(array $row)
    {
        $daysToTravel = (int)$row['days_to_travel'];
        $slaKey = $this->resolveSlaKeyByTravelDate($daysToTravel);
        $threshold = $this->config['thresholds'][$slaKey];

        $row['sla_key'] = $slaKey;
        $row['sla_level'] = $threshold['priority'];
        $row['sla_label'] = $threshold['label'];
        $row['sector'] = trim($row['from_city'] . ' - ' . $row['to_city']);
        $row['current_status'] = ((int)$row['status_approver'] === 4 || (int)$row['status_auth_taxivaxi'] === 4)
            ? 'Waiting For Approver'
            : 'Pending Approval';
        $row['travel_date_status'] = $this->formatTravelDateStatus($daysToTravel);
        $row['time_remaining'] = $row['travel_date_status'];
        $row['remaining_minutes'] = $daysToTravel * 1440;
        $row['travel_date'] = date('Y-m-d', strtotime($row['travel_date_raw']));
        $row['alert_count'] = (int)$row['alert_count'];

        return $row;
    }

    private function sendEmailReminder(array $booking)
    {
        $to = 'sonali.magar@cotrav.co';
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Approver email missing for booking ' . $booking['reference_no']);
        }

        $cc = $this->config['operations_emails'];
        if (!empty($this->config['include_spoc_in_cc']) && filter_var($booking['spoc_email'], FILTER_VALIDATE_EMAIL)) {
            $cc[] = $booking['spoc_email'];
        }
        $cc = implode(',', array_unique(array_filter($cc)));

        $subject = 'URGENT: Approval Pending - Flight Travel Date ' . $booking['travel_date_status'];
        $body = $this->buildEmailBody($booking);

        $this->sendMailViaSmtp($to, $subject, $body, 'flight@cotrav.co', $cc);
        return true;
    }

    private function sendMailViaBackground($functionName, $to, $subject, $body, $shortName, $from, $cc, $bcc, $filePath)
    {
        $backgroundEmail = realpath(__DIR__ . '/../background_email.php');
        if (!$backgroundEmail) {
            throw new Exception('background_email.php is not available.');
        }

        $cmd = 'php ' . escapeshellarg($backgroundEmail)
            . ' ' . escapeshellarg($functionName)
            . ' ' . escapeshellarg($to)
            . ' ' . escapeshellarg($subject)
            . ' ' . escapeshellarg(base64_encode($body))
            . ' ' . escapeshellarg($shortName)
            . ' ' . escapeshellarg(base64_encode($from))
            . ' ' . escapeshellarg($cc)
            . ' ' . escapeshellarg($bcc)
            . ' ' . escapeshellarg($filePath);

        shell_exec($cmd . ' > /dev/null 2>/dev/null &');
    }

    private function sendMailViaSmtp($to, $subject, $body, $from, $cc = '')
    {
        if (!class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
            throw new Exception('PHPMailer class is not available.');
        }
        if (!function_exists('getEmailPassword')) {
            throw new Exception('getEmailPassword function is not available.');
        }

        $from = trim((string)$from);
        if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
            $from = 'flight@cotrav.co';
        }

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $from;
        $mail->Password = getEmailPassword($from);
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->setFrom($from, 'Cotrav Corporate');
        $mail->addReplyTo($from, 'Cotrav Corporate');

        $recipients = is_array($to) ? $to : explode(',', (string)$to);
        $validRecipients = array();
        foreach ($recipients as $email) {
            $email = trim($email);
            if (filter_var($email, FILTER_VALIDATE_EMAIL) && !preg_match('/^\d/', $email)) {
                $validRecipients[] = $email;
            }
        }
        if (empty($validRecipients)) {
            throw new Exception('No valid email recipient found.');
        }
        foreach (array_unique($validRecipients) as $email) {
            $mail->addAddress($email);
        }

        $ccList = is_array($cc) ? $cc : explode(',', (string)$cc);
        foreach (array_unique(array_filter($ccList)) as $ccEmail) {
            $ccEmail = trim($ccEmail);
            if (filter_var($ccEmail, FILTER_VALIDATE_EMAIL)) {
                $mail->addCC($ccEmail);
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        $mail->send();
    }

    private function buildEmailBody(array $booking)
    {
        $safe = function ($value) {
            return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };

        $level = $safe($booking['sla_level']);
        $badgeColor = '#f97316';
        if ($booking['sla_level'] === 'Critical') {
            $badgeColor = '#dc2626';
        } elseif ($booking['sla_level'] === 'Emergency') {
            $badgeColor = '#991b1b';
        } elseif ($booking['sla_level'] === 'Medium') {
            $badgeColor = '#d97706';
        }

        $row = function ($label, $value) use ($safe) {
            return '<tr>'
                . '<td style="padding:11px 14px;border-bottom:1px solid #e5e7eb;color:#64748b;font-size:13px;width:38%;">' . $safe($label) . '</td>'
                . '<td style="padding:11px 14px;border-bottom:1px solid #e5e7eb;color:#0f172a;font-size:14px;font-weight:600;">' . $safe($value) . '</td>'
                . '</tr>';
        };

        return '<div style="margin:0;padding:0;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<div style="max-width:640px;margin:0 auto;padding:24px 12px;">'
            . '<div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;box-shadow:0 4px 14px rgba(15,23,42,0.08);">'
            . '<div style="background:#0f172a;padding:22px 24px;color:#ffffff;">'
            . '<div style="font-size:12px;letter-spacing:.6px;text-transform:uppercase;color:#cbd5e1;">Approval SLA Alert</div>'
            . '<div style="font-size:22px;font-weight:700;margin-top:6px;">Flight Approval Pending</div>'
            . '<div style="margin-top:12px;">'
            . '<span style="display:inline-block;background:' . $badgeColor . ';color:#ffffff;border-radius:20px;padding:6px 12px;font-size:13px;font-weight:700;">' . $level . '</span>'
            . '</div>'
            . '</div>'
            . '<div style="padding:22px 24px;">'
            . '<p style="margin:0 0 14px;font-size:15px;line-height:1.55;">Hello,</p>'
            . '<p style="margin:0 0 18px;font-size:15px;line-height:1.55;">This flight booking is still awaiting approval. Please approve it as soon as possible to avoid fare increase or booking failure.</p>'
            . '<div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:16px;margin-bottom:18px;">'
            . '<div style="font-size:12px;color:#9a3412;text-transform:uppercase;font-weight:700;">Travel Date Status</div>'
            . '<div style="font-size:24px;color:#9a3412;font-weight:800;margin-top:4px;">' . $safe($booking['travel_date_status']) . '</div>'
            . '</div>'
            . '<table cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">'
            . $row('Booking ID', $booking['reference_no'])
            . $row('Request ID', $booking['request_id'])
            . $row('Employee', $booking['employee_name'])
            . $row('Company', $booking['corporate_name'])
            . $row('Travel Date', $booking['travel_date'])
            . $row('Sector', $booking['sector'])
            . $row('Current Status', $booking['current_status'])
            . '</table>'
            . '<div style="margin-top:20px;padding:14px 16px;background:#f1f5f9;border-left:4px solid #0ea5e9;border-radius:6px;font-size:14px;line-height:1.5;color:#334155;">Immediate approval will help Operations proceed before fares change or seats become unavailable.</div>'
            . '<p style="margin:22px 0 0;font-size:14px;line-height:1.55;color:#475569;">Regards,<br><strong>Corporate Travel System</strong></p>'
            . '</div>'
            . '</div>'
            . '</div>'
            . '</div>';
    }

    private function insertAlertLog(array $booking, $emailSent)
    {
        $bookingId = (int)$booking['booking_id'];
        $flightId = (int)$booking['flight_booking_flight_id'];
        $requestId = mysqli_real_escape_string($this->db, (string)$booking['request_id']);
        $approverId = (int)$booking['approver_id'];
        $slaLevel = mysqli_real_escape_string($this->db, (string)$booking['sla_level']);
        $remaining = (int)$booking['remaining_minutes'];
        $emailSent = (int)$emailSent;

        mysqli_query($this->db, "
            INSERT INTO approval_sla_alert_logs
                (booking_id, flight_booking_flight_id, request_id, approver_id, sla_level, remaining_minutes, email_sent, sms_sent, whatsapp_sent, alert_time, created_at)
            VALUES
                ($bookingId, $flightId, '$requestId', $approverId, '$slaLevel', $remaining, $emailSent, 0, 0, NOW(), NOW())
        ");
    }

    private function getLastAlertForLevel($bookingId, $flightId, $slaLevel)
    {
        $bookingId = (int)$bookingId;
        $flightId = (int)$flightId;
        $slaLevel = mysqli_real_escape_string($this->db, $slaLevel);
        $sql = mysqli_query($this->db, "
            SELECT alert_time
            FROM approval_sla_alert_logs
            WHERE booking_id = $bookingId
                AND (flight_booking_flight_id = $flightId OR flight_booking_flight_id IS NULL)
                AND sla_level = '$slaLevel'
                AND email_sent = 1
            ORDER BY alert_time DESC
            LIMIT 1
        ");

        if ($sql && mysqli_num_rows($sql) > 0) {
            $row = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            return $row['alert_time'];
        }

        return null;
    }

    private function resolveSlaKey($remainingMinutes)
    {
        $matches = array();
        foreach ($this->config['thresholds'] as $key => $threshold) {
            if ($remainingMinutes <= (int)$threshold['max_minutes']) {
                $matches[(int)$threshold['max_minutes']] = $key;
            }
        }
        ksort($matches);
        return reset($matches);
    }

    private function resolveSlaKeyByTravelDate($daysToTravel)
    {
        if ($daysToTravel <= 0) {
            return 'critical';
        }
        if ($daysToTravel === 1) {
            return 'high';
        }
        return 'medium';
    }

    private function getLowerBoundForLevel($level)
    {
        $max = (int)$this->config['thresholds'][$level]['max_minutes'];
        $lower = 0;
        foreach ($this->config['thresholds'] as $threshold) {
            $candidate = (int)$threshold['max_minutes'];
            if ($candidate < $max && $candidate > $lower) {
                $lower = $candidate;
            }
        }
        return $lower;
    }

    private function getMaxThresholdMinutes()
    {
        $max = 0;
        foreach ($this->config['thresholds'] as $threshold) {
            $max = max($max, (int)$threshold['max_minutes']);
        }
        return $max;
    }

    private function getMaxThresholdDays()
    {
        return max(1, (int)ceil($this->getMaxThresholdMinutes() / 1440));
    }

    private function formatRemainingMinutes($minutes)
    {
        $minutes = max(0, (int)$minutes);
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        if ($hours > 0 && $mins > 0) {
            return $hours . ' Hours ' . $mins . ' Minutes';
        }
        if ($hours > 0) {
            return $hours . ' Hours';
        }
        return $mins . ' Minutes';
    }

    private function formatTravelDateStatus($daysToTravel)
    {
        $daysToTravel = (int)$daysToTravel;
        if ($daysToTravel <= 0) {
            return 'Today';
        }
        if ($daysToTravel === 1) {
            return 'Tomorrow';
        }
        return 'In ' . $daysToTravel . ' Days';
    }

    private function getValue($array, $key, $default = null)
    {
        return isset($array[$key]) ? $array[$key] : $default;
    }

    private function defaultConfig()
    {
        return array(
            'timezone' => 'Asia/Kolkata',
            'enabled' => true,
            'from_email' => 'flight@cotrav.co',
            'operations_emails' => array('flight@cotrav.co'),
            'include_spoc_in_cc' => true,
            'thresholds' => array(
                'medium' => array('label' => 'Upcoming Alert', 'priority' => 'Medium', 'max_minutes' => 1440, 'reminder_interval_minutes' => 0),
                'high' => array('label' => 'Tomorrow Alert', 'priority' => 'High', 'max_minutes' => 720, 'reminder_interval_minutes' => 0),
                'critical' => array('label' => 'Today Alert', 'priority' => 'Critical', 'max_minutes' => 360, 'reminder_interval_minutes' => 120),
                'emergency' => array('label' => 'Emergency Alert', 'priority' => 'Emergency', 'max_minutes' => 120, 'reminder_interval_minutes' => 30),
            ),
            'page_size_default' => 50,
            'page_size_max' => 200,
        );
    }
}
