<?php

namespace Businesstaxivaxi\Controller;

use Zend\Http\Client;
use Zend\Http\Request;
use Zend\Mvc\Controller\AbstractActionController;
use Zend\Stdlib\Parameters;
use Zend\View\Model\ViewModel;

define('API_CLIENT_LEDGER_URL', BASE_URL_API . 'client-ledger/');

class ClientLedgerController extends AbstractActionController
{
    public function clientLedgerAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', -1);
        $outstandingOnly = (int) $request->getQuery('outstanding_only', 0) === 1;

        return $this->createLedgerLoadingView(
            $fromDateInput,
            $toDateInput,
            $clientId,
            $billingEntityId,
            $outstandingOnly
        );
    }

    public function clientLedgerDataAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            $response = $this->getResponse();
            $response->setStatusCode(401);
            $response->setContent('Your session has expired. Please refresh the page and sign in again.');
            return $response;
        }

        $request = $this->getRequest();
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', -1);
        $outstandingOnly = (int) $request->getQuery('outstanding_only', 0) === 1;
        $fromDateObject = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDateObject = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $validFromDate = $fromDateObject && $fromDateObject->format('d/m/Y') === $fromDateInput;
        $validToDate = $toDateObject && $toDateObject->format('d/m/Y') === $toDateInput;
        $minimumDate = new \DateTime('2026-04-01');

        if (!$validFromDate || !$validToDate || $fromDateObject > $toDateObject
            || $fromDateObject < $minimumDate) {
            return $this->createLedgerContentView(
                json_encode(array('success' => '0', 'error' => 'Please select a valid date range.')),
                $fromDateInput,
                $toDateInput,
                $clientId,
                $billingEntityId,
                $outstandingOnly
            );
        }

        $accessToken = $_SESSION['access_token_business_taxivaxi'];
        if (session_id() !== '') {
            session_write_close();
        }

        $data = array(
            'access_token' => $accessToken,
            'from_date' => $fromDateObject->format('Y-m-d'),
            'to_date' => $toDateObject->format('Y-m-d')
        );
        try {
            $response = $this->getData(API_CLIENT_LEDGER_URL . 'getClientLedger', $data);
        } catch (\Exception $e) {
            $response = json_encode(array(
                'success' => '0',
                'error' => 'The client ledger could not be loaded. Please retry or use a shorter date range.'
            ));
        }

        return $this->createLedgerContentView(
            $response,
            $fromDateInput,
            $toDateInput,
            $clientId,
            $billingEntityId,
            $outstandingOnly
        );
    }

    public function clientLedgerBillsAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', 0);
        $amountType = trim($request->getQuery('amount_type', ''));
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $returnClientId = (int) $request->getQuery('return_client_id', 0);
        $returnBillingEntityId = (int) $request->getQuery('return_billing_entity_id', -1);
        $returnOutstandingOnly = (int) $request->getQuery('return_outstanding_only', 0) === 1;

        $fromDateObject = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDateObject = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $validFromDate = $fromDateObject && $fromDateObject->format('d/m/Y') === $fromDateInput;
        $validToDate = $toDateObject && $toDateObject->format('d/m/Y') === $toDateInput;
        $validAmountType = in_array(
            $amountType,
            array('billed', 'unbilled', 'unverified', 'verified', 'paid', 'tds'),
            true
        );

        if (!$clientId || !$validAmountType || !$validFromDate || !$validToDate
            || $fromDateObject > $toDateObject) {
            $response = json_encode(array('success' => '0', 'error' => 'Invalid ledger bill request.'));
        } else {
            $data = array(
                'access_token' => $_SESSION['access_token_business_taxivaxi'],
                'client_id' => $clientId,
                'billing_entity_id' => $billingEntityId,
                'amount_type' => $amountType,
                'from_date' => $fromDateObject->format('Y-m-d'),
                'to_date' => $toDateObject->format('Y-m-d')
            );
            $response = $this->getData(API_CLIENT_LEDGER_URL . 'getClientLedgerBills', $data);
        }

        $view = new ViewModel(array(
            'bills' => $response,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'amount_type' => $amountType,
            'from_date' => $fromDateInput,
            'to_date' => $toDateInput,
            'return_client_id' => $returnClientId,
            'return_billing_entity_id' => $returnBillingEntityId,
            'return_outstanding_only' => $returnOutstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-bills.phtml');

        return $view;
    }

    public function clientLedgerPendingBookingsAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', 0);
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $returnClientId = (int) $request->getQuery('return_client_id', 0);
        $returnBillingEntityId = (int) $request->getQuery('return_billing_entity_id', -1);
        $returnOutstandingOnly = (int) $request->getQuery('return_outstanding_only', 0) === 1;
        $fromDate = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDate = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $validDates = $fromDate && $toDate
            && $fromDate->format('d/m/Y') === $fromDateInput
            && $toDate->format('d/m/Y') === $toDateInput
            && $fromDate <= $toDate;

        if (!$clientId || !$validDates) {
            $response = json_encode(array('success' => '0', 'error' => 'Invalid pending-booking request.'));
        } else {
            $response = $this->getData(
                API_CLIENT_LEDGER_URL . 'getClientLedgerPendingBookings',
                array(
                    'access_token' => $_SESSION['access_token_business_taxivaxi'],
                    'client_id' => $clientId,
                    'billing_entity_id' => $billingEntityId,
                    'from_date' => $fromDate->format('Y-m-d'),
                    'to_date' => $toDate->format('Y-m-d')
                )
            );
        }

        $view = new ViewModel(array(
            'pending_bookings' => $response,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'from_date' => $fromDateInput,
            'to_date' => $toDateInput,
            'return_client_id' => $returnClientId,
            'return_billing_entity_id' => $returnBillingEntityId,
            'return_outstanding_only' => $returnOutstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-pending-bookings.phtml');
        return $view;
    }

    public function clientLedgerTransactionsAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', 0);
        $fromDateInput = trim($request->getQuery('from_date', '01/04/2026'));
        $toDateInput = trim($request->getQuery('to_date', date('d/m/Y')));
        $returnClientId = (int) $request->getQuery('return_client_id', 0);
        $returnBillingEntityId = (int) $request->getQuery('return_billing_entity_id', -1);
        $returnOutstandingOnly = (int) $request->getQuery('return_outstanding_only', 0) === 1;
        $fromDateObject = \DateTime::createFromFormat('!d/m/Y', $fromDateInput);
        $toDateObject = \DateTime::createFromFormat('!d/m/Y', $toDateInput);
        $validDates = $fromDateObject && $toDateObject
            && $fromDateObject->format('d/m/Y') === $fromDateInput
            && $toDateObject->format('d/m/Y') === $toDateInput
            && $fromDateObject <= $toDateObject;

        if (!$clientId || !$validDates) {
            $response = json_encode(array('success' => '0', 'error' => 'Invalid ledger statement request.'));
        } else {
            $response = $this->getData(
                API_CLIENT_LEDGER_URL . 'getClientLedgerTransactions',
                array(
                    'access_token' => $_SESSION['access_token_business_taxivaxi'],
                    'client_id' => $clientId,
                    'billing_entity_id' => $billingEntityId,
                    'from_date' => $fromDateObject->format('Y-m-d'),
                    'to_date' => $toDateObject->format('Y-m-d')
                )
            );
        }

        $view = new ViewModel(array(
            'statement' => $response,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'from_date' => $fromDateInput,
            'to_date' => $toDateInput,
            'return_client_id' => $returnClientId,
            'return_billing_entity_id' => $returnBillingEntityId,
            'return_outstanding_only' => $returnOutstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-transactions.phtml');

        return $view;
    }

    public function clientLedgerBookingsAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }

        $request = $this->getRequest();
        $billId = (int) $request->getQuery('bill_id', 0);
        $clientId = (int) $request->getQuery('client_id', 0);
        $billingEntityId = (int) $request->getQuery('billing_entity_id', 0);
        $amountType = trim($request->getQuery('amount_type', ''));
        $fromDate = trim($request->getQuery('from_date', '01/04/2026'));
        $toDate = trim($request->getQuery('to_date', date('d/m/Y')));
        $source = trim($request->getQuery('source', ''));
        $reconciliationRunId = (int) $request->getQuery('reconciliation_run_id', 0);
        $returnClientId = (int) $request->getQuery('return_client_id', 0);
        $returnBillingEntityId = (int) $request->getQuery('return_billing_entity_id', -1);
        $returnOutstandingOnly = (int) $request->getQuery('return_outstanding_only', 0) === 1;

        if (!$billId) {
            $response = json_encode(array('success' => '0', 'error' => 'Invalid bill request.'));
        } else {
            $response = $this->getData(
                API_CLIENT_LEDGER_URL . 'getClientLedgerBookings',
                array(
                    'access_token' => $_SESSION['access_token_business_taxivaxi'],
                    'bill_id' => $billId
                )
            );
        }

        $view = new ViewModel(array(
            'bookings' => $response,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'amount_type' => $amountType,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'source' => $source,
            'reconciliation_run_id' => $reconciliationRunId,
            'return_client_id' => $returnClientId,
            'return_billing_entity_id' => $returnBillingEntityId,
            'return_outstanding_only' => $returnOutstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-bookings.phtml');

        return $view;
    }

    private function createLedgerContentView(
        $ledger,
        $fromDate,
        $toDate,
        $clientId = 0,
        $billingEntityId = -1,
        $outstandingOnly = false
    )
    {
        $view = new ViewModel(array(
            'ledger' => $ledger,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'outstanding_only' => $outstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger-content.phtml');
        $view->setTerminal(true);

        return $view;
    }

    private function createLedgerLoadingView(
        $fromDate,
        $toDate,
        $clientId = 0,
        $billingEntityId = -1,
        $outstandingOnly = false
    )
    {
        $view = new ViewModel(array(
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'client_id' => $clientId,
            'billing_entity_id' => $billingEntityId,
            'outstanding_only' => $outstandingOnly
        ));
        $view->setTemplate('businesstaxivaxi/businesstaxivaxi/client-ledger.phtml');

        return $view;
    }

    private function getData($apiUrl, array $data, $method = 'POST')
    {
        $request = new Request();
        $request->setUri($apiUrl);
        $request->setMethod($method);
        $request->setPost(new Parameters($data));

        $client = new Client();
        $client->setOptions(array('maxredirects' => 0, 'timeout' => 1800));

        return $client->send($request)->getBody();
    }
}
