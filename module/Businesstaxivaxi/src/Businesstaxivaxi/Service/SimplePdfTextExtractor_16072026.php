<?php

namespace Businesstaxivaxi\Service;

class SimplePdfTextExtractor
{
    public function extract($filePath)
    {
        $contents = @file_get_contents($filePath);
        if ($contents === false || $contents === '') {
            return '';
        }

        $text = '';
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $contents, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = $this->decodeStream($stream);
                if ($decoded === '') {
                    continue;
                }
                $text .= "\n" . $this->extractTextFromContentStream($decoded);
                $text .= "\n" . $this->extractPrintableTextFragments($decoded);
            }
        }

        if (trim($text) === '') {
            $text = $this->extractTextFromContentStream($contents);
            $text .= "\n" . $this->extractPrintableTextFragments($contents);
        }

        $text = $this->decodePdfEscapes($text);
        $text = $this->decodeShiftedFontText($text);
        return trim(preg_replace('/[^\x09\x0A\x0D\x20-\x7E]/', ' ', $text));
    }

    private function decodeStream($stream)
    {
        $stream = ltrim($stream, "\r\n");
        $stream = rtrim($stream, "\r\n");

        if (function_exists('gzuncompress')) {
            $decoded = @gzuncompress($stream);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        if (function_exists('gzinflate')) {
            $decoded = @gzinflate(substr($stream, 2));
            if ($decoded !== false) {
                return $decoded;
            }
            $decoded = @gzinflate($stream);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $stream;
    }

    private function extractTextFromContentStream($content)
    {
        $text = '';

        if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)\s*Tj/s', $content, $matches)) {
            foreach ($matches[0] as $match) {
                if (preg_match('/\((.*)\)\s*Tj/s', $match, $stringMatch)) {
                    $text .= ' ' . $stringMatch[1];
                }
            }
        }

        if (preg_match_all('/\[(.*?)\]\s*TJ/s', $content, $matches)) {
            foreach ($matches[1] as $arrayContent) {
                if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)/s', $arrayContent, $stringMatches)) {
                    foreach ($stringMatches[0] as $pdfString) {
                        $text .= ' ' . substr($pdfString, 1, -1);
                    }
                }
                if (preg_match_all('/<([0-9A-Fa-f\s]+)>/', $arrayContent, $hexMatches)) {
                    foreach ($hexMatches[1] as $hexString) {
                        $text .= ' ' . $this->decodeHexString($hexString);
                    }
                }
            }
        }

        if (preg_match_all('/<([0-9A-Fa-f\s]{4,})>\s*Tj/', $content, $matches)) {
            foreach ($matches[1] as $hexString) {
                $text .= ' ' . $this->decodeHexString($hexString);
            }
        }

        return $text;
    }

    private function extractPrintableTextFragments($content)
    {
        $text = '';
        if (!preg_match_all('/[A-Za-z0-9][A-Za-z0-9 .,:;@#\/()_\-]{5,}/', $content, $matches)) {
            return '';
        }

        foreach ($matches[0] as $fragment) {
            if (preg_match('/\b(BOM|DEL|PNR|SEAT|ADD|ONS|FLIGHT|INDIGO|DEPART|ARRIV|AIRPORT|TERMINAL|TICKET|BOOKING|CHECK)\b/i', $fragment)) {
                $text .= ' ' . $fragment;
            }
        }

        return $text;
    }

    private function decodeHexString($hexString)
    {
        $hexString = preg_replace('/\s+/', '', $hexString);
        if ($hexString === '' || strlen($hexString) % 2 !== 0) {
            return '';
        }

        $binary = @pack('H*', $hexString);
        if ($binary === false) {
            return '';
        }

        if (substr($binary, 0, 2) === "\xFE\xFF" && function_exists('mb_convert_encoding')) {
            return @mb_convert_encoding(substr($binary, 2), 'UTF-8', 'UTF-16BE');
        }

        return preg_replace('/\x00(.)/s', '$1', $binary);
    }

    private function decodePdfEscapes($value)
    {
        $value = str_replace(
            array('\\n', '\\r', '\\t', '\\b', '\\f', '\\(', '\\)', '\\\\'),
            array("\n", "\n", "\t", '', '', '(', ')', '\\'),
            $value
        );

        $value = preg_replace_callback('/\\\\([0-7]{1,3})/', array($this, 'decodeOctalEscape'), $value);
        return preg_replace('/[ \t]+/', ' ', $value);
    }

    private function decodeShiftedFontText($value)
    {
        if (!$this->looksLikeShiftedFontText($value)) {
            return $value;
        }

        $decoded = '';
        $length = strlen($value);
        for ($i = 0; $i < $length; $i++) {
            $char = $value[$i];
            $ord = ord($char);
            if ($char === ' ' || $char === "\n" || $char === "\r" || $char === "\t") {
                $decoded .= $char;
            } elseif ($ord >= 1 && $ord <= 96 && $ord + 29 <= 126) {
                $decoded .= chr($ord + 29);
            } else {
                $decoded .= $char;
            }
        }

        return $decoded;
    }

    private function looksLikeShiftedFontText($value)
    {
        $markers = array('%RRNLQJ', '3DVVHQJHU', '&RQILUPHG', ',WLQHUDU', '%DJJDJH');
        foreach ($markers as $marker) {
            if (strpos($value, $marker) !== false) {
                return true;
            }
        }

        return false;
    }

    private function decodeOctalEscape($matches)
    {
        return chr(octdec($matches[1]));
    }
}
