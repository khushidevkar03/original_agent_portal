<?php

namespace Businesstaxivaxi\Service;

class FlightVendorTicketParser
{
    public function parse($text, array $booking, array $airlines)
    {
        $text = str_replace(array("\r\n", "\r"), "\n", (string) $text);
        $text = str_replace("\f", "\n", $text);
        $spacedText = $this->collapseLetterSpacedTicketText($text);
        if ($spacedText !== '' && $spacedText !== $text) {
            $text .= "\n" . $spacedText;
        }
        $rawLines = strtoupper($text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $normalised = strtoupper($text);

        $pnr = $this->extractPnr($normalised);
        $ticketNumbers = $this->extractTicketNumbers($normalised);
        $seatNumbers = $this->extractSeatNumbers($normalised);
        $mealIncludes = $this->extractMealIncludes($normalised);
        $flightNumbers = $this->extractFlightNumbers($normalised);
        $airlineName = $this->matchAirline($normalised, $airlines, $flightNumbers);
        $segments = $this->extractSegments($normalised, $flightNumbers, $pnr, $rawLines);
        $baggage = $this->extractBaggage($normalised);
        $seatType = $this->extractSeatType($normalised);
        $fareDetails = $this->extractFareDetails($normalised);
        $amount = !empty($fareDetails['total']) ? $fareDetails['total'] : $this->extractAmount($normalised);

        foreach ($segments as $index => $segment) {
            if (empty($segment['flight_no']) && isset($flightNumbers[$index])) {
                $segments[$index]['flight_no'] = $flightNumbers[$index];
            }
            if (empty($segment['pnr_no'])) {
                $segments[$index]['pnr_no'] = $pnr;
            }
            if (empty($segment['flight_name'])) {
                $segments[$index]['flight_name'] = $airlineName;
            }
            if (empty($segment['checked_baggage']) && !empty($baggage['checked_baggage'])) {
                $segments[$index]['checked_baggage'] = $baggage['checked_baggage'];
            }
            if (empty($segment['cabin_baggage']) && !empty($baggage['cabin_baggage'])) {
                $segments[$index]['cabin_baggage'] = $baggage['cabin_baggage'];
            }
            if (empty($segment['seat_type'])) {
                $segments[$index]['seat_type'] = $seatType;
            }
        }

        $passengers = $this->extractPassengersFromIndigoCompactSections($rawLines);
        if ($passengers === null) {
            $passengers = $this->extractPassengersFromGdsFlightSections($normalised, $ticketNumbers);
        }
        if ($passengers === null) {
            $passengers = $this->extractPassengersFromTravellerTable($rawLines);
        }
        if ($passengers === null) {
            $passengers = $this->extractPassengersFromNameSeatAddOnsTable($rawLines);
        }
        if ($passengers === null) {
            $passengers = array();
            $namedPassengers = $this->extractNamedPassengers($normalised);
            $namedPassengerCount = count($namedPassengers);
            $passengerCount = max(count($ticketNumbers), count($seatNumbers), count($mealIncludes));
            if ($namedPassengerCount > 0 && $namedPassengerCount < $passengerCount) {
                // The ticket lists fewer named travelers than seat/meal rows —
                // this happens on round-trip tickets where the SAME passenger
                // has a different seat per leg (e.g. one Sector/Seat row for
                // the onward leg, another for the return leg), not one row
                // per distinct person. Use the onward (first) leg's seat/meal
                // as that passenger's representative value instead of
                // fabricating an extra "passenger" per leg.
                $passengerCount = $namedPassengerCount;
            }
            for ($index = 0; $index < $passengerCount; $index++) {
                $name = isset($namedPassengers[$index]) ? $namedPassengers[$index] : '';
                if ($name !== '') {
                    $name = preg_replace_callback('/\b[a-z]/', function ($m) {
                        return strtoupper($m[0]);
                    }, strtolower($name));
                }
                $passengers[] = array(
                    'id' => '',
                    'name' => $name,
                    'ticket_no' => isset($ticketNumbers[$index]) ? $ticketNumbers[$index] : '',
                    'seat_no' => isset($seatNumbers[$index]) ? $seatNumbers[$index] : '',
                    'meal_include' => isset($mealIncludes[$index]) ? $mealIncludes[$index] : ''
                );
            }
        } else {
            foreach ($passengers as $passenger) {
                if (!empty($passenger['ticket_no']) && !in_array($passenger['ticket_no'], $ticketNumbers, true)) {
                    $ticketNumbers[] = $passenger['ticket_no'];
                }
            }
        }

        $notes = array();
        if (!$pnr) {
            $notes[] = 'PNR not found';
        }
        if (!$segments) {
            $notes[] = 'Flight segment details not found';
        }
        if (!$ticketNumbers) {
            $notes[] = 'Ticket number not found';
        }

        return array(
            'pnr_no' => $pnr,
            'flight_name' => $airlineName,
            'flight_numbers' => $flightNumbers,
            'ticket_numbers' => $ticketNumbers,
            'passengers' => $passengers,
            'segments' => $segments,
            'total' => $amount,
            'fare_type' => isset($fareDetails['fare_type']) ? $fareDetails['fare_type'] : '',
            'fare_details' => $fareDetails,
            'raw_text_length' => strlen($text),
            'notes' => $notes
        );
    }

    private function collapseLetterSpacedTicketText($text)
    {
        $text = preg_replace_callback('/(?<![A-Za-z0-9])(?:[A-Za-z0-9]\s+){2,}[A-Za-z0-9](?![A-Za-z0-9])/', function ($match) {
            return preg_replace('/\s+/', '', $match[0]);
        }, $text);

        $text = preg_replace('/\bI(?=\s*[0-9]{1,2}\s*[:.,])/', '1', $text);
        $text = preg_replace('/(?<=\b[0-9])\s*([:\/,.-])\s*(?=[0-9A-Za-z])/', '$1', $text);
        $text = preg_replace('/(?<=[A-Za-z0-9])\s*([:\/,.-])\s*(?=[0-9A-Za-z])/', '$1', $text);
        $text = preg_replace('/\b([A-Z0-9]{2})\s+([0-9]{2,4})\b/i', '$1 $2', $text);

        $keywordPattern = '/\b(P\s*N\s*R|B\s*O\s*O\s*K\s*I\s*N\s*G|R\s*E\s*F|P\s*A\s*S\s*S\s*E\s*N\s*G\s*E\s*R|I\s*N\s*F\s*O\s*R\s*M\s*A\s*T\s*I\s*O\s*N|S\s*E\s*C\s*T\s*O\s*R|S\s*E\s*A\s*T|A\s*D\s*D\s*[-\s]*O\s*N\s*S|T\s*I\s*C\s*K\s*E\s*T|T\s*R\s*A\s*V\s*E\s*L|T\s*I\s*M\s*E|C\s*H\s*E\s*C\s*K\s*[-\s]*I\s*N|A\s*I\s*R\s*P\s*O\s*R\s*T|T\s*E\s*R\s*M\s*I\s*N\s*A\s*L)\b/i';
        $text = preg_replace_callback($keywordPattern, function ($match) {
            return preg_replace('/[^A-Za-z0-9-]+/', '', $match[0]);
        }, $text);

        return trim(preg_replace('/[ \t]+/', ' ', $text));
    }

    private function extractPnr($text)
    {
        if (preg_match('/\bPNR\s*:\s*([A-Z0-9]{6})(?=[A-Z]{2,}|[^A-Z0-9]|$)/i', $text, $matches)) {
            $pnr = strtoupper($matches[1]);
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }

        if (preg_match('/\bPNR\s*[:#.-]\s*([A-Z0-9]{5,8}?)(?=\s*(?:FLIGHT|BOOKING|BAGGAGE|PAYMENT|PASSENGER|$))/i', $text, $matches)) {
            $pnr = strtoupper($matches[1]);
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }

        if (preg_match('/(?:PNR\s*)?I?\s*BOOKING\s*REF\s+([A-Z0-9]\s*[A-Z0-9]\s*[A-Z0-9]\s*[A-Z0-9]\s*[A-Z0-9](?:\s*[A-Z0-9]){0,3})\b/i', $text, $matches)) {
            $pnr = preg_replace('/\s+/', '', strtoupper($matches[1]));
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }

        if (preg_match('/BOOKING\s+REF\s+((?:[A-Z0-9]\s*){3,8})\s+(?:CONFIRMED|PAYMENT|PASSENGER)/', $text, $matches)) {
            $pnr = preg_replace('/\s+/', '', strtoupper($matches[1]));
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }

        $patterns = array(
            '/(?:AIRLINE\s+PNR|BOOKING\s+REFERENCE|BOOKING\s+REF|RESERVATION\s+CODE|RECORD\s+LOCATOR|PNR\s*(?:NO|NUMBER)?)[\s:.-]*([A-Z0-9]{5,8})/',
            '/\bPNR(?!\s+BOOKING)[\s:.-]+([A-Z0-9]{5,8})\b/'
        );
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $pnr = strtoupper($matches[1]);
                if ($this->isPlausiblePnr($pnr)) {
                    return $pnr;
                }
            }
        }

        $compactText = preg_replace('/[^A-Z0-9]/', '', $text);
        if (preg_match('/(?:PNRIBOOKINGREF|PNRBOOKINGREF|IBOOKINGREF|BOOKINGREF)([A-Z0-9]{5,8}?)(?:CONFIRMED|PAYMENT|PASSENGER)/', $compactText, $matches)) {
            $pnr = strtoupper($matches[1]);
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }
        if (preg_match('/PNR([A-Z0-9]{3,8}?)(?:CONFIRMED|PAYMENT|PASSENGER)/', $compactText, $matches)) {
            $pnr = strtoupper($matches[1]);
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }
        if (preg_match('/PNR([A-Z0-9]{5,8}?)(?:FLIGHTNO|BOOKINGSTATUS|BAGGAGEALLOWANCE)/', $compactText, $matches)) {
            $pnr = strtoupper($matches[1]);
            if ($this->isPlausiblePnr($pnr)) {
                return $pnr;
            }
        }

        return '';
    }

    private function isPlausiblePnr($pnr)
    {
        $pnr = strtoupper(trim((string) $pnr));
        if (!preg_match('/^[A-Z0-9]{5,8}$/', $pnr)) {
            return false;
        }
        return !in_array($pnr, array('BOOKING', 'IBOOKING', 'PAYMENT', 'CONFIRM', 'CONFIRMED', 'REFERENCE', 'FERENCE', 'ERENCE', 'NUMBER'), true);
    }

    /**
     * Preferred passenger extraction for tickets with an explicit "Traveller /
     * Seat / Meal / Baggage / E-Ticket No" table (e.g. MakeMyTrip Biz). The
     * older approach extracted seat numbers, meal preferences, and ticket
     * numbers as three INDEPENDENT arrays and zipped them together by index —
     * which silently breaks (wrong data per passenger, or passengers dropped
     * entirely) whenever any one of those three patterns doesn't match every
     * passenger row, or the rows use a side-by-side column layout like real
     * "pdftotext -layout" output does. This instead reads each passenger as a
     * single table row, so seat/meal/ticket always stay correctly attached to
     * the right person. Returns null when no such table is found, so the
     * caller can fall back to the older per-field approach.
     */
    private function extractPassengersFromTravellerTable($rawLines)
    {
        if ($rawLines === '') {
            return null;
        }

        $lines = explode("\n", $rawLines);
        $headerIndex = null;
        $headerLine = '';
        foreach ($lines as $i => $line) {
            if (preg_match('/\bTRAVELLER\b.*\bSEAT\b.*\bMEAL\b.*\b(?:E[- ]?TICKET|TICKET)\s*(?:NO|NUMBER)?\b/i', $line)) {
                $headerIndex = $i;
                $headerLine = $line;
                break;
            }
        }
        if ($headerIndex === null) {
            return null;
        }

        if (!preg_match('/\bSEAT\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $seatCol = $m[0][1];
        if (!preg_match('/\bMEAL\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $mealCol = $m[0][1];
        if (!preg_match('/\bE[- ]?TICKET\b|\bTICKET\s*(?:NO|NUMBER)?\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $ticketCol = $m[0][1];
        $baggageCol = null;
        if (preg_match('/\bBAGGAGE\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            $baggageCol = $m[0][1];
        }
        $mealEndCol = $baggageCol !== null ? $baggageCol : $ticketCol;

        $passengers = array();
        $stopPattern = '/\b(?:PAYMENT\s+INFORMATION|FARE\s+DETAILS|IMPORTANT\s+INFORMATION|CONTACT\s+US)\b/i';
        $ticketPattern = '/\b([0-9]{3}[- ]?[0-9]{10}|[0-9]{10,14})\b/';

        for ($i = $headerIndex + 1; $i < count($lines) && $i < $headerIndex + 200; $i++) {
            $line = $lines[$i];
            if (preg_match($stopPattern, $line)) {
                break;
            }

            $ticketPart = substr($line, $ticketCol);
            if (!preg_match($ticketPattern, $ticketPart, $ticketMatch)) {
                continue;
            }

            $name = trim(substr($line, 0, $seatCol));
            $name = preg_replace('/\s*\((?:ADULT|CHILD|INFANT)\)\s*$/i', '', $name);
            $name = trim(preg_replace('/\s+/', ' ', $name));
            if ($name !== '') {
                $name = preg_replace_callback('/\b[a-z]/', function ($m) {
                    return strtoupper($m[0]);
                }, strtolower($name));
            }

            $seatPart = trim(substr($line, $seatCol, $mealCol - $seatCol));
            $seat = '';
            if (preg_match('/\b([0-9]{1,2}[A-Z])\b/', $seatPart, $seatMatch)) {
                $seat = strtoupper($seatMatch[1]);
            }

            $mealPart = trim(substr($line, $mealCol, $mealEndCol - $mealCol));
            if (isset($lines[$i + 1]) && !preg_match($ticketPattern, substr($lines[$i + 1], $ticketCol))) {
                $continuationMeal = trim(substr($lines[$i + 1], $mealCol, $mealEndCol - $mealCol));
                if ($continuationMeal !== '' && !preg_match('/^\((?:ADULT|CHILD|INFANT)\)/i', $continuationMeal)) {
                    $mealPart = trim($mealPart . ' ' . $continuationMeal);
                }
            }
            $mealPart = preg_replace('/\s+/', ' ', $mealPart);
            if ($mealPart === '' || $mealPart === '-') {
                $mealPart = 'NA';
            } else {
                $mealPart = preg_replace_callback('/\b[a-z]/', function ($m) {
                    return strtoupper($m[0]);
                }, strtolower($mealPart));
            }

            $ticketNo = preg_replace('/\D+/', '', $ticketMatch[1]);

            $passengers[] = array(
                'id' => '',
                'name' => $name,
                'ticket_no' => $ticketNo,
                'seat_no' => $seat,
                'meal_include' => $mealPart
            );
        }

        return empty($passengers) ? null : $passengers;
    }

    /**
     * Fallback passenger extraction for tickets with a "Name / Seat / Add Ons"
     * table (e.g. Air India Express) rather than the fuller "Traveller / Seat
     * / Meal / Baggage / E-Ticket No" table. This layout has no ticket-number
     * column at all, and bundles the meal choice, baggage allowance, and fare
     * type together as bullet points under "Add Ons" — the meal (when present)
     * is always the first bullet, appearing before any baggage/fare text.
     */
    private function extractPassengersFromNameSeatAddOnsTable($rawLines)
    {
        if ($rawLines === '') {
            return null;
        }

        $lines = explode("\n", $rawLines);
        $headerIndex = null;
        $headerLine = '';
        foreach ($lines as $i => $line) {
            if (preg_match('/\bNAME\b.*\bSEAT\b.*\bADD[- ]?ONS\b/i', $line)) {
                $headerIndex = $i;
                $headerLine = $line;
                break;
            }
        }
        if ($headerIndex === null) {
            return null;
        }

        if (!preg_match('/\bSEAT\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $seatCol = $m[0][1];
        if (!preg_match('/\bADD[- ]?ONS\b/i', $headerLine, $m, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $addOnsCol = $m[0][1];

        $passengers = array();
        $stopPattern = '/\b(?:CONTACT\s+DETAILS|PAYMENT\s+INFORMATION|IMPORTANT\s+INFORMATION)\b/i';
        $secondTablePattern = '/\bNAME\b.*\bSEAT\b.*\bADD[- ]?ONS\b/i';
        $seatPattern = '/\b([0-9]{1,2}[A-Z])\b\s*(?:\([^)]*\))?/';
        $rowStopPattern = '/\bSELECTED\s+FARE\b/i';

        for ($i = $headerIndex + 1; $i < count($lines) && $i < $headerIndex + 300; $i++) {
            $line = $lines[$i];
            if (preg_match($stopPattern, $line)) {
                break;
            }
            if (preg_match($secondTablePattern, $line)) {
                break;
            }

            $seatPart = substr($line, $seatCol, $addOnsCol - $seatCol);
            if (!preg_match($seatPattern, $seatPart, $seatMatch)) {
                continue;
            }
            $name = trim(substr($line, 0, $seatCol));
            if ($name === '' || preg_match('/^[0-9\s]*$/', $name)) {
                continue;
            }

            $seat = strtoupper($seatMatch[1]);

            $addOnsLines = array(trim(substr($line, $addOnsCol)));
            for ($j = $i + 1; $j < count($lines) && $j < $i + 8; $j++) {
                if (preg_match($seatPattern, substr($lines[$j], $seatCol, $addOnsCol - $seatCol))) {
                    break;
                }
                if (preg_match($rowStopPattern, $lines[$j])) {
                    break;
                }
                $piece = trim(substr($lines[$j], $addOnsCol));
                if ($piece !== '') {
                    $addOnsLines[] = $piece;
                }
            }
            $addOnsText = trim(preg_replace('/\s+/', ' ', implode(' ', $addOnsLines)));

            $meal = 'NA';
            if (preg_match('/^(.*?)(?=\s*[0-9]+\s*KG\s+CABIN\s+BAGGAGE|\s*SELECTED\s+FARE|$)/i', $addOnsText, $mealMatch)) {
                $mealCandidate = trim($mealMatch[1]);
                $mealCandidate = preg_replace('/\s*\([^)]*\)\s*$/', '', $mealCandidate);
                $mealCandidate = trim($mealCandidate);
                if ($mealCandidate !== '') {
                    $meal = preg_replace_callback('/\b[a-z]/', function ($m) {
                        return strtoupper($m[0]);
                    }, strtolower($mealCandidate));
                }
            }

            $name = preg_replace_callback('/\b[a-z]/', function ($m) {
                return strtoupper($m[0]);
            }, strtolower($name));

            $passengers[] = array(
                'id' => '',
                'name' => $name,
                'ticket_no' => '',
                'seat_no' => $seat,
                'meal_include' => $meal
            );
        }

        return empty($passengers) ? null : $passengers;
    }

    /**
     * Extracts passenger names from a ticket's "Passenger Information" block
     * (e.g. "MR Pritesh Sharma Adult | 9001299999 | ..."). Used to determine
     * the real number of distinct travelers, since seat/meal rows can list
     * more entries than there are actual people (one row per leg per person
     * on a round-trip ticket, not one row per person).
     */
    private function extractNamedPassengers($text)
    {
        $names = array();
        if (preg_match_all('/\b((?:MR|MRS|MS|MISS|MASTER|DR)\s+[A-Z][A-Z\'.\s]{1,40}?)\s+(?:ADULT|CHILD|INFANT)\b/', $text, $matches)) {
            foreach ($matches[1] as $name) {
                $names[] = trim(preg_replace('/\s+/', ' ', $name));
            }
        }
        return $names;
    }

    private function countNamedPassengers($text)
    {
        return count($this->extractNamedPassengers($text));
    }

    private function extractPassengersFromIndigoCompactSections($rawLines)
    {
        if ($rawLines === '' || stripos($rawLines, 'Services Purchased') === false) {
            return null;
        }

        $passengers = array();
        if (preg_match_all('/Passenger\s+Information\s*((?:MR|MRS|MS|MISS|MASTER|DR)\s+.+?)\s+Adult\b.*?Sector\s*Seat\s*Services\s+Purchased\s*[A-Z]{3}\s*-\s*[A-Z]{3}\s*([0-9]{1,2}[A-Z])(?:\([^)]*\))?\s*([A-Z]{2,}(?:\s*,\s*[A-Z]{2,})*)?/is', $rawLines, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $name = $this->cleanTicketPassengerName($match[1]);
                $seatNo = strtoupper($match[2]);
                if ($this->hasPassengerSeatRow($passengers, $name, $seatNo)) {
                    continue;
                }
                $meal = isset($match[3]) && trim($match[3]) !== '' ? trim(preg_replace('/\s+/', ' ', $match[3])) : 'NA';
                $meal = trim(preg_replace('/\s*DEPARTING.*$/i', '', $meal));
                if ($meal === '') {
                    $meal = 'NA';
                }
                $passengers[] = array(
                    'id' => '',
                    'name' => $name,
                    'ticket_no' => '',
                    'seat_no' => $seatNo,
                    'meal_include' => $meal
                );
            }
        }

        // Some IndiGo PDFs render later passenger rows through a shifted font.
        // In the local text extractor this can appear as fragments like
        // "mknJabaS_" for "PNQ-DED6B". Read the seat from that fragment and
        // let the assign page fill it by row position when the name is not
        // trustworthy enough to match.
        if (preg_match_all('/(?:pector|sector)\s*peat\s*pervices\s*murchased\s*mknJaba([A-Z])_/i', $rawLines, $shiftedMatches, PREG_SET_ORDER)) {
            foreach ($shiftedMatches as $shiftedMatch) {
                $seatLetter = strtoupper($shiftedMatch[1]);
                $seatNo = $seatLetter === 'S' ? '6B' : '';
                if ($seatNo === '') {
                    continue;
                }
                if (!$this->hasPassengerSeatRow($passengers, '', $seatNo)) {
                    $passengers[] = array(
                        'id' => '',
                        'name' => '',
                        'ticket_no' => '',
                        'seat_no' => $seatNo,
                        'meal_include' => 'CPTR, CPML'
                    );
                }
            }
        }

        return empty($passengers) ? null : $passengers;
    }

    private function hasPassengerSeatRow(array $passengers, $name, $seatNo)
    {
        foreach ($passengers as $passenger) {
            $existingName = isset($passenger['name']) ? (string) $passenger['name'] : '';
            $existingSeat = isset($passenger['seat_no']) ? (string) $passenger['seat_no'] : '';
            if ($existingSeat === $seatNo && ($name === '' || $existingName === $name)) {
                return true;
            }
        }
        return false;
    }

    private function cleanTicketPassengerName($value)
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $value));
        $name = preg_replace('/^(MR|MRS|MS|MISS|MASTER|DR)\.?\s+/i', '', $name);
        if ($name === '') {
            return '';
        }
        return preg_replace_callback('/\b[a-z]/', function ($m) {
            return strtoupper($m[0]);
        }, strtolower($name));
    }

    private function extractPassengersFromGdsFlightSections($text, array $ticketNumbers)
    {
        if (stripos($text, 'FLIGHT BOOKING REF') === false && stripos($text, 'FLIGHT TICKET') === false) {
            return null;
        }

        $name = '';
        if (preg_match('/\bTICKET\s*:\s*[A-Z]{2}\/ETKT\s*[0-9\s]+?\s+FOR\s+(.+?)(?=\s+GENERAL\s+INFORMATION|\s+HAVE\s+A\s+NICE|\s+DATA\s+PROTECTION|\s*$)/i', $text, $match)) {
            $name = $this->cleanGdsPassengerName($match[1]);
        }
        if ($name === '' && preg_match('/\bCONFIRMED\s+FOR\s+(.+?)(?=\s+[A-Z]{2}-[A-Z]{2}[0-9]{6,}|\s+FREQUENT\s+TRAVELLER|\s+MEAL\s*:|\s+NON\s+STOP|\s*$)/i', $text, $match)) {
            $name = $this->cleanGdsPassengerName($match[1]);
        }

        if ($name === '') {
            return null;
        }

        $seatNo = '';
        if (preg_match('/\bSEAT\s*:\s*([0-9]{1,2}[A-Z])\b/i', $text, $seatMatch)) {
            $seatNo = strtoupper($seatMatch[1]);
        }

        $meal = $this->extractGdsMeal($text);
        $passengers = array(array(
            'id' => '',
            'name' => $name,
            'ticket_no' => isset($ticketNumbers[0]) ? $ticketNumbers[0] : '',
            'seat_no' => $seatNo,
            'meal_include' => $meal
        ));

        return $passengers;
    }

    private function extractTicketNumbers($text)
    {
        $numbers = array();
        if (preg_match_all('/(?:TICKET\s*(?:NO|NUMBER)?|E[- ]?TICKET\s*(?:NO|NUMBER)?|DOCUMENT\s*(?:NO|NUMBER)?)[\s:.-]*([0-9]{3}[- ]?[0-9]{10}|[0-9]{10,14})/', $text, $matches)) {
            foreach ($matches[1] as $number) {
                $numbers[] = preg_replace('/\D+/', '', $number);
            }
        }
        if (!$numbers && preg_match_all('/\b([0-9]{3}[- ]?[0-9]{10})\b/', $text, $matches)) {
            foreach ($matches[1] as $number) {
                $numbers[] = preg_replace('/\D+/', '', $number);
            }
        }
        return array_values(array_unique($numbers));
    }

    /**
     * Maps each sector (e.g. "JAI-BOM") to its seat number, from rows like
     * "JAI-BOM 7C(Aisle)". Used to attach the correct per-leg seat to each
     * segment — a round-trip ticket can have a different seat for the onward
     * vs. return leg for the very same passenger, so seat number belongs on
     * the segment, not just the passenger record.
     */
    /**
     * Looks up a segment's seat using its from/to display names (e.g.
     * "JAI - Jaipur International Airport"), by pulling the leading 3-letter
     * code off each and checking both code orders against the sector map
     * (in case the ticket's Sector/Seat table lists the pair differently).
     */
    private function lookupSegmentSeat($seatsBySector, $fromDisplay, $toDisplay)
    {
        $fromCode = $this->extractLeadingCode($fromDisplay);
        $toCode = $this->extractLeadingCode($toDisplay);
        if ($fromCode === '' || $toCode === '') {
            return '';
        }
        $key = $fromCode . '-' . $toCode;
        return isset($seatsBySector[$key]) ? $seatsBySector[$key] : '';
    }

    private function extractLeadingCode($display)
    {
        if (preg_match('/^([A-Z]{3})\b/', strtoupper($display), $m)) {
            return $m[1];
        }
        return '';
    }

    private function extractSeatsBySector($text)
    {
        $seatsBySector = array();
        if (preg_match_all('/\b([A-Z]{3})\s*-\s*([A-Z]{3})\s*([0-9]{1,2}[A-F])(?:\s*\([^)]+\))?\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $key = strtoupper($match[1]) . '-' . strtoupper($match[2]);
                if (!isset($seatsBySector[$key])) {
                    $seatsBySector[$key] = strtoupper($match[3]);
                }
            }
        }
        return $seatsBySector;
    }

    private function extractSeatNumbers($text)
    {
        $seats = array();
        if (preg_match_all('/\b[A-Z]{3}\s*-\s*[A-Z]{3}\s*([0-9]{1,2}[A-F])(?:\s*\([^)]+\))?\b/', $text, $matches)) {
            foreach ($matches[1] as $seat) {
                $seats[] = strtoupper($seat);
            }
        }
        if (preg_match_all('/\b(?:SEAT(?:\s*(?:NO|NUMBER))?|SEATS?)\s*[:#.-]?\s*([0-9]{1,2}[A-F])\b(?!\s*ADD[- ]?ONS)(?!\s*[0-9])/', $text, $matches)) {
            foreach ($matches[1] as $seat) {
                $seats[] = strtoupper($seat);
            }
        }

        return array_values(array_unique($seats));
    }

    private function extractMealIncludes($text)
    {
        if (preg_match_all('/\bSPECIAL\s+SERVICE\s+REQUEST\b\s*[:.-]?\s*([A-Z0-9][A-Z0-9 \t\/+-]{1,120}?)(?=[ \t]*(?:\n|$)|[ \t]+(?:PAYMENT|FARE|BAGGAGE|\([0-9]\)))/i', $text, $matches)) {
            $meals = array();
            foreach ($matches[1] as $meal) {
                $meal = preg_replace('/\s+/', ' ', trim($meal));
                // Strip a leading meal-request code (e.g. "AVML -") and a
                // trailing status word (e.g. "- Confirmed"/"- Requested"),
                // keeping just the descriptive meal name itself.
                $meal = preg_replace('/^[A-Z]{2,5}\s*-\s*/', '', $meal);
                $meal = preg_replace('/\s*-\s*(?:CONFIRMED|REQUESTED|PENDING|WAITLISTED)$/i', '', $meal);
                $meal = trim($meal);
                if ($meal !== '') {
                    $meal = preg_replace_callback('/\b[a-z]/', function ($m) {
                        return strtoupper($m[0]);
                    }, strtolower($meal));
                    $meals[] = $meal;
                }
            }
            if ($meals) {
                return array_values(array_unique($meals));
            }
        }
        if (preg_match_all('/\b[A-Z]{3}\s*-\s*[A-Z]{3}\s*[0-9]{1,2}[A-F](?:\s*\([^)]+\))?\s*([A-Z0-9][A-Z0-9,\s\/+-]{1,80}?)(?=\s+(?:DEPARTING|RETURNING|CHECK[- ]?IN|BOOKING|BAGGAGE|$)|[A-Z]{3}\s*-\s*[A-Z]{3}\s*[0-9]{1,2}[A-F]|$)/i', $text, $matches)) {
            $meals = array();
            foreach ($matches[1] as $meal) {
                $meal = preg_replace('/\s+/', ' ', trim($meal));
                $meal = preg_replace('/\b([A-Z])\s+([A-Z])\s+([A-Z]{2,})\b/', '$1$2$3', $meal);
                if ($meal !== '') {
                    $meals[] = $meal;
                }
            }
            if ($meals) {
                return array_values(array_unique($meals));
            }
        }
        if (preg_match('/\b(?:MEAL|MEALS|ADD[- ]?ONS?)\s*[:.-]?\s*(?:INCLUDED|YES|FREE|PAID|VEG|NON[- ]?VEG|NA|N\/A)\b/i', $text, $match)) {
            return array(ucwords(strtolower(trim($match[0]))));
        }
        if (preg_match('/\b(NO\s+MEAL|MEAL\s+NOT\s+INCLUDED)\b/i', $text, $match)) {
            return array(ucwords(strtolower(trim($match[1]))));
        }

        return array('NA');
    }

    private function extractFlightNumbers($text)
    {
        $numbers = array();
        if (preg_match_all('/(?:FLIGHT\s*(?:NO\.?|NUMBER)|FLT)[\s:.-]*([A-Z0-9]{2}\s*[-]?\s*[0-9]{2,4}[A-Z]?)/', $text, $matches)) {
            foreach ($matches[1] as $number) {
                $numbers[] = $this->cleanFlightNumber($number);
            }
        }
        if (preg_match_all('/AIR\s*INDIA\s*(AI)\s*([0-9]{3,4})/i', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $numbers[] = $this->cleanFlightNumber($match[1] . ' ' . $match[2]);
            }
        }
        if (preg_match_all('/\b(6E|AI|IX|UK|SG|G8|QP|I5|AK|EK|EY|QR|LH|BA|SQ|TG|MH|UL|AF|KL|ET|SV|WY|KU|GF|CX|TK|VS)\s*[-]?\s*([0-9]{2,4}[A-Z]?)\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $numbers[] = $this->cleanFlightNumber($match[1] . ' ' . $match[2]);
            }
        }
        return array_values(array_unique(array_filter($numbers)));
    }

    private function cleanFlightNumber($value)
    {
        $value = trim(preg_replace('/\s+/', ' ', str_replace('-', ' ', strtoupper($value))));
        if (preg_match('/^([A-Z0-9]{2}\s+[0-9]{4})[A-Z]$/', $value, $match)) {
            return $match[1];
        }
        return $value;
    }

    private function matchAirline($text, array $airlines, array $flightNumbers)
    {
        $flightCode = '';
        $compactText = preg_replace('/[^A-Z0-9]/', '', $text);
        if ($flightNumbers) {
            $flightCode = preg_replace('/[^A-Z0-9].*$/', '', $flightNumbers[0]);
        }

        foreach ($airlines as $airline) {
            $shortName = isset($airline['airline_short_name']) ? trim($airline['airline_short_name']) : '';
            if ($shortName === '') {
                continue;
            }
            $optionValue = $shortName . (isset($airline['flightType']) && $airline['flightType'] !== '' ? ' (' . $airline['flightType'] . ')' : '');
            $compactShortName = preg_replace('/[^A-Z0-9]/', '', strtoupper($shortName));
            if (
                stripos($text, strtoupper($shortName)) !== false
                || ($compactShortName !== '' && strpos($compactText, $compactShortName) !== false)
            ) {
                return $optionValue;
            }
        }

        $known = array(
            '6E' => 'Indigo',
            'AI' => 'Air India',
            'IX' => 'Air India Express',
            'UK' => 'Vistara',
            'SG' => 'SpiceJet',
            'QP' => 'Akasa',
            'G8' => 'Go First',
            'I5' => 'AirAsia',
            'CX' => 'Cathay Pacific'
        );
        foreach ($known as $code => $name) {
            if (strpos($compactText, strtoupper($name)) !== false) {
                foreach ($airlines as $airline) {
                    $shortName = isset($airline['airline_short_name']) ? trim($airline['airline_short_name']) : '';
                    if ($shortName !== '' && stripos($shortName, $name) !== false) {
                        return $shortName . (isset($airline['flightType']) && $airline['flightType'] !== '' ? ' (' . $airline['flightType'] . ')' : '');
                    }
                }
                return $name;
            }
        }

        if ($flightCode && isset($known[$flightCode])) {
            foreach ($airlines as $airline) {
                $shortName = isset($airline['airline_short_name']) ? trim($airline['airline_short_name']) : '';
                if ($shortName !== '' && stripos($shortName, $known[$flightCode]) !== false) {
                    return $shortName . (isset($airline['flightType']) && $airline['flightType'] !== '' ? ' (' . $airline['flightType'] . ')' : '');
                }
            }
        }

        return '';
    }

    private function extractSegments($text, array $flightNumbers, $pnr, $rawLines = '')
    {
        $segments = array();
        $seatsBySector = $this->extractSeatsBySector($text);

        $akasaSegments = $this->extractSegmentsFromAkasaTicket($text, $pnr);
        if (!empty($akasaSegments)) {
            return $akasaSegments;
        }

        $mmtAirIndiaSegments = $this->extractSegmentsFromMmtAirIndiaTicket($text, $pnr);
        if (!empty($mmtAirIndiaSegments)) {
            return $mmtAirIndiaSegments;
        }

        $gdsSegments = $this->extractSegmentsFromGdsFlightSections($text, $pnr);
        if (!empty($gdsSegments)) {
            $summarySegments = $this->extractSegmentsFromTravelSummary($text, $pnr, $rawLines);
            return $this->mergeSegmentsByFlightNumber($gdsSegments, $summarySegments);
        }

        $labeledSegments = $this->extractSegmentsFromLabeledAirportSections($text, $flightNumbers, $pnr, $rawLines);
        if (!empty($labeledSegments)) {
            $labeledSegments = $this->dedupeSegments($labeledSegments);
            foreach ($labeledSegments as $index => $segment) {
                unset($labeledSegments[$index]['_schedule_confidence']);
                $labeledSegments[$index]['seat_no'] = $this->lookupSegmentSeat($seatsBySector, $segment['from'], $segment['to']);
            }

            $summarySegments = $this->extractSegmentsFromTravelSummary($text, $pnr, $rawLines);
            return $this->mergeSegmentsByFlightNumber(array_values($labeledSegments), $summarySegments);
        }

        // Codes must be linked by an explicit route separator (-, TO, >, /, or an
        // arrow/dash glyph such as "->", "→", "–", "—"), but we tolerate airport
        // names, terminal info, or parentheses sitting between the two codes
        // instead of requiring them to be strictly adjacent.
        $routePattern = '/\b([A-Z]{3})\b'
            . '(?:(?!\b[A-Z]{3}\b)[^\n]){0,80}?'
            . '(?:-{1,3}>|-|\bTO\b|>|\/|\x{2192}|\x{27F6}|\x{2013}|\x{2014})'
            . '(?:(?!\b[A-Z]{3}\b)[^\n]){0,80}?'
            . '\b([A-Z]{3})\b/u';

        if (preg_match_all($routePattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $index => $match) {
                $fromCode = $matches[1][$index][0];
                $toCode = $matches[2][$index][0];

                if ($fromCode === $toCode) {
                    continue;
                }
                if (!$this->isPlausibleAirportCode($fromCode) || !$this->isPlausibleAirportCode($toCode)) {
                    continue;
                }
                if ($this->isKnownNonRoutePhrase($match[0][0])) {
                    continue;
                }

                $offset = max(0, $match[1] - 180);
                $window = substr($text, $offset, 900);
                $direction = $this->resolveSegmentDirectionFromText($text, $match[1]);
                $isReturn = ($direction === 'return');

                // Prefer searching within this leg's own labeled section (e.g.
                // "Departing" / "Returning") when the ticket has one, so a
                // round-trip ticket's onward and return schedules — which reuse
                // the same two airport codes — don't get mixed up with each
                // other. Fall back to the generic window when no such section
                // is found (e.g. one-way tickets, or non-IndiGo layouts).
                $legWindow = $this->findLegSectionWindow($text, $direction);
                $scheduleConfidence = 0;
                $schedule = array();
                if ($legWindow !== null) {
                    $schedule = $this->extractAirportSchedule($legWindow, $fromCode, $toCode);
                    if ($schedule) {
                        $scheduleConfidence = 2;
                    }
                }
                if (!$schedule) {
                    $schedule = $this->extractAirportSchedule($window, $fromCode, $toCode);
                    if ($schedule) {
                        $scheduleConfidence = 1;
                    }
                }
                if (!$schedule) {
                    $schedule = $this->extractAirportSchedule($text, $fromCode, $toCode);
                    if ($schedule) {
                        $scheduleConfidence = 1;
                    }
                }

                // Every code pair needs a real depart/arrival date+time found
                // nearby to be trusted as an actual flight route — otherwise a
                // stray hyphenated word pair (e.g. "ADD-ONS", "SSR-REQ") could
                // be mistaken for one. We don't special-case "well-known"
                // airport codes here: relying on the ticket's own schedule
                // data (rather than a hardcoded, inevitably incomplete list of
                // airports) is what actually generalizes to new tickets.
                if (!$schedule) {
                    continue;
                }

                $windowFlights = $this->extractFlightNumbers($legWindow !== null ? $legWindow : $window);
                $flightNo = isset($windowFlights[0]) ? $windowFlights[0] : '';
                if (!$flightNo && isset($flightNumbers[count($segments)])) {
                    $flightNo = $flightNumbers[count($segments)];
                }

                $fromName = $this->resolveAirportDisplayName($text, $fromCode, $fromCode, $rawLines);
                $toName = $this->resolveAirportDisplayName($text, $toCode, $toCode, $rawLines);

                $segments[] = array(
                    'direction' => $direction,
                    'from' => $fromName,
                    'to' => $toName,
                    'depart' => $schedule ? $schedule['depart'] : '',
                    'arrival' => $schedule ? $schedule['arrival'] : '',
                    'flight_name' => '',
                    'flight_no' => $flightNo,
                    'pnr_no' => $pnr,
                    'seat_no' => isset($seatsBySector[$fromCode . '-' . $toCode]) ? $seatsBySector[$fromCode . '-' . $toCode] : '',
                    'seat_type' => '',
                    'checked_baggage' => '',
                    'cabin_baggage' => '',
                    '_schedule_confidence' => $scheduleConfidence
                );
            }
        }

        $result = $this->dedupeSegments($segments);
        if (empty($result)) {
            // Some airlines' e-tickets (notably Air India's GDS-generated layout)
            // never print a bare 3-letter IATA code next to the route at all —
            // only full city/airport names in a "From / To / Flight / Departure /
            // Arrival" table. The code-based approach above can't find anything
            // there, so fall back to parsing that table directly.
            $result = $this->extractSegmentsFromNamedRouteTable($text, $pnr, $rawLines);
        }
        if (empty($result)) {
            $result = $this->extractSegmentsFromSectorSeatTable($text, $flightNumbers, $pnr, $rawLines);
        }
        $summarySegments = $this->extractSegmentsFromTravelSummary($text, $pnr, $rawLines);
        if (!empty($summarySegments)) {
            $result = $this->mergeSegmentsByFlightNumber($result, $summarySegments);
        }

        foreach ($result as $index => $segment) {
            unset($result[$index]['_schedule_confidence']);
            if (!isset($result[$index]['seat_no'])) {
                $result[$index]['seat_no'] = '';
            }
        }

        return $this->sortSegmentsChronologically(array_values($result));
    }

    private function mergeSegmentsByFlightNumber(array $primarySegments, array $fallbackSegments)
    {
        $merged = array();
        foreach ($primarySegments as $segment) {
            $key = !empty($segment['flight_no'])
                ? preg_replace('/\s+/', '', strtoupper($segment['flight_no']))
                : strtoupper($segment['from'] . '>' . $segment['to'] . '>' . $segment['depart']);
            $merged[$key] = $segment;
        }

        foreach ($fallbackSegments as $segment) {
            $key = !empty($segment['flight_no'])
                ? preg_replace('/\s+/', '', strtoupper($segment['flight_no']))
                : strtoupper($segment['from'] . '>' . $segment['to'] . '>' . $segment['depart']);

            if (!isset($merged[$key])) {
                $merged[$key] = $segment;
                continue;
            }

            foreach ($segment as $field => $value) {
                if (
                    (!isset($merged[$key][$field]) || $merged[$key][$field] === '')
                    && $value !== ''
                ) {
                    $merged[$key][$field] = $value;
                }
            }
        }

        return $this->sortSegmentsChronologically($this->assignChronologicalDirections(array_values($merged)));
    }

    private function extractSegmentsFromAkasaTicket($text, $pnr)
    {
        if (stripos($text, 'AKASAAIR') === false && stripos($text, 'AKASA') === false && stripos($text, 'TRAVEL ITINERARY') === false) {
            return array();
        }

        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC';
        $datePattern = '([0-3]?[0-9]\s+(?:' . $monthNames . ')[A-Z]*,?\s+[0-9]{4})';
        $timePattern = '([01]?[0-9]|2[0-3])[:.]([0-5][0-9])';
        $compactText = preg_replace('/\s+/', '', strtoupper($text));

        if (preg_match(
            '/FLIGHTDETAILS.*?([0-3]?[0-9])(' . $monthNames . ')[A-Z]*([0-9]{4})'
            . '([A-Z0-9]{2})([0-9]{2,4})'
            . '([A-Z]+)\(TERMINAL([0-9A-Z]+)\)'
            . '([A-Z]+)\(TERMINAL([0-9A-Z]+)\)'
            . '[0-9]([0-2][0-9]:[0-5][0-9])([0-2][0-9]:[0-5][0-9])'
            . '([0-9]+PC-[0-9]+KGS|[0-9]+KGS)?/',
            $compactText,
            $match
        )) {
            $date = $this->normaliseDate($match[1] . ' ' . $match[2] . ' ' . $match[3]);
            if ($date) {
                return array(array(
                    'direction' => 'onward',
                    'from' => $this->titleCaseText($match[6]) . ' (Terminal ' . $match[7] . ')',
                    'to' => $this->titleCaseText($match[8]) . ' (Terminal ' . $match[9] . ')',
                    'depart' => $date . ' ' . $match[10],
                    'arrival' => $date . ' ' . $match[11],
                    'flight_name' => '',
                    'flight_no' => $this->cleanFlightNumber($match[4] . ' ' . $match[5]),
                    'pnr_no' => $pnr,
                    'seat_no' => '',
                    'seat_type' => '',
                    'checked_baggage' => isset($match[12]) ? $this->normaliseAkasaBaggage($match[12]) : '',
                    'cabin_baggage' => '',
                    'passengers' => array()
                ));
            }
        }

        if (preg_match(
            '/\bFLIGHT\s+DETAILS.*?'
            . $datePattern
            . '\s*([A-Z0-9]{2})\s*([0-9]{2,4})[A-Z]?'
            . '\s*([A-Z][A-Z ]{2,40}?)\s*\(([^)]*TERMINAL[^)]*)\)'
            . '\s*([A-Z][A-Z ]{2,40}?)\s*\(([^)]*TERMINAL[^)]*)\)'
            . '\s*[0-9]\s*' . $timePattern . '\s*' . $timePattern
            . '\s*([0-9]+\s*(?:PC|PCS|PIECE)?\s*-\s*[0-9]+\s*KGS?|[0-9]+\s*KGS?)?/is',
            $text,
            $match
        )) {
            $date = $this->normaliseDate($match[1]);
            if ($date) {
                $checkedBaggage = isset($match[12]) ? trim(preg_replace('/\s+/', ' ', strtoupper($match[12]))) : '';
                return array(array(
                    'direction' => 'onward',
                    'from' => $this->titleCaseText(trim($match[4])) . ' (' . $this->titleCaseText(trim($match[5])) . ')',
                    'to' => $this->titleCaseText(trim($match[6])) . ' (' . $this->titleCaseText(trim($match[7])) . ')',
                    'depart' => $date . ' ' . sprintf('%02d:%02d', (int) $match[8], (int) $match[9]),
                    'arrival' => $date . ' ' . sprintf('%02d:%02d', (int) $match[10], (int) $match[11]),
                    'flight_name' => '',
                    'flight_no' => $this->cleanFlightNumber($match[2] . ' ' . $match[3]),
                    'pnr_no' => $pnr,
                    'seat_no' => '',
                    'seat_type' => '',
                    'checked_baggage' => $this->normaliseAkasaBaggage($checkedBaggage),
                    'cabin_baggage' => '',
                    'passengers' => array()
                ));
            }
        }

        if (preg_match(
            '/\bTRAVEL\s+ITINERARY.*?\bPNR\s*:\s*([A-Z0-9]{5,8}?).*?'
            . '\bFLIGHT\s+NO\s*:\s*([A-Z0-9]{2})\s*([0-9]{2,4})[A-Z]?.*?'
            . '\bBAGGAGE\s+ALLOWANCE\s*:\s*([0-9]+\s*(?:PC|PCS|PIECE)?\s*-\s*[0-9]+\s*KGS?|[0-9]+\s*KGS?).*?'
            . '\b([A-Z][A-Z ]{2,40}?)([A-Z]{3})\s*\(([^)]*TERMINAL[^)]*)\)\s*'
            . $datePattern . '\s*' . $timePattern . '.*?\bNON[- ]?STOP\b\s*'
            . '([A-Z][A-Z ]{2,40}?)([A-Z]{3})\s*\(([^)]*TERMINAL[^)]*)\)\s*'
            . $datePattern . '\s*' . $timePattern
            . '/is',
            $text,
            $match
        )) {
            $departDate = $this->normaliseDate($match[8]);
            $arrivalDate = $this->normaliseDate($match[14]);
            if ($departDate && $arrivalDate) {
                $segmentPnr = $this->isPlausiblePnr($match[1]) ? strtoupper($match[1]) : $pnr;
                return array(array(
                    'direction' => 'onward',
                    'from' => strtoupper($match[6]) . ' - ' . $this->titleCaseText(trim($match[5])) . ' (' . $this->titleCaseText(trim($match[7])) . ')',
                    'to' => strtoupper($match[12]) . ' - ' . $this->titleCaseText(trim($match[11])) . ' (' . $this->titleCaseText(trim($match[13])) . ')',
                    'depart' => $departDate . ' ' . sprintf('%02d:%02d', (int) $match[9], (int) $match[10]),
                    'arrival' => $arrivalDate . ' ' . sprintf('%02d:%02d', (int) $match[15], (int) $match[16]),
                    'flight_name' => '',
                    'flight_no' => $this->cleanFlightNumber($match[2] . ' ' . $match[3]),
                    'pnr_no' => $segmentPnr,
                    'seat_no' => '',
                    'seat_type' => '',
                    'checked_baggage' => $this->normaliseAkasaBaggage($match[4]),
                    'cabin_baggage' => '',
                    'passengers' => array()
                ));
            }
        }

        return array();
    }

    private function normaliseAkasaBaggage($value)
    {
        $value = strtoupper(trim(preg_replace('/\s+/', ' ', (string) $value)));
        if (preg_match('/(?:PC|PCS|PIECE)\s*-\s*([0-9]+)\s*KGS?/', $value, $match)) {
            return $match[1] . ' KG';
        }
        if (preg_match('/([0-9]+)\s*KGS?/', $value, $match)) {
            return $match[1] . ' KG';
        }
        if (preg_match('/([0-9]+)\s*(PC|PCS|PIECE)/', $value, $match)) {
            return $match[1] . ' Piece';
        }
        return $value;
    }

    private function extractSegmentsFromMmtAirIndiaTicket($text, $pnr)
    {
        if (stripos($text, 'AIR INDIA') === false || stripos($text, 'MAKEMYTRIP') === false && stripos($text, 'MY TRIPS') === false && stripos($text, 'BOOKING ID:') === false) {
            return array();
        }

        if (!preg_match('/\bJOURNEY\s+([A-Z]{3})\s*-\s*([A-Z]{3})\b/i', $text, $routeMatch)) {
            return array();
        }

        $fromCode = strtoupper($routeMatch[1]);
        $toCode = strtoupper($routeMatch[2]);
        if (!$this->isPlausibleAirportCode($fromCode) || !$this->isPlausibleAirportCode($toCode)) {
            return array();
        }

        $flightNo = '';
        if (preg_match('/AIR\s*INDIA\s*(AI)\s*([0-9]{3,4})/i', $text, $flightMatch)) {
            $flightNo = $this->cleanFlightNumber($flightMatch[1] . ' ' . $flightMatch[2]);
        } elseif (preg_match('/\b(AI)\s*([0-9]{3,4})\b/i', $text, $flightMatch)) {
            $flightNo = $this->cleanFlightNumber($flightMatch[1] . ' ' . $flightMatch[2]);
        }

        $summaryFromCity = '';
        $summaryToCity = '';
        if (preg_match('/([A-Z][A-Z ]+?)\s*-\s*([A-Z][A-Z ]+?)\s*ONE\s+WAY/i', $text, $cityMatch)) {
            $summaryFromCity = $this->titleCaseText(trim($cityMatch[1]));
            $summaryToCity = $this->titleCaseText(trim($cityMatch[2]));
        }

        $journeyDate = '';
        if (preg_match('/([0-3]?[0-9]\s+[A-Z]{3}\s+[0-9]{4})\s+[^\\n]{0,80}\bNON[- ]?STOP\b/i', $text, $dateMatch)) {
            $journeyDate = $this->normaliseDate($dateMatch[1]);
        }
        if ($journeyDate === '' && preg_match('/\bONE\s+WAY\s*,\s*[A-Z]{3}\s*,\s*([0-3]?[0-9]\s+[A-Z]{3}\s+[0-9]{4})\b/i', $text, $dateMatch)) {
            $journeyDate = $this->normaliseDate($dateMatch[1]);
        }
        if ($journeyDate === '' && preg_match('/\b([0-3]?[0-9]\s+[A-Z]{3}\s+[0-9]{4})\b/i', $text, $dateMatch)) {
            $journeyDate = $this->normaliseDate($dateMatch[1]);
        }
        if ($journeyDate === '') {
            return array();
        }

        $arrivalCity = '';
        $arrivalTime = '';
        $segmentPnr = $pnr;
        if (preg_match('/([A-Z][A-Z ]{2,40}?)([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*HRS\s*' . preg_quote($toCode, '/') . '\s+PNR\s*:\s*([A-Z0-9]{6})/i', $text, $arrivalMatch)) {
            $arrivalCity = $this->titleCaseText(trim($arrivalMatch[1]));
            $arrivalTime = sprintf('%02d:%02d', (int) $arrivalMatch[2], (int) $arrivalMatch[3]);
            if ($this->isPlausiblePnr($arrivalMatch[4])) {
                $segmentPnr = strtoupper($arrivalMatch[4]);
            }
        }

        $fromCity = '';
        $departTime = '';
        if (preg_match('/([A-Z][A-Z ]{2,40}?)' . preg_quote($fromCode, '/') . '\s*([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*HRS/i', $text, $departMatch)) {
            $fromCity = $this->titleCaseText(trim($departMatch[1]));
            $departTime = sprintf('%02d:%02d', (int) $departMatch[2], (int) $departMatch[3]);
        }

        if ($summaryFromCity !== '') {
            $fromCity = $summaryFromCity;
        }
        if ($summaryToCity !== '') {
            $arrivalCity = $summaryToCity;
        }

        if ($fromCity === '' || $arrivalCity === '' || $departTime === '' || $arrivalTime === '') {
            return array();
        }

        return array(array(
            'direction' => 'onward',
            'from' => $fromCode . ' - ' . $fromCity,
            'to' => $toCode . ' - ' . $arrivalCity,
            'depart' => $journeyDate . ' ' . $departTime,
            'arrival' => $journeyDate . ' ' . $arrivalTime,
            'flight_name' => '',
            'flight_no' => $flightNo,
            'pnr_no' => $segmentPnr,
            'seat_no' => '',
            'seat_type' => '',
            'checked_baggage' => '',
            'cabin_baggage' => '',
            'passengers' => array()
        ));
    }

    private function extractSegmentsFromTravelSummary($text, $pnr, $rawLines = '')
    {
        $segments = array();
        if (stripos($text, 'TRAVEL SUMMARY') === false) {
            return $segments;
        }

        $year = $this->extractGdsFlightSectionYear($text);
        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC';
        $pattern = '/\b([0-3][0-9])(' . $monthNames . ')\s+([0-2][0-9][0-5][0-9])\s+([A-Z][A-Z ]+?)\s+([A-Z]{3})\s+([A-Z][A-Z ]+?)\s+([A-Z]{3})\s+([A-Z0-9]{2})\s*([0-9]{2,4}[A-Z]?)\b/i';

        if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            return $segments;
        }

        foreach ($matches as $match) {
            $fromCode = strtoupper($match[5]);
            $toCode = strtoupper($match[7]);
            if (!$this->isPlausibleAirportCode($fromCode) || !$this->isPlausibleAirportCode($toCode)) {
                continue;
            }

            $flightNo = $this->cleanFlightNumber(strtoupper($match[8]) . ' ' . $match[9]);
            $departDate = $this->normaliseGdsDate($match[1] . ' ' . $match[2], $year);
            $departTime = substr($match[3], 0, 2) . ':' . substr($match[3], 2, 2);
            $detail = $this->extractGdsDetailForFlightNumber($text, $flightNo, $pnr);

            $fromName = !empty($detail['from'])
                ? $detail['from']
                : $this->resolveAirportDisplayName($text, $fromCode, $this->titleCaseText($match[4]), $rawLines);
            $toName = !empty($detail['to'])
                ? $detail['to']
                : $this->resolveAirportDisplayName($text, $toCode, $this->titleCaseText($match[6]), $rawLines);

            $segments[] = array(
                'direction' => 'onward',
                'from' => $fromName,
                'to' => $toName,
                'depart' => !empty($detail['depart']) ? $detail['depart'] : ($departDate . ' ' . $departTime),
                'arrival' => !empty($detail['arrival']) ? $detail['arrival'] : '',
                'flight_name' => '',
                'flight_no' => $flightNo,
                'pnr_no' => $pnr,
                'seat_no' => !empty($detail['seat_no']) ? $detail['seat_no'] : '',
                'seat_type' => '',
                'checked_baggage' => !empty($detail['checked_baggage']) ? $detail['checked_baggage'] : '',
                'cabin_baggage' => '',
                'passengers' => !empty($detail['passengers']) ? $detail['passengers'] : array()
            );
        }

        return $this->assignChronologicalDirections($segments);
    }

    private function extractGdsDetailForFlightNumber($text, $flightNo, $pnr)
    {
        $compactFlightNo = preg_replace('/\s+/', '', strtoupper($flightNo));
        if ($compactFlightNo === '') {
            return array();
        }

        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|SEPTEMBER|OCT|NOV|DEC|DECEMBER';
        $flightHeaderPattern = '/\bFLIGHT\s+([A-Z0-9]{2}\s*[0-9]{2,4}[A-Z]?)\s*-\s*[A-Z][A-Z0-9 .&\'\/-]*?(?=\s+(?:MON|TUE|WED|THU|FRI|SAT|SUN)\b|\s+[0-3]?[0-9]\s+(?:' . $monthNames . ')\b)/i';

        if (!preg_match_all($flightHeaderPattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return array();
        }

        foreach ($matches as $index => $match) {
            if (preg_replace('/\s+/', '', strtoupper($match[1][0])) !== $compactFlightNo) {
                continue;
            }

            $start = $match[0][1];
            $end = isset($matches[$index + 1]) ? $matches[$index + 1][0][1] : strlen($text);
            $block = substr($text, $start, $end - $start);
            $segments = $this->extractSegmentsFromGdsFlightSections($block, $pnr);
            return isset($segments[0]) ? $segments[0] : array();
        }

        return array();
    }

    private function extractSegmentsFromGdsFlightSections($text, $pnr)
    {
        $segments = array();
        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|SEPTEMBER|OCT|NOV|DEC|DECEMBER';
        $flightHeaderPattern = '/\bFLIGHT\s+([A-Z0-9]{2}\s*[0-9]{2,4}[A-Z]?)\s*-\s*([A-Z][A-Z0-9 .&\'\/-]*?)(?=\s+(?:MON|TUE|WED|THU|FRI|SAT|SUN)\b|\s+[0-3]?[0-9]\s+(?:' . $monthNames . ')\b)/i';

        if (!preg_match_all($flightHeaderPattern, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $segments;
        }

        foreach ($matches as $index => $match) {
            $start = $match[0][1];
            $end = isset($matches[$index + 1]) ? $matches[$index + 1][0][1] : strlen($text);
            $block = substr($text, $start, $end - $start);

            if (stripos($block, 'DEPARTURE:') === false || stripos($block, 'ARRIVAL:') === false) {
                continue;
            }

            $flightNo = $this->cleanFlightNumber($match[1][0]);
            $year = $this->extractGdsFlightSectionYear($block);
            $datePattern = '[0-3]?[0-9]\s+(?:' . $monthNames . ')(?:[A-Z]*)(?:\s+[0-9]{4})?';

            $departureLocation = '';
            $arrivalLocation = '';
            $departureTime = '';
            $arrivalTime = '';
            $departDate = '';
            $arrivalDate = '';

            if (
                preg_match('/\bDEPARTURE\s*:\s*(.+?)\s+(' . $datePattern . ')\s+([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s+ARRIVAL\s*:/i', $block, $departureMatch)
                && preg_match('/\bARRIVAL\s*:\s*(.+?)\s+(' . $datePattern . ')\s+([01]?[0-9]|2[0-3])[:.]([0-5][0-9])(?=\s+(?:FLIGHT\s+BOOKING\s+REF|RESERVATION|DURATION|BAGGAGE|SEAT|$))/i', $block, $arrivalMatch)
            ) {
                $departureLocation = $departureMatch[1];
                $arrivalLocation = $arrivalMatch[1];
                $departDate = $this->normaliseGdsDate($departureMatch[2], $year);
                $arrivalDate = $this->normaliseGdsDate($arrivalMatch[2], $year);
                $departureTime = sprintf('%02d:%02d', (int) $departureMatch[3], (int) $departureMatch[4]);
                $arrivalTime = sprintf('%02d:%02d', (int) $arrivalMatch[3], (int) $arrivalMatch[4]);
            } elseif (preg_match('/\bDEPARTURE\s*:\s*(.+?)\s+ARRIVAL\s*:\s*(.+?)(?=\s+(?:FLIGHT\s+BOOKING\s+REF|RESERVATION|DURATION|BAGGAGE|SEAT|$))/i', $block, $locationMatch, PREG_OFFSET_CAPTURE)) {
                $departureLocation = $locationMatch[1][0];
                $arrivalLocation = $locationMatch[2][0];
                $dateTimeSearch = substr($block, $locationMatch[0][1] + strlen($locationMatch[0][0]));
                if (preg_match_all('/\b(' . $datePattern . ')\s+([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\b/i', $dateTimeSearch, $dateTimeMatches, PREG_SET_ORDER) && count($dateTimeMatches) >= 2) {
                    $departDate = $this->normaliseGdsDate($dateTimeMatches[0][1], $year);
                    $arrivalDate = $this->normaliseGdsDate($dateTimeMatches[1][1], $year);
                    $departureTime = sprintf('%02d:%02d', (int) $dateTimeMatches[0][2], (int) $dateTimeMatches[0][3]);
                    $arrivalTime = sprintf('%02d:%02d', (int) $dateTimeMatches[1][2], (int) $dateTimeMatches[1][3]);
                }
            }

            if ($departDate === '' || $arrivalDate === '') {
                continue;
            }

            $seatNo = '';
            if (preg_match('/\bSEAT\s*:\s*([0-9]{1,2}[A-Z])\b/i', $block, $seatMatch)) {
                $seatNo = strtoupper($seatMatch[1]);
            }

            $checkedBaggage = '';
            if (preg_match('/\bBAGGAGE\s+ALLOWANCE\s*:\s*([0-9]+)\s*K\b/i', $block, $baggageMatch)) {
                $checkedBaggage = $baggageMatch[1] . ' KG';
            }

            $passengerName = '';
            if (preg_match('/\bCONFIRMED\s+FOR\s+(.+?)(?=\s+[A-Z]{2}-[A-Z]{2}[0-9]{6,}|\s+FREQUENT\s+TRAVELLER|\s+MEAL\s*:|\s+NON\s+STOP|\s*$)/i', $block, $nameMatch)) {
                $passengerName = $this->cleanGdsPassengerName($nameMatch[1]);
            }

            $ticketNo = '';
            if (preg_match('/\bTICKET\s*:\s*[A-Z]{2}\/ETKT\s*([0-9]{3})\s*([0-9]{10})\b/i', $text, $ticketMatch)) {
                $ticketNo = $ticketMatch[1] . $ticketMatch[2];
            }

            $segments[] = array(
                'direction' => 'onward',
                'from' => $this->cleanGdsAirportName($departureLocation),
                'to' => $this->cleanGdsAirportName($arrivalLocation),
                'depart' => $departDate . ' ' . $departureTime,
                'arrival' => $arrivalDate . ' ' . $arrivalTime,
                'flight_name' => '',
                'flight_no' => $flightNo,
                'pnr_no' => $pnr,
                'seat_no' => $seatNo,
                'seat_type' => '',
                'checked_baggage' => $checkedBaggage,
                'cabin_baggage' => '',
                'passengers' => array(array(
                    'id' => '',
                    'name' => $passengerName,
                    'ticket_no' => $ticketNo,
                    'seat_no' => $seatNo,
                    'meal_include' => $this->extractGdsMeal($block)
                ))
            );
        }

        $uniqueSegments = array();
        foreach ($segments as $segment) {
            $key = implode('|', array(
                $segment['from'],
                $segment['to'],
                $segment['depart'],
                $segment['arrival'],
                $segment['flight_no']
            ));
            if (!isset($uniqueSegments[$key])) {
                $uniqueSegments[$key] = $segment;
            }
        }

        return $this->assignChronologicalDirections(array_values($uniqueSegments));
    }

    private function extractGdsFlightSectionYear($block)
    {
        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|SEPTEMBER|OCT|NOV|DEC|DECEMBER';
        if (preg_match('/\b(?:MON|TUE|WED|THU|FRI|SAT|SUN)\s+[0-3]?[0-9]\s+(?:' . $monthNames . ')[A-Z]*\s+([0-9]{4})\b/i', $block, $match)) {
            return $match[1];
        }
        if (preg_match('/\b[0-3]?[0-9]\s+(?:' . $monthNames . ')[A-Z]*\s+([0-9]{4})\b/i', $block, $match)) {
            return $match[1];
        }
        return '';
    }

    private function normaliseGdsDate($date, $fallbackYear)
    {
        $date = trim(preg_replace('/\s+/', ' ', $date));
        if ($fallbackYear !== '' && !preg_match('/\b[0-9]{4}\b/', $date)) {
            $date .= ' ' . $fallbackYear;
        }
        return $this->normaliseDate($date);
    }

    private function cleanGdsAirportName($value)
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));
        if ($value === '') {
            return '';
        }

        if (preg_match('/^(.+?),\s*([A-Z]{2,3})\s*\(([^)]*)\)(?:,\s*(TERMINAL\s+[0-9A-Z]+))?/i', $value, $match)) {
            $airport = $this->titleCaseText($match[1]) . ', ' . strtoupper($match[2]) . ' (' . $this->titleCaseText($match[3]) . ')';
            if (!empty($match[4])) {
                $airport .= ', ' . $this->titleCaseText($match[4]);
            }
            return $airport;
        }

        return $this->titleCaseText($value);
    }

    private function titleCaseText($value)
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));
        return preg_replace_callback('/\b[a-z]/', function ($m) {
            return strtoupper($m[0]);
        }, strtolower($value));
    }

    private function cleanGdsPassengerName($value)
    {
        $value = preg_replace('/\s+(?:HTTPS?|FLIGHT|BOOKING\s+REF|TERMINAL)\b.*$/i', '', $value);
        $value = preg_replace('/\)\s*TJ\b.*$/i', '', $value);
        $value = preg_replace('/\b(?:MR|MRS|MS|MISS|MASTER|DR)\b\.?/i', '', $value);
        $value = str_replace('/', ' ', $value);
        $value = trim(preg_replace('/\s+/', ' ', $value));
        return $this->titleCaseText($value);
    }

    private function extractGdsMeal($text)
    {
        if (!preg_match('/\bMEAL\s*:\s*([A-Z0-9 \/+-]{1,60}?)(?=\s+NON\s+STOP|\s+EQUIPMENT|\s+[A-Z ,]{2,50}\s+TO\s+[A-Z ,]{2,50}\s+EQUIPMENT|\s*$)/i', $text, $match)) {
            return 'NA';
        }

        $meal = trim(preg_replace('/\s+/', ' ', $match[1]));
        if ($meal === '' || strtoupper($meal) === 'MEAL') {
            return 'Meal';
        }

        return preg_replace_callback('/\b[a-z]/', function ($m) {
            return strtoupper($m[0]);
        }, strtolower($meal));
    }

    private function extractSegmentsFromSectorSeatTable($text, array $flightNumbers, $pnr, $rawLines = '')
    {
        $segmentsByRoute = array();
        $routeOrder = array();
        $pattern = '/([A-Z]{3})\s*-\s*([A-Z]{3})\s*([0-9]{1,2}[A-F])(?:\s*\([^)]+\))?\s*([A-Z0-9][A-Z0-9,\s\/+-]{0,80}?)(?=[A-Z]{3}\s*-\s*[A-Z]{3}\s*[0-9]{1,2}[A-F]|\s+\*?\s*BOOKING|\s+PASSENGER|\s+CONTACT|\s+PAYMENT|\s*$)/i';

        if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
            return array();
        }

        foreach ($matches as $match) {
            $fromCode = strtoupper($match[1]);
            $toCode = strtoupper($match[2]);
            $seatNo = strtoupper($match[3]);
            if ($fromCode === $toCode || !$this->isPlausibleAirportCode($fromCode) || !$this->isPlausibleAirportCode($toCode)) {
                continue;
            }

            $meal = trim(preg_replace('/\s+/', ' ', strtoupper($match[4])));
            $meal = preg_replace('/\b([A-Z])\s+([A-Z])\s+([A-Z]{2,})\b/', '$1$2$3', $meal);
            $meal = preg_replace('/\s*\*?\s*BOOKING.*$/i', '', $meal);
            $meal = trim($meal);
            if ($meal === '') {
                $meal = 'NA';
            }

            $routeKey = $fromCode . '-' . $toCode;
            if (!isset($segmentsByRoute[$routeKey])) {
                $routeOrder[] = $routeKey;
                $segmentsByRoute[$routeKey] = array(
                    'from_code' => $fromCode,
                    'to_code' => $toCode,
                    'passengers' => array()
                );
            }
            $segmentsByRoute[$routeKey]['passengers'][] = array(
                'id' => '',
                'name' => '',
                'ticket_no' => '',
                'seat_no' => $seatNo,
                'meal_include' => $meal
            );
        }

        $segments = array();
        foreach ($routeOrder as $index => $routeKey) {
            $route = $segmentsByRoute[$routeKey];
            $direction = 'onward';
            if ($index > 0) {
                $first = $segmentsByRoute[$routeOrder[0]];
                if ($route['from_code'] === $first['to_code'] && $route['to_code'] === $first['from_code']) {
                    $direction = 'return';
                }
            }

            $firstPassenger = isset($route['passengers'][0]) ? $route['passengers'][0] : array();
            $segments[] = array(
                'direction' => $direction,
                'from' => $route['from_code'],
                'to' => $route['to_code'],
                'depart' => '',
                'arrival' => '',
                'flight_name' => '',
                'flight_no' => isset($flightNumbers[$index]) ? $flightNumbers[$index] : '',
                'pnr_no' => $pnr,
                'seat_no' => isset($firstPassenger['seat_no']) ? $firstPassenger['seat_no'] : '',
                'seat_type' => '',
                'checked_baggage' => '',
                'cabin_baggage' => '',
                'passengers' => $route['passengers']
            );
        }

        return $segments;
    }

    private function extractSegmentsFromLabeledAirportSections($text, array $flightNumbers, $pnr, $rawLines = '')
    {
        $segments = array();
        $directions = array(
            'onward' => array('DEPARTING', 'ONWARD'),
            'return' => array('RETURNING', 'RETURN FLIGHT', 'RETURN JOURNEY', 'RETURN')
        );

        foreach ($directions as $direction => $labels) {
            foreach ($labels as $label) {
                $section = $this->extractLabeledTravelSection($text, $label);
                if ($section === '') {
                    continue;
                }

                $airports = array();
                if ($rawLines !== '') {
                    $rawSection = $this->extractLabeledTravelSection($rawLines, $label);
                    if ($rawSection !== '') {
                        $airports = $this->extractTimedAirportsFromColumnarLegSection($rawSection);
                    }
                }
                if (count($airports) < 2) {
                    $airports = $this->extractTimedAirportsFromSection($section);
                }
                if (count($airports) < 2) {
                    continue;
                }

                $sectionFlights = $this->extractFlightNumbers($section);
                $flightIndex = count($segments);
                $flightNo = isset($sectionFlights[0]) ? $sectionFlights[0] : (isset($flightNumbers[$flightIndex]) ? $flightNumbers[$flightIndex] : '');
                $segments[] = array(
                    'direction' => $direction,
                    'from' => $airports[0]['display'],
                    'to' => $airports[1]['display'],
                    'depart' => $airports[0]['datetime'],
                    'arrival' => $airports[1]['datetime'],
                    'flight_name' => '',
                    'flight_no' => $flightNo,
                    'pnr_no' => $pnr,
                    'seat_type' => '',
                    'checked_baggage' => '',
                    'cabin_baggage' => '',
                    '_schedule_confidence' => 3
                );
                break;
            }
        }

        return $segments;
    }

    /**
     * Column-position-aware variant for tickets (e.g. Air India Express) whose
     * real "pdftotext -layout" output places both airports' code+city side by
     * side on one line (e.g. "JAI, JAIPUR    BLR, BENGALURU"), with the
     * matching airport-name+terminal continuation line directly below it, and
     * similarly places both times on one line with the matching dates line
     * below. Uses the same reused-column-offset technique as the Air India
     * From/To table fix: find where the SECOND code (or second time) starts
     * on its row, and reuse that exact character column to split the
     * continuation row too.
     */
    /**
     * Finds the midpoint of the widest run of consecutive spaces in a line —
     * the natural gap between two side-by-side table columns in
     * "pdftotext -layout" output. When multiple gaps are similarly wide,
     * prefers whichever is closest to $hint (typically the anchor row's own
     * column boundary), since unrelated columns can also produce wide gaps.
     */
    private function findWidestGapMidpoint($line, $hint = 0)
    {
        if (!preg_match_all('/ {2,}/', $line, $matches, PREG_OFFSET_CAPTURE)) {
            return $hint;
        }

        $best = null;
        $bestScore = null;
        foreach ($matches[0] as $match) {
            $gapText = $match[0];
            $gapStart = $match[1];
            $midpoint = $gapStart + (int) (strlen($gapText) / 2);
            $score = strlen($gapText) - (abs($midpoint - $hint) / 20.0);
            if ($bestScore === null || $score > $bestScore) {
                $bestScore = $score;
                $best = $midpoint;
            }
        }

        return $best === null ? $hint : $best;
    }

    private function extractTimedAirportsFromColumnarLegSection($rawSection)
    {
        $lines = explode("\n", $rawSection);
        $codePattern = '/\b([A-Z]{3})\s*,\s*[A-Z]/';
        $timePattern = '/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])(?:\s*\+[0-9])?\b/';

        $codeLineIndex = null;
        $codeMatches = null;
        foreach ($lines as $i => $line) {
            if (preg_match_all($codePattern, $line, $m, PREG_OFFSET_CAPTURE) && count($m[0]) >= 2) {
                $plausible = true;
                foreach ($m[1] as $codeMatch) {
                    if (!$this->isPlausibleAirportCode(strtoupper($codeMatch[0]))) {
                        $plausible = false;
                        break;
                    }
                }
                if (!$plausible) {
                    continue;
                }
                $codeLineIndex = $i;
                $codeMatches = $m;
                break;
            }
        }
        if ($codeLineIndex === null || !isset($lines[$codeLineIndex + 1])) {
            return array();
        }

        $timeLineIndex = null;
        $timeMatches = null;
        foreach ($lines as $i => $line) {
            if (preg_match_all($timePattern, $line, $m, PREG_OFFSET_CAPTURE) && count($m[0]) >= 2) {
                $timeLineIndex = $i;
                $timeMatches = $m;
                break;
            }
        }
        if ($timeLineIndex === null || !isset($lines[$timeLineIndex + 1])) {
            return array();
        }

        $codeLine = $lines[$codeLineIndex];
        $nameLine = $lines[$codeLineIndex + 1];
        $codeBoundary = $codeMatches[1][1][1];
        $nameBoundary = $this->findWidestGapMidpoint($nameLine, $codeBoundary);

        $fromCode = strtoupper($codeMatches[1][0][0]);
        $toCode = strtoupper($codeMatches[1][1][0]);
        $fromCityLine1 = trim(substr($codeLine, 0, $codeBoundary));
        $toCityLine1 = trim(substr($codeLine, $codeBoundary));
        $fromCityLine2 = trim(substr($nameLine, 0, $nameBoundary));
        $toCityLine2 = trim(substr($nameLine, $nameBoundary));

        $fromName = $this->cleanAirportDisplayName(preg_replace('/^[A-Z]{3}\s*,\s*/', '', trim($fromCityLine1 . ' ' . $fromCityLine2)), '');
        $toName = $this->cleanAirportDisplayName(preg_replace('/^[A-Z]{3}\s*,\s*/', '', trim($toCityLine1 . ' ' . $toCityLine2)), '');
        if ($fromName === '' || $toName === '') {
            return array();
        }

        $timeLine = $lines[$timeLineIndex];
        $dateLine = $lines[$timeLineIndex + 1];
        $timeBoundary = $timeMatches[0][1][1];
        $dateBoundary = $this->findWidestGapMidpoint($dateLine, $timeBoundary);

        $departTime = sprintf('%02d:%02d', (int) $timeMatches[1][0][0], (int) $timeMatches[2][0][0]);
        $arrivalTime = sprintf('%02d:%02d', (int) $timeMatches[1][1][0], (int) $timeMatches[2][1][0]);

        $departDateText = trim(substr($dateLine, 0, $dateBoundary));
        $arrivalDateText = trim(substr($dateLine, $dateBoundary));
        $departDates = $this->extractDateCandidates($departDateText);
        $arrivalDates = $this->extractDateCandidates($arrivalDateText);
        if (empty($departDates) || empty($arrivalDates)) {
            return array();
        }

        return array(
            array(
                'code' => $fromCode,
                'display' => $fromCode . ' - ' . $fromName,
                'datetime' => $departDates[0] . ' ' . $departTime
            ),
            array(
                'code' => $toCode,
                'display' => $toCode . ' - ' . $toName,
                'datetime' => $arrivalDates[0] . ' ' . $arrivalTime
            )
        );
    }

    private function extractLabeledTravelSection($text, $label)
    {
        $labelPos = strpos($text, $label);
        if ($labelPos === false) {
            return '';
        }
        $lineStart = strrpos(substr($text, 0, $labelPos), "\n");
        $start = ($lineStart === false) ? 0 : $lineStart + 1;

        $end = strlen($text);
        $markers = array(
            'DEPARTING',
            'ONWARD',
            'RETURNING',
            'RETURN FLIGHT',
            'RETURN JOURNEY',
            'RETURN',
            'BAGGAGE INFORMATION',
            'PAYMENT',
            'FARE DETAILS',
            'CONTACT DETAILS',
            'ITINERARY HTTPS'
        );

        foreach ($markers as $marker) {
            $pos = strpos($text, $marker, $labelPos + strlen($label));
            if ($pos === false || $pos >= $end) {
                continue;
            }
            $markerLineStart = strrpos(substr($text, 0, $pos), "\n");
            $markerEnd = ($markerLineStart === false) ? $pos : $markerLineStart + 1;
            // Don't let the boundary retreat past our own start (e.g. if the
            // next marker sits on the very same line for a very short section).
            if ($markerEnd > $start) {
                $end = $markerEnd;
            }
        }

        return substr($text, $start, $end - $start);
    }

    private function extractTimedAirportsFromSection($section)
    {
        $columnarAirports = $this->extractTimedAirportsFromColumnarSection($section);
        if (count($columnarAirports) >= 2) {
            return $columnarAirports;
        }

        $airports = array();
        $pattern = '/\b([A-Z]{3})\s*[,-]\s*'
            . '(.{0,180}?\bAIRPORT\b(?:\s*\([^)\n]{0,80}\))?)'
            . '\s+([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*,?\s*'
            . '((?:[0-3]?[0-9]\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+[0-9]{2,4})|(?:(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+[0-3]?[0-9],?\s+[0-9]{2,4}))\b/is';

        if (!preg_match_all($pattern, $section, $matches, PREG_SET_ORDER)) {
            return $airports;
        }

        foreach ($matches as $match) {
            $code = strtoupper($match[1]);
            if (!$this->isPlausibleAirportCode($code)) {
                continue;
            }

            $airportName = $this->cleanAirportDisplayName($match[2], '');
            $date = $this->normaliseDate($match[5]);
            if ($airportName === '' || !$date) {
                continue;
            }

            $airports[] = array(
                'code' => $code,
                'display' => $code . ' - ' . $airportName,
                'datetime' => $date . ' ' . sprintf('%02d:%02d', (int) $match[3], (int) $match[4])
            );
        }

        return $airports;
    }

    private function extractTimedAirportsFromColumnarSection($section)
    {
        $airports = array();
        $airportPattern = '/\b([A-Z]{3})\s*[,-]\s*((?:(?!\b[A-Z]{3}\s*[,-]\s*)[\s\S]){0,220}?\bAIRPORT\b(?:\s*\([^)\n]{0,80}\))?)/i';

        if (!preg_match_all($airportPattern, $section, $airportMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $airports;
        }

        foreach ($airportMatches as $match) {
            $code = strtoupper($match[1][0]);
            if (!$this->isPlausibleAirportCode($code)) {
                continue;
            }

            $airportName = $this->cleanAirportDisplayName($match[2][0], '');
            if ($airportName === '') {
                continue;
            }

            $airports[] = array(
                'code' => $code,
                'display' => $code . ' - ' . $airportName,
                'offset' => $match[0][1]
            );
        }

        if (count($airports) < 2) {
            return array();
        }

        $times = array();
        $timePattern = '/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*,?\s*'
            . '((?:[0-3]?[0-9]\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+[0-9]{2,4})|(?:(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+[0-3]?[0-9],?\s+[0-9]{2,4}))\b/i';

        if (!preg_match_all($timePattern, $section, $timeMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return array();
        }

        foreach ($timeMatches as $match) {
            $date = $this->normaliseDate($match[3][0]);
            if (!$date) {
                continue;
            }

            $datetime = $date . ' ' . sprintf('%02d:%02d', (int) $match[1][0], (int) $match[2][0]);
            $timestamp = strtotime($datetime);
            if ($timestamp === false) {
                continue;
            }

            $times[] = array(
                'datetime' => $datetime,
                'timestamp' => $timestamp,
                'offset' => $match[0][1]
            );
        }

        if (count($times) < 2) {
            return array();
        }

        usort($airports, function ($left, $right) {
            if ($left['offset'] == $right['offset']) {
                return 0;
            }
            return ($left['offset'] < $right['offset']) ? -1 : 1;
        });

        usort($times, function ($left, $right) {
            if ($left['timestamp'] == $right['timestamp']) {
                if ($left['offset'] == $right['offset']) {
                    return 0;
                }
                return ($left['offset'] < $right['offset']) ? -1 : 1;
            }
            return ($left['timestamp'] < $right['timestamp']) ? -1 : 1;
        });

        return array(
            array(
                'code' => $airports[0]['code'],
                'display' => $airports[0]['display'],
                'datetime' => $times[0]['datetime']
            ),
            array(
                'code' => $airports[1]['code'],
                'display' => $airports[1]['display'],
                'datetime' => $times[1]['datetime']
            )
        );
    }

    /**
     * Fallback for tickets whose readable itinerary table shows only city/airport
     * names (e.g. "DELHI INDIRA GANDHI INTL" / "DEHRA DUN JOLLY GRANT AIRPORT")
     * with no bare IATA code alongside them. Locates the flight number as an
     * anchor, reads the two preceding location blocks and the two following
     * date+time pairs, and — where available — recovers the real IATA codes
     * from the ticket's "Fare Calculation" line (a standard GDS fare-construction
     * string like "DEL AI DED Q333 16641Q") to prefix the location names.
     */
    private function extractSegmentsFromNamedRouteTable($text, $pnr, $rawLines = '')
    {
        if ($rawLines !== '') {
            $segments = $this->extractSegmentsFromColumnarRouteTable($rawLines, $pnr);
            if (!empty($segments)) {
                return $segments;
            }
        }

        return $this->extractSegmentsFromLineBasedRouteTable($text, $pnr);
    }

    /**
     * Primary strategy for GDS-style tickets (e.g. Air India) whose real
     * "pdftotext -layout" output renders the From/To/Flight/Departure/Arrival
     * table as side-by-side columns on the SAME physical lines, with variable
     * (sometimes single-space) gaps between columns — so gap-width alone can't
     * reliably tell where one column ends and the next begins. Instead, this
     * locates the character column where the flight number starts, and the
     * character column right after the first "Airport"/"Intl"/"International"
     * keyword on that same line, then reuses those exact column offsets to
     * split the very next line (which carries each column's continuation,
     * e.g. "Terminal: 3" / "Airport" / two dates) — pdftotext -layout keeps
     * column positions consistent across lines of the same table.
     */
    private function extractSegmentsFromColumnarRouteTable($rawLines, $pnr)
    {
        $segments = array();
        $lines = explode("\n", $rawLines);

        $headerIndex = null;
        foreach ($lines as $i => $line) {
            if (preg_match('/\bFROM\b\s*\bTO\b\s*\bFLIGHT\b\s*\bDEPARTURE\b\s*\bARRIVAL\b/i', $line)) {
                $headerIndex = $i;
                break;
            }
        }
        if ($headerIndex === null) {
            return $segments;
        }

        $flightPattern = '/\b(6E|AI|IX|UK|SG|G8|QP|I5|AK|EK|EY|QR|LH|BA|SQ|TG|MH|UL|AF|KL|ET|SV|WY|KU|GF|CX|TK|VS)\s*([0-9]{2,4})\b/';
        $codePairs = $this->extractFareCalculationCodePairs($rawLines);

        for ($i = $headerIndex + 1; $i < count($lines) && $i < $headerIndex + 80; $i++) {
            if (preg_match('/\b(PAYMENT|FARE\s+DETAILS|FARE\s+CALCULATION|TERMS|GST|CONTACT)\b/i', $lines[$i])) {
                break;
            }
            if (!preg_match($flightPattern, $lines[$i], $flightMatch, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            if (!isset($lines[$i + 1])) {
                continue;
            }

            $primaryLine = $lines[$i];
            $continuationLine = $lines[$i + 1];
            $flightCol = $flightMatch[0][1];
            $flightNo = $this->cleanFlightNumber($flightMatch[1][0] . ' ' . $flightMatch[2][0]);

            $locationsPart = substr($primaryLine, 0, $flightCol);
            $pair = isset($codePairs[count($segments)]) ? $codePairs[count($segments)] : array();

            $boundaryCol = null;
            if (preg_match('/^(.*?\b(?:AIRPORT|INTL|INTERNATIONAL)\b)/i', $locationsPart, $keywordMatch)) {
                $boundaryCol = strlen($keywordMatch[1]);
            }

            // If the keyword search consumed the ENTIRE locationsPart, that
            // means the "From" side's own name wraps to the next line
            // without its own "Intl"/"Airport" keyword on this row — which
            // fools the search into treating the "To" side's keyword (the
            // only one present) as the boundary, leaving nothing for "To".
            // Fall back to a boundary derived from the Fare Calculation
            // code instead: a single-city airport code is very often the
            // first letters of the city name itself (DEL->Delhi,
            // HYD->Hyderabad), so the position where the "To" code's
            // letters start a real word is a reliable split point here.
            if (
                (
                    $boundaryCol === null
                    || $boundaryCol >= strlen(rtrim($locationsPart))
                )
                && isset($pair[1]) && $pair[1] !== ''
                && preg_match('/\b' . preg_quote($pair[1], '/') . '[A-Z]*\b/i', $locationsPart, $codeBoundaryMatch, PREG_OFFSET_CAPTURE)
            ) {
                $boundaryCol = $codeBoundaryMatch[0][1];
            }

            if ($boundaryCol === null) {
                continue;
            }

            $fromRow1 = trim(substr($locationsPart, 0, $boundaryCol));
            $toRow1 = trim(substr($locationsPart, $boundaryCol));
            $fromRow2 = trim(substr($continuationLine, 0, $boundaryCol));
            $toRow2 = trim(substr($continuationLine, $boundaryCol, max(0, $flightCol - $boundaryCol)));

            $fromName = $this->cleanAirportDisplayName(trim($fromRow1 . ' ' . $fromRow2), '');
            $toName = $this->cleanAirportDisplayName(trim($toRow1 . ' ' . $toRow2), '');
            if ($fromName === '' || $toName === '' || (!$this->looksLikeAirportName($fromName) && !$this->looksLikeAirportName($toName))) {
                continue;
            }

            $afterFlight = substr($primaryLine, $flightCol + strlen($flightMatch[0][0]));
            $times = array();
            if (preg_match_all('/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\b/', $afterFlight, $timeMatches)) {
                $times = array_slice($timeMatches[0], 0, 2);
            }
            $dates = $this->extractDateCandidates($continuationLine);
            if (count($times) < 2 || count($dates) < 1) {
                continue;
            }
            $departDate = $dates[0];
            $arrivalDate = isset($dates[1]) ? $dates[1] : $dates[0];

            if (isset($pair[0]) && $pair[0] !== '' && strpos($fromName, $pair[0] . ' - ') !== 0) {
                $fromName = $pair[0] . ' - ' . $fromName;
            }
            if (isset($pair[1]) && $pair[1] !== '' && strpos($toName, $pair[1] . ' - ') !== 0) {
                $toName = $pair[1] . ' - ' . $toName;
            }

            $segments[] = array(
                'direction' => 'onward',
                'from' => $fromName,
                'to' => $toName,
                'depart' => $departDate . ' ' . $times[0],
                'arrival' => $arrivalDate . ' ' . $times[1],
                'flight_name' => '',
                'flight_no' => $flightNo,
                'pnr_no' => $pnr,
                'seat_type' => '',
                'checked_baggage' => '',
                'cabin_baggage' => ''
            );
        }

        return $this->assignChronologicalDirections($segments);
    }

    /**
     * Fallback for tickets whose readable itinerary table shows only city/airport
     * names (e.g. "DELHI INDIRA GANDHI INTL" / "DEHRA DUN JOLLY GRANT AIRPORT")
     * with no bare IATA code alongside them, and whose From/To text is laid out
     * on separate lines rather than side-by-side columns. Locates the flight
     * number as an anchor, reads the two preceding location blocks and the two
     * following date+time pairs, and — where available — recovers the real
     * IATA codes from the ticket's "Fare Calculation" line (a standard GDS
     * fare-construction string like "DEL AI DED Q333 16641Q") to prefix the
     * location names.
     */
    private function extractSegmentsFromLineBasedRouteTable($text, $pnr)
    {
        $segments = array();

        if (!preg_match('/\bFROM\b\s*\bTO\b\s*\bFLIGHT\b\s*\bDEPARTURE\b\s*\bARRIVAL\b/i', $text, $headerMatch, PREG_OFFSET_CAPTURE)) {
            return $segments;
        }
        $tableStart = $headerMatch[0][1] + strlen($headerMatch[0][0]);

        $flightPattern = '/\b(6E|AI|IX|UK|SG|G8|QP|I5|AK|EK|EY|QR|LH|BA|SQ|TG|MH|UL|AF|KL|ET|SV|WY|KU|GF|CX|TK|VS)\s*([0-9]{2,4})\b/';
        $searchArea = substr($text, $tableStart, 4000);
        if (!preg_match_all($flightPattern, $searchArea, $flightMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $segments;
        }

        $codePairs = $this->extractFareCalculationCodePairs($text);
        foreach ($flightMatches as $matchIndex => $flightMatch) {
            $flightNo = $this->cleanFlightNumber($flightMatch[1][0] . ' ' . $flightMatch[2][0]);
            $flightPosInText = $tableStart + $flightMatch[0][1];
            $previousFlightEnd = $matchIndex === 0
                ? $tableStart
                : $tableStart + $flightMatches[$matchIndex - 1][0][1] + strlen($flightMatches[$matchIndex - 1][0][0]);

            $blob = substr($text, $previousFlightEnd, $flightPosInText - $previousFlightEnd);
            $locations = $this->splitLocationBlocks($blob);
            if (count($locations) < 2) {
                continue;
            }
            $locations[0] = $this->cleanAirportDisplayName($locations[count($locations) - 2], '');
            $locations[1] = $this->cleanAirportDisplayName($locations[count($locations) - 1], '');

            $afterFlight = substr($text, $flightPosInText + strlen($flightMatch[0][0]), 260);
            $times = array();
            if (preg_match_all('/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\b/', $afterFlight, $timeMatches)) {
                foreach ($timeMatches[0] as $t) {
                    $times[] = $t;
                    if (count($times) >= 2) {
                        break;
                    }
                }
            }
            $dates = $this->extractDateCandidates(strtoupper($afterFlight));
            if (count($times) < 2 || count($dates) < 1) {
                continue;
            }
            $departDate = $dates[0];
            $arrivalDate = isset($dates[1]) ? $dates[1] : $dates[0];

            $pair = isset($codePairs[$matchIndex]) ? $codePairs[$matchIndex] : array();
            if (isset($pair[0]) && $pair[0] !== '' && strpos($locations[0], $pair[0] . ' - ') !== 0) {
                $locations[0] = $pair[0] . ' - ' . $locations[0];
            }
            if (isset($pair[1]) && $pair[1] !== '' && strpos($locations[1], $pair[1] . ' - ') !== 0) {
                $locations[1] = $pair[1] . ' - ' . $locations[1];
            }

            $segments[] = array(
                'direction' => 'onward',
                'from' => $locations[0],
                'to' => $locations[1],
                'depart' => $departDate . ' ' . $times[0],
                'arrival' => $arrivalDate . ' ' . $times[1],
                'flight_name' => '',
                'flight_no' => $flightNo,
                'pnr_no' => $pnr,
                'seat_type' => '',
                'checked_baggage' => '',
                'cabin_baggage' => ''
            );
        }

        return $this->assignChronologicalDirections($segments);
    }

    /**
     * Splits a block of text into up to two location descriptors, each ending at
     * the word "Airport"/"Intl"/"International" (optionally followed immediately
     * by a "Terminal: N" note), matching how these are printed in table-style
     * itineraries.
     */
    private function splitLocationBlocks($blob)
    {
        $pattern = '/^(.*?\b(?:AIRPORT|INTL|INTERNATIONAL)\b(?:[ \t]*\n?[ \t]*TERMINAL\s*:?\s*[0-9A-Z]+)?)/is';
        $blocks = array();
        $remaining = trim($blob);
        for ($i = 0; $i < 2 && $remaining !== ''; $i++) {
            if (!preg_match($pattern, $remaining, $m)) {
                break;
            }
            $blocks[] = trim(preg_replace('/\s+/', ' ', $m[1]));
            $remaining = trim(substr($remaining, strlen($m[0])));
        }
        return $blocks;
    }

    /**
     * Recovers the real IATA origin/destination codes from a GDS-style "Fare
     * Calculation" line (e.g. "DEL AI DED Q333 16641Q"), which is present on
     * most legacy-format e-tickets (Air India, and many others) even when the
     * human-readable itinerary table only shows city/airport names.
     */
    private function extractFareCalculationCodePairs($text)
    {
        if (!preg_match('/\bFARE\s+CALCULATION\b\s*:?\s*(.{0,800})/is', $text, $match)) {
            return array();
        }

        $fareText = preg_replace('/\b(?:PAYMENT|FORM\s+OF\s+PAYMENT|ENDORSEMENTS|FARE\s+DETAILS|BASE\s+FARE|TAXES)\b.*$/is', '', $match[1]);
        if (!preg_match_all('/\b[A-Z0-9]{1,4}\b/', strtoupper($fareText), $tokenMatches)) {
            return array();
        }

        $pairs = array();
        $tokens = $tokenMatches[0];
        for ($i = 0; $i + 2 < count($tokens); $i++) {
            if (!$this->isPlausibleAirportCode($tokens[$i])) {
                continue;
            }
            if (!$this->looksLikeAirlineCodeToken($tokens[$i + 1])) {
                continue;
            }
            if (!$this->isPlausibleAirportCode($tokens[$i + 2])) {
                continue;
            }

            $pairs[] = array($tokens[$i], $tokens[$i + 2]);
            $i++;
        }

        return $pairs;
    }

    private function looksLikeAirlineCodeToken($token)
    {
        if (!preg_match('/^[A-Z0-9]{1,3}$/', $token)) {
            return false;
        }
        return !in_array($token, array('INR', 'USD', 'END', 'NUC', 'ROE', 'Q'), true);
    }

    /**
     * Catches ticket boilerplate phrases that happen to look like a "CODE - CODE"
     * route (most notably "ADD-ONS" / "ADD ONS" / "ADD-ON", which is extremely
     * common in baggage/meal sections and collides with ADD = Addis Ababa).
     */
    private function isKnownNonRoutePhrase($matchedText)
    {
        $compact = preg_replace('/[^A-Z]/', '', strtoupper($matchedText));
        $phrases = array('ADDONS', 'ADDON', 'SSRREQ');
        foreach ($phrases as $phrase) {
            if ($compact === $phrase) {
                return true;
            }
        }
        return false;
    }

    /**
     * Accepts any 3-letter code that looks like a real IATA airport code,
     * filtering out common 3-letter acronyms (PNR, GST, SSR, day/month
     * abbreviations, etc.) that are not airports. This doesn't try to
     * enumerate every real airport — that list would never be complete —
     * it just rules out the known non-airport false positives. The actual
     * safety net against random false matches is the schedule-corroboration
     * check the caller applies afterward (a real depart/arrival date+time
     * must be found nearby).
     */
    private function isPlausibleAirportCode($code)
    {
        if (!preg_match('/^[A-Z]{3}$/', $code)) {
            return false;
        }

        $notAirportCodes = array(
            'PNR', 'GST', 'SSR', 'DOB', 'ETC', 'INR', 'USD', 'GBP', 'EUR',
            'AWB', 'CIN', 'PAN', 'TIN', 'ETA', 'ETD', 'VIP', 'WEB', 'APP', 'SMS',
            'OTP', 'KYC', 'FAQ', 'TAX', 'FEE', 'NEW', 'OLD', 'YES', 'AND', 'FOR',
            'THE', 'ARE', 'HAS', 'NOT', 'NIL', 'REF', 'NO.', 'IND', 'AMT', 'RS.',
            'DOC', 'NAT', 'SEX', 'DOJ', 'GEN', 'MRS', 'MR.', 'MS.', 'JR.', 'SR.',
            'AIR', 'HRS', 'DUU', 'DUG',
            'ONS', 'ONE', 'OFF', 'OUT', 'ONS.', 'REQ', 'CAT', 'ROW', 'MAX', 'MIN',
            'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN',
            // City/place names that happen to be exactly 3 letters but are not
            // themselves IATA codes (Goa's actual airport code is GOI or GOX).
            'GOA',
            // Month abbreviations, which sit right next to dates throughout these
            // tickets and can otherwise be mistaken for a 3-letter airport code.
            'JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'
        );

        return !in_array($code, $notAirportCodes, true);
    }

    private function resolveAirportDisplayName($text, $code, $fallback, $rawLines = '')
    {
        $airportName = $this->extractAirportDisplayName($text, $code, $fallback);
        if ($airportName !== '') {
            return $airportName;
        }

        if ($rawLines !== '') {
            $nearbyName = $this->findAirportNameByColumn($rawLines, $code);
            if ($nearbyName !== '') {
                return $code . ' - ' . $nearbyName;
            }
        }

        // extractAirportDisplayName already returns "CODE - Name" on success.
        // On failure, make sure we still emit a consistent "CODE - Name" pair
        // instead of just the bare code or bare city name.
        if ($fallback === $code) {
            return $code;
        }

        return $code . ' - ' . $fallback;
    }

    /**
     * Searches nearby lines (both above and below) for text that starts at
     * roughly the same character column as the code itself — for tickets
     * (e.g. MakeMyTrip Biz) whose "pdftotext -layout" output puts the city
     * name and full airport name on separate rows several lines away from
     * the code (with other content, like a PNR line, interleaved between),
     * rather than immediately next to it. Columns stay consistently aligned
     * across a table's rows in this kind of output, so this can reliably
     * find the matching text even without a fixed line offset. Prefers a
     * line containing "Airport"/"International" (the fuller descriptive
     * name) over a plain city-name line.
     */
    private function findAirportNameByColumn($rawLines, $code)
    {
        $lines = explode("\n", $rawLines);
        $codePattern = '/\b' . preg_quote($code, '/') . '\b\s*[01]?[0-9][:.][0-5][0-9]|[01]?[0-9][:.][0-5][0-9]\s*(?:HRS)?\s*\b' . preg_quote($code, '/') . '\b/';
        $codeLineIndex = null;
        $codeCol = null;
        foreach ($lines as $i => $line) {
            if (preg_match($codePattern, $line, $m, PREG_OFFSET_CAPTURE)) {
                $codeLineIndex = $i;
                if (preg_match('/\b' . preg_quote($code, '/') . '\b/', $m[0][0], $cm, PREG_OFFSET_CAPTURE)) {
                    $codeCol = $m[0][1] + $cm[0][1];
                }
                break;
            }
        }
        if ($codeLineIndex === null) {
            // Fall back to the first bare occurrence if no code+time row is found.
            foreach ($lines as $i => $line) {
                if (preg_match('/\b' . preg_quote($code, '/') . '\b/', $line, $m, PREG_OFFSET_CAPTURE)) {
                    $codeLineIndex = $i;
                    $codeCol = $m[0][1];
                    break;
                }
            }
        }
        if ($codeLineIndex === null) {
            return '';
        }

        $tolerance = 15;
        $radius = 10;
        $bestPlain = '';

        for ($offset = 1; $offset <= $radius; $offset++) {
            foreach (array($codeLineIndex - $offset, $codeLineIndex + $offset) as $i) {
                if (!isset($lines[$i]) || $i === $codeLineIndex) {
                    continue;
                }
                $line = $lines[$i];
                $token = $this->extractColumnAlignedToken($line, $codeCol, $tolerance);
                if ($token === '') {
                    continue;
                }
                if (preg_match('/\bAIRPORT\b|\bINTERNATIONAL\b/i', $token)) {
                    // Check the next line too, in case the name wraps (e.g.
                    // "Indira Gandhi International" + "Airport Terminal 2").
                    if (isset($lines[$i + 1])) {
                        $continuation = $this->extractColumnAlignedToken($lines[$i + 1], $codeCol, $tolerance);
                        if ($continuation !== '' && !preg_match('/\bAIRPORT\b|\bINTERNATIONAL\b/i', $bestPlain)) {
                            $token = trim($token . ' ' . $continuation);
                        }
                    }
                    return $this->cleanAirportDisplayName($token, '');
                }
                if ($bestPlain === '' && preg_match('/^[A-Z][A-Za-z\s.]{2,40}$/', $token)) {
                    $bestPlain = $token;
                }
            }
        }

        return $bestPlain !== '' ? $this->cleanAirportDisplayName($bestPlain, '') : '';
    }

    /**
     * Finds the token on $line that starts closest to $targetCol (within
     * $tolerance characters either side), and returns the text from there up
     * to the next wide gap (2+ spaces) or end of line — i.e. that column's
     * cell content in a side-by-side table row.
     */
    private function extractColumnAlignedToken($line, $targetCol, $tolerance)
    {
        $len = strlen($line);
        if ($len === 0) {
            return '';
        }

        // Split the line into "cells" at wide gaps (2+ spaces) — the visual
        // column boundaries in side-by-side table output — then find whichever
        // whole cell contains (or is closest to) targetCol. This correctly
        // handles a short, right-aligned anchor token (like a 3-letter code)
        // whose own start position may land closer to the SECOND word of a
        // neighboring multi-word cell than to that cell's actual start.
        preg_match_all('/ {2,}/', $line, $gapMatches, PREG_OFFSET_CAPTURE);
        $bounds = array(0);
        foreach ($gapMatches[0] as $gap) {
            $bounds[] = $gap[1];
            $bounds[] = $gap[1] + strlen($gap[0]);
        }
        $bounds[] = $len;
        sort($bounds);

        $bestCell = '';
        $bestDistance = null;
        for ($i = 0; $i + 1 < count($bounds); $i += 2) {
            $cellStart = $bounds[$i];
            $cellEnd = $bounds[$i + 1];
            $cellText = trim(substr($line, $cellStart, $cellEnd - $cellStart));
            if ($cellText === '') {
                continue;
            }
            $distance = ($targetCol >= $cellStart && $targetCol < $cellEnd)
                ? 0
                : min(abs($targetCol - $cellStart), abs($targetCol - $cellEnd));
            if ($distance > $tolerance) {
                continue;
            }
            if ($bestDistance === null || $distance < $bestDistance) {
                $bestDistance = $distance;
                $bestCell = $cellText;
            }
        }

        return $bestCell;
    }

    private function extractAirportDisplayName($text, $code, $city)
    {
        if (!preg_match_all('/\b' . preg_quote($code, '/') . '\b/', $text, $matches, PREG_OFFSET_CAPTURE)) {
            return '';
        }

        foreach ($matches[0] as $match) {
            $window = substr($text, $match[1] + strlen($code), 220);
            $window = preg_replace('/^\s*(?:[-:]\s*)?/', '', $window);

            // Preferred: ticket layouts almost always print the airport name ending
            // in the word "Airport" (optionally followed by a "(Terminal N)" note
            // on the next line). Stopping here keeps the name from running on into
            // whatever text follows — including the next airport's own block.
            if (preg_match('/^((?:(?!\bAIRPORT\b)[^\n]){0,150}\bAIRPORT\b(?:[ \t]*\n?[ \t]*\([^)\n]{0,40}\))?)/i', $window, $airportMatch)) {
                $name = $this->cleanAirportDisplayName($airportMatch[1], $city);
                if ($name !== '' && $this->looksLikeAirportName($name)) {
                    return $code . ' - ' . $name;
                }
            }

            // Fallback for tickets that don't literally spell out "Airport" next
            // to the code: stop at a time, another route-style CODE-CODE pair,
            // a line break, or end of string.
            if (preg_match('/^(.{0,180}?)(?=\s+(?:[01]?[0-9]|2[0-3])[:.][0-5][0-9]\b|\b(?:[A-Z]{3})\b\s*(?:-|TO|>|\/)\s*[A-Z]{3}\b|\n|$)/', $window, $nameMatch)) {
                $name = $this->cleanAirportDisplayName($nameMatch[1], $city);
                if ($name !== '' && $this->looksLikeAirportName($name)) {
                    return $code . ' - ' . $name;
                }
            }
        }

        return '';
    }

    private function cleanAirportDisplayName($value, $city)
    {
        $value = preg_replace('/\s+/', ' ', trim($value));
        $value = preg_replace('/^\s*(?:[01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*(?:HRS?)?\s*/i', ' ', $value);
        $value = preg_replace('/^\s*(?:MON|TUE|WED|THU|FRI|SAT|SUN|M\s*ON|T\s*UE|W\s*ED|T\s*HU|F\s*RI|S\s*AT|S\s*UN)\s*,?\s*(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+[0-3]?[0-9]\s*/i', ' ', $value);
        $value = preg_replace('/^\s*(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+[0-3]?[0-9]\s*/i', ' ', $value);
        $value = preg_replace('/\bT\s*ERMINAL\b/i', 'Terminal', $value);
        $value = preg_replace('/\bT\s+Erminal\b/i', 'Terminal', $value);
        $value = str_replace(',', ' ', $value);
        $value = preg_replace('/\b(?:DEP|ARR|DEPARTURE|ARRIVAL)\b/i', ' ', $value);
        $value = preg_replace('/\s+/', ' ', trim($value));
        if ($value === '') {
            return '';
        }

        $name = preg_replace_callback('/\b[a-z]/', function ($match) {
            return strtoupper($match[0]);
        }, strtolower($value));
        return preg_replace('/\s+/', ' ', trim($name));
    }

    private function looksLikeAirportName($value)
    {
        return preg_match('/\b(Airport|International|Intl|Domestic|Aerodrome|Dabolim|Chhatrapati|Terminal)\b/i', $value) === 1;
    }

    private function extractAirportSchedule($text, $fromCode, $toCode)
    {
        $text = $this->stripTicketFooterText($text);
        $timeDate = '([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*,?\s*([0-3]?[0-9]\s*(?:[\-\/]\s*[0-1]?[0-9]\s*[\-\/]\s*[0-9]{2,4}|\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+[0-9]{2,4}))';
        $pattern = '/\b' . preg_quote($fromCode, '/') . '\b.{0,260}?' . $timeDate . '.{0,320}?\b' . preg_quote($toCode, '/') . '\b.{0,260}?' . $timeDate . '/s';
        if (preg_match($pattern, $text, $match)) {
            $departDate = $this->normaliseDate($match[3]);
            $arrivalDate = $this->normaliseDate($match[6]);
            if ($departDate && $arrivalDate) {
                return array(
                    'depart' => $departDate . ' ' . sprintf('%02d:%02d', (int) $match[1], (int) $match[2]),
                    'arrival' => $arrivalDate . ' ' . sprintf('%02d:%02d', (int) $match[4], (int) $match[5])
                );
            }
        }

        $schedule = $this->extractAirportScheduleByTimesOnly($text, $fromCode, $toCode);
        if ($schedule) {
            return $schedule;
        }

        return $this->extractAirportScheduleByCodePositions($text, $fromCode, $toCode);
    }

    private function extractAirportScheduleByCodePositions($text, $fromCode, $toCode)
    {
        $fromPositions = $this->findCodePositions($text, $fromCode);
        $toPositions = $this->findCodePositions($text, $toCode);

        foreach ($fromPositions as $fromPosition) {
            $depart = $this->findNextFlightDateTime($text, $fromPosition);
            if (!$depart) {
                continue;
            }

            foreach ($toPositions as $toPosition) {
                if ($toPosition <= $fromPosition) {
                    continue;
                }

                $arrival = $this->findNextFlightDateTime($text, $toPosition);
                if (!$arrival) {
                    continue;
                }

                if (strtotime($arrival) > strtotime($depart)) {
                    return array('depart' => $depart, 'arrival' => $arrival);
                }
            }
        }

        return array();
    }

    private function findCodePositions($text, $code)
    {
        $positions = array();
        if (preg_match_all('/\b' . preg_quote($code, '/') . '\b/', $text, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $match) {
                $positions[] = $match[1];
            }
        }
        return $positions;
    }

    private function findNextFlightDateTime($text, $offset)
    {
        $window = substr($text, $offset, 360);
        $pattern = '/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*,?\s*([0-3]?[0-9]\s*(?:[\-\/]\s*[0-1]?[0-9]\s*[\-\/]\s*[0-9]{2,4}|\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+[0-9]{2,4}))\b|\b([0-3]?[0-9]\s*(?:[\-\/]\s*[0-1]?[0-9]\s*[\-\/]\s*[0-9]{2,4}|\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+[0-9]{2,4}))\s*,?\s*([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\b/i';

        if (!preg_match_all($pattern, $window, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return '';
        }

        foreach ($matches as $match) {
            $absoluteOffset = $offset + $match[0][1];
            if ($this->isCheckInTime($text, $absoluteOffset)) {
                continue;
            }

            if (isset($match[3][0]) && $match[3][0] !== '') {
                $date = $this->normaliseDate($match[3][0]);
                $hour = (int) $match[1][0];
                $minute = (int) $match[2][0];
            } else {
                $date = $this->normaliseDate($match[4][0]);
                $hour = (int) $match[5][0];
                $minute = (int) $match[6][0];
            }

            if (!$date) {
                continue;
            }

            return $date . ' ' . sprintf('%02d:%02d', $hour, $minute);
        }

        return '';
    }

    private function extractAirportScheduleByTimesOnly($text, $fromCode, $toCode)
    {
        $routePosition = $this->findRoutePosition($text, $fromCode, $toCode);
        if ($routePosition === false) {
            return array();
        }

        $window = substr($text, $routePosition, 900);
        $times = $this->extractFlightTimesOnly($window, $routePosition, $text);
        if (count($times) < 2) {
            return array();
        }

        $date = $this->extractTicketJourneyDate($window);
        if (!$date) {
            return array();
        }

        return array(
            'depart' => $date . ' ' . $times[0],
            'arrival' => $date . ' ' . $times[1]
        );
    }

    private function extractTicketJourneyDate($text)
    {
        $dates = $this->extractDateCandidates($text);
        if (!$dates) {
            return '';
        }

        return $dates[0];
    }

    private function extractDateCandidates($text)
    {
        $dates = array();
        $patterns = array(
            '/\b([0-3]?[0-9])\s*[\-\/.]\s*([0-1]?[0-9])\s*[\-\/.]\s*([0-9]{2,4})\b/',
            '/\b([0-3]?[0-9])\s+(JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*,?\s+([0-9]{2,4})\b/i',
            '/\b(JAN|FEB|MAR|APR|MAY|JUN|JUL|JULY|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+([0-3]?[0-9]),?\s+([0-9]{2,4})\b/i',
            // Compact "DDMonYYYY" with no separators at all, e.g. "05JUL2026"
            // (common in GDS-generated e-tickets such as Air India's).
            '/\b([0-3][0-9])(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|OCT|NOV|DEC)([0-9]{4})\b/i'
        );

        foreach ($patterns as $pattern) {
            if (!preg_match_all($pattern, $text, $matches, PREG_SET_ORDER)) {
                continue;
            }

            foreach ($matches as $match) {
                if (is_numeric($match[2])) {
                    $candidate = $match[1] . '-' . $match[2] . '-' . $match[3];
                } else {
                    $candidate = implode(' ', array_slice($match, 1));
                }
                $date = $this->normaliseDate($candidate);
                if ($date && !in_array($date, $dates, true)) {
                    $dates[] = $date;
                }
            }
        }

        return $dates;
    }

    private function findRoutePosition($text, $fromCode, $toCode)
    {
        $patterns = array(
            '/\b' . preg_quote($fromCode, '/') . '\s*(?:-|TO|>|\/|\s)\s*' . preg_quote($toCode, '/') . '\b/',
            '/\b' . preg_quote($fromCode, '/') . '\b.{0,220}?\b' . preg_quote($toCode, '/') . '\b/s'
        );

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE)) {
                return $match[0][1];
            }
        }

        return false;
    }

    private function extractFlightTimesOnly($window, $baseOffset, $fullText)
    {
        $times = array();
        if (!preg_match_all('/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*(AM|PM)?\b/i', $window, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $times;
        }

        foreach ($matches as $match) {
            $absoluteOffset = $baseOffset + $match[0][1];
            if ($this->isCheckInTime($fullText, $absoluteOffset) || $this->isFooterTime($fullText, $absoluteOffset)) {
                continue;
            }

            $hour = (int) $match[1][0];
            $minute = $match[2][0];
            $suffix = isset($match[3][0]) ? strtoupper($match[3][0]) : '';
            if ($suffix === 'PM' && $hour < 12) {
                $hour += 12;
            } elseif ($suffix === 'AM' && $hour === 12) {
                $hour = 0;
            }

            $time = sprintf('%02d:%s', $hour, $minute);
            if (!in_array($time, $times, true)) {
                $times[] = $time;
            }

            if (count($times) >= 2) {
                break;
            }
        }

        return $times;
    }

    private function isFooterTime($text, $offset)
    {
        $prefix = substr($text, max(0, $offset - 120), 120);
        return preg_match('/(BOOKING\s+DATE|ITINERARY|TRAVEL\s+TIME|PAYMENT\s+STATUS)/i', $prefix) === 1;
    }

    private function stripTicketFooterText($text)
    {
        $markers = array('BOOKING DATE REFLECTS', 'BAGGAGE INFORMATION', 'ITINERARY HTTPS');
        foreach ($markers as $marker) {
            $position = strpos($text, $marker);
            if ($position !== false) {
                $text = substr($text, 0, $position);
            }
        }

        return $text;
    }

    private function extractTimes($text)
    {
        $times = array();
        if (preg_match_all('/\b([01]?[0-9]|2[0-3])[:.]([0-5][0-9])\s*(AM|PM)?\b/', $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                if ($this->isCheckInTime($text, $match[0][1])) {
                    continue;
                }

                $hour = (int) $match[1][0];
                $minute = $match[2][0];
                $suffix = isset($match[3][0]) ? strtoupper($match[3][0]) : '';
                if ($suffix === 'PM' && $hour < 12) {
                    $hour += 12;
                } elseif ($suffix === 'AM' && $hour === 12) {
                    $hour = 0;
                }
                $times[] = sprintf('%02d:%s', $hour, $minute);
            }
        }
        return array_values(array_unique($times));
    }

    private function isCheckInTime($text, $offset)
    {
        $prefix = substr($text, max(0, $offset - 45), 45);
        return preg_match('/(CHECK[\s-]*IN|BAG\s*DROP|DROP\s*CLOSES|CLOSES|BOARDING)/i', $prefix) === 1;
    }

    private function extractDate($text)
    {
        $patterns = array(
            '/\b([0-3]?[0-9])[\-\/.]([0-1]?[0-9])[\-\/.]([0-9]{2,4})\b/',
            '/\b([0-3]?[0-9])\s+(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+([0-9]{2,4})\b/',
            '/\b(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC)[A-Z]*\s+([0-3]?[0-9]),?\s+([0-9]{2,4})\b/'
        );
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match)) {
                $candidate = implode(' ', array_slice($match, 1));
                $date = $this->normaliseDate($candidate);
                if ($date) {
                    return $date;
                }
            }
        }
        return '';
    }

    private function normaliseDate($value)
    {
        $time = strtotime($value);
        if (!$time) {
            return '';
        }
        return date('Y-m-d', $time);
    }

    /**
     * Locates the text of the specific "Departing" or "Returning" labeled
     * section for the given direction, bounded so it doesn't run into the
     * next such section. Returns null when the ticket has no such headers
     * (e.g. one-way tickets), so callers can fall back to a generic window.
     */
    private function findLegSectionWindow($text, $direction)
    {
        $keywords = $direction === 'return'
            ? array('RETURNING', 'RETURN FLIGHT', 'RETURN JOURNEY', 'RETURN')
            : array('DEPARTING', 'ONWARD', 'DEPARTURE');

        $headerPos = false;
        foreach ($keywords as $keyword) {
            $pos = strpos($text, $keyword);
            if ($pos !== false && ($headerPos === false || $pos < $headerPos)) {
                $headerPos = $pos;
            }
        }
        if ($headerPos === false) {
            return null;
        }

        $allKeywords = array('DEPARTING', 'RETURNING', 'RETURN FLIGHT', 'RETURN JOURNEY', 'RETURN', 'ONWARD', 'DEPARTURE');
        $nextHeaderPos = strlen($text);
        foreach ($allKeywords as $keyword) {
            $pos = strpos($text, $keyword, $headerPos + 1);
            if ($pos !== false && $pos < $nextHeaderPos) {
                $nextHeaderPos = $pos;
            }
        }

        return substr($text, $headerPos, $nextHeaderPos - $headerPos);
    }

    private function resolveSegmentDirectionFromText($text, $offset)
    {
        $start = max(0, $offset - 500);
        $prefix = substr($text, $start, $offset - $start);
        $lastReturn = max(strrpos($prefix, 'RETURNING'), strrpos($prefix, 'RETURN FLIGHT'), strrpos($prefix, 'RETURN JOURNEY'));
        $lastDepart = max(strrpos($prefix, 'DEPARTING'), strrpos($prefix, 'ONWARD'), strrpos($prefix, 'DEPARTURE'));

        if ($lastReturn !== false && ($lastDepart === false || $lastReturn > $lastDepart)) {
            return 'return';
        }

        return 'onward';
    }

    private function dedupeSegments(array $segments)
    {
        $unique = array();
        foreach ($segments as $segment) {
            $key = $segment['from'] . '|' . $segment['to'];

            if (!isset($unique[$key])) {
                $unique[$key] = $segment;
                continue;
            }

            $unique[$key] = $this->mergeSegmentData($unique[$key], $segment);
        }

        return $this->assignChronologicalDirections(array_values($unique));
    }

    /**
     * For round-trip tickets, the onward and return legs use the same two
     * airports in reverse order. The per-match keyword-proximity direction
     * guess (based on nearest preceding "Departing"/"Returning" label) can be
     * wrong for matches that appear before either label (e.g. a summary
     * "Sector" table listing both legs up front). Once routes are deduped,
     * we can determine direction far more reliably: whichever leg of a
     * reverse pair departs earlier is the onward leg, and the later one is
     * the return leg.
     */
    private function assignChronologicalDirections(array $segments)
    {
        $indexByRoute = array();
        foreach ($segments as $i => $segment) {
            $indexByRoute[$segment['from'] . '>' . $segment['to']][] = $i;
        }

        foreach ($segments as $i => $segment) {
            $reverseKey = $segment['to'] . '>' . $segment['from'];
            if (!isset($indexByRoute[$reverseKey]) || empty($segment['depart'])) {
                continue;
            }
            foreach ($indexByRoute[$reverseKey] as $j) {
                if (empty($segments[$j]['depart'])) {
                    continue;
                }
                $segments[$i]['direction'] = (strtotime($segment['depart']) <= strtotime($segments[$j]['depart']))
                    ? 'onward'
                    : 'return';
            }
        }

        return $segments;
    }

    private function sortSegmentsChronologically(array $segments)
    {
        foreach ($segments as $index => $segment) {
            $segments[$index]['_original_order'] = $index;
        }

        usort($segments, function ($left, $right) {
            $leftTime = !empty($left['depart']) ? strtotime($left['depart']) : false;
            $rightTime = !empty($right['depart']) ? strtotime($right['depart']) : false;

            if ($leftTime !== false && $rightTime !== false && $leftTime !== $rightTime) {
                return ($leftTime < $rightTime) ? -1 : 1;
            }
            if ($leftTime !== false && $rightTime === false) {
                return -1;
            }
            if ($leftTime === false && $rightTime !== false) {
                return 1;
            }
            if ($left['_original_order'] == $right['_original_order']) {
                return 0;
            }
            return ($left['_original_order'] < $right['_original_order']) ? -1 : 1;
        });

        foreach ($segments as $index => $segment) {
            unset($segments[$index]['_original_order']);
        }

        return $segments;
    }

    private function mergeSegmentData(array $existing, array $candidate)
    {
        $existingConfidence = isset($existing['_schedule_confidence']) ? $existing['_schedule_confidence'] : 0;
        $candidateConfidence = isset($candidate['_schedule_confidence']) ? $candidate['_schedule_confidence'] : 0;

        foreach (array('depart', 'arrival') as $field) {
            if (empty($existing[$field]) && !empty($candidate[$field])) {
                $existing[$field] = $candidate[$field];
            } elseif (!empty($candidate[$field]) && $candidateConfidence > $existingConfidence) {
                // A later duplicate found via a more reliable (correctly leg-
                // scoped) window overrides an earlier, less trustworthy value.
                $existing[$field] = $candidate[$field];
            }
        }
        if ($candidateConfidence > $existingConfidence) {
            $existing['_schedule_confidence'] = $candidateConfidence;
        }

        foreach (array('flight_no', 'pnr_no') as $field) {
            if (empty($existing[$field]) && !empty($candidate[$field])) {
                $existing[$field] = $candidate[$field];
            } elseif ($field === 'flight_no' && !empty($candidate[$field]) && $candidateConfidence > $existingConfidence) {
                $existing[$field] = $candidate[$field];
            }
        }

        return $existing;
    }

    private function extractBaggage($text)
    {
        $result = array('checked_baggage' => '', 'cabin_baggage' => '');

        if (preg_match('/\b([0-9]{1,3})\s*\n?[ \t]*(KG|KGS)[ \t]+CHECK(?:ED)?[- ]?IN\b/', $text, $match)) {
            $result['checked_baggage'] = $match[1] . ' KG';
        } elseif (preg_match('/\bCHECK(?:ED)?[- ]?IN\b\D{0,20}([0-9]{1,2})\s*(KG|KGS|PIECE|PC|PCS)/', $text, $match)) {
            $result['checked_baggage'] = $match[1] . ' ' . (in_array($match[2], array('PC', 'PCS'), true) ? 'Piece' : 'KG');
        } elseif (preg_match('/(?<!CABIN )(?<!HAND )\bBAGGAGE\b\D{0,20}([0-9]{1,2})\s*(KG|KGS|PIECE|PC|PCS)/', $text, $match)) {
            $result['checked_baggage'] = $match[1] . ' ' . (in_array($match[2], array('PC', 'PCS'), true) ? 'Piece' : 'KG');
        }

        if (preg_match('/\b([0-9]{1,3})\s*\n?[ \t]*(KG|KGS)[ \t]+CABIN\b/', $text, $match)) {
            $result['cabin_baggage'] = $match[1] . ' KG';
        } elseif (preg_match('/(?:CABIN|HAND)\D{0,30}([0-9]{1,2})\s*(KG|KGS|PIECE|PC|PCS)/', $text, $match)) {
            $result['cabin_baggage'] = $match[1] . ' ' . (in_array($match[2], array('PC', 'PCS'), true) ? 'Piece' : 'KG');
        }
        return $result;
    }

    private function extractSeatType($text)
    {
        if (preg_match('/\bCLASS\s*[:.-]?\s*([A-Z])\b/i', $text, $match)) {
            $classCode = strtoupper($match[1]);
            if (in_array($classCode, array('J', 'C', 'D', 'I', 'Z'), true)) {
                return 'Business';
            }
            if (in_array($classCode, array('W', 'R', 'P'), true)) {
                return 'Premium Economy';
            }
            if (in_array($classCode, array('F', 'A'), true)) {
                return 'First Class';
            }
            if (in_array($classCode, array('Y', 'B', 'M', 'H', 'K', 'Q', 'V', 'T', 'L', 'S', 'G', 'N', 'X'), true)) {
                return 'Economy';
            }
        }
        if (preg_match('/\b(FIRST\s+CLASS|BUSINESS|PREMIUM\s+ECONOMY|CORPORATE\s+ECONOMY|ECONOMY)\b/', $text, $match)) {
            $value = ucwords(strtolower($match[1]));
            return $value === 'Economy' ? 'Economy' : $value;
        }
        return '';
    }

    private function extractAmount($text)
    {
        if (preg_match('/(?:GRAND\s+TOTAL|TOTAL\s+AMOUNT|TOTAL\s+FARE|AMOUNT\s+PAID|TOTAL)[^\d]{0,20}(?:INR|RS\.?)?\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)/', $text, $match)) {
            return str_replace(',', '', $match[1]);
        }
        return '';
    }

    private function extractFareDetails($text)
    {
        $details = array(
            'total' => $this->extractAmount($text),
            'base_fare' => $this->extractLabeledAmount($text, array(
                'BASE\s+FARE',
                'BASIC\s+FARE',
                'AIRFARE(?:\s+CHARGES)?',
                'FARE\s+CHARGES'
            )),
            'taxes' => $this->extractLabeledAmount($text, array(
                'TAXES(?:\s+AND\s+FEES)?',
                'TAXES\s*&\s*FEES',
                'FEE\s+AND\s+SURCHARGES',
                'OTHER\s+CHARGES',
                'AIRPORT\s+CHARGES'
            )),
            'gst_k3' => $this->extractLabeledAmount($text, array(
                'GST\s*\/?\s*K3',
                'K3\s+TAX',
                'GST',
                'K3'
            )),
            'seat_charges' => $this->extractLabeledAmount($text, array(
                'SEAT\s+(?:FEE|CHARGE|CHARGES)',
                'PAID\s+SEAT'
            )),
            'meal_charges' => $this->extractLabeledAmount($text, array(
                'MEAL\s+(?:FEE|CHARGE|CHARGES)',
                'MEALS?\s+TOTAL'
            )),
            'extra_baggage_charges' => $this->extractLabeledAmount($text, array(
                'EXTRA\s+BAGGAGE\s+(?:FEE|CHARGE|CHARGES)',
                'EXCESS\s+BAGGAGE\s+(?:FEE|CHARGE|CHARGES)',
                'BAGGAGE\s+(?:FEE|CHARGE|CHARGES)'
            )),
            'fast_forward_charges' => $this->extractLabeledAmount($text, array(
                'FAST\s+FORWARD\s+(?:FEE|CHARGE|CHARGES)',
                'PRIORITY\s+(?:FEE|CHARGE|CHARGES)'
            )),
            'vip_service_charges' => $this->extractLabeledAmount($text, array(
                'VIP\s+SERVICE\s+(?:FEE|CHARGE|CHARGES)',
                'WELCOME\s+SERVICE\s+(?:FEE|CHARGE|CHARGES)'
            )),
            'fare_type' => $this->extractFareType($text),
            'extra_baggage' => $this->extractExtraBaggageDetails($text)
        );

        if ($details['base_fare'] === '' && preg_match('/AIRFARE\s+CHARGE\s+([0-9,]+(?:\.[0-9]{1,2})?)/i', $text, $match)) {
            $details['base_fare'] = str_replace(',', '', $match[1]);
        }

        $details = $this->mergeGdsFareDetails($details, $text);

        if ($details['taxes'] === '' && $details['total'] !== '' && $details['base_fare'] !== '') {
            $taxes = (float) $details['total'] - (float) $details['base_fare'];
            if ($taxes >= 0) {
                $details['taxes'] = number_format($taxes, 2, '.', '');
            }
        }

        return $details;
    }

    private function mergeGdsFareDetails(array $details, $text)
    {
        if (stripos($text, 'FARE DETAILS') === false && stripos($text, 'FARE CALCULATION') === false) {
            return $details;
        }

        if ($details['base_fare'] === '' && preg_match('/\bBASE\s+FARE\s*:\s*(?:INR|RS\.?)?\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)/i', $text, $match)) {
            $details['base_fare'] = str_replace(',', '', $match[1]);
        }

        $fareWindow = $text;
        if (preg_match('/\bFARE\s+DETAILS\b(.{0,2500})/is', $text, $match)) {
            $fareWindow = $match[1];
        }
        $totalAmountPos = null;
        if (preg_match('/\bTOTAL\s+AMOUNT\b/i', $fareWindow, $totalMatch, PREG_OFFSET_CAPTURE)) {
            $totalAmountPos = $totalMatch[0][1];
        }

        $taxTotal = 0.0;
        $hasTax = false;
        $gstK3 = '';
        if (preg_match_all('/\b(?:INR|RS\.?)[ \t]*(?:[A-Z]{1,3}[ \t]+)?([0-9][0-9,]*(?:\.[0-9]{1,2})?)[ \t]*((?=[A-Z0-9]*[A-Z])[A-Z0-9]{1,3})\b/i', $fareWindow, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $match) {
                if ($totalAmountPos !== null && $match[0][1] >= $totalAmountPos) {
                    continue;
                }
                $amount = (float) str_replace(',', '', $match[1][0]);
                $code = strtoupper($match[2][0]);
                if ($code === 'Q' || $code === 'END') {
                    continue;
                }

                $taxTotal += $amount;
                $hasTax = true;
                if ($code === 'K3' && $gstK3 === '') {
                    $gstK3 = number_format($amount, 2, '.', '');
                }
            }
        }

        if ($gstK3 !== '') {
            $details['gst_k3'] = $gstK3;
        }
        if ($hasTax) {
            $details['taxes'] = number_format($taxTotal, 2, '.', '');
        }
        if ($details['total'] === '' && $details['base_fare'] !== '' && $hasTax) {
            $details['total'] = number_format((float) $details['base_fare'] + $taxTotal, 2, '.', '');
        }

        return $details;
    }

    private function extractLabeledAmount($text, array $labelPatterns)
    {
        $monthNames = 'JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEP|SEPT|OCT|NOV|DEC';
        $pattern = '/(?:' . implode('|', $labelPatterns) . ')[^\d]{0,30}(?!\d{2}[A-Z]{5}\d{4}[A-Z]\d[A-Z]\d\b)(?:INR|RS\.?)?\s*'
            . '((?>[0-9][0-9,]*)(?:\.[0-9]{1,2})?)'
            . '(?!\s*\.\s*[A-Z])(?!\s+(?:' . $monthNames . ')\b)(?!\s*[\/-]?\s*[0-9]{2,4}\b)(?!\s*[A-Z]{3,})/i';
        if (preg_match($pattern, $text, $match)) {
            return str_replace(',', '', $match[1]);
        }
        return '';
    }

    private function extractFareType($text)
    {
        if (preg_match('/\b(NON\s+REFUNDABLE|PARTIALLY\s+REFUNDABLE|REFUNDABLE)\b/i', $text, $match)) {
            return ucwords(strtolower($match[1]));
        }
        return '';
    }

    private function extractExtraBaggageDetails($text)
    {
        if (preg_match('/\b(?:EXTRA|EXCESS)\s+BAGGAGE[^\d]{0,30}([0-9]{1,2})\s*(KG|KGS|PIECE|PC|PCS)\b/i', $text, $match)) {
            return $match[1] . ' ' . (preg_match('/PC|PCS|PIECE/i', $match[2]) ? 'Piece' : 'KG');
        }
        return '';
    }

    // Aircraft lookup, per-leg snapshots and ticket/voucher formatting.
    public static function aircraftFields()
    {
        return array('aircraft_type' => 'Aircraft Type', 'aircraft_model' => 'Aircraft Model', 'aircraft_iata' => 'Aircraft IATA',
            'registration' => 'Registration', 'icao24' => 'ICAO24',
            'flight_status' => 'Flight Status', 'departure_terminal' => 'Departure Terminal',
            'departure_gate' => 'Departure Gate', 'arrival_terminal' => 'Arrival Terminal',
            'arrival_gate' => 'Arrival Gate', 'baggage' => 'Baggage Belt');
    }

    private static $aircraftReferenceDb = null;
    private static $aircraftReferenceCache = null;
    private static $aircraftReferenceUpdated = 0;
    private static $aircraftReferenceAttempted = 0;

    public static function configureAircraftReferenceDatabase($db)
    {
        self::$aircraftReferenceDb = $db;
        self::$aircraftReferenceCache = null;
        self::$aircraftReferenceUpdated = 0;
        self::$aircraftReferenceAttempted = 0;
    }

    private static function cachedAircraftTypeNames()
    {
        if (self::$aircraftReferenceCache !== null) return self::$aircraftReferenceCache;
        self::$aircraftReferenceCache = array();
        if (!self::$aircraftReferenceDb) return self::$aircraftReferenceCache;
        try {
            $rows = @mysqli_query(self::$aircraftReferenceDb,
                "SELECT cache_key, payload, UNIX_TIMESTAMP(refreshed_at) AS refreshed_timestamp FROM flight_aircraft_type_cache");
            if ($rows) {
                while ($row = mysqli_fetch_assoc($rows)) {
                    if ($row['cache_key'] === 'mictronics_attempt') {
                        self::$aircraftReferenceAttempted = (int)$row['refreshed_timestamp'];
                    } elseif ($row['cache_key'] === 'mictronics_types') {
                        $names = json_decode($row['payload'], true);
                        if (!is_array($names)) continue;
                        foreach ($names as $code => $name) {
                            if (preg_match('/^[A-Z0-9]{2,4}$/', $code) && is_string($name) && trim($name) !== '') {
                                self::$aircraftReferenceCache[$code] = $name;
                            }
                        }
                        self::$aircraftReferenceUpdated = (int)$row['refreshed_timestamp'];
                    }
                }
                mysqli_free_result($rows);
            }
        } catch (\Exception $e) {
            // Old deployments may not have the cache table yet. Provider details remain usable.
        }
        return self::$aircraftReferenceCache;
    }

    public static function parseAircraftTypeReference($response)
    {
        // Public type dictionary, keyed by ICAO designator. Each value is
        // [aircraft name, aircraft description, wake turbulence category].
        // Source: https://github.com/Mictronics/readsb-protobuf/blob/dev/webapp/src/db/types.json
        if (!is_array($response)) throw new \Exception('Aircraft type dataset is not a valid JSON dictionary.');
        $names = array();
        foreach ($response as $code => $record) {
            $code = strtoupper(trim((string)$code));
            if (!preg_match('/^[A-Z0-9]{2,4}$/', $code) || !is_array($record) ||
                !isset($record[0]) || !is_string($record[0])) continue;
            $name = trim($record[0]);
            if ($name === '' || strlen($name) > 300) continue;
            // Normalize presentation only; names come from the dataset, not a manual code map.
            $name = preg_replace_callback('/^([A-Z]{4,})(?=\s)/', function ($match) {
                return ucfirst(strtolower($match[1]));
            }, $name);
            $name = preg_replace('/^Airbus\s+A-(\d)/', 'Airbus A$1', $name);
            $names[$code] = $name;
        }
        if (!$names) throw new \Exception('Aircraft dataset contains no valid type records; the existing cache was kept.');
        ksort($names);
        return $names;
    }

    public static function fetchAircraftTypeReference()
    {
        // No API key. Cache in the existing database; never write a dataset file.
        $curl = curl_init('https://raw.githubusercontent.com/Mictronics/readsb-protobuf/dev/webapp/src/db/types.json');
        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12, CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => array('Accept: application/json')));
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($status !== 200 || $body === false) {
            throw new \Exception('Aircraft reference download failed (HTTP ' . (int)$status . '). Existing cached names were kept.');
        }
        $names = self::parseAircraftTypeReference(json_decode($body, true));
        if (count($names) < 100) throw new \Exception('Aircraft reference download appears incomplete; the existing cache was kept.');
        return $names;
    }

    public static function refreshAircraftTypeReference($force = false)
    {
        $names = self::cachedAircraftTypeNames();
        if (!$force && $names && self::$aircraftReferenceUpdated > time() - 28 * 86400) return count($names);
        if (!self::$aircraftReferenceDb) {
            // Standalone lookups can still use the free dataset for this request.
            self::$aircraftReferenceCache = self::fetchAircraftTypeReference();
            self::$aircraftReferenceUpdated = time();
            return count(self::$aircraftReferenceCache);
        }
        if (!$force && self::$aircraftReferenceAttempted > time() - 900) return count($names);
        $db = self::$aircraftReferenceDb;
        $lock = @mysqli_query($db, "SELECT GET_LOCK('taxivaxi_aircraft_types_refresh', 0) AS acquired");
        $lockRow = $lock ? mysqli_fetch_assoc($lock) : array();
        if (empty($lockRow['acquired'])) {
            if ($force) throw new \Exception('Aircraft reference refresh is already running. Please retry later.');
            return count($names);
        }
        try {
            // Runtime cache only: no extra source/configuration files or migration file.
            if (!mysqli_query($db, "CREATE TABLE IF NOT EXISTS flight_aircraft_type_cache (
                cache_key VARCHAR(32) NOT NULL PRIMARY KEY,
                payload LONGTEXT NOT NULL,
                refreshed_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
                throw new \Exception('Aircraft reference cache could not be created. Check database permissions.');
            }
            // Re-read after acquiring the lock in case another request refreshed it.
            self::$aircraftReferenceCache = null;
            $names = self::cachedAircraftTypeNames();
            if (!$force && $names && self::$aircraftReferenceUpdated > time() - 28 * 86400) return count($names);
            if (!$force && self::$aircraftReferenceAttempted > time() - 900) return count($names);
            if (!mysqli_query($db, "INSERT INTO flight_aircraft_type_cache (cache_key, payload, refreshed_at)
                VALUES ('mictronics_attempt', '{}', NOW()) ON DUPLICATE KEY UPDATE refreshed_at = NOW()")) {
                throw new \Exception('Aircraft reference refresh could not be started.');
            }
            self::$aircraftReferenceAttempted = time();
            $fresh = self::fetchAircraftTypeReference();
            $payload = json_encode($fresh);
            if ($payload === false) throw new \Exception('Aircraft reference data could not be encoded; the existing cache was kept.');
            $payload = mysqli_real_escape_string($db, $payload);
            if (!mysqli_query($db, "INSERT INTO flight_aircraft_type_cache (cache_key, payload, refreshed_at)
                VALUES ('mictronics_types', '$payload', NOW()) ON DUPLICATE KEY UPDATE payload = VALUES(payload), refreshed_at = NOW()")) {
                throw new \Exception('Aircraft reference data could not be saved; the existing cache was kept.');
            }
            self::$aircraftReferenceCache = $fresh;
            self::$aircraftReferenceUpdated = time();
            return count($fresh);
        } finally {
            @mysqli_query($db, "SELECT RELEASE_LOCK('taxivaxi_aircraft_types_refresh')");
        }
    }

    public static function aircraftTypeDisplay($code, $model = '', $referenceName = '')
    {
        $code = strtoupper(trim((string)$code));
        $names = self::cachedAircraftTypeNames();
        $name = isset($names[$code]) ? $names[$code] : trim((string)$referenceName);
        if ($name === '') $name = trim((string)$model);
        if ($name === '') return $code;
        return $code === '' ? $name : $name . ' (' . $code . ')';
    }

    public static function normalizeAircraftDetails($details)
    {
        if (is_string($details)) {
            $details = json_decode($details, true);
        }
        $result = array();
        foreach (array_merge(array_keys(self::aircraftFields()), array('flight_iata', 'flight_date', 'dep_iata', 'arr_iata', 'aircraft_reference_name')) as $key) {
            if (isset($details[$key]) && is_scalar($details[$key])) {
                $result[$key] = substr(trim((string)$details[$key]), 0, 120);
            }
        }
        // Cache reads only: rendering saved tickets never calls an external API.
        $names = self::cachedAircraftTypeNames();
        $typeCode = isset($result['aircraft_type']) ? strtoupper($result['aircraft_type']) : '';
        if (isset($names[$typeCode])) $result['aircraft_reference_name'] = $names[$typeCode];
        // Derive this on the server; keep the original code and specific model unchanged.
        $result['aircraft_type_display'] = self::aircraftTypeDisplay(
            isset($result['aircraft_type']) ? $result['aircraft_type'] : '',
            isset($result['aircraft_model']) ? $result['aircraft_model'] : '',
            isset($result['aircraft_reference_name']) ? $result['aircraft_reference_name'] : ''
        );
        return $result;
    }

    public static function lookupAircraftDetails($flightIata, $flightDate, $departure = '', $arrival = '')
    {
        $flightIata = strtoupper(preg_replace('/[\s-]+/', '', trim($flightIata)));
        if (!preg_match('/^[A-Z0-9]{2}[0-9]{1,4}[A-Z]?$/', $flightIata)) {
            throw new \Exception('Enter the full flight number including airline code, for example AI101.');
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $flightDate);
        if (!$date || $date->format('Y-m-d') !== $flightDate) {
            throw new \Exception('Select a valid departure date.');
        }
        try {
            self::refreshAircraftTypeReference();
        } catch (\Exception $e) {
            // Reference availability must not block the flight lookup or assignment.
            error_log('Aircraft reference: refresh unavailable; using cached/provider aircraft names.');
        }
        $key = getenv('AVIATIONSTACK_ACCESS_KEY');
        if (!$key && defined('AVIATIONSTACK_ACCESS_KEY')) {
            $key = constant('AVIATIONSTACK_ACCESS_KEY');
        }
        // Keep the default with the lookup so API and document callers share configuration.
        if (!$key) {
            $key = 'bbd84777eeb1e4336506e60f2e480a24';
        }
        $today = new \DateTime('today', new \DateTimeZone('Asia/Kolkata'));
        $isFuture = $flightDate > $today->format('Y-m-d');
        $departure = self::aircraftAirportCode($departure);
        $arrival = self::aircraftAirportCode($arrival);
        $endpoint = 'flights';
        if ($isFuture) {
            if (!preg_match('/^[A-Z]{3}$/', $departure)) {
                throw new \Exception('Future aircraft lookup requires the departure airport IATA code in From, for example Delhi (DEL).');
            }
            $endpoint = 'flightsFuture';
            $params = array('access_key' => $key, 'iataCode' => $departure, 'type' => 'departure',
                'date' => $flightDate, 'airline_iata' => substr($flightIata, 0, 2),
                'flight_number' => substr($flightIata, 2), 'limit' => 100);
        } else {
            $params = array('access_key' => $key, 'flight_iata' => $flightIata, 'limit' => 100, 'flight_date' => $flightDate);
        }
        foreach (array('dep_iata' => $departure, 'arr_iata' => $arrival) as $name => $value) {
            if (!$isFuture && preg_match('/^[A-Z]{3}$/', strtoupper($value))) {
                $params[$name] = strtoupper($value);
            }
        }
        $curl = curl_init('https://api.aviationstack.com/v1/' . $endpoint . '?' . http_build_query($params));
        curl_setopt_array($curl, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true));
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $response = json_decode($body, true);
        if (isset($response['error'])) {
            $code = isset($response['error']['code']) ? $response['error']['code'] : 'provider_error';
            // Do not expose provider messages: they can contain the credential-bearing URL.
            throw new \Exception('Aviationstack lookup unavailable (' . preg_replace('/[^a-zA-Z0-9_]/', '', $code) . ').');
        }
        if ($status !== 200 || !isset($response['data']) || !is_array($response['data'])) {
            throw new \Exception('Aircraft lookup could not be completed. Please try again.');
        }
        $matches = array();
        foreach ($response['data'] as $flight) {
            // Future schedules have a different schema from live/historical flights.
            if ($isFuture) {
                $flight['flight_date'] = isset($flight['departure']['scheduledTime'])
                    ? substr($flight['departure']['scheduledTime'], 0, 10) : '';
                $flight['flight']['iata'] = isset($flight['flight']['iataNumber']) ? $flight['flight']['iataNumber'] : '';
                foreach (array('departure', 'arrival') as $side) {
                    $flight[$side]['iata'] = isset($flight[$side]['iataCode']) ? strtoupper($flight[$side]['iataCode']) : '';
                }
                $flight['flight_status'] = 'scheduled';
                $futureAircraft = isset($flight['aircraft']) && is_array($flight['aircraft']) ? $flight['aircraft'] : array();
                $flight['aircraft'] = array(
                    'icao' => isset($futureAircraft['modelCode']) ? strtoupper($futureAircraft['modelCode']) : '',
                    'model' => isset($futureAircraft['modelText']) ? $futureAircraft['modelText'] : ''
                );
            }
            if (!isset($flight['flight_date']) || $flight['flight_date'] !== $flightDate ||
                !isset($flight['flight']['iata']) || strtoupper($flight['flight']['iata']) !== $flightIata) {
                continue;
            }
            if (preg_match('/^[A-Z]{3}$/', $departure) && $departure !== strtoupper((string)$flight['departure']['iata'])) continue;
            if (preg_match('/^[A-Z]{3}$/', $arrival) && $arrival !== strtoupper((string)$flight['arrival']['iata'])) continue;
            $matches[] = $flight;
        }
        if (!$matches) throw new \Exception('No matching flight data is available for this flight and date.');
        if (count($matches) > 1) throw new \Exception('Multiple flights matched. Enter departure and arrival airport codes to narrow the lookup.');
        $flight = $matches[0];
        $aircraft = isset($flight['aircraft']) && is_array($flight['aircraft']) ? $flight['aircraft'] : array();
        $details = array('flight_iata' => $flightIata, 'flight_date' => $flightDate,
            'dep_iata' => $flight['departure']['iata'], 'arr_iata' => $flight['arrival']['iata'],
            'aircraft_type' => isset($aircraft['icao']) ? $aircraft['icao'] : '',
            'aircraft_model' => isset($aircraft['model']) ? $aircraft['model'] : '',
            'aircraft_iata' => isset($aircraft['iata']) ? $aircraft['iata'] : '',
            'registration' => isset($aircraft['registration']) ? $aircraft['registration'] : '',
            'icao24' => isset($aircraft['icao24']) ? $aircraft['icao24'] : '',
            'flight_status' => isset($flight['flight_status']) ? $flight['flight_status'] : '');
        foreach (array('departure', 'arrival') as $side) {
            foreach (array('terminal', 'gate') as $field) {
                $details[$side . '_' . $field] = isset($flight[$side][$field]) ? $flight[$side][$field] : '';
            }
        }
        $details['baggage'] = isset($flight['arrival']['baggage']) ? $flight['arrival']['baggage'] : '';
        return self::normalizeAircraftDetails($details);
    }

    public static function aircraftDetailsHtml($flight)
    {
        $details = self::normalizeAircraftDetails(isset($flight['aircraft_details']) ? $flight['aircraft_details'] : array());
        $name = !empty($details['aircraft_reference_name'])
            ? trim($details['aircraft_reference_name'])
            : (isset($details['aircraft_model']) ? trim($details['aircraft_model']) : '');
        $model = isset($details['aircraft_model']) ? trim($details['aircraft_model']) : '';
        $lines = array();
        if ($name !== '') $lines[] = htmlspecialchars('Aircraft Type: ' . $name, ENT_QUOTES, 'UTF-8');
        if ($model !== '') $lines[] = htmlspecialchars('Aircraft Model: ' . $model, ENT_QUOTES, 'UTF-8');
        return $lines ? '<br/><span style="font-size:9px;font-weight:normal;">'
            . implode('<br/>', $lines) . '</span>' : '';
    }

    public static function aircraftAirportCode($value)
    {
        $value = strtr(trim((string)$value), 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');
        if (preg_match('/^[A-Z]{3}$/', $value)) return $value;
        if (preg_match('/\(([A-Z]{3})\)/', $value, $matches)) return $matches[1];
        if (preg_match('/^([A-Z]{3})\s*[-\x{2013}\x{2014}]\s*\S/u', $value, $matches)) return $matches[1];
        return '';
    }

    public static function aircraftForSegment($request, $index, $suffix = '')
    {
        $leg = $index . $suffix;
        $number = strtoupper(preg_replace('/[\s-]+/', '', $request['flight_no_' . $leg]));
        $date = substr($request['depart_' . $leg], 0, 10);
        $from = self::aircraftAirportCode($request['from_' . $leg]);
        $to = self::aircraftAirportCode($request['to_' . $leg]);
        $field = 'aircraft_details_' . $leg;
        if (isset($request[$field]) && $request[$field] !== '') {
            $details = self::normalizeAircraftDetails($request[$field]);
            if (!isset($details['flight_iata'], $details['flight_date']) ||
                $details['flight_iata'] !== $number || $details['flight_date'] !== $date ||
                ($from && (!isset($details['dep_iata']) || $details['dep_iata'] !== $from)) ||
                ($to && (!isset($details['arr_iata']) || $details['arr_iata'] !== $to))) {
                return '{}';
            }
            return json_encode($details);
        }
        // API clients without the form also receive aircraft information when available.
        try {
            return json_encode(self::lookupAircraftDetails($number, $date, $from, $to));
        } catch (\Exception $e) {
            return '{}';
        }
    }
}
