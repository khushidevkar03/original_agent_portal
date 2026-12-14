<?php

namespace Businesstaxivaxi\Controller;

use Zend\Http\Client;
use Zend\Http\Request;
use Zend\Mvc\Controller\AbstractActionController;
use Zend\Stdlib\Parameters;
use Zend\View\Model\JsonModel;

define('API_FLIGHT_RECONCILIATION_URL', BASE_URL_API . 'flight-reconciliation/');

class FlightReconciliationController extends AbstractActionController
{
    public function previewAction()
    {
        return $this->proxy('previewFlightReconciliation');
    }

    public function correctAction()
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session has expired.'));
        }
        if (!isset($_SESSION['taxivaxi_user_id'])
            || !in_array((string)$_SESSION['taxivaxi_user_id'], array('8', '156'), true)) {
            return new JsonModel(array('success' => '0', 'error' => 'You are not authorized to correct flight reconciliation.'));
        }
        if (!$this->getRequest()->isPost()) {
            return new JsonModel(array('success' => '0', 'error' => 'Method not allowed.'));
        }
        $post = $this->getRequest()->getPost();
        if (!$this->isValidCsrfToken($post->get('csrf_token', ''))) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session token expired. Refresh the page and try again.'));
        }
        $bookingId = (int)$post->get('booking_id', 0);
        if ($bookingId <= 0) {
            return new JsonModel(array('success' => '0', 'error' => 'A valid extended booking is required.'));
        }
        try {
            $body = $this->getData(API_FLIGHT_RECONCILIATION_URL . 'correctTcsCancellationReconciliation', array(
                'access_token' => $_SESSION['access_token_business_taxivaxi'],
                'booking_id' => $bookingId
            ));
            $result = json_decode($body, true);
            if (!is_array($result)) {
                throw new \RuntimeException('The flight reconciliation API returned an invalid response.');
            }
            return new JsonModel($result);
        } catch (\Exception $e) {
            return new JsonModel(array('success' => '0', 'error' => $e->getMessage()));
        }
    }

    private function proxy($endpoint)
    {
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session has expired.'));
        }
        if (!isset($_SESSION['taxivaxi_user_id'])
            || !in_array((string)$_SESSION['taxivaxi_user_id'], array('8', '156'), true)) {
            return new JsonModel(array('success' => '0', 'error' => 'You are not authorized to view flight reconciliation.'));
        }
        if (!$this->getRequest()->isPost()) {
            return new JsonModel(array('success' => '0', 'error' => 'Method not allowed.'));
        }

        $post = $this->getRequest()->getPost();
        if (!$this->isValidCsrfToken($post->get('csrf_token', ''))) {
            return new JsonModel(array('success' => '0', 'error' => 'Your session token expired. Refresh the page and try again.'));
        }

        $dates = array();
        foreach (array('booking_from', 'booking_to', 'journey_from', 'journey_to') as $field) {
            $value = trim($post->get($field, ''));
            if ($value !== '') {
                $date = \DateTime::createFromFormat('!Y-m-d', $value);
                if (!$date || $date->format('Y-m-d') !== $value) {
                    return new JsonModel(array('success' => '0', 'error' => 'Please provide valid reconciliation dates.'));
                }
            }
            $dates[$field] = $value;
        }
        if ($dates['booking_from'] === '' || $dates['booking_to'] === ''
            || $dates['booking_from'] < '2026-07-04' || $dates['booking_from'] > $dates['booking_to']) {
            return new JsonModel(array('success' => '0', 'error' => 'Booking dates must start on or after 4 July 2026.'));
        }
        if (($dates['journey_from'] === '') !== ($dates['journey_to'] === '')
            || ($dates['journey_from'] !== '' && $dates['journey_from'] > $dates['journey_to'])) {
            return new JsonModel(array('success' => '0', 'error' => 'Select both journey dates and use a valid range.'));
        }

        $data = $dates;
        $data['company_id'] = (int)$post->get('company_id', 0);
        $data['billing_entity_id'] = (int)$post->get('billing_entity_id', 0);
        if ($data['billing_entity_id'] > 0 && $data['company_id'] <= 0) {
            return new JsonModel(array('success' => '0', 'error' => 'Select a company before selecting a billing entity.'));
        }
        $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
        try {
            $body = $this->getData(API_FLIGHT_RECONCILIATION_URL . $endpoint, $data);
            $result = json_decode($body, true);
            if (!is_array($result)) {
                throw new \RuntimeException('The flight reconciliation API returned an invalid response.');
            }
            return new JsonModel($result);
        } catch (\Exception $e) {
            return new JsonModel(array('success' => '0', 'error' => $e->getMessage()));
        }
    }

    public static function csrfToken()
    {
        if (empty($_SESSION['flight_reconciliation_csrf'])) {
            $_SESSION['flight_reconciliation_csrf'] = bin2hex(openssl_random_pseudo_bytes(16));
        }
        return $_SESSION['flight_reconciliation_csrf'];
    }

    private function isValidCsrfToken($token)
    {
        $expected = self::csrfToken();
        return is_string($token) && strlen($token) === strlen($expected) && $token === $expected;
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
            throw new \RuntimeException('Flight reconciliation API returned HTTP ' . $response->getStatusCode() . '.');
        }
        return $response->getBody();
    }
}
