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
        $objects = $this->extractPdfObjects($contents);
        $unicodeMapsByObject = $this->extractToUnicodeMapsByObject($objects);
        $fontMapsByObject = $this->extractFontMapsByObject($objects, $unicodeMapsByObject);
        $streamFontMaps = $this->extractStreamFontMaps($objects, $fontMapsByObject);

        if (!empty($objects)) {
            foreach ($objects as $objectId => $body) {
                if (!preg_match('/stream\r?\n(.*?)\r?\nendstream/s', $body, $streamMatch)) {
                    continue;
                }
                $decoded = $this->decodeStream($streamMatch[1]);
                if ($decoded === '') {
                    continue;
                }
                $fontMaps = isset($streamFontMaps[$objectId]) ? $streamFontMaps[$objectId] : array();
                $text .= "\n" . $this->extractTextFromContentStream($decoded, $fontMaps);
                $text .= "\n" . $this->extractPrintableTextFragments($decoded);
            }
        } elseif (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $contents, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = $this->decodeStream($stream);
                if ($decoded !== '') {
                    $text .= "\n" . $this->extractTextFromContentStream($decoded);
                    $text .= "\n" . $this->extractPrintableTextFragments($decoded);
                }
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

    private function extractTextFromContentStream($content, array $fontMaps = array())
    {
        $text = '';
        $currentFont = '';

        if (preg_match_all('/\/([A-Za-z0-9]+)\s+[0-9.]+\s+Tf|\((?:\\\\.|[^\\\\()])*\)\s*Tj|<([0-9A-Fa-f\s]{2,})>\s*Tj|\[(.*?)\]\s*TJ/s', $content, $tokens, PREG_SET_ORDER)) {
            foreach ($tokens as $token) {
                if (!empty($token[1])) {
                    $currentFont = $token[1];
                    continue;
                }

                $unicodeMap = isset($fontMaps[$currentFont]) ? $fontMaps[$currentFont] : array();

                if (preg_match('/^\((.*)\)\s*Tj$/s', $token[0], $stringMatch)) {
                    $text .= ' ' . $stringMatch[1];
                    continue;
                }

                if (isset($token[2]) && trim($token[2]) !== '') {
                    $text .= (!empty($unicodeMap) ? '' : ' ') . $this->decodeHexString($token[2], $unicodeMap);
                    continue;
                }

                if (isset($token[3]) && $token[3] !== '') {
                    if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)|<([0-9A-Fa-f\s]+)>/s', $token[3], $parts, PREG_SET_ORDER)) {
                        foreach ($parts as $part) {
                            if (isset($part[1]) && trim($part[1]) !== '') {
                                $text .= (!empty($unicodeMap) ? '' : ' ') . $this->decodeHexString($part[1], $unicodeMap);
                            } else {
                                $text .= ' ' . substr($part[0], 1, -1);
                            }
                        }
                    }
                }
            }

            return $text;
        }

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

        if (preg_match_all('/<([0-9A-Fa-f\s]{2,})>\s*Tj/', $content, $matches)) {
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

    private function decodeHexString($hexString, array $unicodeMap = array())
    {
        $hexString = preg_replace('/\s+/', '', $hexString);
        if ($hexString === '' || strlen($hexString) % 2 !== 0) {
            return '';
        }

        if (!empty($unicodeMap) && !$this->looksLikeUtf16BeHex($hexString)) {
            $decoded = $this->decodeHexStringWithUnicodeMap($hexString, $unicodeMap);
            if ($decoded !== '') {
                return $decoded;
            }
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

    private function extractPdfObjects($contents)
    {
        $objects = array();
        if (preg_match_all('/(\d+)\s+0\s+obj(.*?)endobj/s', $contents, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $objects[(int) $match[1]] = $match[2];
            }
        }
        return $objects;
    }

    private function extractToUnicodeMapsByObject(array $objects)
    {
        $maps = array();
        foreach ($objects as $objectId => $body) {
            if (!preg_match('/stream\r?\n(.*?)\r?\nendstream/s', $body, $streamMatch)) {
                continue;
            }
            $decoded = $this->decodeStream($streamMatch[1]);
            if (strpos($decoded, 'beginbfchar') === false && strpos($decoded, 'beginbfrange') === false) {
                continue;
            }
            $map = $this->parseToUnicodeCMap($decoded);
            if (!empty($map)) {
                $maps[$objectId] = $map;
            }
        }
        return $maps;
    }

    private function extractFontMapsByObject(array $objects, array $unicodeMapsByObject)
    {
        $fontMaps = array();
        foreach ($objects as $objectId => $body) {
            if (preg_match('/\/ToUnicode\s+(\d+)\s+0\s+R/', $body, $match)) {
                $unicodeObjectId = (int) $match[1];
                if (isset($unicodeMapsByObject[$unicodeObjectId])) {
                    $fontMaps[$objectId] = $unicodeMapsByObject[$unicodeObjectId];
                }
            }
        }
        return $fontMaps;
    }

    private function extractStreamFontMaps(array $objects, array $fontMapsByObject)
    {
        $streamFontMaps = array();

        foreach ($objects as $objectId => $body) {
            $fontMaps = $this->extractResourceFontMaps($body, $fontMapsByObject);
            if (empty($fontMaps)) {
                continue;
            }

            if (preg_match('/\/Contents\s+\[(.*?)\]/s', $body, $contentsMatch)
                && preg_match_all('/(\d+)\s+0\s+R/', $contentsMatch[1], $refs)) {
                foreach ($refs[1] as $ref) {
                    $streamFontMaps[(int) $ref] = $fontMaps;
                }
            } elseif (preg_match('/\/Contents\s+(\d+)\s+0\s+R/', $body, $contentsMatch)) {
                $contentObjectId = (int) $contentsMatch[1];
                if (isset($objects[$contentObjectId]) && preg_match('/^\s*\[(.*?)\]\s*$/s', trim($objects[$contentObjectId]), $arrayMatch)
                    && preg_match_all('/(\d+)\s+0\s+R/', $arrayMatch[1], $refs)) {
                    foreach ($refs[1] as $ref) {
                        $streamFontMaps[(int) $ref] = $fontMaps;
                    }
                } else {
                    $streamFontMaps[$contentObjectId] = $fontMaps;
                }
            }

            if (preg_match('/\/Subtype\s*\/Form\b/', $body) && preg_match('/stream\r?\n/', $body)) {
                $streamFontMaps[$objectId] = $fontMaps;
            }
        }

        return $streamFontMaps;
    }

    private function extractResourceFontMaps($body, array $fontMapsByObject)
    {
        $fontMaps = array();
        if (!preg_match('/\/Font\s*<<(.*?)>>/s', $body, $fontSection)) {
            return $fontMaps;
        }

        if (preg_match_all('/\/([A-Za-z0-9]+)\s+(\d+)\s+0\s+R/', $fontSection[1], $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $fontObjectId = (int) $match[2];
                if (isset($fontMapsByObject[$fontObjectId])) {
                    $fontMaps[$match[1]] = $fontMapsByObject[$fontObjectId];
                }
            }
        }

        return $fontMaps;
    }

    private function extractToUnicodeMap($contents)
    {
        $map = array();
        if (!preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $contents, $matches)) {
            return $map;
        }

        foreach ($matches[1] as $stream) {
            $decoded = $this->decodeStream($stream);
            if (strpos($decoded, 'beginbfchar') === false && strpos($decoded, 'beginbfrange') === false) {
                continue;
            }

            if (preg_match_all('/<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>/', $decoded, $charMatches, PREG_SET_ORDER)) {
                foreach ($charMatches as $match) {
                    $map[strtoupper($match[1])] = $this->unicodeHexToUtf8($match[2]);
                }
            }

            if (preg_match_all('/<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>/', $decoded, $rangeMatches, PREG_SET_ORDER)) {
                foreach ($rangeMatches as $match) {
                    $start = hexdec($match[1]);
                    $end = hexdec($match[2]);
                    $destination = hexdec($match[3]);
                    $width = strlen($match[1]);
                    for ($code = $start; $code <= $end && $code - $start < 512; $code++) {
                        $sourceHex = strtoupper(str_pad(dechex($code), $width, '0', STR_PAD_LEFT));
                        $map[$sourceHex] = $this->unicodeCodepointToUtf8($destination + ($code - $start));
                    }
                }
            }
        }

        return $map;
    }

    private function parseToUnicodeCMap($decoded)
    {
        $map = array();

        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $decoded, $sections)) {
            foreach ($sections[1] as $section) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>/', $section, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $map[strtoupper($match[1])] = $this->unicodeHexToUtf8($match[2]);
                    }
                }
            }
        }

        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $decoded, $sections)) {
            foreach ($sections[1] as $section) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>\s+<([0-9A-Fa-f]+)>/', $section, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $match) {
                        $start = hexdec($match[1]);
                        $end = hexdec($match[2]);
                        $destination = hexdec($match[3]);
                        $width = strlen($match[1]);
                        for ($code = $start; $code <= $end && $code - $start < 512; $code++) {
                            $sourceHex = strtoupper(str_pad(dechex($code), $width, '0', STR_PAD_LEFT));
                            $map[$sourceHex] = $this->unicodeCodepointToUtf8($destination + ($code - $start));
                        }
                    }
                }
            }
        }

        return $map;
    }

    private function decodeHexStringWithUnicodeMap($hexString, array $unicodeMap)
    {
        $decoded = '';
        for ($i = 0; $i < strlen($hexString);) {
            $four = strtoupper(substr($hexString, $i, 4));
            if (strlen($four) === 4 && isset($unicodeMap[$four])) {
                $decoded .= $unicodeMap[$four];
                $i += 4;
                continue;
            }

            $two = strtoupper(substr($hexString, $i, 2));
            if (isset($unicodeMap[$two])) {
                $decoded .= $unicodeMap[$two];
            } else {
                $decoded .= $this->decodeHexString($two);
            }
            $i += 2;
        }

        return $decoded;
    }

    private function looksLikeUtf16BeHex($hexString)
    {
        if (strlen($hexString) < 4 || strlen($hexString) % 4 !== 0) {
            return false;
        }

        $pairs = str_split($hexString, 2);
        $zeroHighBytes = 0;
        for ($i = 0; $i < count($pairs); $i += 2) {
            if (isset($pairs[$i]) && $pairs[$i] === '00') {
                $zeroHighBytes++;
            }
        }

        return $zeroHighBytes >= max(2, floor(count($pairs) / 4));
    }

    private function unicodeHexToUtf8($hex)
    {
        $hex = strtoupper($hex);
        if (strlen($hex) <= 4) {
            return $this->unicodeCodepointToUtf8(hexdec($hex));
        }

        $bytes = @pack('H*', $hex);
        if ($bytes === false) {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            return @mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
        }
        return preg_replace('/\x00(.)/s', '$1', $bytes);
    }

    private function unicodeCodepointToUtf8($codepoint)
    {
        if ($codepoint <= 0) {
            return '';
        }
        if (function_exists('mb_convert_encoding')) {
            return @mb_convert_encoding('&#' . (int) $codepoint . ';', 'UTF-8', 'HTML-ENTITIES');
        }
        if ($codepoint < 128) {
            return chr($codepoint);
        }
        return '';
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

        $lines = preg_split('/(\r\n|\r|\n)/', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        $decodedLines = array();
        foreach ($lines as $line) {
            $decodedLines[] = $this->looksLikeShiftedFontText($line)
                ? $this->shiftFontTextValue($line)
                : $line;
        }

        return implode('', $decodedLines);
    }

    private function shiftFontTextValue($value)
    {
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
        $markers = array('%RRNLQJ', '3DVVHQJHU', '&RQILUPHG', ',WLQHUDU', '%DJJDJH', '3ULYDWH', 'YLDWLRQ');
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
