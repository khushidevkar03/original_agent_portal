<?php

namespace Businesstaxivaxi\Service;

/**
 * Extracts invoice fields from a duty-slip image or document with the OpenAI
 * Responses API. The API key remains server-side and uploaded OpenAI files are
 * deleted immediately after extraction.
 */
class OpenAiDutySlipExtractor
{
    const API_BASE_URL = 'https://api.openai.com/v1';

    private $apiKey;
    private $model;

    public function __construct($apiKey, $model = 'gpt-5.6')
    {
        $this->apiKey = trim((string) $apiKey);
        $this->model = trim((string) $model) ?: 'gpt-5.6';
    }

    public function extract($filePath, $originalName, $mimeType, array $verifiedExamples = array())
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('OPENAI_API_KEY is not configured on the server.');
        }

        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException('The uploaded duty slip could not be read.');
        }

        $uploadedFileId = null;

        try {
            if (strpos($mimeType, 'image/') === 0) {
                $contentPart = array(
                    'type' => 'input_image',
                    'image_url' => 'data:' . $mimeType . ';base64,' . base64_encode(file_get_contents($filePath)),
                    'detail' => 'high',
                );
            } else {
                $uploadedFileId = $this->uploadFile($filePath, $originalName, $mimeType);
                $contentPart = array(
                    'type' => 'input_file',
                    'file_id' => $uploadedFileId,
                );

                if ($mimeType === 'application/pdf') {
                    $contentPart['detail'] = 'high';
                }
            }

            $response = $this->requestJson(
                'POST',
                '/responses',
                $this->buildResponsePayload($contentPart, $verifiedExamples)
            );

            return $this->parseStructuredOutput($response);
        } finally {
            if ($uploadedFileId) {
                try {
                    $this->requestJson('DELETE', '/files/' . rawurlencode($uploadedFileId));
                } catch (\Exception $ignored) {
                    // Extraction has already completed; cleanup failure must not
                    // prevent the user from receiving the extracted values.
                }
            }
        }
    }

    private function uploadFile($filePath, $originalName, $mimeType)
    {
        $curl = curl_init(self::API_BASE_URL . '/files');
        $file = new \CURLFile($filePath, $mimeType, $originalName);

        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => array(
                'purpose' => 'user_data',
                'file' => $file,
            ),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->apiKey,
            ),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
        ));

        $result = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($result === false || $error !== '') {
            throw new \RuntimeException('Could not upload the duty slip to OpenAI: ' . $error);
        }

        $decoded = json_decode($result, true);
        if ($status < 200 || $status >= 300 || empty($decoded['id'])) {
            throw new \RuntimeException($this->apiErrorMessage($decoded, 'OpenAI rejected the duty-slip upload.'));
        }

        return $decoded['id'];
    }

    private function buildResponsePayload(array $contentPart, array $verifiedExamples = array())
    {
        $properties = array();
        $fields = array(
            'pickup_datetime',
            'drop_datetime',
            'start_km',
            'end_km',
            'extras',
            'operator_pickup_datetime',
            'operator_drop_datetime',
            'operator_start_km',
            'operator_end_km',
            'base_package_charge',
            'extra_kms_charge',
            'extra_hours_charge',
            'driver_allowance',
            'fuel_charge',
            'operator_extras',
            'gst_amount',
            'operator_bill_amount',
            'final_bill_amount',
            'bill_number',
            'operator_bill_date',
        );

        foreach ($fields as $field) {
            $properties[$field] = array('type' => 'string');
        }

        $instructions = array(
            'Read this taxi duty slip and extract values for the invoice form.',
            'Return an empty string for every value that is missing, unreadable, or uncertain.',
            'Do not calculate or infer charges that are not explicitly printed on the document.',
            'Use DD-MM-YYYY HH:mm for pickup_datetime, drop_datetime, operator_pickup_datetime, and operator_drop_datetime.',
            'Use YYYY-MM-DD for operator_bill_date.',
            'Return numeric values without currency symbols or thousands separators.',
            'Start and end KM must contain only the odometer numbers.',
            'Map toll, parking, permit, or miscellaneous charges to extras/operator_extras only when explicitly shown.',
        );

        if (!empty($verifiedExamples)) {
            $examplesJson = json_encode(array_slice($verifiedExamples, 0, 3));
            if ($examplesJson !== false) {
                $instructions[] = 'The JSON below contains user-verified corrections from similar duty-slip formats.';
                $instructions[] = 'Use it only to understand recurring field placement or labels. Never copy an old trip value into the current result.';
                $instructions[] = 'Current document evidence always wins. If the current value is not visible, return an empty string.';
                $instructions[] = 'VERIFIED_CORRECTION_EXAMPLES: ' . substr($examplesJson, 0, 6000);
            }
        }

        return array(
            'model' => $this->model,
            'store' => false,
            'max_output_tokens' => 1200,
            'input' => array(
                array(
                    'role' => 'user',
                    'content' => array(
                        $contentPart,
                        array(
                            'type' => 'input_text',
                            'text' => implode("\n", $instructions),
                        ),
                    ),
                ),
            ),
            'text' => array(
                'format' => array(
                    'type' => 'json_schema',
                    'name' => 'duty_slip_invoice_fields',
                    'strict' => true,
                    'schema' => array(
                        'type' => 'object',
                        'properties' => $properties,
                        'required' => $fields,
                        'additionalProperties' => false,
                    ),
                ),
            ),
        );
    }

    private function requestJson($method, $path, $payload = null)
    {
        $curl = curl_init(self::API_BASE_URL . $path);
        $headers = array(
            'Authorization: Bearer ' . $this->apiKey,
            'Content-Type: application/json',
        );

        curl_setopt_array($curl, array(
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 120,
        ));

        if ($payload !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $result = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        if ($result === false || $error !== '') {
            throw new \RuntimeException('OpenAI could not process the duty slip: ' . $error);
        }

        $decoded = json_decode($result, true);
        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            throw new \RuntimeException($this->apiErrorMessage($decoded, 'OpenAI could not process the duty slip.'));
        }

        return $decoded;
    }

    private function parseStructuredOutput(array $response)
    {
        $text = '';

        if (!empty($response['output_text']) && is_string($response['output_text'])) {
            $text = $response['output_text'];
        }

        if ($text === '' && !empty($response['output']) && is_array($response['output'])) {
            foreach ($response['output'] as $outputItem) {
                if (empty($outputItem['content']) || !is_array($outputItem['content'])) {
                    continue;
                }

                foreach ($outputItem['content'] as $contentItem) {
                    if (!empty($contentItem['refusal'])) {
                        throw new \RuntimeException('OpenAI declined to read this duty slip.');
                    }

                    if (isset($contentItem['type'], $contentItem['text']) && $contentItem['type'] === 'output_text') {
                        $text = $contentItem['text'];
                        break 2;
                    }
                }
            }
        }

        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw new \RuntimeException('OpenAI returned an unreadable duty-slip response.');
        }

        foreach ($data as $key => $value) {
            $data[$key] = is_scalar($value) ? trim((string) $value) : '';
        }

        return $data;
    }

    private function apiErrorMessage($decoded, $fallback)
    {
        if (is_array($decoded) && !empty($decoded['error']['message'])) {
            return $fallback . ' ' . $decoded['error']['message'];
        }

        return $fallback;
    }
}
