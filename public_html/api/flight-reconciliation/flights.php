<?php

ini_set('memory_limit', '-1');
set_time_limit(1800);
error_reporting(E_ERROR | E_PARSE);

include "../common.php";
require_once "../db.php";
require_once "../Rest.inc.php";

class FlightReconciliation extends REST
{
    public $data = "";
    private $db = null;

    public function __construct()
    {
        parent::__construct();
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if (!$this->db || !mysqli_select_db($this->db, DB)) {
            throw new Exception('Unable to connect to the flight database.');
        }
    }

    public function __destruct()
    {
        if ($this->db) {
            mysqli_close($this->db);
        }
    }

    public function processApi()
    {
        $func = strtolower(trim(str_replace('/', '', isset($_REQUEST['request']) ? $_REQUEST['request'] : '')));
        if ((int) method_exists($this, $func) > 0) {
            $this->$func();
        } else {
            $this->response('', 404);
        }
    }

    private function previewFlightReconciliation()
    {
        $this->handleReconciliation();
    }

    private function correctTcsCancellationReconciliation()
    {
        try {
            $actorId = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
            if (!$this->canAccessFlightReconciliation($actorId)) {
                throw new Exception('You are not authorized to correct flight reconciliation.');
            }
            $extendedBookingId = isset($this->_request['booking_id']) ? (int)$this->_request['booking_id'] : 0;
            if ($extendedBookingId <= 0) {
                throw new Exception('A valid extended booking is required.');
            }
            $result = $this->applyTcsCancellationCorrection($extendedBookingId, $actorId);
            $this->response($this->json(array(
                'success' => '1', 'error' => '',
                'message' => $result['message'], 'response' => $result
            )), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => '0', 'error' => $e->getMessage())), 200);
        }
    }

    private function downloadFlightReconciliation()
    {
        try {
            $actorId = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
            if (!$this->canAccessFlightReconciliation($actorId)) {
                throw new Exception('You are not authorized to download flight reconciliation.');
            }
            $scope = $this->validatedScope();
            $this->outputReconciliationWorkbook($this->buildReconciliationReport($scope), $scope);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => '0', 'error' => $e->getMessage())), 200);
        }
    }

    private function getFlightReconciliationBillingEntities()
    {
        try {
            $actorId = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
            if (!$this->canAccessFlightReconciliation($actorId)) {
                throw new Exception('You are not authorized to view flight reconciliation.');
            }
            $companyId = isset($this->_request['company_id']) ? (int)$this->_request['company_id'] : 0;
            if ($companyId <= 0) {
                $this->response($this->json(array('success' => '1', 'error' => '',
                    'response' => array('BillingEntities' => array()))), 200);
            }
            $entities = $this->fetchAll("SELECT id, entity_name FROM billing_entities
                WHERE admin_id=$companyId ORDER BY entity_name");
            $this->response($this->json(array('success' => '1', 'error' => '',
                'response' => array('BillingEntities' => $entities))), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => '0', 'error' => $e->getMessage())), 200);
        }
    }

    private function handleReconciliation()
    {
        try {
            $actorId = $this->checkTaxivaxiAdmin(isset($this->_request['access_token']) ? $this->_request['access_token'] : '');
            if (!$this->canAccessFlightReconciliation($actorId)) {
                throw new Exception('You are not authorized to view flight reconciliation.');
            }
            $scope = $this->validatedScope();
            $report = $this->buildReconciliationReport($scope);

            $this->response($this->json(array(
                'success' => '1',
                'error' => '',
                'message' => 'Flight reconciliation result generated. No records were updated.',
                'response' => $report
            )), 200);
        } catch (Exception $e) {
            $this->response($this->json(array('success' => '0', 'error' => $e->getMessage())), 200);
        }
    }

       private function buildReconciliationReport($scope)
    {
        $t = microtime(true);
        $rows = $this->findDerivativeRows($scope);
        error_log('recon derivative: ' . round(microtime(true) - $t, 2) . 's'); $t = microtime(true);
        $legacyRows = $this->findLegacyRows($scope);
        error_log('recon legacy: ' . round(microtime(true) - $t, 2) . 's'); $t = microtime(true);
        $profitabilityRows = $this->findProfitabilityRows($scope);
        error_log('recon profit: ' . round(microtime(true) - $t, 2) . 's'); $t = microtime(true);
        $partialPassengerRows = $this->findPartialPassengerRows($scope);
        error_log('recon partial: ' . round(microtime(true) - $t, 2) . 's'); $t = microtime(true);
        $refundExcessRows = $this->findRefundExcessRows($scope);
        error_log('recon refund: ' . round(microtime(true) - $t, 2) . 's');

        $errors = array();
        $dcTotalMistakes = 0;
        $resultRows = array();

        foreach ($rows as $row) {
            try {
                $formattedRow = $this->formatRow($row, $this->calculateExpected($row));
                if ($formattedRow['dc_total_mistake']) {
                    $dcTotalMistakes++;
                }
                $resultRows[] = $formattedRow;
            } catch (Exception $e) {
                $errors[] = $row['reference_no'] . ': ' . $e->getMessage();
            }
        }

        foreach ($legacyRows as $legacy) {
            $resultRows[] = $this->formatLegacyRow($legacy);
        }

        return array(
            'rows' => $resultRows,
            'profitability_rows' => $profitabilityRows,
            'partial_passenger_rows' => $partialPassengerRows,
            'refund_excess_rows' => $refundExcessRows,
            'summary' => array(
                'reviewed' => count($resultRows),
                'profitability_issues' => count($profitabilityRows),
                'partial_passenger_issues' => count($partialPassengerRows),
                'refund_excess_issues' => count($refundExcessRows),
                'derivatives_created' => 0,
                'calculations_updated' => 0,
                'dc_total_mistakes' => $dcTotalMistakes,
                'errors' => count($errors)
            ),
            'errors' => $errors
        );
    }

    private function formatLegacyRow($legacy)
    {
        return array(
            'booking_id' => (int)$legacy['booking_id'],
            'reference_no' => $legacy['reference_no'],
            'main_reference_no' => $legacy['reference_no'],
            'target_reference_no' => $legacy['reference_no'] . '-' . $legacy['reconciliation_type'],
            'type' => $legacy['reconciliation_type'],
            'company' => $legacy['corporate_name'],
            'billing_entity' => $legacy['billing_entity'],
            'main_from_city' => $legacy['from_city'],
            'main_to_city' => $legacy['to_city'],
            'main_trip_type' => $legacy['trip_type'],
            'main_no_of_seats' => (int)$legacy['no_of_seats'],
            'main_assigned_by_agent' => $legacy['main_assigned_by_agent'],
            'main_booking_date' => $legacy['booking_date'],
            'main_journey_date' => $legacy['journey_date'],
            'main_invoice_amount' => (float)$legacy['invoice_sub_total'],
            'main_invoice_total' => (float)$legacy['invoice_total'],
            'main_paid_by_taxivaxi' => (float)$legacy['paid_by_taxivaxi'],
            'extended_exists' => false,
            'extended_from_city' => '',
            'extended_to_city' => '',
            'extended_trip_type' => '',
            'extended_no_of_seats' => 0,
            'extended_assigned_by_agent' => '',
            'extended_booking_date' => '',
            'extended_journey_date' => '',
            'extended_invoice_total' => 0,
            'extended_paid_by_taxivaxi' => 0,
            'booking_date' => $legacy['booking_date'],
            'journey_date' => $legacy['journey_date'],
            'current_amount' => (float)$legacy['invoice_sub_total'],
            'expected_amount' => (float)$legacy['invoice_sub_total'],
            'dc_total_mistake' => false,
            'dc_mistaken_difference' => 0,
            'status' => 'Derivative booking required',
            'main_booking_untouched' => true
        );
    }

    private function outputReconciliationWorkbook($report, $scope)
    {
        $reconciliationHeaders = array(
            'Type', 'Main Reference', 'Main Route', 'Main Trip', 'Main Seats', 'Main Assigned By',
            'Main Booking Date', 'Main Journey Date', 'Main Invoice Amount', 'Main Total',
            'Main Paid by TaxiVaxi', 'Extended Reference', 'Extended Booking Exists', 'Extended Route',
            'Extended Trip', 'Extended Seats', 'Extended Assigned By', 'Extended Booking Date',
            'Extended Journey Date', 'Extended Invoice Amount', 'Extended Total',
            'Extended Paid by TaxiVaxi', 'Expected Amount', 'Result', 'Company', 'Billing Entity',
            'DC Total Mistake'
        );
        $reconciliationRows = array();
        $reconciliationDangerRows = array();
        foreach ($report['rows'] as $index => $row) {
            $excelRow = $index + 5;
            if (!empty($row['dc_total_mistake'])) {
                $reconciliationDangerRows[] = $excelRow;
            }
            $reconciliationRows[] = array(
                $row['type'], $row['main_reference_no'],
                trim($row['main_from_city'] . ' -> ' . $row['main_to_city']), $row['main_trip_type'],
                $row['main_no_of_seats'], $row['main_assigned_by_agent'], $row['main_booking_date'],
                $row['main_journey_date'], $row['main_invoice_amount'], $row['main_invoice_total'],
                $row['main_paid_by_taxivaxi'], $row['target_reference_no'],
                $row['extended_exists'] ? 'Yes' : 'No',
                $row['extended_exists'] ? trim($row['extended_from_city'] . ' -> ' . $row['extended_to_city']) : '',
                $row['extended_trip_type'], $row['extended_no_of_seats'], $row['extended_assigned_by_agent'],
                $row['extended_booking_date'], $row['extended_journey_date'], $row['current_amount'],
                $row['extended_invoice_total'], $row['extended_paid_by_taxivaxi'], $row['expected_amount'],
                $row['status'], $row['company'], $row['billing_entity'],
                $row['dc_total_mistake'] ? 'Yes' : 'No'
            );
        }
        $profitabilityHeaders = array(
            'Type', 'Booking Reference', 'Route', 'Trip', 'Seats', 'Assigned By', 'Booking Date',
            'Journey Date', 'Company', 'Billing Entity', 'Paid by TaxiVaxi', 'Comparison Basis',
            'Compared Amount', 'Loss'
        );
        $profitabilityRows = array();
        foreach ($report['profitability_rows'] as $row) {
            $profitabilityRows[] = array(
                $row['booking_type'], $row['reference_no'], trim($row['from_city'] . ' -> ' . $row['to_city']),
                $row['trip_type'], $row['no_of_seats'], $row['assigned_by_agent'], $row['booking_date'],
                $row['journey_date'], $row['corporate_name'], $row['billing_entity'], $row['vendor_price'],
                $row['comparison_label'], $row['comparison_price'], $row['loss_amount']
            );
        }
        $profitabilityDangerRows = count($profitabilityRows) ? range(5, count($profitabilityRows) + 4) : array();
        $partialPassengerHeaders = array(
            'Type', 'Main Reference', 'Extended Reference', 'Company', 'Billing Entity',
            'Main Route', 'Booking Date', 'Journey Date', 'Main PNR', 'Extended PNR',
            'PNR Issue', 'Main Passengers', 'Affected Passengers', 'Affected Passenger Names',
            'Main Assigned By', 'Extended Assigned By'
        );
        $partialPassengerRows = array();
        foreach ($report['partial_passenger_rows'] as $row) {
            $partialPassengerRows[] = array(
                $row['booking_type'], $row['main_reference_no'], $row['reference_no'],
                $row['corporate_name'], $row['billing_entity'],
                trim($row['from_city'] . ' -> ' . $row['to_city']), $row['booking_date'],
                $row['journey_date'], $row['main_pnr'], $row['extended_pnr'], $row['pnr_issue'],
                $row['main_passenger_count'], $row['affected_passenger_count'],
                $row['affected_passenger_names'], $row['main_assigned_by_agent'],
                $row['extended_assigned_by_agent']
            );
        }

                $refundExcessHeaders = array(
             'Type', 'Booking Reference', 'Route', 'Trip', 'Seats', 'Assigned By', 'Booking Date',
            'Journey Date', 'Company', 'Billing Entity', 'Client Ticket Price',
            'Refund Amount', 'Loss'
        );
        $refundExcessRows = array();
        foreach ($report['refund_excess_rows'] as $row) {
           $refundExcessRows[] = array(
            $row['booking_type'], $row['reference_no'], trim($row['from_city'] . ' -> ' . $row['to_city']),
            $row['trip_type'], $row['no_of_seats'], $row['assigned_by_agent'],
            $row['booking_date'], $row['journey_date'], $row['corporate_name'],
            $row['billing_entity'], $row['client_ticket_price'], $row['refund_amount'],
            $row['loss_amount']
        );
        }
        $refundExcessDangerRows = count($refundExcessRows)
            ? range(5, count($refundExcessRows) + 4) : array();
        $partialPassengerDangerRows = count($partialPassengerRows)
            ? range(5, count($partialPassengerRows) + 4) : array();
        $sheets = array(
            array(
                'name' => 'Reconciliation', 'title' => 'Flight Reconciliation',
                'headers' => $reconciliationHeaders, 'rows' => $reconciliationRows,
                'amount_columns' => array(8, 9, 10, 19, 20, 21, 22),
                'danger_rows' => $reconciliationDangerRows
            ),
            array(
                'name' => 'Profitability', 'title' => 'Flight Profitability Exceptions',
                'headers' => $profitabilityHeaders, 'rows' => $profitabilityRows,
                'amount_columns' => array(10, 12, 13), 'danger_rows' => $profitabilityDangerRows
            ),
            array(
                'name' => 'PNR Missing-Wrong', 'title' => 'PNR Missing/Wrong',
                'headers' => $partialPassengerHeaders, 'rows' => $partialPassengerRows,
                'amount_columns' => array(), 'danger_rows' => $partialPassengerDangerRows
            ),
            array(
                'name' => 'Refund Excess', 'title' => 'Refund Greater Than Client Ticket Price',
                'headers' => $refundExcessHeaders, 'rows' => $refundExcessRows,
                'amount_columns' => array(10, 11, 12), 'danger_rows' => $refundExcessDangerRows
            )
        );
        $filePath = $this->createXlsxFile($sheets, $scope);
        $filename = 'flight_reconciliation_' . date('Ymd_His') . '.xlsx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0, no-store, no-cache, must-revalidate');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        unlink($filePath);
        exit;
    }

    private function createXlsxFile($sheets, $scope)
    {
        if (!class_exists('ZipArchive')) {
            throw new Exception('XLSX export is unavailable because the ZIP extension is missing.');
        }
        $filePath = tempnam(sys_get_temp_dir(), 'flight_reconciliation_');
        if ($filePath === false) {
            throw new Exception('Unable to prepare the XLSX download.');
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::OVERWRITE) !== true) {
            unlink($filePath);
            throw new Exception('Unable to create the XLSX download.');
        }
        $zip->addFromString('[Content_Types].xml', $this->xlsxContentTypes(count($sheets)));
        $zip->addFromString('_rels/.rels', $this->xlsxRootRelationships());
        $zip->addFromString('docProps/app.xml', $this->xlsxAppProperties($sheets));
        $zip->addFromString('docProps/core.xml', $this->xlsxCoreProperties());
        $zip->addFromString('xl/workbook.xml', $this->xlsxWorkbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->xlsxWorkbookRelationships(count($sheets)));
        $zip->addFromString('xl/styles.xml', $this->xlsxStyles());
        foreach ($sheets as $index => $sheet) {
            $zip->addFromString('xl/worksheets/sheet' . ($index + 1) . '.xml', $this->xlsxWorksheet($sheet, $scope));
        }
        $zip->close();
        return $filePath;
    }

    private function xlsxWorksheet($sheet, $scope)
    {
        $lastColumn = $this->xlsxColumnName(count($sheet['headers']) - 1);
        $lastRow = max(4, count($sheet['rows']) + 4);
        $filterText = 'Booking dates: ' . $scope['booking_from'] . ' to ' . $scope['booking_to'];
        if ($scope['journey_from'] !== '') {
            $filterText .= ' | Journey dates: ' . $scope['journey_from'] . ' to ' . $scope['journey_to'];
        }
        $filterText .= ' | Company ID: ' . ($scope['company_id'] > 0 ? $scope['company_id'] : 'All');
        $filterText .= ' | Billing entity: ' . ($scope['billing_entity'] !== '' ? $scope['billing_entity'] : 'All');
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>';
        $xml .= '<sheetViews><sheetView showGridLines="0" workbookViewId="0">';
        $xml .= '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>';
        $xml .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';
        $xml .= '<cols>';
        for ($column = 0; $column < count($sheet['headers']); $column++) {
            $width = $column === 1 ? 20 : ($column === 2 ? 30 : 16);
            $xml .= '<col min="' . ($column + 1) . '" max="' . ($column + 1) . '" width="' . $width . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        $xml .= '<row r="1" ht="25" customHeight="1">' . $this->xlsxCell('A1', $sheet['title'], 1) . '</row>';
        $xml .= '<row r="2">' . $this->xlsxCell('A2', $filterText, 2) . '</row>';
        $xml .= '<row r="4" ht="32" customHeight="1">';
        foreach ($sheet['headers'] as $column => $header) {
            $xml .= $this->xlsxCell($this->xlsxColumnName($column) . '4', $header, 3);
        }
        $xml .= '</row>';
        foreach ($sheet['rows'] as $rowIndex => $values) {
            $rowNumber = $rowIndex + 5;
            $isDanger = in_array($rowNumber, $sheet['danger_rows']);
            $xml .= '<row r="' . $rowNumber . '">';
            foreach ($values as $column => $value) {
                $isAmount = in_array($column, $sheet['amount_columns']);
                $style = $isDanger ? ($isAmount ? 6 : 5) : ($isAmount ? 4 : 7);
                $xml .= $this->xlsxCell($this->xlsxColumnName($column) . $rowNumber, $value, $style);
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData><autoFilter ref="A4:' . $lastColumn . $lastRow . '"/>';
        $xml .= '<mergeCells count="2"><mergeCell ref="A1:' . $lastColumn . '1"/><mergeCell ref="A2:' . $lastColumn . '2"/></mergeCells>';
        $xml .= '</worksheet>';
        return $xml;
    }

    private function xlsxCell($reference, $value, $style)
    {
        if (is_int($value) || is_float($value)) {
            return '<c r="' . $reference . '" s="' . $style . '"><v>' . $value . '</v></c>';
        }
        return '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">'
            . $this->xlsxEscape($value) . '</t></is></c>';
    }

    private function xlsxEscape($value)
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$value);
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function xlsxColumnName($index)
    {
        $name = '';
        for ($index++; $index > 0; $index = (int)(($index - 1) / 26)) {
            $name = chr(65 + (($index - 1) % 26)) . $name;
        }
        return $name;
    }

    private function xlsxContentTypes($sheetCount)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $xml .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $xml .= '<Default Extension="xml" ContentType="application/xml"/>';
        $xml .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        $xml .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($index = 1; $index <= $sheetCount; $index++) {
            $xml .= '<Override PartName="/xl/worksheets/sheet' . $index . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return $xml . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/></Types>';
    }

    private function xlsxRootRelationships()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function xlsxWorkbook($sheets)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($sheets as $index => $sheet) {
            $xml .= '<sheet name="' . $this->xlsxEscape($sheet['name']) . '" sheetId="' . ($index + 1) . '" r:id="rId' . ($index + 1) . '"/>';
        }
        return $xml . '</sheets><calcPr calcId="191029" fullCalcOnLoad="1" forceFullCalc="1"/></workbook>';
    }

    private function xlsxWorkbookRelationships($sheetCount)
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        for ($index = 1; $index <= $sheetCount; $index++) {
            $xml .= '<Relationship Id="rId' . $index . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $index . '.xml"/>';
        }
        return $xml . '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function xlsxStyles()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00;[Red]-#,##0.00"/></numFmts>'
            . '<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><i/><sz val="11"/><color rgb="FF44546A"/><name val="Calibri"/></font></fonts>'
            . '<fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF1F4E78"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9EAF7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF4472C4"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFCE8E6"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFD9E2F3"/></left><right style="thin"><color rgb="FFD9E2F3"/></right><top style="thin"><color rgb="FFD9E2F3"/></top><bottom style="thin"><color rgb="FFD9E2F3"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center"/></xf><xf numFmtId="0" fontId="3" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf><xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private function xlsxAppProperties($sheets)
    {
        $titles = '';
        foreach ($sheets as $sheet) {
            $titles .= '<vt:lpstr>' . $this->xlsxEscape($sheet['name']) . '</vt:lpstr>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes"><Application>TaxiVaxi</Application><HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>' . count($sheets) . '</vt:i4></vt:variant></vt:vector></HeadingPairs><TitlesOfParts><vt:vector size="' . count($sheets) . '" baseType="lpstr">' . $titles . '</vt:vector></TitlesOfParts></Properties>';
    }

    private function xlsxCoreProperties()
    {
        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"><dc:creator>TaxiVaxi</dc:creator><dc:title>Flight Reconciliation Report</dc:title><dcterms:created xsi:type="dcterms:W3CDTF">' . $timestamp . '</dcterms:created><dcterms:modified xsi:type="dcterms:W3CDTF">' . $timestamp . '</dcterms:modified></cp:coreProperties>';
    }

//     private function validatedScope()
//     {
//         $fields = array('booking_from', 'booking_to', 'journey_from', 'journey_to');
//         $values = array();
//         foreach ($fields as $field) {
//             $value = isset($this->_request[$field]) ? trim($this->_request[$field]) : '';
//             if ($value !== '') {
//                 $date = DateTime::createFromFormat('!Y-m-d', $value);
//                 if (!$date || $date->format('Y-m-d') !== $value) {
//                     throw new Exception('Invalid reconciliation date range.');
//                 }
//             }
//             $values[$field] = $value;
//         }
//         $dateFilter = isset($this->_request['date_filter'])
//         ? $this->_request['date_filter']
//         : 'booking';

//         if (!in_array($dateFilter, array('booking', 'journey'), true)) {
//             throw new Exception('Invalid date filter.');
//         }

//         if ($dateFilter === 'booking') {
//             if (
//                 $values['booking_from'] === '' ||
//                 $values['booking_to'] === '' ||
//                 $values['booking_from'] < '2026-07-04' ||
//                 $values['booking_from'] > $values['booking_to']
//             ) {
//                 throw new Exception('Booking dates must start on or after 4 July 2026.');
//             }
//         } else {
//             if (
//                 $values['journey_from'] === '' ||
//                 $values['journey_to'] === '' ||
//                 $values['journey_from'] > $values['journey_to']
//             ) {
//                 throw new Exception('Invalid journey date range.');
//             }
//         }

//         $values['date_filter'] = $dateFilter;
//         $values['company_id'] = isset($this->_request['company_id']) ? (int)$this->_request['company_id'] : 0;
//         $values['billing_entity_id'] = isset($this->_request['billing_entity_id'])
//             ? (int)$this->_request['billing_entity_id'] : 0;
//         $values['billing_entity'] = '';
//         if ($values['billing_entity_id'] > 0) {
//             if ($values['company_id'] <= 0) {
//                 throw new Exception('Select a company before selecting a billing entity.');
//             }
//             $entity = $this->fetchOne("SELECT entity_name FROM billing_entities WHERE id="
//                 . $values['billing_entity_id'] . " AND admin_id=" . $values['company_id'] . " LIMIT 1");
//             if (!$entity) {
//                 throw new Exception('The selected billing entity does not belong to the selected company.');
//             }
//             $values['billing_entity'] = $entity['entity_name'];
//         }
//         return $values;
//     }

   
// private function dateWhere($scope, $useSourceBooking)
// {
//     $dateFilter = isset($scope['date_filter']) ? $scope['date_filter'] : 'booking';

//     if ($dateFilter === 'journey') {
//         $from = $scope['journey_from'];
//         $to   = $scope['journey_to'];
//         $sourceField = "COALESCE(NULLIF(source_booking.departure_date, '0000-00-00'), b.departure_date)";
//         $plainField  = 'b.departure_date';
//     } else {
//         $from = $scope['booking_from'];
//         $to   = $scope['booking_to'];
//         $sourceField = "COALESCE(NULLIF(source_booking.booking_datetime, '0000-00-00 00:00:00'), b.booking_datetime)";
//         $plainField  = 'b.booking_datetime';
//     }

//     $fromEsc = mysqli_real_escape_string($this->db, $from);
//     $toEsc   = mysqli_real_escape_string($this->db, $to);

//     if ($useSourceBooking) {
//         // pehle jaisa hi (COALESCE ki wajah se index nahi lagta)
//         $where = "DATE($sourceField) BETWEEN '$fromEsc' AND '$toEsc'";
//     } else {
//         // DATE(x) BETWEEN a AND b  ==  x >= a AND x < (b + 1 day)  -> index use hoga
//         $toNext = DateTime::createFromFormat('!Y-m-d', $to);
//         $toNext->modify('+1 day');
//         $toNextEsc = $toNext->format('Y-m-d');
//         $where = "$plainField >= '$fromEsc' AND $plainField < '$toNextEsc'";
//     }

//     if ($scope['company_id'] > 0) {
//         $where .= ' AND b.admin_id=' . (int) $scope['company_id'];
//     }
//     if ($scope['billing_entity'] !== '') {
//         $where .= " AND b.billing_entity='"
//             . mysqli_real_escape_string($this->db, $scope['billing_entity']) . "'";
//     }
//     return $where;
// }


   
private function validatedScope()
{
    $fields = array(
        'booking_from',
        'booking_to',
        'journey_from',
        'journey_to'
    );

    $values = array();

    foreach ($fields as $field) {
        $value = isset($this->_request[$field])
            ? trim($this->_request[$field])
            : '';

        if ($value !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $value);

            if (!$date || $date->format('Y-m-d') !== $value) {
                throw new Exception('Invalid reconciliation date range.');
            }
        }

        $values[$field] = $value;
    }

    // Read date filter
    $dateFilter = isset($this->_request['date_filter'])
        ? trim($this->_request['date_filter'])
        : '';

    $values['date_filter'] = $dateFilter;

    // Empty date_filter: OLD validation logic
    if ($dateFilter === '') {

        if (
            $values['booking_from'] === ''
            || $values['booking_to'] === ''
            || $values['booking_from'] < '2026-07-04'
            || $values['booking_from'] > $values['booking_to']
        ) {
            throw new Exception(
                'Booking dates must start on or after 4 July 2026.'
            );
        }

        if (
            ($values['journey_from'] === '') !==
            ($values['journey_to'] === '')
            || (
                $values['journey_from'] !== ''
                && $values['journey_from'] > $values['journey_to']
            )
        ) {
            throw new Exception('Invalid journey date range.');
        }

    } else {

        // date_filter provided: NEW validation logic
        if (!in_array($dateFilter, array('booking', 'journey'), true)) {
            throw new Exception('Invalid date filter.');
        }

        if ($dateFilter === 'booking') {

            if (
                $values['booking_from'] === ''
                || $values['booking_to'] === ''
                || $values['booking_from'] < '2026-07-04'
                || $values['booking_from'] > $values['booking_to']
            ) {
                throw new Exception(
                    'Booking dates must start on or after 4 July 2026.'
                );
            }

        } elseif ($dateFilter === 'journey') {

            if (
                $values['journey_from'] === ''
                || $values['journey_to'] === ''
                || $values['journey_from'] > $values['journey_to']
            ) {
                throw new Exception('Invalid journey date range.');
            }
        }
    }

    // Company and billing entity
    $values['company_id'] = isset($this->_request['company_id'])
        ? (int)$this->_request['company_id']
        : 0;

    $values['billing_entity_id'] = isset($this->_request['billing_entity_id'])
        ? (int)$this->_request['billing_entity_id']
        : 0;

    $values['billing_entity'] = '';

    if ($values['billing_entity_id'] > 0) {

        if ($values['company_id'] <= 0) {
            throw new Exception(
                'Select a company before selecting a billing entity.'
            );
        }

        $entity = $this->fetchOne(
            "SELECT entity_name FROM billing_entities
             WHERE id=" . $values['billing_entity_id'] . "
             AND admin_id=" . $values['company_id'] . "
             LIMIT 1"
        );

        if (!$entity) {
            throw new Exception(
                'The selected billing entity does not belong to the selected company.'
            );
        }

        $values['billing_entity'] = $entity['entity_name'];
    }

    return $values;
}

   
private function dateWhere($scope, $useSourceBooking)
{
    $dateFilter = isset($scope['date_filter'])
        ? $scope['date_filter']
        : '';

    $bookingField = $useSourceBooking
        ? "COALESCE(NULLIF(source_booking.booking_datetime, '0000-00-00 00:00:00'), b.booking_datetime)"
        : 'b.booking_datetime';

    $journeyField = $useSourceBooking
        ? "COALESCE(NULLIF(source_booking.departure_date, '0000-00-00'), b.departure_date)"
        : 'b.departure_date';

    $where = '';

    if ($dateFilter === 'journey') {

        // journey-date logic (no DATE() on column)
        $to = new DateTime($scope['journey_to']);
        $to->modify('+1 day');

        $where = "$journeyField >= '"
            . mysqli_real_escape_string($this->db, $scope['journey_from'])
            . "' AND $journeyField < '"
            . $to->format('Y-m-d')
            . "'";

    } else {

        // booking-date logic (old + new dono ke liye same)
        $to = new DateTime($scope['booking_to']);
        $to->modify('+1 day');

        $where = "$bookingField >= '"
            . mysqli_real_escape_string($this->db, $scope['booking_from'])
            . " 00:00:00' AND $bookingField < '"
            . $to->format('Y-m-d')
            . " 00:00:00'";

        // OLD logic: optional journey filter
        if ($dateFilter === '' && $scope['journey_from'] !== '') {
            $jto = new DateTime($scope['journey_to']);
            $jto->modify('+1 day');

            $where .= " AND b.departure_date >= '"
                . mysqli_real_escape_string($this->db, $scope['journey_from'])
                . "' AND b.departure_date < '"
                . $jto->format('Y-m-d')
                . "'";
        }
    }

    if ($scope['company_id'] > 0) {
        $where .= ' AND b.admin_id=' . (int)$scope['company_id'];
    }

    if ($scope['billing_entity'] !== '') {
        $where .= " AND b.billing_entity='"
            . mysqli_real_escape_string($this->db, $scope['billing_entity'])
            . "'";
    }

    return $where;
}



       private function findDerivativeRows($scope, $includeNewlyCreated = false)
    {
        $sourceJoin = "LEFT JOIN flight_bookings source_booking ON source_booking.reference_no = SUBSTRING_INDEX(b.reference_no, '-', 1)";
        $where = $this->dateWhere($scope, true);
        $sql = "SELECT b.id booking_id, b.reference_no, b.admin_id extended_admin_id,
                source_booking.id main_booking_id, source_booking.admin_id main_admin_id,
                a.corporate_name, b.billing_entity,
                COALESCE(source_booking.reference_no, SUBSTRING_INDEX(b.reference_no, '-', 1)) main_reference_no,
                COALESCE(source_booking.from_city,b.from_city) main_from_city,
                COALESCE(source_booking.to_city,b.to_city) main_to_city,
                COALESCE(source_booking.trip_type,b.trip_type) main_trip_type,
                COALESCE(source_booking.no_of_seats,b.no_of_seats,0) main_no_of_seats,
                CASE WHEN source_booking.id IS NULL THEN COALESCE(extended_assigner.username,'')
                     ELSE COALESCE(source_assigner.username,'') END main_assigned_by_agent,
                DATE(COALESCE(NULLIF(source_booking.booking_datetime, '0000-00-00 00:00:00'), b.booking_datetime)) main_booking_date,
                DATE(COALESCE(NULLIF(source_booking.departure_date, '0000-00-00'), b.departure_date)) main_journey_date,
                COALESCE(mi.sub_total,0) main_invoice_amount,
                COALESCE(mi.total,0) main_invoice_total,
                COALESCE(mi.paid_by_taxivaxi,0) main_paid_by_taxivaxi,
                b.from_city extended_from_city, b.to_city extended_to_city,
                b.trip_type extended_trip_type, COALESCE(b.no_of_seats,0) extended_no_of_seats,
                COALESCE(extended_assigner.username,'') extended_assigned_by_agent,
                DATE(b.booking_datetime) extended_booking_date, DATE(b.departure_date) extended_journey_date,
                DATE(COALESCE(NULLIF(source_booking.booking_datetime, '0000-00-00 00:00:00'), b.booking_datetime)) booking_date,
                DATE(b.departure_date) journey_date, i.id invoice_id,
                COALESCE(i.status,0) extended_invoice_status,
                EXISTS(SELECT 1 FROM flight_booking_tracking_status correction_log
                    WHERE correction_log.booking_id=b.id
                      AND correction_log.tracking_status='TCS cancellation reconciliation corrected') correction_logged,
                mi.id main_invoice_id,
                COALESCE(i.total,0) invoice_total, COALESCE(i.sub_total,0) invoice_sub_total,
                COALESCE(i.paid_by_taxivaxi,0) extended_paid_by_taxivaxi,
                COALESCE(i.taxivaxi_charge,0) management_fee,
                COALESCE(i.taxivaxi_tax_charge,0) management_tax,
                COALESCE(i.cancellation_charge,b.cancellation_charge,0) cancellation_charge,
                COALESCE(i.cancellation_paid_by_taxivaxi,0) invoice_cancellation_paid,
                COALESCE(c.date_change_charges,0) date_change_charges,
                COALESCE(c.seat_charges,0) seat_charges, COALESCE(c.meal_charges,0) meal_charges,
                COALESCE(c.extra_baggage_charges,0) extra_baggage_charges,
                COALESCE(c.fast_forward_charges,0) fast_forward_charges,
                COALESCE(c.vip_service_charges,0) vip_service_charges,
                COALESCE(cc.date_change_charges,0) cancel_date_change_charges,
                COALESCE(cc.seat_charges,0) cancel_seat_charges,
                COALESCE(cc.meal_charges,0) cancel_meal_charges,
                COALESCE(cc.extra_baggage_charges,0) cancel_extra_baggage_charges,
                COALESCE(cc.fast_forward_charges,0) cancel_fast_forward_charges,
                COALESCE(cc.vip_service_charges,0) cancel_vip_service_charges,
                COALESCE(cc.others,0) cancellation_others, COALESCE(cc.refund_amount,0) refund_amount,
                COALESCE(cc.client_ticket_price_old,0) client_ticket_price_old,
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$' THEN 'C'
                     WHEN b.reference_no REGEXP '-DC[0-9]*$' THEN 'DC'
                     ELSE 'AS' END reconciliation_type
            FROM flight_bookings b
            $sourceJoin
            LEFT JOIN admins a ON a.id=b.admin_id
            LEFT JOIN taxivaxi_admins source_assigner ON source_assigner.id=source_booking.last_assigned_by
            LEFT JOIN taxivaxi_admins extended_assigner ON extended_assigner.id=b.last_assigned_by
            LEFT JOIN flight_invoice i ON i.booking_id=b.id
            LEFT JOIN flight_invoice mi ON mi.id=(SELECT MAX(x.id) FROM flight_invoice x WHERE x.booking_id=source_booking.id)
            LEFT JOIN flight_charges_paid_by_taxivaxi c ON c.booking_id=b.id
            LEFT JOIN flight_cancellation_paid_by_taxivaxi cc ON cc.booking_id=b.id
            WHERE b.reference_no REGEXP '-(C|DC|AS)[0-9]*$'
              AND (COALESCE(i.sub_total,0) < 0
                   OR (b.reference_no REGEXP '-C[0-9]*$' AND b.admin_id <> 1))
              AND COALESCE(i.status,0) <> 8
              AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_extended_invoice
                  WHERE excluded_extended_invoice.booking_id=b.id AND excluded_extended_invoice.status=8)
              AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_main_invoice
                  WHERE excluded_main_invoice.booking_id=source_booking.id AND excluded_main_invoice.status=8)
              AND $where
            GROUP BY b.id ORDER BY b.booking_datetime DESC, b.id DESC";
        return $this->fetchAll($sql);
    }

    private function findLegacyRows($scope)
    {
        $where = $this->dateWhere($scope, false);
        $sql = "SELECT b.id booking_id, b.reference_no, a.corporate_name, b.billing_entity,
                b.from_city, b.to_city, b.trip_type, COALESCE(b.no_of_seats,0) no_of_seats,
                COALESCE(main_assigner.username,'') main_assigned_by_agent,
                DATE(b.booking_datetime) booking_date,
                DATE(b.departure_date) journey_date, COALESCE(i.sub_total,0) invoice_sub_total,
                COALESCE(i.total,0) invoice_total, COALESCE(i.paid_by_taxivaxi,0) paid_by_taxivaxi,
                CASE WHEN COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1 THEN 'C'
                     WHEN COALESCE(c.date_change_charges,0)<>0 THEN 'DC'
                     ELSE 'AS' END reconciliation_type
            FROM flight_bookings b
            LEFT JOIN admins a ON a.id=b.admin_id
            LEFT JOIN taxivaxi_admins main_assigner ON main_assigner.id=b.last_assigned_by
            LEFT JOIN flight_invoice i ON i.booking_id=b.id
            LEFT JOIN flight_charges_paid_by_taxivaxi c ON c.booking_id=b.id
            WHERE b.reference_no NOT REGEXP '-(C|DC|AS)[0-9]*$'
              AND $where
              AND i.id IS NOT NULL
              AND i.status <> 8
              AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_invoice
                  WHERE excluded_invoice.booking_id=b.id AND excluded_invoice.status=8)
              AND (COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1
                   OR COALESCE(c.date_change_charges,0)<>0 OR COALESCE(c.seat_charges,0)<>0
                   OR COALESCE(c.meal_charges,0)<>0 OR COALESCE(c.extra_baggage_charges,0)<>0
                   OR COALESCE(c.fast_forward_charges,0)<>0 OR COALESCE(c.vip_service_charges,0)<>0)
              AND (COALESCE(i.sub_total,0) < 0
                   OR (b.admin_id <> 1
                       AND (COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1)))
                           AND NOT EXISTS (SELECT 1 FROM flight_bookings child
                WHERE child.reference_no LIKE CONCAT(b.reference_no, '-%')
                  AND child.reference_no REGEXP '-(C|DC|AS)[0-9]*$')
            ORDER BY b.booking_datetime DESC, b.id DESC";
        return $this->fetchAll($sql);
    }

    private function findPartialPassengerRows($scope)
    {
        $where = $this->dateWhere($scope, true);
        $mainPnr = "COALESCE(NULLIF(TRIM(source_booking.pnr_number),''),
            NULLIF(TRIM((SELECT GROUP_CONCAT(DISTINCT NULLIF(TRIM(source_flight.pnr_no),'')
                ORDER BY source_flight.is_return, source_flight.id SEPARATOR ', ')
                FROM flight_booking_flights source_flight
                WHERE source_flight.booking_id=source_booking.id)),''),'')";
        $extendedPnr = "COALESCE(NULLIF(TRIM(b.pnr_number),''),
            NULLIF(TRIM((SELECT GROUP_CONCAT(DISTINCT NULLIF(TRIM(extended_flight.pnr_no),'')
                ORDER BY extended_flight.is_return, extended_flight.id SEPARATOR ', ')
                FROM flight_booking_flights extended_flight
                WHERE extended_flight.booking_id=b.id)),''),'')";
        $sql = "SELECT partial.*,
                CASE WHEN TRIM(COALESCE(partial.extended_pnr,''))=''
                           OR UPPER(TRIM(partial.extended_pnr)) IN ('NA','N/A','NONE','NULL','-')
                     THEN 'Missing extended PNR' ELSE 'Same as main PNR' END pnr_issue
            FROM (
                SELECT b.id booking_id, b.reference_no, source_booking.reference_no main_reference_no,
                    CASE WHEN b.reference_no REGEXP '-C[0-9]*$' THEN 'C' ELSE 'DC' END booking_type,
                    a.corporate_name, b.billing_entity,
                    source_booking.from_city, source_booking.to_city,
                    b.from_city extended_from_city, b.to_city extended_to_city,
                    DATE(COALESCE(NULLIF(source_booking.booking_datetime,'0000-00-00 00:00:00'),
                        b.booking_datetime)) booking_date,
                    DATE(source_booking.departure_date) main_journey_date,
                    DATE(b.booking_datetime) extended_booking_date,
                    DATE(b.departure_date) journey_date,
                    $mainPnr main_pnr, $extendedPnr extended_pnr,
                    (SELECT COUNT(DISTINCT main_people.people_id)
                        FROM people_flight_bookings main_people
                        WHERE main_people.booking_id=source_booking.id) main_passenger_count,
                    (SELECT COUNT(DISTINCT affected_people.people_id)
                        FROM people_flight_bookings affected_people
                        WHERE affected_people.booking_id=b.id) affected_passenger_count,
                    COALESCE((SELECT GROUP_CONCAT(DISTINCT people.people_name
                        ORDER BY people.people_name SEPARATOR ', ')
                        FROM people_flight_bookings affected_people
                        INNER JOIN people ON people.id=affected_people.people_id
                        WHERE affected_people.booking_id=b.id),'') affected_passenger_names,
                    COALESCE(main_assigner.username,'') main_assigned_by_agent,
                    COALESCE(extended_assigner.username,'') extended_assigned_by_agent
                FROM flight_bookings b
                INNER JOIN flight_bookings source_booking
                    ON source_booking.reference_no=SUBSTRING_INDEX(b.reference_no,'-',1)
                LEFT JOIN admins a ON a.id=b.admin_id
                LEFT JOIN taxivaxi_admins main_assigner ON main_assigner.id=source_booking.last_assigned_by
                LEFT JOIN taxivaxi_admins extended_assigner ON extended_assigner.id=b.last_assigned_by
                WHERE b.reference_no REGEXP '-(C|DC)[0-9]*$'
                  AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_extended_invoice
                    WHERE excluded_extended_invoice.booking_id=b.id
                      AND excluded_extended_invoice.status=8)
                  AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_main_invoice
                    WHERE excluded_main_invoice.booking_id=source_booking.id
                      AND excluded_main_invoice.status=8)
                  AND $where
            ) partial
            WHERE partial.affected_passenger_count > 0
              AND partial.main_passenger_count > partial.affected_passenger_count
              AND (TRIM(COALESCE(partial.extended_pnr,''))=''
                   OR UPPER(TRIM(partial.extended_pnr)) IN ('NA','N/A','NONE','NULL','-')
                   OR (TRIM(COALESCE(partial.main_pnr,''))<>''
                       AND LOWER(TRIM(partial.extended_pnr))=LOWER(TRIM(partial.main_pnr))))
            ORDER BY partial.booking_date DESC, partial.booking_id DESC";
        $rows = $this->fetchAll($sql);
        foreach ($rows as &$row) {
            $row['booking_id'] = (int)$row['booking_id'];
            $row['main_passenger_count'] = (int)$row['main_passenger_count'];
            $row['affected_passenger_count'] = (int)$row['affected_passenger_count'];
        }
        unset($row);
        return $rows;
    }

    private function findProfitabilityRows($scope)
    {
        $where = $this->dateWhere($scope, false);
        $sql = "SELECT b.id booking_id, b.reference_no, a.corporate_name, b.billing_entity,
                b.from_city, b.to_city, b.trip_type, COALESCE(b.no_of_seats,0) no_of_seats,
                COALESCE(assigner.username,'') assigned_by_agent,
                DATE(b.booking_datetime) booking_date, DATE(b.departure_date) journey_date,
                COALESCE(i.total,0) client_price, COALESCE(i.paid_by_taxivaxi,0) vendor_price,
                COALESCE(i.cancellation_paid_by_taxivaxi,0) cancellation_paid_by_taxivaxi,
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$'
                          OR COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1
                     THEN COALESCE(i.cancellation_paid_by_taxivaxi,0)
                     ELSE COALESCE(i.total,0) END comparison_price,
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$'
                          OR COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1
                     THEN 'Cancellation paid by TaxiVaxi' ELSE 'Client total' END comparison_label,
                ROUND(COALESCE(i.paid_by_taxivaxi,0) -
                    CASE WHEN b.reference_no REGEXP '-C[0-9]*$'
                              OR COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1
                         THEN COALESCE(i.cancellation_paid_by_taxivaxi,0)
                         ELSE COALESCE(i.total,0) END,2) loss_amount,
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$'
                          OR COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1 THEN 'C'
                     WHEN b.reference_no REGEXP '-DC[0-9]*$' THEN 'DC'
                     WHEN b.reference_no REGEXP '-AS[0-9]*$' THEN 'AS'
                     ELSE 'Main' END booking_type
            FROM flight_bookings b
            INNER JOIN flight_invoice i ON i.id=(SELECT MAX(latest_invoice.id)
                FROM flight_invoice latest_invoice WHERE latest_invoice.booking_id=b.id)
            LEFT JOIN admins a ON a.id=b.admin_id
            LEFT JOIN taxivaxi_admins assigner ON assigner.id=b.last_assigned_by
            WHERE COALESCE(i.paid_by_taxivaxi,0) >
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$'
                          OR COALESCE(b.is_cancelled,0)=1 OR COALESCE(i.is_cancelled,0)=1
                     THEN COALESCE(i.cancellation_paid_by_taxivaxi,0)
                     ELSE COALESCE(i.total,0) END
              AND i.status <> 8
              AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_invoice
                  WHERE excluded_invoice.booking_id=b.id AND excluded_invoice.status=8)
              AND $where
            ORDER BY loss_amount DESC, b.booking_datetime DESC, b.id DESC";
        $rows = $this->fetchAll($sql);
        foreach ($rows as &$row) {
            $row['booking_id'] = (int)$row['booking_id'];
            $row['no_of_seats'] = (int)$row['no_of_seats'];
            $row['client_price'] = (float)$row['client_price'];
            $row['vendor_price'] = (float)$row['vendor_price'];
            $row['cancellation_paid_by_taxivaxi'] = (float)$row['cancellation_paid_by_taxivaxi'];
            $row['comparison_price'] = (float)$row['comparison_price'];
            $row['loss_amount'] = (float)$row['loss_amount'];
        }
        unset($row);
        return $rows;
    }

    private function calculateExpected($row)
    {   
        $type = $row['reconciliation_type'];
        $current = round((float)$row['invoice_sub_total'], 2);
        $invoiceTotal = round((float)$row['invoice_total'], 2);
        $updates = array();
        if ($type === 'C') {
            $oldTicket = (float)$row['client_ticket_price_old'];
            if ($oldTicket <= 0) {
                $oldTicket = $invoiceTotal;
            }
            $providerCharges = (float)$row['cancel_date_change_charges'] + (float)$row['cancel_seat_charges']
                + (float)$row['cancel_meal_charges'] + (float)$row['cancel_extra_baggage_charges']
                + (float)$row['cancel_fast_forward_charges'] + (float)$row['cancel_vip_service_charges']
                + (float)$row['cancellation_others'];
            $expected = -abs($oldTicket - (float)$row['cancellation_charge']);
            $updates = array('total' => $oldTicket, 'sub_total' => $expected,
                'cancellation_paid_by_taxivaxi' => $providerCharges, 'is_cancelled' => 1);
        } elseif ($type === 'AS') {
            $expected = (float)$row['date_change_charges'] + (float)$row['seat_charges']
                + (float)$row['meal_charges'] + (float)$row['extra_baggage_charges']
                + (float)$row['fast_forward_charges'] + (float)$row['vip_service_charges'];
            $updates = array('total' => $expected, 'sub_total' => $expected, 'total_ex_tax_fees' => 0,
                'tax_and_fees' => 0, 'gst_k3' => 0, 'taxivaxi_charge' => 0, 'taxivaxi_tax_charge' => 0);
        } else {
            $mainInvoiceTotal = round((float)$row['main_invoice_total'], 2);
            $extendedPaidByTaxivaxi = round((float)$row['extended_paid_by_taxivaxi'], 2);
            $mistakenDifference = round($extendedPaidByTaxivaxi - $mainInvoiceTotal, 2);
            $dcTotalMistake = $extendedPaidByTaxivaxi > 0 && $mainInvoiceTotal > 0
                && abs($invoiceTotal - $extendedPaidByTaxivaxi) > 0.009
                && abs($invoiceTotal - $mistakenDifference) < 0.011;
            $correctTotal = $dcTotalMistake ? $extendedPaidByTaxivaxi : $invoiceTotal;
            $expected = $correctTotal + (float)$row['management_fee'] + (float)$row['management_tax'];
            $updates = array('sub_total' => $expected);
        }
        $expected = round($expected, 2);
        $needsUpdate = abs($current - $expected) > 0.009;
        if ($type === 'C' && abs((float)$row['invoice_cancellation_paid'] - $updates['cancellation_paid_by_taxivaxi']) > 0.009) {
            $needsUpdate = true;
        }
        if ($type === 'AS' && (abs($invoiceTotal - $expected) > 0.009
            || abs((float)$row['management_fee']) > 0.009 || abs((float)$row['management_tax']) > 0.009)) {
            $needsUpdate = true;
        }
        return array(
            'current' => $current,
            'expected' => $expected,
            'needs_update' => $needsUpdate,
            'updates' => $updates,
            'dc_total_mistake' => isset($dcTotalMistake) ? $dcTotalMistake : false,
            'dc_mistaken_difference' => isset($mistakenDifference) ? $mistakenDifference : 0
        );
    }

 private function findRefundExcessRows($scope)
    {
        $where = $this->dateWhere($scope, false);
        $sql = "SELECT b.id booking_id, b.reference_no, a.corporate_name, b.billing_entity,
                b.from_city, b.to_city, b.trip_type, COALESCE(b.no_of_seats,0) no_of_seats,
                COALESCE(assigner.username,'') assigned_by_agent,
                DATE(b.booking_datetime) booking_date, DATE(b.departure_date) journey_date,
                COALESCE(NULLIF(cc.client_ticket_price_old,0), i.total, 0) client_ticket_price,
                COALESCE(cc.refund_amount,0) refund_amount,
                ROUND(COALESCE(cc.refund_amount,0) -
                    COALESCE(NULLIF(cc.client_ticket_price_old,0), i.total, 0),2) loss_amount,
                CASE WHEN b.reference_no REGEXP '-C[0-9]*$' THEN 'C'
                     WHEN b.reference_no REGEXP '-DC[0-9]*$' THEN 'DC'
                     WHEN b.reference_no REGEXP '-AS[0-9]*$' THEN 'AS'
                     ELSE 'Main' END booking_type
            FROM flight_bookings b
            INNER JOIN flight_cancellation_paid_by_taxivaxi cc ON cc.booking_id=b.id
            INNER JOIN flight_invoice i ON i.id=(SELECT MAX(latest_invoice.id)
                FROM flight_invoice latest_invoice WHERE latest_invoice.booking_id=b.id)
            LEFT JOIN admins a ON a.id=b.admin_id
            LEFT JOIN taxivaxi_admins assigner ON assigner.id=b.last_assigned_by
            WHERE COALESCE(cc.refund_amount,0) >
                  COALESCE(NULLIF(cc.client_ticket_price_old,0), i.total, 0)
              AND COALESCE(cc.refund_amount,0) > 0
              AND COALESCE(b.is_cancelled,0) = 1
              AND i.status <> 8
              AND NOT EXISTS (SELECT 1 FROM flight_invoice excluded_invoice
                  WHERE excluded_invoice.booking_id=b.id AND excluded_invoice.status=8)
              AND $where
            ORDER BY loss_amount DESC, b.booking_datetime DESC, b.id DESC";
        $rows = $this->fetchAll($sql);
        foreach ($rows as &$row) {
            $row['booking_id'] = (int)$row['booking_id'];
            $row['no_of_seats'] = (int)$row['no_of_seats'];
            $row['client_ticket_price'] = (float)$row['client_ticket_price'];
            $row['refund_amount'] = (float)$row['refund_amount'];
            $row['loss_amount'] = (float)$row['loss_amount'];
        }
        unset($row);
        return $rows;
    }

    private function applyTcsCancellationCorrection($extendedBookingId, $actorId)
    {
        mysqli_begin_transaction($this->db);
        try {
            $extended = $this->fetchOne("SELECT id, reference_no, admin_id, no_of_seats,
                    COALESCE(cancellation_charge,0) cancellation_charge
                FROM flight_bookings WHERE id=" . (int)$extendedBookingId . " LIMIT 1 FOR UPDATE");
            if (!$extended || (int)$extended['admin_id'] !== 1
                || !preg_match('/-C[0-9]*$/', $extended['reference_no'])) {
                throw new Exception('Only a TCS -C extended booking can be corrected.');
            }
            $mainReference = preg_replace('/-C[0-9]*$/', '', $extended['reference_no']);
            $mainReferenceSql = mysqli_real_escape_string($this->db, $mainReference);
            $main = $this->fetchOne("SELECT id, reference_no, admin_id, no_of_seats
                FROM flight_bookings WHERE reference_no='$mainReferenceSql' LIMIT 1 FOR UPDATE");
            if (!$main || (int)$main['admin_id'] !== 1) {
                throw new Exception('The matching TCS main booking could not be found.');
            }
            $alreadyCorrected = $this->fetchOne("SELECT id FROM flight_booking_tracking_status
                WHERE booking_id=" . (int)$extended['id'] . "
                  AND tracking_status='TCS cancellation reconciliation corrected'
                LIMIT 1");
            if ($alreadyCorrected) {
                throw new Exception('This TCS cancellation reconciliation has already been corrected.');
            }
            $mainInvoice = $this->fetchOne("SELECT * FROM flight_invoice
                WHERE booking_id=" . (int)$main['id'] . " ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $extendedInvoice = $this->fetchOne("SELECT * FROM flight_invoice
                WHERE booking_id=" . (int)$extended['id'] . " ORDER BY id DESC LIMIT 1 FOR UPDATE");
            if (!$mainInvoice || !$extendedInvoice) {
                throw new Exception('Both main and extended invoices are required for this correction.');
            }
            if ((int)$extendedInvoice['status'] === 8) {
                throw new Exception('The extended invoice is already marked Not to be billed.');
            }
            $mainSeats = (int)$main['no_of_seats'];
            $extendedSeats = (int)$extended['no_of_seats'];
            if ($mainSeats <= 0 || $extendedSeats <= 0 || $extendedSeats > $mainSeats) {
                throw new Exception('The main and extended seat counts are not valid for correction.');
            }

            if ($mainSeats === $extendedSeats) {
                $cancellationCharge = round((float)$extendedInvoice['cancellation_charge'], 2);
                if (abs($cancellationCharge) < 0.009) {
                    $cancellationCharge = round((float)$extended['cancellation_charge'], 2);
                }
                $cancellationPaidByTaxivaxi = round(
                    (float)$extendedInvoice['cancellation_paid_by_taxivaxi'], 2
                );
                $cancelledBy = isset($extendedInvoice['cancelled_by'])
                    ? $extendedInvoice['cancelled_by'] : '';
                $cancelRequestProof = isset($extendedInvoice['cancel_request_proof'])
                    ? $extendedInvoice['cancel_request_proof'] : '';
                $refundStatus = isset($extendedInvoice['refund_status'])
                    ? $extendedInvoice['refund_status'] : '';
                $cancelledVendorTicket = isset($extendedInvoice['cancelled_vendor_ticket'])
                    ? $extendedInvoice['cancelled_vendor_ticket'] : '';
                $taxivaxiCharge = round((float)$mainInvoice['taxivaxi_charge'], 2);
                $taxivaxiTaxCharge = round(0.18 * ($cancellationCharge + $taxivaxiCharge), 2);
                $subTotal = round($cancellationCharge + $taxivaxiCharge + $taxivaxiTaxCharge, 2);

                $this->executeOrThrow("UPDATE flight_invoice SET status=8
                    WHERE booking_id=" . (int)$extended['id']);
                $this->executeOrThrow("UPDATE flight_invoice SET
                        cancellation_charge=" . $this->sqlNumber($cancellationCharge) . ",
                        cancellation_paid_by_taxivaxi=" . $this->sqlNumber($cancellationPaidByTaxivaxi) . ",
                        cancelled_by=" . $this->sqlString($cancelledBy) . ",
                        cancel_request_proof=" . $this->sqlString($cancelRequestProof) . ",
                        refund_status=" . $this->sqlString($refundStatus) . ",
                        cancelled_vendor_ticket=" . $this->sqlString($cancelledVendorTicket) . ",
                        is_cancelled=1,
                        taxivaxi_tax_rate=18,
                        taxivaxi_tax_charge=" . $this->sqlNumber($taxivaxiTaxCharge) . ",
                        sub_total=" . $this->sqlNumber($subTotal) . "
                    WHERE id=" . (int)$mainInvoice['id']);
                $this->executeOrThrow("UPDATE flight_bookings SET
                        cancellation_charge=" . $this->sqlNumber($cancellationCharge) . "
                    WHERE id=" . (int)$main['id']);
                $this->recordTcsCancellationCorrection($extended['id'], $actorId);
                mysqli_commit($this->db);
                return array(
                    'mode' => 'full', 'main_booking_id' => (int)$main['id'],
                    'extended_booking_id' => (int)$extended['id'],
                    'remaining_seats' => 0, 'cancellation_charge' => $cancellationCharge,
                    'cancellation_paid_by_taxivaxi' => $cancellationPaidByTaxivaxi,
                    'taxivaxi_tax_charge' => $taxivaxiTaxCharge, 'sub_total' => $subTotal,
                    'message' => 'TCS full-cancellation calculation corrected successfully.'
                );
            }

            $remainingSeats = $mainSeats - $extendedSeats;
            $ratio = $remainingSeats / $mainSeats;
            $scaledFields = array(
                'total_ex_tax_fees', 'tax_and_fees', 'gst_k3', 'meal_price',
                'total', 'paid_by_taxivaxi', 'taxivaxi_charge', 'tax',
                'mgmt_fee_igst', 'mgmt_fee_cgst', 'mgmt_fee_sgst',
                'applied_markup', 'actual_markup', 'discount'
            );
            $scaled = array();
            foreach ($scaledFields as $field) {
                if (array_key_exists($field, $mainInvoice)) {
                    $scaled[$field] = round((float)$mainInvoice[$field] * $ratio, 2);
                }
            }
            $scaled['taxivaxi_tax_charge'] = round(
                0.18 * ($scaled['total'] + $scaled['taxivaxi_charge']), 2
            );
            $scaled['sub_total'] = round($scaled['total'] + $scaled['taxivaxi_charge']
                + $scaled['taxivaxi_tax_charge'], 2);
            $invoiceAssignments = array();
            foreach ($scaled as $field => $value) {
                $invoiceAssignments[] = '`' . $field . '`=' . $this->sqlNumber($value);
            }
            $invoiceAssignments[] = '`taxivaxi_tax_rate`=18';
            $this->executeOrThrow("UPDATE flight_invoice SET " . implode(',', $invoiceAssignments)
                . " WHERE id=" . (int)$mainInvoice['id']);

            $extendedRatio = $extendedSeats / $mainSeats;
            $extendedScaledFields = array(
                'total_ex_tax_fees', 'tax_and_fees', 'gst_k3', 'total',
                'paid_by_taxivaxi', 'taxivaxi_charge', 'taxivaxi_tax_charge'
            );
            $extendedScaled = array();
            foreach ($extendedScaledFields as $field) {
                $extendedScaled[$field] = round((float)$mainInvoice[$field] * $extendedRatio, 2);
            }
            $extendedCancellationCharge = round((float)$extendedInvoice['cancellation_charge'], 2);
            if (abs($extendedCancellationCharge) < 0.009) {
                $extendedCancellationCharge = round((float)$extended['cancellation_charge'], 2);
            }
            $extendedScaled['taxivaxi_tax_charge'] = round(
                0.18 * ($extendedCancellationCharge + $extendedScaled['taxivaxi_charge']), 2
            );
            $extendedSubTotal = round(
                $extendedCancellationCharge + $extendedScaled['taxivaxi_charge']
                + $extendedScaled['taxivaxi_tax_charge'], 2
            );
            $extendedAssignments = array();
            foreach ($extendedScaled as $field => $value) {
                $extendedAssignments[] = '`' . $field . '`=' . $this->sqlNumber($value);
            }
            $extendedAssignments[] = '`sub_total`=' . $this->sqlNumber($extendedSubTotal);
            $extendedAssignments[] = '`taxivaxi_tax_rate`=18';
            $this->executeOrThrow("UPDATE flight_invoice SET " . implode(',', $extendedAssignments)
                . " WHERE id=" . (int)$extendedInvoice['id']);

            $this->executeOrThrow("UPDATE flight_bookings SET no_of_seats=$remainingSeats
                WHERE id=" . (int)$main['id']);

            $serviceCharges = $this->fetchOne("SELECT * FROM flight_charges_paid_by_taxivaxi
                WHERE booking_id=" . (int)$main['id'] . " LIMIT 1 FOR UPDATE");
            if ($serviceCharges) {
                $serviceFields = array('date_change_charges', 'meal_charges', 'seat_charges',
                    'extra_baggage_charges', 'fast_forward_charges', 'vip_service_charges',
                    'other_charges');
                $serviceAssignments = array();
                foreach ($serviceFields as $field) {
                    if (array_key_exists($field, $serviceCharges)) {
                        $serviceAssignments[] = '`' . $field . '`=' . $this->sqlNumber(
                            round((float)$serviceCharges[$field] * $ratio, 2)
                        );
                    }
                }
                if (!empty($serviceAssignments)) {
                    $this->executeOrThrow("UPDATE flight_charges_paid_by_taxivaxi SET "
                        . implode(',', $serviceAssignments) . " WHERE booking_id=" . (int)$main['id']);
                }
            }
            $this->recordTcsCancellationCorrection($extended['id'], $actorId);
            mysqli_commit($this->db);
            return array(
                'mode' => 'partial', 'main_booking_id' => (int)$main['id'],
                'extended_booking_id' => (int)$extended['id'],
                'remaining_seats' => $remainingSeats, 'ratio' => $ratio,
                'taxivaxi_tax_charge' => $scaled['taxivaxi_tax_charge'],
                'sub_total' => $scaled['sub_total'],
                'extended_ratio' => $extendedRatio,
                'extended_sub_total' => $extendedSubTotal,
                'message' => 'TCS partial-cancellation calculation corrected successfully.'
            );
        } catch (Exception $e) {
            mysqli_rollback($this->db);
            throw $e;
        }
    }

    private function executeOrThrow($sql)
    {
        if (!mysqli_query($this->db, $sql)) {
            throw new Exception(mysqli_error($this->db));
        }
    }

    private function recordTcsCancellationCorrection($extendedBookingId, $actorId)
    {
        $this->executeOrThrow("INSERT INTO flight_booking_tracking_status
            (tracking_status,booking_id,user_id,status_date) VALUES
            ('TCS cancellation reconciliation corrected'," . (int)$extendedBookingId . ","
            . (int)$actorId . ",NOW())");
    }

    private function sqlNumber($value)
    {
        return number_format((float)$value, 2, '.', '');
    }

    private function sqlString($value)
    {
        return "'" . mysqli_real_escape_string($this->db, (string)$value) . "'";
    }

    private function formatRow($row, $calculation)
    {
        $mainSeats = (int)$row['main_no_of_seats'];
        $extendedSeats = (int)$row['extended_no_of_seats'];
        $tcsCorrectionAvailable = $row['reconciliation_type'] === 'C'
            && (int)$row['extended_admin_id'] === 1 && (int)$row['main_admin_id'] === 1
            && (int)$row['main_booking_id'] > 0 && (int)$row['main_invoice_id'] > 0
            && (int)$row['invoice_id'] > 0 && (int)$row['extended_invoice_status'] !== 8
            && empty($row['correction_logged'])
            && $mainSeats > 0 && $extendedSeats > 0 && $extendedSeats <= $mainSeats;
        return array(
            'booking_id' => (int)$row['booking_id'], 'reference_no' => $row['reference_no'],
            'main_booking_id' => (int)$row['main_booking_id'],
            'main_reference_no' => $row['main_reference_no'],
            'target_reference_no' => $row['reference_no'], 'type' => $row['reconciliation_type'],
            'company' => $row['corporate_name'], 'billing_entity' => $row['billing_entity'],
            'main_from_city' => $row['main_from_city'], 'main_to_city' => $row['main_to_city'],
            'main_trip_type' => $row['main_trip_type'],
            'main_no_of_seats' => (int)$row['main_no_of_seats'],
            'main_assigned_by_agent' => $row['main_assigned_by_agent'],
            'main_booking_date' => $row['main_booking_date'],
            'main_journey_date' => $row['main_journey_date'],
            'main_invoice_amount' => (float)$row['main_invoice_amount'],
            'main_invoice_total' => (float)$row['main_invoice_total'],
            'main_paid_by_taxivaxi' => (float)$row['main_paid_by_taxivaxi'],
            'extended_exists' => true,
            'extended_from_city' => $row['extended_from_city'],
            'extended_to_city' => $row['extended_to_city'],
            'extended_trip_type' => $row['extended_trip_type'],
            'extended_no_of_seats' => (int)$row['extended_no_of_seats'],
            'extended_assigned_by_agent' => $row['extended_assigned_by_agent'],
            'extended_booking_date' => $row['extended_booking_date'],
            'extended_journey_date' => $row['extended_journey_date'],
            'extended_invoice_total' => (float)$row['invoice_total'],
            'extended_paid_by_taxivaxi' => (float)$row['extended_paid_by_taxivaxi'],
            'booking_date' => $row['booking_date'], 'journey_date' => $row['journey_date'],
            'current_amount' => $calculation['current'], 'expected_amount' => $calculation['expected'],
            'dc_total_mistake' => $calculation['dc_total_mistake'],
            'dc_mistaken_difference' => $calculation['dc_mistaken_difference'],
            'tcs_cancellation_correction_available' => $tcsCorrectionAvailable,
            'tcs_cancellation_correction_mode' => $tcsCorrectionAvailable
                ? ($mainSeats === $extendedSeats ? 'full' : 'partial') : '',
            'tcs_remaining_seats' => $tcsCorrectionAvailable ? $mainSeats - $extendedSeats : 0,
            'status' => $calculation['dc_total_mistake'] ? 'Suspected DC total-entry mistake'
                : ($calculation['needs_update'] ? 'Calculation difference' : 'Matched'),
            'main_booking_untouched' => true
        );
    }

    private function fetchAll($sql)
    {
        $result = mysqli_query($this->db, $sql);
        if (!$result) {
            throw new Exception(mysqli_error($this->db));
        }
        $rows = array();
        while ($row = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
            $rows[] = $row;
        }
        return $rows;
    }

    private function fetchOne($sql)
    {
        $rows = $this->fetchAll($sql);
        return isset($rows[0]) ? $rows[0] : null;
    }

    private function checkTaxivaxiAdmin($tokenId)
    {
        if ($this->get_request_method() !== 'POST') {
            throw new Exception('Method not acceptable.');
        }
        if ($tokenId === '') {
            throw new Exception('Access token is required.');
        }
        $token = mysqli_real_escape_string($this->db, $tokenId);
        $row = $this->fetchOne("SELECT taxivaxi_admin_id FROM taxivaxi_admins_access_tokens WHERE access_token='$token' LIMIT 1");
        if (!$row) {
            throw new Exception('Access token is invalid.');
        }
        return (int)$row['taxivaxi_admin_id'];
    }

    private function canAccessFlightReconciliation($actorId)
    {
        return in_array((int)$actorId, array(8, 156,143), true);
    }

    private function json($data)
    {
        return is_array($data) ? json_encode($data) : null;
    }
}

$api = new FlightReconciliation();
$api->processApi();
