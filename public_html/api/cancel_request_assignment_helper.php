<?php
/**
 * Slim shared helpers for cancel-request assignment + audit log.
 * Table / team / access field are passed by each service API (no config map).
 */

if (!function_exists('formatCancelRequestAssignmentSummary')) {
    function formatCancelRequestAssignmentSummary($row)
    {
        if (!empty($row['assign_user_name'])) {
            return 'Assigned to ' . $row['assign_user_name'];
        }
        if (!empty($row['assign_team_name'])) {
            return 'Assigned to ' . $row['assign_team_name'];
        }
        if (!empty($row['assign_user_id'])) {
            return 'Assigned to Agent #' . intval($row['assign_user_id']);
        }
        if (!empty($row['assign_team_id'])) {
            return 'Assigned to ' . ucfirst($row['assign_team_id']) . ' Team';
        }
        return '';
    }
}

if (!function_exists('resolveCancelRequestAssignment')) {
    /**
     * @param array $default_team keys: id, name, email
     */
    function resolveCancelRequestAssignment($db, $assign_type, $assign_team_id, $assign_user_id, $access_field, $default_team, $label = 'service')
    {
        $assign_type = strtolower(trim((string) $assign_type));
        if ($assign_type === 'agent') {
            $assign_type = 'user';
        }
        $assign_user_id = intval($assign_user_id);
        if ($assign_user_id > 0) {
            $assign_type = 'user';
        }
        if ($assign_type === '') {
            $assign_type = 'team';
        }
        if (!in_array($assign_type, array('team', 'user'), true)) {
            return array('ok' => false, 'error' => 'Invalid assignment type');
        }

        $assignment = array(
            'assign_type' => $assign_type,
            'assign_team_id' => '',
            'assign_team_name' => '',
            'assign_team_email' => '',
            'assign_user_id' => 0,
            'assign_user_name' => '',
            'assign_user_email' => '',
            'notify_email' => '',
        );

        if ($assign_type === 'user') {
            if ($assign_user_id <= 0) {
                return array('ok' => false, 'error' => 'Please select assignment user');
            }
            $access_field = mysqli_real_escape_string($db, $access_field);
            $sql = mysqli_query($db, "SELECT id, username, email FROM taxivaxi_admins WHERE id = '$assign_user_id' AND status = 1 AND (is_super_admin = 1 OR `$access_field` = 1) LIMIT 1");
            if (!$sql || mysqli_num_rows($sql) == 0) {
                return array('ok' => false, 'error' => 'Selected assignment user is not valid for ' . $label);
            }
            $user = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $assignment['assign_user_id'] = intval($user['id']);
            $assignment['assign_user_name'] = $user['username'];
            $assignment['assign_user_email'] = isset($user['email']) ? $user['email'] : '';
            $assignment['notify_email'] = $assignment['assign_user_email'];
            return array('ok' => true, 'assignment' => $assignment);
        }

        $assignment['assign_team_id'] = $assign_team_id ? $assign_team_id : $default_team['id'];
        $assignment['assign_team_name'] = $default_team['name'];
        $assignment['assign_team_email'] = $default_team['email'];
        $assignment['notify_email'] = $default_team['email'];
        return array('ok' => true, 'assignment' => $assignment);
    }
}

if (!function_exists('applyCancelRequestAssignment')) {
    function applyCancelRequestAssignment($db, $table, $service_type, $request_id, $booking_id, $assignment, $assigned_by, $assigned_by_name, $assigned_by_role = 'taxivaxi', $remarks = '')
    {
        $table = preg_replace('/[^a-z0-9_]/i', '', (string) $table);
        if ($table === '') {
            return array('ok' => false, 'error' => 'Invalid table');
        }
        $request_id = intval($request_id);
        $booking_id = intval($booking_id);
        $assigned_by = intval($assigned_by);
        $service_type = mysqli_real_escape_string($db, $service_type);

        $previous = array();
        $prev_sql = mysqli_query($db, "SELECT * FROM `$table` WHERE id = '$request_id' LIMIT 1");
        if ($prev_sql && mysqli_num_rows($prev_sql) > 0) {
            $previous = mysqli_fetch_array($prev_sql, MYSQLI_ASSOC);
            if (!empty($previous['assign_user_id']) && empty($previous['assign_user_name'])) {
                $uid = intval($previous['assign_user_id']);
                $uq = mysqli_query($db, "SELECT username FROM taxivaxi_admins WHERE id = '$uid' LIMIT 1");
                if ($uq && mysqli_num_rows($uq) > 0) {
                    $u = mysqli_fetch_array($uq, MYSQLI_ASSOC);
                    $previous['assign_user_name'] = $u['username'];
                }
            }
        }

        $assign_type = mysqli_real_escape_string($db, $assignment['assign_type']);
        $assign_team_id_raw = isset($assignment['assign_team_id']) ? trim((string) $assignment['assign_team_id']) : '';
        $assign_team_id_sql = $assign_team_id_raw !== '' ? ("'" . mysqli_real_escape_string($db, $assign_team_id_raw) . "'") : 'NULL';
        $assign_team_name = mysqli_real_escape_string($db, isset($assignment['assign_team_name']) ? $assignment['assign_team_name'] : '');
        $assign_team_email = mysqli_real_escape_string($db, isset($assignment['assign_team_email']) ? $assignment['assign_team_email'] : '');
        $assign_user_id = intval(isset($assignment['assign_user_id']) ? $assignment['assign_user_id'] : 0);
        $assign_user_id_sql = $assign_user_id > 0 ? $assign_user_id : 'NULL';
        $assign_user_name = mysqli_real_escape_string($db, isset($assignment['assign_user_name']) ? $assignment['assign_user_name'] : '');
        $assign_user_email = mysqli_real_escape_string($db, isset($assignment['assign_user_email']) ? $assignment['assign_user_email'] : '');
        $assigned_by_name_esc = mysqli_real_escape_string($db, $assigned_by_name);
        $assigned_by_role_esc = mysqli_real_escape_string($db, $assigned_by_role);
        $remarks_esc = mysqli_real_escape_string($db, $remarks);

        $update = mysqli_query($db, "UPDATE `$table` SET assign_type = '$assign_type', assign_team_id = $assign_team_id_sql, assign_user_id = $assign_user_id_sql, assigned_by = '$assigned_by', assigned_at = NOW(), assignment_remarks = '$remarks_esc' WHERE id = '$request_id'");
        if (!$update) {
            $db_error = mysqli_error($db);
            if (stripos($db_error, 'Unknown column') !== false) {
                return array('ok' => false, 'error' => 'Assignment DB columns missing. Please run scripts/add_cancel_request_assignment_fields.sql');
            }
            return array('ok' => false, 'error' => $db_error !== '' ? $db_error : 'Unable to save assignment.');
        }

        $previous_summary = formatCancelRequestAssignmentSummary($previous);
        $new_summary = formatCancelRequestAssignmentSummary($assignment);
        $prev_assign_type = mysqli_real_escape_string($db, isset($previous['assign_type']) ? $previous['assign_type'] : '');
        $prev_team_id = mysqli_real_escape_string($db, isset($previous['assign_team_id']) ? $previous['assign_team_id'] : '');
        $prev_team_name = mysqli_real_escape_string($db, isset($previous['assign_team_name']) ? $previous['assign_team_name'] : '');
        $prev_user_id = intval(isset($previous['assign_user_id']) ? $previous['assign_user_id'] : 0);
        $prev_user_name = mysqli_real_escape_string($db, isset($previous['assign_user_name']) ? $previous['assign_user_name'] : '');
        $previous_summary_esc = mysqli_real_escape_string($db, $previous_summary);
        $new_summary_esc = mysqli_real_escape_string($db, $new_summary);

        mysqli_query($db, "INSERT INTO cancel_request_assignment_logs (cancel_request_id, booking_id, service_type, assign_type, assign_team_id, assign_team_name, assign_team_email, assign_user_id, assign_user_name, assign_user_email, assigned_by, assigned_by_name, assigned_by_role, previous_assign_type, previous_assign_team_id, previous_assign_team_name, previous_assign_user_id, previous_assign_user_name, previous_assignment_summary, new_assignment_summary, remarks, created_at) VALUES ('$request_id', '$booking_id', '$service_type', '$assign_type', " . ($assign_team_id_raw !== '' ? ("'" . mysqli_real_escape_string($db, $assign_team_id_raw) . "'") : 'NULL') . ", '$assign_team_name', '$assign_team_email', $assign_user_id_sql, '$assign_user_name', '$assign_user_email', '$assigned_by', '$assigned_by_name_esc', '$assigned_by_role_esc', '$prev_assign_type', '$prev_team_id', '$prev_team_name', '$prev_user_id', '$prev_user_name', '$previous_summary_esc', '$new_summary_esc', '$remarks_esc', NOW())");

        $assignment['assignment_summary'] = $new_summary;
        return array('ok' => true, 'assignment' => $assignment);
    }
}

if (!function_exists('getCancelRequestAssignmentOptions')) {
    function getCancelRequestAssignmentOptions($db, $access_field, $default_team)
    {
        $teams = array($default_team);
        $agents = array();
        $access_field = mysqli_real_escape_string($db, $access_field);
        $sql = mysqli_query($db, "SELECT id, username, email FROM taxivaxi_admins WHERE status = 1 AND (is_super_admin = 1 OR `$access_field` = 1) ORDER BY username ASC");
        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $agents[] = array('id' => $row['id'], 'name' => $row['username'], 'email' => isset($row['email']) ? $row['email'] : '');
            }
        }
        return array('ok' => true, 'teams' => $teams, 'agents' => $agents);
    }
}

if (!function_exists('getCancelRequestAssignmentHistory')) {
    function getCancelRequestAssignmentHistory($db, $service, $request_id)
    {
        $request_id = intval($request_id);
        $service = mysqli_real_escape_string($db, $service);
        $history = array();
        $sql = mysqli_query($db, "SELECT * FROM cancel_request_assignment_logs WHERE service_type = '$service' AND cancel_request_id = '$request_id' ORDER BY id DESC");
        if ($sql && mysqli_num_rows($sql) > 0) {
            while ($row = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $history[] = $row;
            }
        }
        return $history;
    }
}

if (!function_exists('injectCancelRequestAssignmentIntoMailBody')) {
    function injectCancelRequestAssignmentIntoMailBody($mail_body, $assignment)
    {
        $summary = formatCancelRequestAssignmentSummary($assignment);
        if ($summary == '') {
            return $mail_body;
        }
        $assignment_html = '<p><strong>Assignment:</strong> ' . htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') . '</p>';
        if (stripos($mail_body, '</body>') !== false) {
            return str_ireplace('</body>', $assignment_html . '</body>', $mail_body);
        }
        return $mail_body . $assignment_html;
    }
}

if (!function_exists('buildCancelRequestAssignmentResponse')) {
    function buildCancelRequestAssignmentResponse($assignment)
    {
        return array(
            'assign_type' => isset($assignment['assign_type']) ? $assignment['assign_type'] : '',
            'assign_team_id' => isset($assignment['assign_team_id']) ? $assignment['assign_team_id'] : '',
            'assign_team_name' => isset($assignment['assign_team_name']) ? $assignment['assign_team_name'] : '',
            'assign_user_id' => isset($assignment['assign_user_id']) ? $assignment['assign_user_id'] : 0,
            'assign_user_name' => isset($assignment['assign_user_name']) ? $assignment['assign_user_name'] : '',
            'assignment_summary' => formatCancelRequestAssignmentSummary($assignment),
        );
    }
}
