<?php

namespace Businesstaxivaxi\Controller;

use Zend\Http\Client;
use Zend\Http\Request;
use Zend\Mvc\Controller\AbstractActionController;
use Zend\Stdlib\Parameters;
use Zend\View\Model\JsonModel;
use Zend\View\Model\ViewModel;

define('API_CLIENT_LEDGER_RECONCILIATION_URL', BASE_URL_API . 'client-ledger-reconciliation/');

class ClientLedgerReconciliationController extends AbstractActionController
{
    public function historyAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }
        $request = $this->getRequest();
        if ($request->isPost()) {
            return $this->handleScheduleUpdate();
        }
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $clientId = (int) $request->getQuery('client_id', 0);
        $fromDate = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDate = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $validDates = $fromDate && $toDate
            && $fromDate->format('d/m/Y') === $fromDateInput
            && $toDate->format('d/m/Y') === $toDateInput
            && $fromDate <= $toDate;
        if (!$validDates) {
            $response = json_encode(array('success' => '0', 'error' => 'Please select a valid history date range.'));
        } else {
            try {
                $response = $this->getData(
                    API_CLIENT_LEDGER_RECONCILIATION_URL . 'getClientLedgerReconciliationHistory',
                    array(
                        'access_token' => $_SESSION['access_token_business_taxivaxi'],
                        'from_date' => $fromDate->format('Y-m-d'),
                        'to_date' => $toDate->format('Y-m-d'),
                        'client_id' => $clientId
                    )
                );
            } catch (\Exception $e) {
                $response = json_encode(array('success' => '0',
                    'error' => 'The reconciliation run history could not be loaded.'));
            }
        }
        $view = new ViewModel(array(
            'history' => $response,
            'from_date' => $fromDateInput,
            'to_date' => $toDateInput,
            'client_id' => $clientId,
            'csrf_token' => $this->getCsrfToken(),
            'flash_message' => $this->pullFlashMessage()
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-reconciliation-history.phtml');
        return $view;
    }

    private function handleScheduleUpdate()
    {
        $post = $this->getRequest()->getPost();
        if (!$this->isValidCsrfToken($post->get('csrf_token', ''))) {
            $_SESSION['client_ledger_reconciliation_flash'] = array('type' => 'danger',
                'message' => 'Your session token expired. Please try again.');
            return $this->redirect()->toRoute('businesstaxivaxi-client-ledger-reconciliation-history');
        }
        $action = trim($post->get('schedule_action', 'save'));
        $endpoint = $action === 'toggle'
            ? 'toggleClientLedgerReconciliationSchedule' : 'saveClientLedgerReconciliationSchedule';
        $data = array('access_token' => $_SESSION['access_token_business_taxivaxi']);
        foreach (array('schedule_id', 'schedule_name', 'frequency', 'day_of_week', 'day_of_month',
            'run_time', 'period_type', 'client_id', 'billing_entity_id', 'notification_recipients',
            'notify_critical', 'notify_assigned', 'notify_overdue', 'send_management_summary',
            'overdue_days', 'is_active') as $field) {
            $data[$field] = $post->get($field, 0);
        }
        try {
            $body = $this->getData(API_CLIENT_LEDGER_RECONCILIATION_URL . $endpoint, $data);
            $result = json_decode($body, true);
            if (!is_array($result) || $result['success'] != '1') {
                throw new \RuntimeException(is_array($result) && !empty($result['error'])
                    ? $result['error'] : 'Unable to save the schedule.');
            }
            $_SESSION['client_ledger_reconciliation_flash'] = array('type' => 'success',
                'message' => $action === 'toggle' ? 'Schedule status updated.' : 'Reconciliation schedule saved.');
        } catch (\Exception $e) {
            $_SESSION['client_ledger_reconciliation_flash'] = array('type' => 'danger', 'message' => $e->getMessage());
        }
        return $this->redirect()->toRoute('businesstaxivaxi-client-ledger-reconciliation-history');
    }

    public function reconciliationAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', -1);
        $severity = trim($request->getQuery('severity', ''));
        $checkCode = trim($request->getQuery('check_code', ''));
        $workflowStatus = trim($request->getQuery('workflow_status', ''));
        $assignedTo = (int) $request->getQuery('assigned_to', 0);
        $recurringOnly = (int) $request->getQuery('recurring_only', 0) === 1;
        $runDbId = (int) $request->getQuery('run_id', 0);
        $rerun = (int) $request->getQuery('rerun', 0) === 1;

        if ($request->isPost()) {
            return $this->handleIssueUpdate();
        }

        $fromDate = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDate = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $minimumDate = new \DateTime('2026-04-01');
        $validDates = $fromDate && $toDate
            && $fromDate->format('d/m/Y') === $fromDateInput
            && $toDate->format('d/m/Y') === $toDateInput
            && $fromDate <= $toDate
            && $fromDate >= $minimumDate;
        $isLoading = false;

        if (!$validDates) {
            $response = json_encode(array(
                'success' => '0',
                'error' => 'Please select a valid reconciliation period starting on or after 01/04/2026.'
            ));
        } elseif ($runDbId > 0 && !$rerun) {
            try {
                $response = $this->getData(
                    API_CLIENT_LEDGER_RECONCILIATION_URL . 'getClientLedgerReconciliationRun',
                    array(
                        'access_token' => $_SESSION['access_token_business_taxivaxi'],
                        'run_id' => $runDbId
                    )
                );
            } catch (\Exception $e) {
                $response = json_encode(array(
                    'success' => '0', 'error' => 'The saved reconciliation run could not be loaded.'
                ));
            }
        } else {
            $isLoading = true;
            $response = json_encode(array('success' => '1', 'error' => '', 'response' => array()));
        }

        $view = new ViewModel(array(
            'reconciliation' => $response,
            'from_date' => $fromDateInput,
            'to_date' => $toDateInput,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'severity' => $severity,
            'check_code' => $checkCode,
            'workflow_status' => $workflowStatus,
            'assigned_to' => $assignedTo,
            'recurring_only' => $recurringOnly,
            'is_loading' => $isLoading,
            'csrf_token' => $this->getCsrfToken(),
            'flash_message' => $this->pullFlashMessage()
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-reconciliation.phtml');
        return $view;
    }

    public function runAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session has expired.'));
        }
        $request = $this->getRequest();
        if (!$request->isPost()) {
            return new JsonModel(array('success' => '0', 'error' => 'Method not allowed.'));
        }
        $post = $request->getPost();
        if (!$this->isValidCsrfToken($post->get('csrf_token', ''))) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session token expired. Please refresh the page.'));
        }

        $fromDateInput = trim($post->get('from_date', ''));
        $toDateInput = trim($post->get('to_date', ''));
        $fromDate = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDate = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $minimumDate = new \DateTime('2026-04-01');
        $validDates = $fromDate && $toDate
            && $fromDate->format('d/m/Y') === $fromDateInput
            && $toDate->format('d/m/Y') === $toDateInput
            && $fromDate <= $toDate && $fromDate >= $minimumDate;
        if (!$validDates) {
            return new JsonModel(array('success' => '0', 'error' => 'Please select a valid reconciliation period.'));
        }

        // Release the PHP session lock while the long-running API request executes,
        // so the user can continue navigating in another tab.
        if (session_id() !== '') {
            session_write_close();
        }

        try {
            $body = $this->getData(
                API_CLIENT_LEDGER_RECONCILIATION_URL . 'getClientLedgerReconciliation',
                array(
                    'access_token' => $_SESSION['access_token_business_taxivaxi'],
                    'from_date' => $fromDate->format('Y-m-d'),
                    'to_date' => $toDate->format('Y-m-d'),
                    'client_id' => (int) $post->get('client_id', 0),
                    'billing_entity_id' => (int) $post->get('billing_entity_id', -1)
                )
            );
            $result = json_decode($body, true);
            if (!is_array($result)) {
                throw new \RuntimeException('The reconciliation service returned an invalid response.');
            }
            return new JsonModel($result);
        } catch (\Exception $e) {
            return new JsonModel(array(
                'success' => '0',
                'error' => 'The reconciliation could not be completed. Please retry or use a shorter date range.'
            ));
        }
    }

    private function handleIssueUpdate()
    {
        $post = $this->getRequest()->getPost();
        $runId = (int) $post->get('run_id', 0);
        $redirectParams = array(
            'run_id' => $runId,
            'from_date' => trim($post->get('from_date', '01/04/2026')),
            'to_date' => trim($post->get('to_date', date('d/m/Y'))),
            'client_id' => (int) $post->get('client_id', 0),
            'billing_entity_id' => (int) $post->get('billing_entity_id', -1)
        );
        $redirectParams['severity'] = trim($post->get('filter_severity', ''));
        $redirectParams['check_code'] = trim($post->get('filter_check_code', ''));
        $redirectParams['workflow_status'] = trim($post->get('filter_workflow_status', ''));
        $redirectParams['assigned_to'] = (int) $post->get('filter_assigned_to', 0);
        $redirectParams['recurring_only'] = (int) $post->get('filter_recurring_only', 0);
        if (!$this->isValidCsrfToken($post->get('csrf_token', ''))) {
            $_SESSION['client_ledger_reconciliation_flash'] = array(
                'type' => 'danger', 'message' => 'Your session token expired. Please try again.'
            );
            return $this->redirectToRun($redirectParams);
        }

        try {
            $body = $this->getData(
                API_CLIENT_LEDGER_RECONCILIATION_URL . 'updateClientLedgerReconciliationIssue',
                array(
                    'access_token' => $_SESSION['access_token_business_taxivaxi'],
                    'issue_id' => (int) $post->get('issue_id', 0),
                    'workflow_status' => trim($post->get('workflow_status', '')),
                    'assigned_to' => (int) $post->get('assigned_to', 0),
                    'resolution_remark' => trim($post->get('resolution_remark', ''))
                )
            );
            $result = json_decode($body, true);
            if (!is_array($result) || $result['success'] != '1') {
                throw new \RuntimeException(is_array($result) && !empty($result['error'])
                    ? $result['error'] : 'Unable to update the issue.');
            }
            $_SESSION['client_ledger_reconciliation_flash'] = array(
                'type' => 'success', 'message' => 'Issue workflow updated successfully.'
            );
        } catch (\Exception $e) {
            $_SESSION['client_ledger_reconciliation_flash'] = array(
                'type' => 'danger', 'message' => $e->getMessage()
            );
        }
        return $this->redirectToRun($redirectParams);
    }

    private function redirectToRun(array $params)
    {
        $url = $this->url()->fromRoute('businesstaxivaxi-client-ledger-reconciliation');
        return $this->redirect()->toUrl($url . '?' . http_build_query($params));
    }

    private function getCsrfToken()
    {
        if (empty($_SESSION['client_ledger_reconciliation_csrf'])) {
            $_SESSION['client_ledger_reconciliation_csrf'] = bin2hex(openssl_random_pseudo_bytes(16));
        }
        return $_SESSION['client_ledger_reconciliation_csrf'];
    }

    private function isValidCsrfToken($token)
    {
        $expected = $this->getCsrfToken();
        return is_string($token) && strlen($token) === strlen($expected)
            && $token === $expected;
    }

    private function pullFlashMessage()
    {
        $message = isset($_SESSION['client_ledger_reconciliation_flash'])
            ? $_SESSION['client_ledger_reconciliation_flash'] : null;
        unset($_SESSION['client_ledger_reconciliation_flash']);
        return $message;
    }

    private function getData($apiUrl, array $data)
    {
        $request = new Request();
        $request->setUri($apiUrl);
        $request->setMethod('POST');
        $request->setPost(new Parameters($data));

        $client = new Client();
        $client->setOptions(array('maxredirects' => 0, 'timeout' => 1800));
        $response = $client->send($request);
        if (!$response->isSuccess()) {
            throw new \RuntimeException('Reconciliation API returned HTTP ' . $response->getStatusCode());
        }
        return $response->getBody();
    }
}
