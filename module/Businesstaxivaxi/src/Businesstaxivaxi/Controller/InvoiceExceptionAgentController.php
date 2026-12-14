<?php

namespace Businesstaxivaxi\Controller;

use Zend\Http\Client;
use Zend\Http\Request;
use Zend\Mvc\Controller\AbstractActionController;
use Zend\Stdlib\Parameters;
use Zend\View\Model\JsonModel;

class InvoiceExceptionAgentController extends AbstractActionController
{
    public function investigateAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return new JsonModel(array(
                'success' => '0',
                'error' => 'Your session has expired. Please log in again.'
            ));
        }

        $request = $this->getRequest();
        if (!$request->isPost() || !$request->isXmlHttpRequest()) {
            $this->getResponse()->setStatusCode(405);
            return new JsonModel(array('success' => '0', 'error' => 'Method not allowed.'));
        }

        $bookingId = (int) $request->getPost('booking_id', 0);
        $question = trim((string) $request->getPost('question', ''));
        if ($bookingId <= 0) {
            return new JsonModel(array('success' => '0', 'error' => 'Please select a valid booking.'));
        }
        if ($question === '') {
            $question = 'Explain the important exception, its likely cause, and the next manual checks.';
        }
        if (strlen($question) > 1000) {
            return new JsonModel(array('success' => '0', 'error' => 'The question cannot exceed 1000 characters.'));
        }

        try {
            $apiResponse = $this->postToAgentApi(array(
                'access_token' => $_SESSION['access_token_business_taxivaxi'],
                'booking_id' => $bookingId,
                'question' => $question
            ));
            $decoded = json_decode($apiResponse, true);
            if (!is_array($decoded)) {
                throw new \RuntimeException('The investigation service returned an invalid response.');
            }
            return new JsonModel($decoded);
        } catch (\Throwable $e) {
            error_log('Invoice exception agent controller error: ' . $e->getMessage());
            return new JsonModel(array(
                'success' => '0',
                'error' => 'The investigation could not be completed. Please try again.'
            ));
        }
    }

    private function postToAgentApi(array $data)
    {
        $httpRequest = new Request();
        $httpRequest->setUri(BASE_URL_API . 'invoice-exception-agent/investigateInvoiceException');
        $httpRequest->setMethod('POST');
        $httpRequest->setPost(new Parameters($data));

        $client = new Client();
        $client->setOptions(array('maxredirects' => 0, 'timeout' => 120));
        return $client->send($httpRequest)->getBody();
    }
}
