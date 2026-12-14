<?php

namespace Businesstaxivaxi\Service;

/**
 * Stores verified, field-level duty-slip corrections as small JSON records.
 *
 * The original document is deliberately not retained here. Records contain
 * only matching context, a one-way document fingerprint, and fields that a
 * user explicitly corrected before successfully creating an invoice.
 */
class DutySlipLearningRepository
{
    private $directory;

    public function __construct($directory)
    {
        $this->directory = rtrim((string) $directory, DIRECTORY_SEPARATOR);
    }

    public function findRelevantCorrections(array $context, $limit = 3)
    {
        if (!is_dir($this->directory)) {
            return array();
        }

        $context = $this->normaliseContext($context);
        if ($context['client_name'] === '' && $context['operator_name'] === '') {
            return array();
        }

        $matches = array();
        $files = glob($this->directory . DIRECTORY_SEPARATOR . '*.json');
        if (!is_array($files)) {
            return array();
        }

        foreach ($files as $file) {
            $record = json_decode((string) @file_get_contents($file), true);
            if (!is_array($record) || empty($record['corrections']) || !is_array($record['corrections'])) {
                continue;
            }

            $recordContext = $this->normaliseContext(
                isset($record['context']) && is_array($record['context'])
                    ? $record['context']
                    : array()
            );
            $score = $this->contextScore($context, $recordContext);

            // City alone is too broad. Require a matching client or operator.
            if ($score < 5) {
                continue;
            }

            $matches[] = array(
                'score' => $score,
                'created_at' => isset($record['created_at']) ? $record['created_at'] : '',
                'context' => $recordContext,
                'corrections' => array_slice($record['corrections'], 0, 20),
            );
        }

        usort($matches, function ($left, $right) {
            if ($left['score'] === $right['score']) {
                return strcmp($right['created_at'], $left['created_at']);
            }
            return $right['score'] - $left['score'];
        });

        $examples = array();
        foreach (array_slice($matches, 0, max(1, (int) $limit)) as $match) {
            $examples[] = array(
                'matching_context' => array(
                    'client_name' => $match['context']['client_name'],
                    'operator_name' => $match['context']['operator_name'],
                    'city_name' => $match['context']['city_name'],
                ),
                'verified_corrections' => $match['corrections'],
            );
        }

        return $examples;
    }

    public function saveVerifiedCorrections(array $record)
    {
        if (empty($record['corrections']) || !is_array($record['corrections'])) {
            return false;
        }

        $this->ensureDirectory();

        $bookingId = isset($record['booking_id']) ? (string) $record['booking_id'] : '';
        $fingerprint = isset($record['source_sha256']) ? (string) $record['source_sha256'] : '';
        $recordId = hash('sha256', $bookingId . '|' . $fingerprint);
        $target = $this->directory . DIRECTORY_SEPARATOR . $recordId . '.json';
        $temporary = tempnam($this->directory, 'learning-');

        if ($temporary === false) {
            throw new \RuntimeException('Could not create a temporary duty-slip learning record.');
        }

        $json = json_encode($record);
        if ($json === false || file_put_contents($temporary, $json, LOCK_EX) === false) {
            @unlink($temporary);
            throw new \RuntimeException('Could not write the duty-slip learning record.');
        }

        if (!@rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('Could not finalise the duty-slip learning record.');
        }

        @chmod($target, 0660);
        return true;
    }

    private function ensureDirectory()
    {
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0770, true)) {
            throw new \RuntimeException(
                'Duty-slip learning storage is not writable: ' . $this->directory
            );
        }

        if (!is_writable($this->directory)) {
            throw new \RuntimeException(
                'Duty-slip learning storage is not writable: ' . $this->directory
            );
        }
    }

    private function contextScore(array $current, array $previous)
    {
        $score = 0;

        if ($current['operator_name'] !== '' && $current['operator_name'] === $previous['operator_name']) {
            $score += 7;
        }
        if ($current['client_name'] !== '' && $current['client_name'] === $previous['client_name']) {
            $score += 5;
        }
        if ($current['city_name'] !== '' && $current['city_name'] === $previous['city_name']) {
            $score += 2;
        }
        if ($current['file_extension'] !== '' && $current['file_extension'] === $previous['file_extension']) {
            $score += 1;
        }

        return $score;
    }

    private function normaliseContext(array $context)
    {
        return array(
            'client_name' => $this->normaliseText(isset($context['client_name']) ? $context['client_name'] : ''),
            'operator_name' => $this->normaliseText(isset($context['operator_name']) ? $context['operator_name'] : ''),
            'city_name' => $this->normaliseText(isset($context['city_name']) ? $context['city_name'] : ''),
            'file_extension' => strtolower(trim(isset($context['file_extension']) ? $context['file_extension'] : '')),
        );
    }

    private function normaliseText($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
