<?php
ini_set('memory_limit', '-1');
header("Access-Control-Allow-Origin: *");
//header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ERROR | E_PARSE);
// ini_set('display_errors', '1');
require_once '../tcpdf/tcpdf.php';
require_once '../dompdf/autoload.inc.php';
require "../api2pdf.php";
include "../common.php";
include "mail_templates.php";
// include "ct_mail_templates.php";
include "updated_ct_mail_templates.php";
require_once "../db.php";
include "../GCM.php";
require_once "../Rest.inc.php";
include '../simplexlsx.class.php';
require_once __DIR__ . "/HotelInputSanitizer.php";
require_once __DIR__ . "/HotelHtmlTemplateTrait.php";
require_once __DIR__ . "/HotelReportTrait.php";
require_once __DIR__ . "/HotelGstTrait.php";
require_once __DIR__ . "/HotelAssignmentTrait.php";
// require_once '../phpMailer/class.phpmailer.php';
define("BASE_URL_IMG", "https://corporate.taxivaxi.com/images/");
define("BASE_URL", "https://corporate.taxivaxi.com/");
define("TAXIVAXI_HOTEL_NUMBER", "8800471679");  //Siddharth and Shubham for Non-TCS
define("TAXIVAXI_TCS_HOTEL_NUMBER", "8743847543, 9145992664"); //Siddharth and Diksha Saini for TCS
define("TAXIVAXI_HOTEL_EMAIL", "hotel@taxivaxi.com");
define("TV_SMS_API", "https://corporate.taxivaxi.com/api/taxis/sendAsyncSMS");
use Razorpay\Api\Api;



class HOTELS extends REST
{
    use HotelHtmlTemplateTrait, HotelReportTrait, HotelGstTrait, HotelAssignmentTrait;

    public $data = "";
    private $db = null;
    public function __construct()
    {
        parent::__construct(); // Init parent contructor
        $this->dbConnect(); // Initiate Database connection
    }
    public function __destruct()
    {
        $this->dbClose(); // Initiate Database connection
    }
    /*
     *  Database connection
     */
    private function dbConnect()
    {
        $this->db = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD);
        if ($this->db) {
            mysqli_select_db($this->db, DB);
        }
    }
    private function dbClose()
    {
        mysqli_close($this->db);
    }
    /*
     * Public method for access api.
     * This method dynamically call the method based on the query string
     *
     */
    public function processApi()
    {
        $func = strtolower(trim(str_replace("/", "", $_REQUEST['request'])));
        if ((int) method_exists($this, $func) > 0) {
            $this->$func();
        } else {
            $this->response('', 404);
        }
        // If the method not exist with in this class, response would be "Page not found".
    }

    private function getRequestIntOrDefault($key, $default = 0, $min = null, $allowNull = false)
    {
        return HotelInputSanitizer::intOrDefault($this->_request, $key, $default, $min, $allowNull);
    }

    private function normalizeCreatedType($userType)
    {
        return HotelInputSanitizer::createdType($userType);
    }
    public function get_base_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $base_url = "https://";
        }
        $base_url .= $_SERVER["SERVER_NAME"];
        return $base_url;
    }
    public function get_image_url()
    {
        $base_url = "http://";
        if (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] === "on") {
            $base_url = "https://";
        }
        $base_url .= $_SERVER["SERVER_NAME"] . "/images/";
        return $base_url;
    }
    // HTML template builders moved to HotelHtmlTemplateTrait.php

    public function createBillPDF($rlt, $html)
    {
        $ref_no = $rlt['bill_reference_no'];
        $a2p_client = new Api2PdfLibrary('ed6d7938-e4a2-47fa-aaac-77a3cdb82e59');
        $api_response = $a2p_client->wkhtmltopdf_from_html($html, $inline = true, $filename = $ref_no . '.pdf');
        $api_response = json_decode(json_encode($api_response), true);
        $pdf_url = $api_response['pdf'];
        //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/bills/";
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/bills/";
        $this->downloadFile($pdf_url, $output_path, $ref_no . '.pdf');
        return $output_path . $ref_no . '.pdf';
    }
    public function downloadFile($url, $toDir, $withName)
    {
        // open file in rb mode
        if ($fp_remote = fopen($url, 'rb')) {
            // local filename
            $local_file = $toDir . "/" . $withName;
            // read buffer, open in wb mode for writing
            if ($fp_local = fopen($local_file, 'wb')) {
                // read the file, buffer size 8k
                while ($buffer = fread($fp_remote, 8192)) {
                    // write buffer in  local file
                    fwrite($fp_local, $buffer);
                }
                // close local
                fclose($fp_local);
            } else {
                // could not open the local URL
                fclose($fp_remote);
                return false;
            }
            // close remote
            fclose($fp_remote);
            return true;
        } else {
            // could not open the remote URL
            return false;
        }
    }
    public function createPDF($rlt, $html)
    {
        $reference_no = $rlt['reference_no'];
        //$reference_no = time();
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TaxiVaxi');
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');
        // remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        // set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        // set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        // set auto page breaks
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once dirname(__FILE__) . '/lang/eng.php';
            $pdf->setLanguageArray($l);
        }
        //echo dirname(__FILE__); die;
        // ---------------------------------------------------------
        // set default font subsetting mode
        $pdf->setFontSubsetting(true);
        // Set font
        // dejavusans is a UTF-8 Unicode font, if you only need to
        // print standard ASCII chars, you can use core fonts like
        // helvetica or times to reduce file size.
        $pdf->SetFont('dejavusans', '', 10, '', true);
        // Add a page
        // This method has several options, check the source code documentation for more information.
        $pdf->AddPage();
        // set text shadow effect
        //$pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));
        // Set some content to print
        // Print text using writeHTMLCell()
        $pdf->writeHTML($html, true, false, true, false, '');
        // ---------------------------------------------------------
        // Close and output PDF document
        // This method has several options, check the source code documentation for more information.
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name) {
            $img_name = $image_name . "." . $image_ext;
        } else {
            $img_name = time() . "." . $image_ext;
        }
        //$output_path = "/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/";
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";
        $file_path=$reference_no .'_' . time() . '.pdf';
        $pdf->Output($output_path .$file_path, 'F');
        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '_' . time() . '.pdf';
         return $this->get_image_url() . "hotel_vouchers/" .$file_path;
    }
    public function createCotravPDF($rlt, $html)
    {
        $reference_no = $rlt['reference_no'];
        //$reference_no = time();
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Cotrav');
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');
        // remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        // set default monospaced font
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        // set margins
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        // set auto page breaks
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        // set image scale factor
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        // set some language-dependent strings (optional)
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once dirname(__FILE__) . '/lang/eng.php';
            $pdf->setLanguageArray($l);
        }
        //echo dirname(__FILE__); die;
        // ---------------------------------------------------------
        // set default font subsetting mode
        $pdf->setFontSubsetting(true);
        // Set font
        // dejavusans is a UTF-8 Unicode font, if you only need to
        // print standard ASCII chars, you can use core fonts like
        // helvetica or times to reduce file size.
        $pdf->SetFont('dejavusans', '', 10, '', true);
        // Add a page
        // This method has several options, check the source code documentation for more information.
        $pdf->AddPage();
        // set text shadow effect
        //$pdf->setTextShadow(array('enabled'=>true, 'depth_w'=>0.2, 'depth_h'=>0.2, 'color'=>array(196,196,196), 'opacity'=>1, 'blend_mode'=>'Normal'));
        // Set some content to print
        // Print text using writeHTMLCell()
        $pdf->writeHTML($html, true, false, true, false, '');
        // ---------------------------------------------------------
        // Close and output PDF document
        // This method has several options, check the source code documentation for more information.
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name) {
            $img_name = $image_name . "." . $image_ext;
        } else {
            $img_name = time() . "." . $image_ext;
        }
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/hotel_vouchers/";
        $file_path=$reference_no .'_' . time() . '.pdf';
        $pdf->Output($output_path . $file_path, 'F');
        //============================================================+
        // END OF FILE
        //============================================================+
        $pdf_url = $this->get_image_url() . "hotel_vouchers/" . $reference_no . '_' . time() . '.pdf';
        return $this->get_image_url() . "hotel_vouchers/" .$file_path;
    }
    
    public function createNewCotravPDF($rlt, $html_top, $html_bottom)
    {
        // ═══════════════════════════════════════════════════════════
    // DATA
    // ═══════════════════════════════════════════════════════════
    $booking_ref_no = $rlt['reference_no'];
    $hotel_name     = $rlt['assigned_hotel'];
    $hotel_address  = $rlt['assigned_hotel_address'];
    $room_type      = $rlt['assigned_room_type'];
    $room_occupancy = $rlt['room_occupancy'];
    $hotel_contact  = $rlt['hotel_contact'];
    $hotel_email    = $rlt['hotel_email'];
    $checkin_str    = date('d-m-Y  h:i A', strtotime($rlt['arrival_datetime']));
    $checkout_str   = date('d-m-Y  h:i A', strtotime($rlt['dep_datetime']));
    $assign_time    = date('d-m-Y', strtotime($rlt['taxivaxi_assign_time']));
    $person_name    = $rlt['people_name'];
    $person_contact = $rlt['people_contact'];
    $person_email   = $rlt['people_email'];
    $meal_plan      = $rlt['meal_plan'];
    $admin_id       = $rlt['admin_id'];
    $gender = "Male";

    // Logos
    $email_content_details = $this->getEmailContentData($admin_id, 'Hotel');
    $use_cotrav_logo = 0;
    $sql = mysqli_query($this->db, "SELECT use_cotrav_logo FROM admins WHERE id='$admin_id'");
    if (mysqli_num_rows($sql) > 0) {
        $row = mysqli_fetch_assoc($sql);
        $use_cotrav_logo = intval($row['use_cotrav_logo']);
    }
    $main_entity_logo = !empty($email_content_details['main_entity_logo'])
        ? $email_content_details['main_entity_logo'] : '';
    $client_icon = !empty($email_content_details['icon'])
        ? $email_content_details['icon'] : '';

    // ═══════════════════════════════════════════════════════════
    // COLOUR CONSTANTS  (#6c63ff = 108,99,255)
    // ═══════════════════════════════════════════════════════════
    // $R = 108; $G = 99; $B = 255;   // indigo
    
    $hex_color = '#6c63ff'; // example: #FF5733
    list($R, $G, $B) = $this->hexToRgb($hex_color);

    // ═══════════════════════════════════════════════════════════
    // SVG ICON DATA-URIs  (TCPDF Image() supports these natively)
    // ═══════════════════════════════════════════════════════════
    $mkSVG = function($svgBody) {
        return 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"'
            .' fill="none" stroke="#6c63ff" stroke-width="1.8"'
            .' stroke-linecap="round" stroke-linejoin="round">'
            . $svgBody . '</svg>'
        );
    };

    $ic_phone = $mkSVG(
        '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07'
        .' A19.5 19.5 0 0 1 4.69 12 19.79 19.79 0 0 1 1.61 3.4'
        .' A2 2 0 0 1 3.6 1.22h3a2 2 0 0 1 2 1.72'
        .' c.17.78.39 1.54.7 2.27a2 2 0 0 1-.45 2.11L7.91 8.96'
        .' a16 16 0 0 0 6 6l.96-.96a2 2 0 0 1 2.11-.45'
        .' c.73.31 1.49.53 2.27.7A2 2 0 0 1 22 16.92z"/>'
    );
    $ic_email = $mkSVG(
        '<rect x="2" y="4" width="20" height="16" rx="2"/>'
        .'<path d="M22 7l-10 7L2 7"/>'
    );
    $ic_cal = $mkSVG(
        '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>'
        .'<line x1="16" y1="2" x2="16" y2="6"/>'
        .'<line x1="8"  y1="2" x2="8"  y2="6"/>'
        .'<line x1="3"  y1="10" x2="21" y2="10"/>'
        .'<circle cx="8"  cy="15" r="1" fill="#6c63ff" stroke="none"/>'
        .'<circle cx="12" cy="15" r="1" fill="#6c63ff" stroke="none"/>'
        .'<circle cx="16" cy="15" r="1" fill="#6c63ff" stroke="none"/>'
        .'<circle cx="8"  cy="19" r="1" fill="#6c63ff" stroke="none"/>'
        .'<circle cx="12" cy="19" r="1" fill="#6c63ff" stroke="none"/>'
    );
    $ic_logout = $mkSVG(
        '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>'
        .'<polyline points="16 17 21 12 16 7"/>'
        .'<line x1="21" y1="12" x2="9" y2="12"/>'
    );
    $ic_person = $mkSVG(
        '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>'
        .'<circle cx="12" cy="7" r="4"/>'
    );
    $ic_meal = $mkSVG(
        '<path d="M18 8h1a4 4 0 0 1 0 8h-1"/>'
        .'<path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/>'
        .'<line x1="6" y1="1" x2="6" y2="4"/>'
        .'<line x1="10" y1="1" x2="10" y2="4"/>'
        .'<line x1="14" y1="1" x2="14" y2="4"/>'
    );

    // ═══════════════════════════════════════════════════════════
    // PDF SETUP
    // ═══════════════════════════════════════════════════════════
    $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(10, 10, 10);
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->AddPage();

    $ML = 10;   // left margin  (mm)
    $UW = 190;  // usable width (mm)  =  210 - 10 - 10

    // ─────────────────────────────────────────────────────────
    // Colour helpers
    // ─────────────────────────────────────────────────────────
    $indigo  = function() use ($pdf, $R, $G, $B) {
        $pdf->SetDrawColor($R, $G, $B);
        $pdf->SetFillColor($R, $G, $B);
        $pdf->SetTextColor($R, $G, $B);
    };
    $white   = function() use ($pdf) {
        $pdf->SetFillColor(255, 255, 255);
        $pdf->SetTextColor(255, 255, 255);
    };
    $black   = function() use ($pdf) {
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetFillColor(0, 0, 0);
    };
    $gray    = function() use ($pdf) { $pdf->SetTextColor(80, 80, 80); };
    $lgray   = function() use ($pdf) { $pdf->SetDrawColor(220, 218, 245); };

    // ═══════════════════════════════════════════════════════════
    // 1. LOGO ROW
    // ═══════════════════════════════════════════════════════════
    $colW = $UW / 3;
    if ($use_cotrav_logo == 1) {
        $pdf->Image(
            'https://corporate.taxivaxi.com/image/cotrav_logo.png',
            $ML, 10, $colW - 4, 10, '', '', 'L', true
        );
    }
    if ($main_entity_logo) {
        $pdf->Image($main_entity_logo, $ML + $colW + 2, 10, $colW - 4, 10, '', '', 'C', true);
    }
    if ($client_icon) {
        $pdf->Image($client_icon, $ML + $colW * 2 + 4, 10, $colW - 4, 10, '', '', 'R', true);
    }
    $pdf->SetY(22);

    // ═══════════════════════════════════════════════════════════
    // 2. TITLE
    // ═══════════════════════════════════════════════════════════
    $pdf->SetFont('helvetica', 'B', 16);
    $indigo();
    $pdf->Cell($UW, 8, 'BOOKING VOUCHER', 0, 1, 'C');

    // ═══════════════════════════════════════════════════════════
    // 3. BOOKING ID PILL
    // ═══════════════════════════════════════════════════════════
    $pillW = 80;
    $pillH = 9;
    $pillX = $ML + ($UW - $pillW) / 2;
    $pillY = $pdf->GetY() + 2;

    $indigo();
    $pdf->RoundedRect($pillX, $pillY, $pillW, $pillH, 4.5, '1111', 'F');
    $pdf->SetFont('helvetica', 'B', 10.5);
    $white();
    $pdf->SetXY($pillX, $pillY + 0.5);
    $pdf->Cell($pillW, $pillH - 1, 'Booking ID: ' . $booking_ref_no, 0, 1, 'C');

    // "Booked on" line
    $pdf->SetFont('helvetica', '', 9);
    $gray();
    $pdf->SetX($ML);
    $pdf->Cell($UW, 7, 'Booked on: ' . $assign_time, 0, 1, 'C');
    $pdf->Ln(2);

    // ═══════════════════════════════════════════════════════════
    // 4. HOTEL CARD
    // ═══════════════════════════════════════════════════════════
    $cardX   = $ML;
    $cardY   = $pdf->GetY();
    $cardW   = $UW;
    $cardH   = 52;
    $rightW  = 46;          // right panel width (mm)
    $leftW   = $cardW - $rightW;
    
    $svg = file_get_contents('https://corporate.taxivaxi.com/image/Outline_Voucher-08.svg');

    $svg = preg_replace('/<style.*?<\/style>/s', '', $svg);

    // STEP 2: sab fill remove karo
    $svg = preg_replace('/fill="[^"]*"/i', '', $svg);
    
    // STEP 3: apna color inject karo
    $svg = str_replace('<path', '<path fill="#6C63FF"', $svg);
    $svg = str_replace('<rect', '<rect fill="#6C63FF"', $svg);
    $svg = str_replace('<circle', '<circle fill="#6C63FF"', $svg);
    
    // STEP 4: render
    $pdf->ImageSVG('@'.$svg, $cardX, $cardY, $cardW, $cardH);
    
    // $pdf->ImageSVG('@'.$svg, $cardX, $cardY, $cardW, $cardH);
    $radius  = 4;

    // ── 4a. CONFIRMED ribbon  (top-right, angled bottom-left) ──
    $ribW = $rightW;
    $ribH = 8;
    $ribX = $cardX + $leftW;
    $ribY = $cardY;

    $indigo();
    // Custom polygon: top-right corner rounded via RoundedRect with flag '0100' (only TR)
    $pdf->RoundedRect($ribX, $ribY + 3.2, $ribW - 6.5, $ribH - 1.5, $radius, '0100', 'F');
    // Angled bottom-left notch — small triangle to give the "tab" look
    $pdf->SetFillColor($R, $G, $B);
    // $pdf->Polygon([
    //     $ribX,         $ribY + $ribH,
    //     $ribX + 6,     $ribY + $ribH,
    //     $ribX,         $ribY + $ribH - 6,
    // ], 'F');

    $pdf->SetFont('helvetica', 'B', 9);
    $white();
    $pdf->SetXY($ribX - 5, $ribY + 3.2);
    $pdf->Cell($ribW, $ribH - 2, chr(10003) . ' CONFIRMED', 0, 0, 'C');

    // ── 4b. Vertical divider ──
    $indigo();
    $pdf->SetLineWidth(0.5);
    $pdf->Line($cardX + $leftW , $cardY + 4, $cardX + $leftW, $cardY + 48);

    // ── 4c. MAP PIN  (right panel) ──
    $pinCX = $cardX + $leftW + $rightW / 2;
    $pinCY = $cardY + $ribH + 10;
    $pinR  = 7;

    // Teardrop body (circle + triangle)
    $indigo();
    $pdf->Circle($pinCX, $pinCY, $pinR, 0, 360, 'F');
    $pdf->Polygon([
        $pinCX - 4,      $pinCY + $pinR * 0.5,
        $pinCX + 4,      $pinCY + $pinR * 0.5,
        $pinCX,          $pinCY + $pinR + 8,
    ], 'F');
    // White ring
    $pdf->SetFillColor(255, 255, 255);
    $pdf->Circle($pinCX, $pinCY, $pinR - 2.8, 0, 360, 'F');
    // Inner dot
    $indigo();
    $pdf->Circle($pinCX, $pinCY, 2.2, 0, 360, 'F');

    // "Google Location" label
    $pdf->SetFont('helvetica', '', 8);
    $indigo();
    $pdf->SetXY($cardX + $leftW, $pinCY + $pinR + 10);
    $pdf->Cell($rightW, 5, 'Google Location', 0, 0, 'C');

    // ── 4d. Hotel info (left panel) ──
    $infoX = $cardX + 4;
    $infoY = $cardY + 4;

    // Hotel name
    $pdf->SetFont('helvetica', 'B', 13);
    $indigo();
    $pdf->SetXY($infoX + 3, $infoY);
    $pdf->Cell($leftW - 6, 7, $hotel_name, 0, 1);

    // Address
    $pdf->SetFont('helvetica', '', 8.5);
    $gray();
    $pdf->SetXY($infoX + 3, $infoY + 8);
    $pdf->MultiCell($leftW - 8, 4.5, $hotel_address, 0, 'L');

    // Horizontal thin divider
    $divY = $infoY + 26;
    $lgray();
    $pdf->SetLineWidth(0.3);
    $pdf->Line($infoX, $divY, $cardX + $leftW - 4, $divY);

    // Phone icon + number
    $iconY = $divY + 3;
    $pdf->Image($ic_phone, $infoX, $iconY, 5, 5, 'SVG');
    $pdf->SetFont('helvetica', 'B', 9);
    $black();
    $pdf->SetXY($infoX + 3, $iconY + 0.5);
    $pdf->Cell(50, 5, $hotel_contact, 0, 0);

    // Email icon + address
    $pdf->Image($ic_email, $infoX + 60, $iconY, 5, 5, 'SVG');
    $pdf->SetXY($infoX + 67, $iconY + 0.5);
    $pdf->Cell(70, 5, $hotel_email, 0, 1);

    // ── 4e. Outer border (drawn on top so it covers any minor overdraw) ──
    $indigo();
    $pdf->SetDrawColor($R, $G, $B);
    $pdf->SetLineWidth(0.8);
    // $pdf->RoundedRect($cardX, $cardY, $cardW, $cardH, $radius, '1111', 'D');

    // ═══════════════════════════════════════════════════════════
    // 5. PRIMARY ATTENDEE
    // ═══════════════════════════════════════════════════════════
    $attY = $cardY + $cardH + 5;
    $pdf->SetXY($ML, $attY);
    $pdf->SetFont('helvetica', 'B', 13);
    $black();
    // $pdf->Cell($UW, 7, 'Primary Attendee', 0, 1);

    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetX($ML);
    $pdf->Cell($UW, 5, ' ' . $person_name . '      Email: ' . $person_email, 0, 1);
    $pdf->Ln(4);

    // ═══════════════════════════════════════════════════════════
    // 6. ROOM CARD
    // ═══════════════════════════════════════════════════════════
    $roomX = $ML;
    $roomY = $pdf->GetY();
    $roomW = $UW;
    $roomH = 54;
    $barW  = 7;

    // Left indigo accent bar — left corners rounded, right edge straight
    $indigo();
    $pdf->RoundedRect($roomX, $roomY, $barW, $roomH, $radius, '1001', 'F');

    // Outer rounded border (draw AFTER bar so it sits on top cleanly)
    $pdf->SetDrawColor($R, $G, $B);
    $pdf->SetLineWidth(0.8);
    $pdf->RoundedRect($roomX, $roomY, $roomW, $roomH, $radius, '1111', 'D');

    $bodyX = $roomX + $barW + 4;

    // Room title
    $pdf->SetFont('helvetica', 'B', 12);
    $indigo();
    $pdf->SetXY($bodyX, $roomY + 4);
    $pdf->Cell($roomW - $barW - 8, 7,
        'Room '.$room_occupancy.' - ' . $room_type . ' (' . $meal_plan . ')', 0, 1);

    // Divider under title
    $rDivY = $roomY + 13;
    $lgray();
    $pdf->SetLineWidth(0.3);
    $pdf->Line($bodyX, $rDivY, $roomX + $roomW - 3, $rDivY);

    // Check-in
    $ciY = $rDivY + 4;
    $pdf->Image($ic_cal, $bodyX, $ciY, 5, 5, 'SVG');
    $pdf->SetFont('helvetica', 'B', 10);
    $black();
    $pdf->SetXY($bodyX + 6, $ciY + 0.5);
    $pdf->Cell(85, 5, 'Check-in:  ' . $checkin_str, 0, 0);

    // Check-out
    $pdf->Image($ic_logout, $bodyX + 95, $ciY, 5, 5, 'SVG');
    $pdf->SetXY($bodyX + 101, $ciY + 0.5);
    $pdf->Cell(80, 5, 'Check-out:  ' . $checkout_str, 0, 1);

    // Guest label
    $glY = $ciY + 8;
    $pdf->SetFont('helvetica', '', 8);
    $gray();
    $pdf->SetXY($bodyX, $glY);
    $pdf->Cell(80, 4, 'Guest 1', 0, 1);

    // Guest name row
    // Single Row (Name | Email | Phone | Gender)
    $rowY = $glY + 5;
    
    // NAME
    $pdf->Image($ic_person, $bodyX, $rowY, 5, 5, 'SVG');
    $pdf->SetXY($bodyX + 6, $rowY + 0.5);
    $pdf->SetFont('helvetica', '', 10);
    $black();
    $pdf->Cell(45, 5, $person_name, 0, 0);
    
    // EMAIL
    $pdf->Image($ic_email, $bodyX + 48, $rowY, 5, 5, 'SVG');
    $pdf->SetXY($bodyX + 54, $rowY + 0.5);
    $pdf->Cell(55, 5, $person_email, 0, 0);
    
    // PHONE
    $pdf->Image($ic_phone, $bodyX + 105, $rowY, 5, 5, 'SVG');
    $pdf->SetXY($bodyX + 111, $rowY + 0.5);
    $indigo();
    $pdf->Cell(35, 5, $person_contact, 0, 0);
    
    // GENDER
    $pdf->Image($ic_person, $bodyX + 145, $rowY, 5, 5, 'SVG'); // icon optional
    $pdf->SetXY($bodyX + 151, $rowY + 0.5);
    $black();
    $pdf->Cell(25, 5, $gender, 0, 1);

    // ═══════════════════════════════════════════════════════════
    // 7. BOTTOM HTML  (policy, T&C, support, footer image)
    //    html_bottom from createCotravVoucherBottomHTML() is
    //    plain prose — writeHTML handles it fine.
    // ═══════════════════════════════════════════════════════════
    $pdf->SetY($roomY + $roomH + 6);
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(0, 0, 0);
    $pdf->writeHTML($html_bottom, true, false, true, false, '');

    // ═══════════════════════════════════════════════════════════
    // SAVE
    // ═══════════════════════════════════════════════════════════
    $file_path = $_SERVER['DOCUMENT_ROOT']
               . 'images/hotel_vouchers/'
               . $rlt['reference_no'] . '_' . time() . '.pdf';
    $pdf->Output($file_path, 'F');

    return $this->get_image_url() . 'hotel_vouchers/' . basename($file_path);
    }
    
    function hexToRgb($hex) {
        $hex = str_replace('#', '', $hex);
    
        if(strlen($hex) == 3){
            $r = hexdec($hex[0].$hex[0]);
            $g = hexdec($hex[1].$hex[1]);
            $b = hexdec($hex[2].$hex[2]);
        } else {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        }
    
        return [$r, $g, $b];
    }
    //-------------------------------PROFILES------------------------------//
    //----------------------------------Bookings-Company Admin------------------------------//
    private function getAllAdminHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        try {
            $query = "SELECT b.*, r.name `room_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings
						from hotel_bookings `b`
						left join room_types `r` on b.room_type_2 = r.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.admin_id = '$admin_id' AND (b.arrival_datetime >= NOW() - INTERVAL 6 MONTH) GROUP BY b.id order by b.arrival_datetime desc";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = 'blue';
                    $rlt['booking_type'] = '';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }else if ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }
                    switch ($status_taxivaxi) {
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '4':{
                            $status_taxivaxi = 'Higher Bucket Requested';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    $checkout_datetime = $rlt['dep_datetime'];
                    if (($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    }elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                    } elseif (time() < strtotime($checkout_datetime)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;

                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }
                    
                    /*$passengers = array();
                    $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` 
                    INNER JOIN people_hotel_bookings `pb` on pb.people_id = p.id 
                    WHERE pb.booking_id = '$booking_id'";
                    $sql_p = mysqli_query($this->db, $query_p);
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;*/
                    array_push($result, $rlt);
                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkout_datetime))) && $rlt['is_invoice'] == '1') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                     //If Archived, then also show in Active Assigned Category
                    if ((time() > (strtotime($checkout_datetime))) && $rlt['is_invoice'] == '1') {
                        $rlt['booking_type'] = 'archived';
                        array_push($result, $rlt);
                    }
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    //Get All SPOC's Bookings with Details
    private function getAllSpocHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);
        $pending_invoices = array();
        try {
            $query = "SELECT b.*, r.name `room_type_name`,r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings
						from hotel_bookings `b`
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.user_id = '$spoc_id' and DATEDIFF( NOW() , b.arrival_datetime ) < 90 
						group by b.id
						order by b.arrival_datetime desc";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_offline = $rlt['is_offline'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = 'blue';
                    $rlt['booking_type'] = '';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }
                    switch ($status_taxivaxi) {
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    $checkout_datetime = $rlt['dep_datetime'];
                    if (($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') && $rlt['is_invoice'] == '1' && $rlt['admin_id'] == '1') {
                         switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                $pending_invoices[] = $rlt['id'];
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                        
                    }elseif ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                $pending_invoices[] = $rlt['id'];
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                    } elseif (time() < (strtotime($checkout_datetime))) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    if ($rlt['no_of_seats'] == '0') {
                        $status_company = "TBA | " . $status_company;
                        $status_taxivaxi = "TBA | " . $status_taxivaxi;
                    }
                    if ($is_offline == "1") {
                        $status_company = "Offline Booking | Need NOM Approval";
                        $status_company_color = "red";
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    $passengers = array();
                    $query_p = "select p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '" . $rlt['id'] . "'";
                    $sql_p = mysqli_query($this->db, $query_p);
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;

                    if($rlt['admin_id'] == '1' && $rlt['is_assign'] == '1' && ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2')){
                       $rlt['booking_invoice_status']='Invoice Cancelled'; 
                    }else{
                        $rlt['booking_invoice_status']='';
                    }

                    array_push($result, $rlt);
                    
                     //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkout_datetime))) && $rlt['is_invoice'] == '1') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                     //If Archived, then also show in Active Assigned Category
                    if ((time() > (strtotime($checkout_datetime))) && $rlt['is_invoice'] == '1') {
                        $rlt['booking_type'] = 'archived';
                        array_push($result, $rlt);
                    }
                    //If Archived Assigned and Checkout mail not attached, then also show in Pending Checkout Category
                    if ((time() > (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3' && $rlt['checkout_acknowledge_mail'] == '') {
                        $rlt['booking_type'] = 'pending-checkout';
                        array_push($result, $rlt);
                    }
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getAllAuthoneHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        try {
            $query = "SELECT b.*,a.is_hotel_options_required_pre_approval, r.name `room_type_name`, r2.name `room_type_name2`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings
						from hotel_bookings `b`
						left join admins `a` on b.admin_id = a.id
						left join room_types `r` on b.room_type = r.id
						left join room_types `r2` on b.room_type_2 = r2.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.subgroup_id in (select id from subgroups where authenticater_id = '$auth_id') 
						group by b.id
						order by b.arrival_datetime desc";
            //$response = array('success' => "0", 'error' => $token_id, 'id' => $auth_id);
            //$this->response($this->json($response),200);
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = 'blue';
                    $rlt['booking_type'] = '';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }elseif ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '1' || $status_auth2 == '1') {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    } elseif ($status_auth_taxivaxi == '4') {
                        $status_company = 'Pending for Bucket Approval';
                        $status_company_color = 'red';
                    }
                    
                    
                    
                    switch ($status_taxivaxi) {
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '4':{
                                $status_taxivaxi = 'Higher Bucket Requested';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                    }
                    
                    $is_hotel_options_required_pre_approval = $rlt['is_hotel_options_required_pre_approval'];
                    $if_hotel_sbt_option_avaiilable = $rlt['if_hotel_sbt_option_avaiilable'];
                    
                    if($is_hotel_options_required_pre_approval == '1'){
                        if($if_hotel_sbt_option_avaiilable == '1'){
                            $status_taxivaxi = 'Options Shared by the Vendor';
                        }
                    }
                    
                    $checkin_datetime = $rlt['arrival_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                    } elseif (time() < (strtotime($checkin_datetime) + 86400)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    if ($rlt['no_of_seats'] == '0') {
                        $status_company = "TBA | " . $status_company;
                        $status_taxivaxi = "TBA | " . $status_taxivaxi;
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    array_push($result, $rlt);
                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkin_datetime) + 86400)) && $status_taxivaxi == 'Assigned') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $auth_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    //Add Hotel Booking
    public function addHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        //Spoc Id
        $spoc_id = $this->_request['spoc_id'];
        $user_type = $this->_request['user'];
        $userType = $this->_request['user_type'];
        $meal_plan = $this->_request['meal_plan'];        
        $sms_nodes = array();
        $auth_id = 0;
        if ($this->_request['user'] == 'Taxivaxi') {
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
        } else {
            $spoc_id = $this->checkEmployee($token_id);
        }
        $admin_id = $this->getRequestIntOrDefault('admin_id', 0, 0);
        $group_id = $this->getRequestIntOrDefault('group_id', 0, 0);
        $subgroup_id = $this->getRequestIntOrDefault('subgroup_id', 0, 0);
        //$room_type = $this->_request['room_type'];
        //$room_type_2 = $this->_request['room_type_2'];
        $room_type = '1';
        $room_type_2 = '2';
        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);
        //$from_city_code = $this->_request['from_city_code'];
        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);
        $no_of_seats = $this->getRequestIntOrDefault('no_of_seats', 0, 0);
        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);
        $city_id = $this->getRequestIntOrDefault('city_id', 0, 0);
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $arrival_details = mysqli_escape_string($this->db, $this->_request['arrival_details']);
        $preferred_hotel = mysqli_escape_string($this->db, $this->_request['preferred_hotel']);
        $preferred_hotel_address = mysqli_escape_string($this->db, $this->_request['preferred_hotel_address']);
        $nearby_location = mysqli_escape_string($this->db, $this->_request['nearby_location']);
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);
        $contact_1 = $this->_request['contact_1'];
        $daily_breakfast = "No";
        $room_occupancy = $this->_request['room_occupancy'];
        $extra_bed = "No";
        $days = $this->_request['days'];
        $people_id = $this->_request['people_id'];
        $booking_date = $this->_request['booking_date'];
        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);
        $has_single_employee = $this->_request['has_single_employee'];
        $booking_email = $this->_request['booking_email'];
        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);
        $is_cotrav_taxivaxi = $this->getRequestIntOrDefault('is_cotrav_taxivaxi', 0, 0);
        $event_id = $this->getRequestIntOrDefault('event_id', 0, 0);
        $event_id_sql = (string) $event_id;
        $is_personal_booking = $this->getRequestIntOrDefault('is_personal_booking', 0, 0);
        $is_extra_bed = $this->getRequestIntOrDefault('is_extra_bed', 0, 0);
        $is_self_parking = $this->getRequestIntOrDefault('is_self_parking', 0, 0);
        $country_id = $this->getRequestIntOrDefault('country_id', 0, 0);

        $is_offline = $this->getRequestIntOrDefault('is_offline', 0, 0);
        $send_email = $this->_request['send_email'];
        $send_sms = $this->_request['send_sms'];

        $po_number_id = $this->getRequestIntOrDefault('po_number_id', 0, 0);

        $hotel_id = $this->_request['hotel_id'];
        $contractual_price = $this->_request['contractual_price'];
        
        //Check Check-In Date with Current date. Difference shall be more than 96 hours (Only For TCS)
        $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);
        if ($this->_request['user'] != 'Taxivaxi') {
            if ($hourdiff < 96 && $admin_id == '1') {
                $is_offline = 1;
                //$response = array('success' => "0", 'error' => 'Check-In Date Shall be 96 Hours from now');
                //$this->response($this->json($response),200);
            }
        }
        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);
        if ($days < 1) {
            $response = array('success' => "0", 'error' => 'Please correct Check-out date');
            $this->response($this->json($response), 200);
        }
        if ($days > 10 && $admin_id == '1') {
            $response = array('success' => "0", 'error' => 'You cannot raise request for more than 10 Nights.');
            $this->response($this->json($response), 200);
        }
        $a_id = array();
        $a_id_new = array();
        $a_id_old = array();
        $a_contact = array();
        $a_email = array();
        $a_name = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();
        $assessment_center_ids=array();
        $i = 1;
        if ($has_single_employee == '1') {
            $sqlp = mysqli_query($this->db, "SELECT * from people where user_id = '$spoc_id' AND is_active = 1 LIMIT 1");
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            array_push($a_id, $rltp['id']);
            array_push($a_name, $rltp['people_name']);
            array_push($a_contact, $rltp['people_contact']);
            array_push($a_email, $rltp['people_email']);
            $no_of_seats = 1;
        } 
        else {
            for ($i; $i <= (int) $no_of_seats; $i++) {
                array_push($a_id, $this->_request['employee_id_' . $i]);
                array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
                array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
                array_push($a_contact, $this->_request['contact_' . $i]);
                array_push($a_name, $this->_request['employee_name_' . $i]);
                array_push($a_age, $this->_request['age_' . $i]);
                array_push($a_gender, $this->_request['gender_' . $i]);
                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);
                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);
                array_push($a_email, $this->_request['employee_email_' . $i]);
                array_push($assessment_center_ids, $this->getRequestIntOrDefault('assessment_center_id_' . $i, 0, 0, true));
            }
        }
        $existingPeopleIds = array();
        for ($i = 0; $i < $no_of_seats; $i++) {
            if (!empty($a_id[$i])) {
                $existingPeopleIds[] = (int) $a_id[$i];
            }
        }
        $existingPeopleIds = array_values(array_unique(array_filter($existingPeopleIds)));

        if (!empty($existingPeopleIds)) {
            $peopleIdsIn = implode(',', $existingPeopleIds);
            // Check for any active booking overlap for selected passenger set in one query.
            $q = "SELECT b.id, b.reference_no from hotel_bookings b 
                INNER JOIN people_hotel_bookings pb ON b.id = pb.booking_id 
                WHERE b.admin_id = 1 
                AND (b.status_spoc != 2 AND b.status_auth1 != 2
                AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 
                
                AND (
                    b.is_early_checkout = 0 
                    OR (b.is_early_checkout = 1 AND b.early_checkout_datetime > '$arrival_datetime')
                ) 
                
                AND (
                    b.arrival_datetime < '$dep_datetime'
                    AND b.dep_datetime > '$arrival_datetime'
                )  
                
                AND pb.people_id IN ($peopleIdsIn) 
                LIMIT 1";

            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0 && $user_type != 'Taxivaxi') {
                $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                $this->response($this->json($response), 200);
            }
        }
        //Get Zone
        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");
        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);
        $zone_name = $rlt_zone['zone_name'];
        /* $arrival_datetime = $arrival_datetime." 12:00:00";
        $dep_datetime = $dep_datetime." 12:00:00"; */
        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code, corporate_name FROM admins WHERE id='$admin_id'");
        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
        $has_auth_level = $rlt_auth_check['has_auth_level'];
        $corporate_code = $rlt_auth_check['corporate_code'];
        $corporate_name = $rlt_auth_check['corporate_name'];
        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");
        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);
        $is_self_approver = $rlt_approval_check['is_self_approver'];
        if($is_self_approver == '1') //If Approver for himself, then no approval required
            $has_auth_level = '0';
        if ($user_type == 'Taxivaxi' || $is_offline == '1') {
            $has_auth_level = '0';
            $booking_date = $this->_request['booking_date'];
            if ($is_offline == '1' && $user_type != 'Taxivaxi') {
                $booking_date = date('Y-m-d H:i', time());
            }
            $auth_accept_timing = $booking_date;
        } else {
            $booking_date = date('Y-m-d H:i', time());
        }
        $query = '';
        $is_tba_booking = 0;
        if (count($a_id) <= 0) 
        {
            $is_tba_booking = 1;
        }
   
        if ($has_auth_level == '1') 
        {
            $status = 'Pending for Approval';
            if (count($a_id) <= 0) {
                $status = 'TBA Unassigned | Pending for Approval';
            }
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name,event_id,is_personal_booking,meal_plan,is_extra_bed,is_self_parking,country_id,po_number_id)
					values ('$room_type','$room_type_2','$from_city', '$to_city','$city_id',
						now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','$status','0','0','$assessment_city', '$billing_entity','$is_tba_booking', '$is_offline','$auth_id','$booking_email','$zone_name',$event_id_sql,'$is_personal_booking','$meal_plan','$is_extra_bed','$is_self_parking','$country_id','$po_number_id')";
        } 
        else 
        {
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,
					created, modified,user_id,
					admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_offline, taxivaxi_user_id, booking_email, zone_name,event_id,is_personal_booking,meal_plan,is_extra_bed,is_self_parking,country_id,po_number_id)
					values ('$room_type','$room_type_2','$from_city', '$to_city', '$city_id',
						now(),'$arrival_datetime', '$dep_datetime', '$arrival_details', '$preferred_hotel', '$preferred_hotel_address', '$days', '$tr_no', '$contact_1', '$daily_breakfast', '$booking_date','$booking_date', '$spoc_id',	'$admin_id','$group_id', '$subgroup_id', '$reason_booking', '$no_of_seats','$nearby_location','$ass_code','$room_occupancy','$extra_bed','Booking Requested','1','0','$booking_date','$assessment_city', '$billing_entity','$is_offline', '$auth_id','$booking_email','$zone_name',$event_id_sql,'$is_personal_booking','$meal_plan','$is_extra_bed','$is_self_parking','$country_id','$po_number_id')";
        }
        $respondWithTransactionError = function ($errorMessage) {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => $errorMessage);
            $this->response($this->json($response), 200);
        };
        $runQueryOrFail = function ($sql) use ($respondWithTransactionError) {
            mysqli_query($this->db, $sql);
            if (mysqli_error($this->db)) {
                $respondWithTransactionError(mysqli_error($this->db));
            }
        };

        if (!mysqli_begin_transaction($this->db)) {
            $response = array('success' => "0", 'error' => 'Failed to initialize booking transaction');
            $this->response($this->json($response), 200);
        }

        $runQueryOrFail($query);
        $booking_id = mysqli_insert_id($this->db);


               if($hotel_id > 0){

            $insertQuery = "
                INSERT INTO booking_wise_contractual_hotel 
                (booking_id, hotel_id, contractual_price)
                VALUES 
                ($booking_id, $hotel_id, $contractual_price)
            ";

                $insert = mysqli_query($this->db, $insertQuery);

            if(!$insert){
               // echo "Insert Error: " . mysqli_error($this->db);
               // exit;
            }

        }




        $hotel_procurement_id = 'HP' . str_pad((string)$booking_id, 6, '0', STR_PAD_LEFT);
        $reference_no = "TV" . $corporate_code . "HTL" . $booking_id;
        $created_by = ($user_type == 'Taxivaxi') ? $auth_id : $spoc_id;
        $created_type = mysqli_real_escape_string($this->db, $this->normalizeCreatedType($user_type));



        $getCityResult = $this->db->query("SELECT `name` FROM `cities` WHERE id = '$city_id' LIMIT 1");
        $cityName = ($getCityResult && $row = $getCityResult->fetch_assoc()) ? $row['name'] : '';

        $getRoomtypeResult = $this->db->query("SELECT `name` AS room_type_name FROM `room_types` WHERE id = '$room_type' LIMIT 1");
        $room_type_name = ($getRoomtypeResult && $row = $getRoomtypeResult->fetch_assoc()) ? $row['room_type_name'] : '';

        $occupancy_map = [1 => 'Single', 2 => 'Double', 3 => 'Triple'];

        $booking_details = [
             
            'hotel_procurement_id' => $hotel_procurement_id,
            'city_name'        => $cityName,
            'preferred_hotel' => $preferred_hotel,
            'nearby_location'     => $nearby_location,
              'arrival_datetime'     => $arrival_datetime,
                'dep_datetime'     => $dep_datetime,
                 'room_occupancy'       => $occupancy_map[$room_occupancy] ?? 'Unknown',
                 'room_type'     => $room_type_name,
      
        ];


        $hasProcurementIdColumn = $this->hasHotelBookingProcurementIdColumn();

        $updateClauses = array();
        if ($hasProcurementIdColumn) {
            $updateClauses[] = "procurement_id = '$hotel_procurement_id'";
        }
        $updateClauses[] = "reference_no = '$reference_no'";
        $updateClauses[] = "created_by = '$created_by'";
        $updateClauses[] = "created_type = '$created_type'";
        $updateClauses[] = "is_app_web = '1'";
        $updateClauses[] = "is_cotrav_taxivaxi = $is_cotrav_taxivaxi";

        $queryprocurenmentid = "UPDATE hotel_bookings SET " . implode(', ', $updateClauses) . " WHERE id = '$booking_id'";
        $runQueryOrFail($queryprocurenmentid);

        $mail_body = sendCityandPreferedHotelForTeamAEmail($booking_details);

        $approve_email = "ashok.kadam@taxivaxi.com"; 
        // $mail_sent = sendEmailforaccountdetail(
        //     $approve_email,
        //     "Please Select Hotel For Request Id: {$hotel_procurement_id}",
        //     $mail_body
        // );
                /* for($i=0;$i<$no_of_seats;$i++)
        { */
        if ($user_type != 'Taxivaxi') {
            $peopleHotelBookingValues = array();
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $assessment_center_id = $assessment_center_ids[$i];
                $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                if ($eid != '') {
                    $peopleHotelBookingValues[] = "('$booking_id', '$eid', $assessment_center_id_sql)";
                }
            }
            if (count($peopleHotelBookingValues) > 0) {
                $insertPeopleHotelBookings = "INSERT INTO people_hotel_bookings (booking_id, people_id, assessment_center_id) VALUES " . implode(',', $peopleHotelBookingValues);
                $runQueryOrFail($insertPeopleHotelBookings);
            }
            //Update contact numbers
            for ($i = 0; $i < $no_of_seats; $i++) {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $e_age = $a_age[$i];
                $e_gender = $a_gender[$i];
                $e_id_proof_type = $a_id_proof_type[$i];
                $e_id_proof_no = $a_id_proof_no[$i];
                $q = "UPDATE people set people_contact = '$econtact',age = '$e_age',gender = '$e_gender',id_proof_type = '$e_id_proof_type',id_proof_no = '$e_id_proof_no' where id = '$eid'";
                if($eid != '' && $userType != 'spoc') {
                    $runQueryOrFail($q);
                }
            }
        } 
        else //If TaxiVaxi User
        {
            $peopleHotelBookingValues = array();
            $existingPeopleByEmail = array();
            $existingPeopleByCid = array();
            $newPassengerEmails = array();
            $newPassengerCids = array();
            $dummySeed = time();

            // Prefetch possible existing people records in one query to avoid per-passenger SELECT calls.
            for ($i = 0; $i < $no_of_seats; $i++) {
                if (!empty($a_id[$i])) {
                    continue;
                }
                $existingEmail = (string) $a_email[$i];
                if ($existingEmail !== '') {
                    $newPassengerEmails[] = mysqli_real_escape_string($this->db, $existingEmail);
                }
                if (!empty($a_id_new[$i])) {
                    $newPassengerCids[] = mysqli_real_escape_string($this->db, $a_id_new[$i]);
                } elseif (!empty($a_id_old[$i])) {
                    $newPassengerCids[] = mysqli_real_escape_string($this->db, $a_id_old[$i]);
                }
            }

            $newPassengerEmails = array_values(array_unique($newPassengerEmails));
            $newPassengerCids = array_values(array_unique($newPassengerCids));

            if (count($newPassengerEmails) > 0 || count($newPassengerCids) > 0) {
                $lookupConditions = array();
                if (count($newPassengerEmails) > 0) {
                    $lookupConditions[] = "people_email IN ('" . implode("','", $newPassengerEmails) . "')";
                }
                if (count($newPassengerCids) > 0) {
                    $lookupConditions[] = "(admin_id = '$admin_id' AND people_cid IN ('" . implode("','", $newPassengerCids) . "'))";
                }

                $existingPeopleSql = "SELECT id, people_email, people_cid FROM people WHERE " . implode(' OR ', $lookupConditions);
                $existingPeopleResult = mysqli_query($this->db, $existingPeopleSql);
                if ($existingPeopleResult) {
                    while ($existingPerson = mysqli_fetch_assoc($existingPeopleResult)) {
                        if (!empty($existingPerson['people_email']) && !isset($existingPeopleByEmail[$existingPerson['people_email']])) {
                            $existingPeopleByEmail[$existingPerson['people_email']] = $existingPerson['id'];
                        }
                        if (!empty($existingPerson['people_cid']) && !isset($existingPeopleByCid[$existingPerson['people_cid']])) {
                            $existingPeopleByCid[$existingPerson['people_cid']] = $existingPerson['id'];
                        }
                    }
                }
            }

            for ($i = 0; $i < $no_of_seats; $i++) 
            {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                $assessment_center_id = $assessment_center_ids[$i];
                $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                if ($a_id_new[$i] != '') {
                    $ecid = $a_id_new[$i];
                } 
                elseif ($a_id_old[$i] != '') 
                {
                    $ecid = $a_id_old[$i];
                } 
                else 
                {
                    $ecid = $dummySeed + $i;
                }
                if (!$eemail) {
                    $eemail = 'a' . $dummySeed . $i . "@cotrav.co";
                    $has_dummy_email = 1;
                }
                if ($a_id[$i]) //If Employee is selected from existing employee
                {
                    if ($ename != '' && $econtact != '' && $eemail != '' && $ecid != '') { //Update only if all variables are non-blank
                        $q = "UPDATE people set people_contact = '$econtact', people_name = '$ename' where id = '$eid'";
                        if($userType != 'spoc') {
                            $runQueryOrFail($q);
                        }
                    }
                    $emp_id = $a_id[$i];
                    $assessment_center_id = $assessment_center_ids[$i];
                    $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id', $assessment_center_id_sql)";
                } 
                else //If New Employee Added
                {
                    $emp_id = 0;
                    $assessment_center_id = $assessment_center_ids[$i];
                    $assessment_center_id_sql = ($assessment_center_id === null) ? "NULL" : (string)$assessment_center_id;

                    if (isset($existingPeopleByEmail[$eemail])) {
                        $emp_id = $existingPeopleByEmail[$eemail];
                    } elseif (isset($existingPeopleByCid[$ecid])) {
                        $emp_id = $existingPeopleByCid[$ecid];
                    } else {
                        $runQueryOrFail("INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");
                        $emp_id = mysqli_insert_id($this->db);
                        $existingPeopleByEmail[$eemail] = $emp_id;
                        $existingPeopleByCid[$ecid] = $emp_id;
                    }
                    $q = "INSERT into people_hotel_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id', $assessment_center_id_sql)";
                }
                $peopleHotelBookingValues[] = "('$booking_id', '$emp_id', $assessment_center_id_sql)";
                $eid = null;
            }
            if (count($peopleHotelBookingValues) > 0) {
                $insertPeopleHotelBookings = "INSERT INTO people_hotel_bookings (booking_id, people_id, assessment_center_id) VALUES " . implode(',', $peopleHotelBookingValues);
                $runQueryOrFail($insertPeopleHotelBookings);
            }
        }
        //}
        $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where b.id = '$booking_id'");
        $booking_details = array();
        $passenger_name_contact_no = '';
        $passenger_details_rows = array();
        if (mysqli_num_rows($sql) > 0) {
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $oes = array();
            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                $passenger_details_rows[] = $rlt2['people_name'] . " (" . $rlt2['people_contact'] . ")";
                $oes[] = $rlt2;
            }
        } else {
            mysqli_rollback($this->db);
            $response = array('success' => "0", 'error' => "Booking Not Added");
            $this->response($this->json($response), 200);
        }
        $passenger_name_contact_no = implode("<br>", $passenger_details_rows);
        $runQueryOrFail("UPDATE hotel_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");
        if (!mysqli_commit($this->db)) {
            $respondWithTransactionError('Failed to commit booking transaction');
        }
        $booking_details['booking_id'] = $booking_details['reference_no'];
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
        $ref_no = $booking_details['reference_no'];
        $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
        $checkout_date = date('d M Y H:i', strtotime($booking_details['dep_datetime']));
        $booking_details['has_single_employee'] = $has_single_employee;
        $user_id=$booking_details['user_id'];
        
        $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
        $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;

        if($taxivaxi_rm_numbers=='')
        $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
        else
        $taxivaxi_support_numbers =$taxivaxi_rm_numbers;
      
        //Email to Employee
        $sms_oe = '';
        if($has_single_employee == '0' || empty($has_single_employee))
        {
            foreach ($oes as $oe) 
            {
                //sms to employee
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Hotel Booking Created"; 
                        $placeholders = [
                            'name' => $oe['people_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'area' => $booking_details['city'],
                            'checkedin_date' => $checkin_date,
                            'room_type' => $booking_details['room_type_name'],
                            'room_occupancy' => $booking_details['room_occupancy'],
                            'number' => $taxivaxi_rm_numbers
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                    }
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     $template_name = "booking_received"; 
                    //     $placeholders = [
                    //         'name' => $oe['people_name'],
                    //         'reference_no' => $booking_details['reference_no']
                    //     ];
                    //     $sms_nodes[] = [
                    //         'template_name' => $template_name,
                    //         'contact_no' => $oe['people_contact'],
                    //         'placeholders' => $placeholders
                    //     ];
                    // }
                }
            }
        }
            if($sms_sender_id == 'COTRAV')
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
            
            $emailSendDetails=$this->getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,$has_auth_level,'hotel@cotrav.co','Add-Booking');
            $to=$emailSendDetails['to'];
            $cc_addresses = $emailSendDetails['cc_email'];
            $cc_emails = [];
                foreach ($oes as $oe) {
                    if (!empty($oe['cc_emails'])) {
                        if ($sms_sender_id == 'COTRAV'){
                            if(!empty( $oe['cc_emails']))
                            $cc_emails[] = $oe['cc_emails']; 
                        }
                    }
                }
                $cc_emails = implode(',', $cc_emails);
               $cc_addresses.=",".$cc_emails;
        //Communication to Approvers
        $sms_approver = '';
        
        if ($has_auth_level == '1') 
        {
  
            if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);

                    
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,"", "hotel@cotrav.co", $cc_addresses,"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | Hotel Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc_addresses,"","");
                }
            }
            if ($send_sms == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $template_name = "Hotel Booking For Approval"; 
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'user_name' => $booking_details['user_name'],
                        'reference_no' => $ref_no,
                        'area_type' => $booking_details['city'],
                        'area_name' => '',
                        'checkedin_date' => $checkin_date,
                        'room_type' => $booking_details['room_type_name'],
                        'room_occupancy' => $booking_details['room_occupancy'],
                        'number' => $taxivaxi_rm_numbers
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                }else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_to_be_approved"; 
                    $placeholders = [
                        'name' => $booking_details['approver2_name'],
                        'reference_no' => $ref_no
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver2_contact'],
                        'placeholders' => $placeholders
                    ];
                    $placeholders = [
                        'name' => $booking_details['approver1_name'],
                        'reference_no' => $ref_no
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['approver1_contact'],
                        'placeholders' => $placeholders
                    ];
                    $approver1 = $booking_details['approver1_name'];
                    $approver2 = $booking_details['approver2_name'];
                    $approver1contact = $booking_details['approver1_contact'];
                    $approver2contact = $booking_details['approver2_contact'];
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $regards = $email_content_details['regards'];
                    $refno = $booking_details['reference_no'];
                    if($is_whatsapp_sent){
                        // $dynamicData2 = [$approver2,$refno,'Hotel'];
                        $dynamicData2 = [$approver2,$refno,'Hotel',$regards];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData2);
                        if($approver2contact != $approver1contact){
                            // $dynamicData1 = [$approver1,$refno,'Hotel'];
                            $dynamicData1 = [$approver1,$refno,'Hotel',$regards];
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData1);
                        }
                    }
                }
            }
            // foreach ($oes as $oe) 
            // {
            //     if ($sms_sender_id == 'COTRAV'){
            //         $template_name = "booking_pending_for_approval"; 
            //         $placeholders = [
            //             'name' => $oe['people_name'],
            //             'reference_no' => $booking_details['reference_no']
            //         ];
            //         $sms_nodes[] = [
            //             'template_name' => $template_name,
            //             'contact_no' => $oe['people_contact'],
            //             'placeholders' => $placeholders
            //         ];
            //     }
            // }
            //sms to spoc
            if ($send_sms == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $template_name = "Hotel Booking Created"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                        'area' => $booking_details['city'],
                        'checkedin_date' => $checkin_date,
                        'room_type' => $booking_details['room_type_name'],
                        'room_occupancy' => $booking_details['room_occupancy'],
                        'number' => $taxivaxi_rm_numbers
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_pending_for_approval"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no']
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
            }
        }
        else
        {
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($send_email == '1') {
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                    $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                }
            }
            }else{
                foreach ($oes as $oe) 
                {
                    if ($send_email == '1') 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, " $ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, " $ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                               
                            }
                    }
                }
            }
           
            // if ($sms_sender_id == 'COTRAV'){
            //     $template_name = "booking_received"; 
            //     $placeholders = [
            //         'name' => $booking_details['user_name'],
            //         'reference_no' => $booking_details['reference_no']
            //     ];
            //     $sms_nodes[] = [
            //         'template_name' => $template_name,
            //         'contact_no' => $booking_details['user_contact'],
            //         'placeholders' => $placeholders
            //     ];
            // }
            if ($user_type != 'Taxivaxi')
            {
                //Send Communication to TaxiVaxi | WhatsApp
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                $spoc_name =  $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];  
                $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$to_city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                $dynamicDatawhatsapp = ['hotel',$ref_no];
                    if ($sms_sender_id == 'TXIVXI'){
                        if($admin_id != '1')
                        {
                            $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                            foreach($numbersArray as $to_number){
                                sendWhatsappMessageTaxivaxi('new_booking_agent', $dynamicDatawhatsapp, $to_number);
                            }
                        }
                    }
                // if($admin_id != '1')
                // {
                //     $to_numbers = ["918800471679"];
                //     sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                // }
            }
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['hotel',$ref_no];
                        $numbersArray = array_map('trim', explode(',', $taxivaxi_rm_numbers));
                                     
                        foreach($numbersArray as $c_numbers){
                              
                           sendCheerioWhatsTXIVXIappMessageWithoutHeader($c_numbers,'accepted_msg_to_taxivaxi_agents', $dynamicData); 
                        }
                        
                    }
                }
        }
        if($is_sms_sent){
            newsmstemplatefunction($sms_nodes,$sms_sender_id);
        }
        $success_msg = "Booking $ref_no Added Successfully";
        if ($user_type != 'Taxivaxi' && $is_offline == '1') {
            $success_msg = "The booking is with the check-in of less than 96 hours from booking date, it shall be offline booking. NOM Approval shall be required for the same";
        }
        $result = array('access_token' => $token_id, 'Message' => $success_msg, 'booking_id' => $ref_no);
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }

    private function hasHotelBookingProcurementIdColumn()
    {
        static $hasProcurementIdColumn = null;
        if ($hasProcurementIdColumn !== null) {
            return $hasProcurementIdColumn;
        }

        $procurementColumnResult = mysqli_query($this->db, "SHOW COLUMNS FROM hotel_bookings LIKE 'procurement_id'");
        $hasProcurementIdColumn = ($procurementColumnResult && mysqli_num_rows($procurementColumnResult) > 0);

        return $hasProcurementIdColumn;
    }

    private function getTaxivaxiSupportNumbers($admin_id)
    {
        if($admin_id == '1')
            return TAXIVAXI_TCS_HOTEL_NUMBER;
        else
            return TAXIVAXI_HOTEL_NUMBER;
    }

    private function getTaxivaxiRMNumbers($user_id)
    {
        $sql = mysqli_query($this->db,  "SELECT ta.contact_no FROM taxivaxi_admins `ta` INNER JOIN users `a` ON FIND_IN_SET(ta.id, a.hotel_rm_ids) WHERE a.id = '$user_id'");

            $contacts = [];
            while ($row = mysqli_fetch_assoc($sql)) {
                $contacts[] = $row['contact_no'];
            }

            $contact_numbers = implode(',', $contacts);

            return $contact_numbers;
    }


    private function editHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $is_assign = $this->getRequestIntOrDefault('is_assign', 0, 0);
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $tr_no = $this->_request['tr_no'];
        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);
        $city_id = $this->getRequestIntOrDefault('city_id', 0, 0);
        $city = $this->_request['city'];
        // $booking_email = $this->_request['booking_email'];
        $cancelled_email = $this->_request['cancelled_email'];
        $checkout_acknowledge_email = $this->_request['acknowledge_mail'];
        $po_number_id = $this->getRequestIntOrDefault('po_number_id', 0, 0);

          $is_early_checkout = $this->_request['is_early_checkout'];
        $early_checkout_datetime = $this->_request['early_checkout_datetime']; 
        
        //Do not allow to reassign
        if($taxivaxi_admin_id != '8' && $taxivaxi_admin_id != '6' && $taxivaxi_admin_id != '103' && $taxivaxi_admin_id != '46' && $taxivaxi_admin_id != '156' && $taxivaxi_admin_id != '133')
        {
            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");
            if (mysqli_num_rows($sqlpaymentraised) > 0) {
                $response = array('success' => "0", 'message' => 'Booking details cannot be edited.','error' => 'Booking details cannot be edited. Kindly contact your administrator for further assistance in making any changes.');
                $this->response($this->json($response), 200);
            }
        }
        if (!$city_id) {
            $response = array('success' => "0", 'error' => 'Nothing to Edit');
            $this->response($this->json($response), 200);
        }
        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);
        $sql = mysqli_query($this->db, "SELECT id, days, admin_id from hotel_bookings where id = '$booking_id'");
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $prev_days = $rlt['days'];
        $admin_id = $rlt['admin_id'];
        $query = "UPDATE hotel_bookings 
            SET 
                tr_no = '$tr_no',
                ass_code = '$ass_code',
                arrival_datetime = '$arrival_datetime',
                dep_datetime = '$dep_datetime',
                days = '$days',
                city = '$city',
                city_id = '$city_id',
                cancelled_email = '$cancelled_email',
                checkout_acknowledge_mail = '$checkout_acknowledge_email',
                po_number_id = '$po_number_id'";


            if ($is_early_checkout == 1) {
                $query .= ", is_early_checkout = '1', early_checkout_datetime = '$early_checkout_datetime'";
            } else {
                $query .= ", is_early_checkout = '0', early_checkout_datetime = NULL";
            }

            $query .= " WHERE id = '$booking_id'";
        
        // $query = "UPDATE hotel_bookings set tr_no = '$tr_no', ass_code = '$ass_code', arrival_datetime = '$arrival_datetime', dep_datetime = '$dep_datetime', days = '$days', city = '$city', city_id = '$city_id', booking_email = '$booking_email',cancelled_email='$cancelled_email', checkout_acknowledge_mail = '$checkout_acknowledge_email' where id = '$booking_id'";
        mysqli_query($this->db, $query);
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, taxivaxi_user_id, city_id, arrival_datetime, dep_datetime, cancelled_email,tr_no, assessment_code, checkout_acknowledge_mail,po_number_id) VALUES ('$booking_id','$taxivaxi_admin_id','$city_id','$arrival_datetime','$dep_datetime','$cancelled_email', '$tr_no', '$ass_code', '$checkout_acknowledge_email', '$po_number_id')");
            
            if ($is_assign == '1') {
            $voucher= $this->generateVoucher($booking_id);
            mysqli_query($this->db, "update hotel_invoice set voucher='$voucher' where booking_id='$booking_id'");
            }
            
            $message = "Booking Edited Successfully";
            if ($is_assign == '1') {
                if ($prev_days != $days) {
                    $this->_updateClientBilling($booking_id, $prev_days, $admin_id,$taxivaxi_admin_id);
                }
            }
            $result = array('access_token' => $token_id, 'message' => $message);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }

    public function generateVoucher($booking_id){
        $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,
                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                left join hotel_billing_entities hbe 
                    ON h.id = hbe.hotel_id
                AND hbe.is_deleted = 0 
                AND hbe.is_verified = 1
                AND hbe.id = (
                        SELECT MAX(id) 
                        FROM hotel_billing_entities 
                        WHERE hotel_id = h.id 
                        AND is_verified = 1 
                        AND is_deleted = 0
                    )

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details['hotel_comment'] = $hotel_comment;
                $reference_no=$resultb['reference_no'];
                if(empty($resultb['beneficiary_name'])){ 
                    $resultb['beneficiary_name'] = 'NA';
                } else { 
                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];
                }
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } else { 
                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
                }
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } else { 
                    $resultb['bank_name'] = $resultb['bank_name'];
                }
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } else { 
                    $resultb['ifsc_code'] = $resultb['ifsc_code'];
                }
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
                } else { 
                    $resultb['upi_id'] = $resultb['upi_id'];
                }
                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $assigned_room_type;
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }

                $booking_details['voucher_number'] = $voucher_number;

                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                if (mysqli_num_rows($sqlp) > 0) {
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $oes[] = $rltp;
                    }
                }
                $booking_details['People'] = $oes;

                    if ($sms_sender_id == 'TXIVXI'){
                        $voucher_html = $this->createVoucherHTML($booking_details);
                        $file_path = $this->createPDF($booking_details, $voucher_html);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $file_path = $this->generateHotelVoucherDompdf($booking_details);
                        // $file_path = $this->createCotravPDF($booking_details, $voucher_html);
                    }
                    $voucher = $file_path;
                    return $voucher;
    }

    private function updateHotelCompanyDetails()
    {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $admin_id = $this->getRequestIntOrDefault('admin_id', 0, 0);
        $billing_entity = $this->_request['billing_entity'];
        $user_id = $this->getRequestIntOrDefault('user_id', 0, 0);
            $sqlpaymentraised = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and payment_status in(3,4,5)");
            $sqluser = mysqli_query($this->db, "SELECT * from users where id = '$user_id'");
            if (mysqli_num_rows($sqluser) > 0) {
                $rltuser = mysqli_fetch_array($sqluser, MYSQLI_ASSOC);
                $group_id = $rltuser['group_id'];
                $subgroup_id = $rltuser['subgroup_id'];
            }
        mysqli_query($this->db, "UPDATE hotel_bookings set admin_id = '$admin_id',billing_entity='$billing_entity',user_id ='$user_id',group_id='$group_id',subgroup_id='$subgroup_id' where id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            $result = array('access_token' => $token_id, 'message' => 'Booking Details Updated Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    private function editHotelPassengerBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $no_of_seats = $this->getRequestIntOrDefault('no_of_seats', 0, 0);
        $admin_id = $this->getRequestIntOrDefault('admin_id', 0, 0);
        $group_id = $this->getRequestIntOrDefault('group_id', 0, 0);
        $subgroup_id = $this->getRequestIntOrDefault('subgroup_id', 0, 0);
        $spoc_id = $this->getRequestIntOrDefault('spoc_id', 0, 0);
        $user_type = $this->_request['user'];
        $a_id = array();
        $a_id_new = array();
        $a_id_old = array();
        $a_contact = array();
        $a_email = array();
        $a_name = array();
        $a_age = array();
        $a_gender = array();
        $a_id_proof_type = array();
        $a_id_proof_no = array();
        $i = 1;
        for ($i; $i <= (int) $no_of_seats; $i++) {
            array_push($a_id, $this->_request['employee_id_' . $i]);
            array_push($a_id_new, $this->_request['new_employee_id_' . $i]);
            array_push($a_id_old, $this->_request['old_employee_id_' . $i]);
            array_push($a_contact, $this->_request['employee_contact_' . $i]);
            array_push($a_name, $this->_request['employee_name_' . $i]);
            array_push($a_email, $this->_request['employee_email_' . $i]);
        }
        $room_occupancy = "Single";
        if ($no_of_seats == 2) {
            $room_occupancy = "Double";
        }
        if ($no_of_seats == 3) {
            $room_occupancy = "Triple";
        }
        for ($i = 0; $i < $no_of_seats; $i++) {
            $eid = $a_id[$i];
            //Check for any Active bookings of the passenger between check-in and check-out date
            $q = "SELECT b.is_assign,b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id WHERE b.admin_id = 1 AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime)) AND pb.people_id = '$eid'";
            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0) {
                $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                $this->response($this->json($response), 200);
            }
        }
        $sql_d = mysqli_query($this->db, "DELETE from people_hotel_bookings where booking_id='$booking_id'");
        if (mysqli_affected_rows($this->db) > 0) {
            mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy' where id = '$booking_id'");
        } else {
            mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy', tba_update_date = NOW() where id = '$booking_id'");
        }
        for ($i = 0; $i < (int) $no_of_seats; $i++) {
            if ($a_id[$i]) {
                //$response = array('success'=> "0",'error'  => $a_id);
                //$this->response($this->json($response),200);
                $eid = $a_id[$i];
                $ecid = $a_id_old[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $q = "UPDATE people set people_cid = '$ecid', people_contact = '$econtact',people_name = '$ename',people_email = '$eemail' where id = '$eid'";
                mysqli_query($this->db, $q);
                $eid = $a_id[$i];
                $q1 = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$eid')";
                mysqli_query($this->db, $q1);
            } else {
                $eid = $a_id[$i];
                $econtact = $a_contact[$i];
                $ename = $a_name[$i];
                $eemail = $a_email[$i];
                $has_dummy_email = 0;
                if ($a_id_new[$i] != '') {
                    $ecid = $a_id_new[$i];
                } elseif ($a_id_old[$i] != '') {
                    $ecid = $a_id_old[$i];
                } else {
                    $ecid = time() + $i;
                }
                if (!$eemail) {
                    $eemail = 'a' . time() . $i . "@cotrav.co";
                    $has_dummy_email = 1;
                }
                $emp_id = 0;
                $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");
                if (mysqli_num_rows($sqlp) > 0) {
                    $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
                    $emp_id = $rltp['id'];
                } else {
                    mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail','$has_dummy_email')");
                    $emp_id = mysqli_insert_id($this->db);
                }
                $q = "INSERT into people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$emp_id')";
                mysqli_query($this->db, $q);
            }
            $passenger_name_contact_no = '';
            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
            if(mysqli_num_rows($sql) > 0)
            {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                }
                $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
                mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");
                
                $sqlassign= mysqli_query($this->db, "SELECT b.is_assign FROM hotel_bookings `b` where b.id = '$booking_id'");
                $rltassign = mysqli_fetch_array($sqlassign, MYSQLI_ASSOC);
                $is_assign = $rltassign['is_assign'];
                if ($is_assign == '1') {
                    $voucher= $this->generateVoucher($booking_id);
                    mysqli_query($this->db, "update hotel_invoice set voucher='$voucher' where booking_id='$booking_id'");
                }
            }
            else
            {
                $response = array('success'=> "0",'error'  => "Oops! There is Something Wrong! Please contact your site Administrator");
                $this->response($this->json($response),200);
            }
        }
        $result = array('access_token' => $token_id, 'message' => "Passenger(s) Edited Successfully");
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    private function copyHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);
        $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no from hotel_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $corporate_code = $rlt['corporate_code'];
        $reference_no = $rlt['reference_no'];
        $reason_booking = "Copied Booking of $reference_no";
        $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
					booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name)
					SELECT room_type, room_type_2,from_city,city,city_id,
					now(),'$arrival_datetime', '$dep_datetime', arrival_details, preferred_hotel,preferred_hotel_address, '$days', tr_no, contact_1, daily_breakfast,now(), now(),user_id,admin_id,group_id, subgroup_id, '$reason_booking', no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,'Booking Requested',1, status_auth2,now(),assessment_city, billing_entity, is_tba_booking, 0, '$taxivaxi_admin_id', booking_email, zone_name FROM hotel_bookings WHERE id = '$booking_id'";
        mysqli_query($this->db, $query);
        if (!mysqli_error($this->db)) {
            $new_booking_id = mysqli_insert_id($this->db);
            $reference_no = "TV" . $corporate_code . "HTL" . $new_booking_id;
            $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";
            mysqli_query($this->db, $query);
            $query = "SELECT people_id from people_hotel_bookings WHERE booking_id = '$booking_id'";
            $sql_p = mysqli_query($this->db, $query);
            while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                $people_id = $rlt_p['people_id'];
                mysqli_query($this->db, "INSERT INTO people_hotel_bookings(booking_id, people_id) VALUES ('$new_booking_id', '$people_id')");
            }
            $passenger_name_contact_no = '';
            $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
            if(mysqli_num_rows($sql) > 0)
            {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                }
                $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
                mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$new_booking_id'");
            }
            else
            {
                $response = array('success'=> "0",'error'  => "Oops! There is Something Wrong! Please contact your site Administrator");
                $this->response($this->json($response),200);
            }
            $message = "Booking Copied Successfully - $reference_no";
            $result = array('access_token' => $token_id, 'message' => $message);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    public function _updateClientBilling($booking_id, $no_of_nights, $admin_id,$taxivaxi_admin_id)
    {
        $query = "SELECT i.id, i.total, i.tax_on_room, i.total_ex_tax, i.discount, i.is_billed, i.bill_id, b.days, a.hotel_mgmt_fee_0_7,a.hotel_mgmt_fee_8_14,a.hotel_mgmt_fee_15, be.gst_id from hotel_invoice `i` inner join hotel_bookings `b` ON i.booking_id = b.id inner JOIN admins `a` on b.admin_id = a.id LEFT JOIN billing_entities `be` ON be.entity_name = b.billing_entity  WHERE b.id = '$booking_id'";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $invoice_id = $rlt['id'];
            $is_billed = $rlt['is_billed'];
            $bill_id = $rlt['bill_id'];
            $total_ex_tax = $rlt['total_ex_tax'];
            $updated_days = $rlt['days'];
            $prev_per_night_price = $total_ex_tax / $no_of_nights;
            $new_room_price = $prev_per_night_price * $updated_days;
            $per_day_price = $new_room_price / $updated_days;
            $gst_code = substr($gst_id, 0, 2);
            $hotel_mgmt_fee = 0;
            if ($updated_days > 14) {
                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_15'];
            } elseif ($updated_days > 7) {
                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_8_14'];
            } else {
                $hotel_mgmt_fee = $rlt['hotel_mgmt_fee_0_7'];
            }
            $room_igst = 0;
            $room_cgst = 0;
            $room_sgst = 0;
            $room_igst_rate = 0;
            $room_cgst_rate = 0;
            $room_sgst_rate = 0;
            if ($per_day_price >= 1000 && $per_day_price < 7500) {
                if ($gst_code == '07') {
                    $room_cgst_rate = 9;
                    $room_sgst_rate = 9;
                } else {
                    $room_igst_rate = 18;
                }
            } elseif ($per_day_price >= 7500) {
                if ($gst_code == '07') {
                    $room_cgst_rate = 9;
                    $room_sgst_rate = 9;
                } else {
                    $room_igst_rate = 18;
                }
            }
            /* elseif($per_day_price >= 7500)
            {
            if($gst_code == '07')
            {
            $room_cgst_rate = 14;
            $room_sgst_rate = 14;
            }
            else
            {
            $room_igst_rate = 28;
            }
            } */
            if ($admin_id == '46') {
                $room_cgst_rate = 9;
                $room_sgst_rate = 9;
                $room_igst_rate = 0;
            }
            $total_ex_tax = $new_room_price;
            $room_igst = ($room_igst_rate * $total_ex_tax) / 100;
            $room_cgst = ($room_cgst_rate * $total_ex_tax) / 100;
            $room_sgst = ($room_sgst_rate * $total_ex_tax) / 100;
            $tax_on_room = $room_cgst + $room_igst + $room_sgst;
            $total = $total_ex_tax + $tax_on_room;
            $management_fee = $hotel_mgmt_fee * $updated_days;
            $mgmt_fee_igst = 0;
            $mgmt_fee_cgst = 0;
            $mgmt_fee_sgst = 0;
            $mgmt_fee_igst_rate = 0;
            $mgmt_fee_cgst_rate = 0;
            $mgmt_fee_sgst_rate = 0;
            if ($gst_code == '07') {
                $mgmt_fee_cgst_rate = 9;
                $mgmt_fee_sgst_rate = 9;
            } else {
                $mgmt_fee_igst_rate = 18;
            }
            $taxivaxi_tax_rate = 18;
            $mgmt_fee_igst = ($mgmt_fee_igst_rate * $management_fee) / 100;
            $mgmt_fee_cgst = ($mgmt_fee_cgst_rate * $management_fee) / 100;
            $mgmt_fee_sgst = ($mgmt_fee_sgst_rate * $management_fee) / 100;
            $taxivaxi_tax_charge = $mgmt_fee_igst + $mgmt_fee_cgst + $mgmt_fee_sgst;
            $sub_total = $total + $management_fee + $taxivaxi_tax_charge;
            mysqli_query($this->db, "UPDATE hotel_invoice set total = '$total', total_ex_tax = '$total_ex_tax', room_igst_rate = '$room_igst_rate', room_cgst_rate = '$room_cgst_rate', room_sgst_rate = '$room_sgst_rate', room_igst = '$room_igst', room_cgst = '$room_cgst', room_sgst = '$room_sgst', tax_on_room = '$tax_on_room', taxivaxi_charge = '$management_fee',taxivaxi_tax_rate = '$taxivaxi_tax_rate', mgmt_fee_igst_rate = '$mgmt_fee_igst_rate', mgmt_fee_cgst_rate = '$mgmt_fee_cgst_rate', mgmt_fee_sgst_rate = '$mgmt_fee_sgst_rate', mgmt_fee_igst = '$mgmt_fee_igst', mgmt_fee_cgst = '$mgmt_fee_cgst', mgmt_fee_sgst = '$mgmt_fee_sgst',taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total' WHERE  id = '$invoice_id'");
            $queryhotel = "SELECT * from hotel_assign_log WHERE booking_id = '$booking_id'";
            $sqlhotel = mysqli_query($this->db, $queryhotel);
            $assigned_hotel = '';
            $assigned_room_type = '';
            $voucher_number = '';
            $daily_breakfast = '';
            $meal_plan = '';
            if (mysqli_num_rows($sqlhotel) > 0) {
                $rlthotel = mysqli_fetch_array($sqlhotel, MYSQLI_ASSOC);
                $assigned_hotel = $rlthotel['hotel_name'];
                $assigned_room_type = $rlthotel['room_type'];
                $voucher_number = $rlthotel['voucher_no'];
                $daily_breakfast = $rlthotel['daily_breakfast'];
                $meal_plan = $rlthotel['meal_plan'];
            }
            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
                total, daily_breakfast, meal_plan) VALUES ('$booking_id','$taxivaxi_admin_id','$assigned_hotel',
                '$assigned_room_type','$voucher_number','$total', '$daily_breakfast', '$meal_plan')");
            if ($is_billed == '1') {
                mysqli_query($this->db, "UPDATE bills SET bill_amount = '$sub_total', total_tax = '$taxivaxi_tax_charge' WHERE id = '$bill_id'");
            }
        }
    }
    public function calculateRoomNights($from_date, $to_date)
    {
        /* $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date']; */
        $hour_diff = (strtotime($to_date) - strtotime($from_date)) / (60 * 60);
        $days = round((strtotime($to_date) - strtotime($from_date)) / (60 * 60 * 24));
        $hour_reminder = $hour_diff % 24;
        if ($hour_reminder >= 12) {
            $days -= 1;
        }
        $adHour = date('H', strtotime($from_date)); //Hour of Arrival Time
        $adMin = date('i', strtotime($from_date)); //Minute of Arrival Time
        $ddHour = date('H', strtotime($to_date)); //Hour of Arrival Time
        $ddMin = date('i', strtotime($to_date)); //Minute of Arrival Time
        if ($adMin > 0) {
            if ($adHour != '11') {
                $adHour += 1;
            }
        }
        if ($ddMin > 0) {
            if ($ddHour != '11') {
                $ddHour += 1;
            }
        }
        if ($adHour == 12 && $ddHour == 12 && $adMin == 0 && $ddMin == 0) {
            $days += 0;
        } elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder >= 12) {
            $days += 2;
        } elseif ($adHour < 12 && $ddHour <= 12 && $hour_reminder < 12) {
            $days += 1;
        } elseif ($adHour < 12 && $ddHour > 12) {
            $days += 2;
        } elseif ($adHour >= 12 && $ddHour > 12) {
            $days += 1;
        } elseif ($adHour >= 12 && $ddHour < 12) {
            $days += 1;
        } elseif ($adHour >= 12 && $ddHour >= 12 && $hour_reminder >= 12) {
            $days += 2;
        } elseif ($adHour >= 12 && $ddHour >= 12 && $hour_reminder < 12) {
            $days += 1;
        }
        return $days;
    }
    public function calculateRoomDays($from_date, $to_date)
    {
        /* $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date']; */
        $ts_from = strtotime($from_date);
        $ts_to = strtotime($to_date);
        $from_dt = date('Y-m-d', $ts_from);
        $to_dt = date('Y-m-d', $ts_to);
        $from_hr = date('H', $ts_from);
        $to_hr = date('H', $ts_to);
        $from_min = date('i', $ts_from);
        $to_min = date('i', $ts_to);
        if ((int) $from_hr >= 12) {
            $from_date = date('Y-m-d 00:00', strtotime($from_dt));
        } else {
            $from_date = date('Y-m-d 00:00', strtotime($from_dt) - (24 * 3600));
        }
        if ((int) $to_hr == 12 && (int) $to_min == 0) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt));
        } elseif ((int) $to_hr == 12 && (int) $to_min > 0) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));
        } elseif ((int) $to_hr > 12) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt) + (24 * 3600));
        } elseif ((int) $to_hr < 12) {
            $to_date = date('Y-m-d 00:00', strtotime($to_dt));
        }
        $days = (strtotime($to_date) - strtotime($from_date)) / (24 * 3600);
        return $days;
    }
    //----------------------------------People -Dashboard------------------------------//
    //*********************************************************************************************************************//
    //Group Auth (Level 2)
    //**************************************************************************************************//
    //Get All Authone's Bookings with Details   (Only Those Accepted by Level 1)
    private function getAllAuthtwoHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $type = $this->_request['type'];
        try {
            switch ($type) {
                case '1': //Active
                    {
                        /* $query = "SELECT b.*,
                        sg.subgroup_name, r.name `room_type_name`
                        from hotel_bookings `b`
                        left join subgroups `sg` on sg.id = b.subgroup_id
                        left join room_types `r` on b.room_type = r.id
                        where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')
                        AND b.arrival_datetime > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                        AND b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
                        order by b.id desc"; */
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from hotel_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id')
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.status_auth2 desc, b.id desc";
                        break;
                    }
                case '2': //Archived
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from hotel_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						AND b.arrival_datetime <= DATE_SUB(NOW(), INTERVAL 24 HOUR)
						AND b.status_spoc != 2 AND b.status_employee != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2
						order by b.id desc";
                        break;
                    }
                case '3': //Cancelled
                    {
                        $query = "SELECT b.*,
						sg.subgroup_name, r.name `room_type_name`
						from hotel_bookings `b`
						left join subgroups `sg` on sg.id = b.subgroup_id
						left join room_types `r` on b.room_type = r.id
						where b.group_id IN (SELECT id FROM `groups` WHERE authenticater_id =  '$auth_id') and b.is_invoice = 0
						and (b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2)
						order by b.id desc";
                        break;
                    }
            }
            $sql = mysqli_query($this->db, $query);
            $current_time = time();
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function acceptAuthtwoHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $booking_status = $this->_request['booking_status'];
        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)
        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime, is_extension FROM hotel_bookings where id = '$booking_id' and group_id IN (SELECT id from `groups` where authenticater_id = '$auth_id')");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $arrival_datetime = $rlt['arrival_datetime'];
            $admin_id = $rlt['admin_id'];
            $is_extension = $rlt['is_extension'];
            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);
            if ($admin_id == '1' && $hourdiff < 72) {
                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
                $this->response($this->json($response), 200);
            }
        } else {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
            $q = "UPDATE hotel_bookings set status_auth2 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='Approved' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE hotel_bookings set status_auth2 = '1',  status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
            }
            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $project_code = $booking_details['ass_code'];
                $ref_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                if ($booking_details['new_bucket_requested'] != 'NA') {
                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];
                }
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];

                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver2_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingApproved($booking_details,$booking_details['approver2_name'], $oes, 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                
                            }
                    }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $sms_spoc);
                    //SMS to Approver 1
                    $m = "Dear " . $booking_details['approver2_name'] . ",\n\nHotel Booking is accepted.\n\nID: " . $booking_details['reference_no'] . "\n\nFrom: " . $booking_details['city'] . "\nTo: " . $booking_details['drop_city'] . "\nJourney Date: " . $booking_details['date_of_journey'] . "\nBus Type: " . $booking_details['bus_type_priority_1'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    //sendESMS($booking_details['approver2_contact'], $m);
                    //sms to taxivaxi
                    if ($booking_status == '4') {
                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                        //sms to Bindu
                        //sendESMS('8860375872', $m);
                    } else {
                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                        //sendESMS('9881102875', $m);
                        //sms to Bindu
                        //sendESMS('8860375872', $m);
                    }
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['hotel',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                    }
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function acceptAuthoneHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $booking_status = $this->_request['booking_status'];
        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)
        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' and subgroup_id IN (SELECT id from subgroups where authenticater_id = '$auth_id')");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $arrival_datetime = $rlt['arrival_datetime'];
            $admin_id = $rlt['admin_id'];
            $is_extension = $rlt['is_extension'];
            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);
            //if($is_extension == '0')
            //{
            if ($admin_id == '1' && $hourdiff < 72) {
                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
                $this->response($this->json($response), 200);
            }
            //}
        } else {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }
        $status = 'Approved';
        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
        if (mysqli_num_rows($sql) == 0) {
            $status = 'TBA | Approved';
        }
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
            $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth2 = '0', status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
            }
            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,
                sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, 
                sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, 
                ga.cid `approver2_cid`, a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b` 
                    INNER JOIN admins `a` ON b.admin_id = a.id 
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $corporate_name = $booking_details['corporate_name'];
                $city = $booking_details['city'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $project_code = $booking_details['ass_code'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $spoc_name = $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];
                $nearby_location = $booking_details['nearby_location'];
                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));
                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));
                $days = $booking_details['days'];
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                if ($booking_details['new_bucket_requested'] != 'NA') {
                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];
                }
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                foreach ($oes as $oe) 
                {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                            $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);
                            $cc_addresses .= ",parmod.yadav@cotrav.co";
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                            
                        }
                }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $sms_spoc);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                //Whatsapp Message to TaxiVaxi
                if ($sms_sender_id == 'TXIVXI'){
                    $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                    if($admin_id != '1')
                    {
                        $to_numbers = ["918800471679"];
                        sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                    }
                    if ($booking_status == '4') {
                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                    } else {
                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                    }
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['hotel',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                    }
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function acceptAuthAdminHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $booking_status = $this->_request['booking_status'];
        $admin_approver_reason = $this->_request['admin_approver_reason'];
        //Check Check-In Date with Current date. Difference shall be more than 72 hours (Only For TCS)
        $sql = mysqli_query($this->db, "SELECT id, admin_id, arrival_datetime FROM hotel_bookings where id = '$booking_id' ");
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $arrival_datetime = $rlt['arrival_datetime'];
            $admin_id = $rlt['admin_id'];
            $is_extension = $rlt['is_extension'];
            $hourdiff = floor((strtotime($arrival_datetime) - time()) / 3600);
            //if($is_extension == '0')
            //{
            if ($admin_id == '1' && $hourdiff < 72) {
                $response = array('success' => "0", 'error' => 'You Must Approve 72 hours before the Check-In Date');
                $this->response($this->json($response), 200);
            }
            //}
        } else {
            $this->sendErrorResponse("You are not authorized to Approve this Booking");
        }
        $status = 'Approved';
        $sql = mysqli_query($this->db, "SELECT * from people_hotel_bookings where booking_id = '$booking_id'");
        if (mysqli_num_rows($sql) == 0) {
            $status = 'TBA | Approved';
        }
        try {
            $sql_query = mysqli_query($this->db,"SELECT status_auth1,status_auth2 from hotel_bookings where id = '$booking_id' limit 1");
            $sql_rlt = mysqli_fetch_array($sql_query, MYSQLI_ASSOC);
     
            if ((int)$sql_rlt['status_auth1'] !== 1 && (int)$sql_rlt['status_auth2'] !== 1) {
            $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth_taxivaxi=0, auth_accept_time=now(),status='$status',admin_approve_by='$main_admin_id',admin_approver_reason='$admin_approver_reason' where id = '$booking_id'";
            if ($booking_status == '4') {
                $q = "UPDATE hotel_bookings set status_auth1 = '1', status_auth2 = '0', status_auth_taxivaxi=0, bucket_approved_time = now(), status='Requested Bucket Approved' where id = '$booking_id'";
            }
            $query = mysqli_query($this->db, $q);
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,
                sga.contact_no `approver1_contact`, 
                sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, 
                ga.cid `approver2_cid`, a.corporate_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b` 
                    INNER JOIN admins `a` ON b.admin_id = a.id 
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $raised_by = $booking_details['created_type'];
                    $raised_id = $booking_details['created_by'];
                    if($raised_by === 'Employee' || $raised_by === 'employee'){
                        $sql2 = mysqli_query($this->db, "select p.*,sga.id as auth_id from people `p` 
                        left join subgroups `sg` on p.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                        where p.id = '$raised_id'");
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $auth_id = $rlt2['auth_id'];
                    }else{
                        $sql2 = mysqli_query($this->db, "select u.*,sga.id as auth_id from users `u`
                        left join subgroups `sg` on u.subgroup_id = sg.id
                        left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id 
                        where u.id = '$raised_id'");
                        $rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $auth_id = $rlt2['auth_id'];
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Found");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $corporate_name = $booking_details['corporate_name'];
                $city = $booking_details['city'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $project_code = $booking_details['ass_code'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $spoc_name = $booking_details['user_name'];
                $spoc_contact = $booking_details['user_contact'];
                $nearby_location = $booking_details['nearby_location'];
                $checkin_date = date('d M Y H:i',strtotime($booking_details['arrival_datetime']));
                $checkout_date = date('d M Y H:i',strtotime($booking_details['dep_datetime']));
                $days = $booking_details['days'];
                $sql = mysqli_query($this->db, "select * from subgroup_authenticater where id = '$auth_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $approver1 = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $booking_details['approver1_contact'] = $approver1['contact_no'];
                    $booking_details['approver1_name'] = $approver1['name'];
                    $booking_details['approver1_email'] = $approver1['email'];
                    $booking_details['approver1_cid'] = $approver1['cid'];
                }
                $taxivaxi_corporate_logo = "https://corporate.taxivaxi.com/new_design/images/taxivaxi%20corporate%20logo1.png";
                if ($booking_details['new_bucket_requested'] != 'NA') {
                    $booking_details['room_type_name'] = $booking_details['new_bucket_requested'];
                }
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];
                if ($sms_sender_id == 'COTRAV')
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                
                $emailSendDetails=$this->getEmailSendDetails($raised_by, $admin_id, $oes, $booking_details, $service_type = 'Hotel',$sms_sender_id,'1','hotel@cotrav.co','Approved');
                $to=$emailSendDetails['to'];
                $cc_addresses = $emailSendDetails['cc_email'];
                 $cc_emails = [];
                    foreach ($oes as $oe) {
                        if (!empty($oe['cc_emails'])) {
                            if ($sms_sender_id == 'COTRAV'){
                                if(!empty( $oe['cc_emails']))
                               $cc_emails[] = $oe['cc_emails']; 
                            }
                        }
                    }
                     $cc_emails = implode(',', $cc_emails);
                    $cc_addresses.=",".$cc_emails;
                    
                if (!in_array($raised_by, ["Employee", "employee", "Employee (online)"])) {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingApproved($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $mail_body = cthotelBookingApprovedSpoc($booking_details, $booking_details['approver1_name'],$oes, 'spoc',$booking_details['user_name'],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                    }
                }else{
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingApproved($booking_details, $oes, 'oe', $oe["people_name"]);
                                $this->sendAsyncEmail("sendEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,"", "hotel@cotrav.co",$cc_addresses,"","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $mail_body = cthotelBookingApproved($booking_details, $booking_details['approver1_name'],$oes, 'oe', $oe["people_name"],$email_content_details);
                                $cc_addresses .= ",parmod.yadav@cotrav.co";
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$to, "$ref_no | Hotel Booking Approved", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_addresses,"","");
                                
                            }
                    }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is accepted by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $sms_spoc);
                }
                // else if ($sms_sender_id == 'COTRAV'){
                //     $template_name = "booking_approved"; 
                //     $placeholders = [
                //         'name' => $booking_details['user_name'],
                //         'reference_no' => $booking_details['reference_no'],
                //     ];
                //     $sms_nodes[] = [
                //         'template_name' => $template_name,
                //         'contact_no' => $booking_details['user_contact'],
                //         'placeholders' => $placeholders
                //     ];
                // }
                //Whatsapp Message to TaxiVaxi
                if ($sms_sender_id == 'TXIVXI'){
                    $dynamicData = ["Team", "$ref_no", "$corporate_name", "$spoc_name", "$city", "$nearby_location", "$checkin_date", "$checkout_date", "$days", "$spoc_contact"];
                    if($admin_id != '1')
                    {
                        $to_numbers = ["918800471679"];
                        sendMultiplePostURL("new_hotel_booking_for_taxivaxi",$dynamicData,$taxivaxi_corporate_logo,$to_numbers,$ref_no);
                    }
                    if ($booking_status == '4') {
                        $m = "Higher Bucket Approved.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                    } else {
                        $m = "New Hotel Booking Requested.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nOccupancy: " . $booking_details['room_occupancy'] . "\nCheck-in Date: " . date('d M Y H:i', strtotime($booking_details['arrival_datetime'])) . "\nDays: " . $booking_details['days'] . "\n\nTaxiVaxi";
                    }
                }else if ($sms_sender_id == 'COTRAV'){
                    if($admin_id != '1' && $admin_id != '76')
                    {
                        $dynamicData = ['hotel',$ref_no];
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('8800471679','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);
                    }
                    // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
            }else{
               $response = array('success' => "0", 'error' => 'Booking Already Approved');
               $this->response($this->json($response), 200); 
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rejectAuthtwoHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthtwo($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $reason = '';
        $sms_nodes = array();
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        }
        try {
            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver2_name'], 'spoc',$booking_details['user_name'],$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                //Email to Employees
                foreach ($oes as $oe) 
                {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver2_name'],  'oe', $oe["people_name"],$email_content_details);
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['hotel_support_number'];
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                    }
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rejectAuthoneHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkAuthone($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $reason = '';
        $sms_nodes = array();
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        }
        try {
            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver' where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                //Email to Employees
                foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['hotel_support_number'];
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    // $dynamicData = [$user_name,$refno,'Hotel',$taxivaxi_support_numbers];
                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$people_name,$refno,'Hotel',$taxivaxi_support_numbers];
                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                    }
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rejectAuthAdminHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $main_admin_id = $admin['admin_id'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $reason = '';
        $sms_nodes = array();
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        }
        try {
            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and (status_auth_taxivaxi = 0 OR status_auth_taxivaxi = 4)");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth1 = '2', auth_reject_reason = '$reason', auth_reject_time=now(),status='Rejected By Approver',admin_reject_by='$main_admin_id',admin_reject_reason='$reason' where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $raised_by = $booking_details['created_type'];
                if($raised_by != "Employee" || $raised_by != "employee"){
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,$booking_details['approver1_name'],  'spoc',$booking_details['user_name'],$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                //Email to Employees
                foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,$booking_details['approver1_name'],  'oe', $oe["people_name"],$email_content_details);
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                }
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['hotel_support_number'];
                if ($sms_sender_id == 'TXIVXI'){
                    //SMS to Spoc
                    $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by your approver.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $booking_details['arrival_datetime'] . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    sendESMS($booking_details['user_contact'], $m);
                }
                else if ($sms_sender_id == 'COTRAV'){
                    $template_name = "booking_rejected_by_approver"; 
                    $placeholders = [
                        'name' => $booking_details['user_name'],
                        'reference_no' => $booking_details['reference_no'],
                    ];
                    $sms_nodes[] = [
                        'template_name' => $template_name,
                        'contact_no' => $booking_details['user_contact'],
                        'placeholders' => $placeholders
                    ];
                    $user_name = $booking_details['user_name'];
                    $refno = $booking_details['reference_no'];
                    // $dynamicData = [$user_name,$refno,'Hotel',$taxivaxi_support_numbers];
                    $dynamicData = [$user_name,$refno,'Hotel',$support_number,$regards];
                    if($is_whatsapp_sent){
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                    }
                }
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_approver"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$people_name,$refno,'Hotel',$taxivaxi_support_numbers];
                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_approver_to_user', $dynamicData);
                        }
                    }
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Rejected Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rejectSpocHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkEmployee($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        if ($this->_request['reason_cancel']) {
            $reason = $this->_request['reason_cancel'];
        } else {
            $reason = 'NA';
        }
        $sms_nodes = array();
        try {
            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and user_id = '$auth_id' and status_auth_taxivaxi = 0");
            if (mysqli_num_rows($sql) <= 0) {
                $response = array('success' => "0", 'error' => 'You are not allowed to cancel this booking!');
                $this->response($this->json($response), 200);
            }
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_spoc = '2', spoc_cancel_date=now(),status='Cancelled By SPOC',spoc_cancel_reason = '$reason'  where id = '$booking_id'");
            if ($query) {
                $sqlb = mysqli_query($this->db, "SELECT b.*,u.user_cid, u.user_name, u.email, u.user_contact,
						a.corporate_name from hotel_bookings `b`
						left join users `u` on b.user_id = u.id
						left join admins `a` on b.admin_id = a.id
						where b.id = '$booking_id' ");
                $resultb = mysqli_fetch_array($sqlb);
                //Generete common varialble for email
                // $pickup_datetime = date();
                $booking_details['reference_no'] = $resultb['reference_no'];
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $regards = $email_content_details['regards'];
                $support_number = $email_content_details['hotel_support_number'];
                if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_spoc"; 
                        $placeholders = [
                            'name' => $booking_details["user_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['user_contact'],
                            'placeholders' => $placeholders
                        ];
                        $people_name = $booking_details['user_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                        }
                    }
                foreach ($oes as $oe) {
                    if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_spoc"; 
                        $placeholders = [
                            'name' => $oe["people_name"],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $oe['people_contact'],
                            'placeholders' => $placeholders
                        ];
                        $people_name = $oe['people_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$people_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                        $dynamicData = [$people_name,$refno,'Hotel',$support_number,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_cancelled_by_spoc_to_employee', $dynamicData);
                        }
                    }
                }
                        if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc',  'oe', $booking_details["user_name"],$email_content_details);
                            if(empty($email_content_details['cc_emails']))
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                foreach ($oes as $oe) {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                            if($oe['people_email'] != $booking_details['email'])
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingRejected($booking_details, $oes,'spoc',  'oe', $oe["people_name"],$email_content_details);
                            if(empty($email_content_details['cc_emails'])){
                                if($oe['people_email'] != $booking_details['email'])
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }else{
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            }
                        }
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Cancelled Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Cancel!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    //*********************************************************************************************************************//
    //Taxivaxi Portal
    //**************************************************************************************************//
    //Request for Higher Bucket Approval By TaxiVaxi
    private function requestBucketApproval()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $bucket = $this->_request['bucket'];
        $reason = '';
        if ($this->_request['reason_bucket_approval']) {
            $reason = $this->_request['reason_bucket_approval'];
        }
        try {
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth2 = 4, reason_bucket_approval = '$reason', new_bucket_requested = '$bucket', request_bucket_time = now(), status_auth_taxivaxi = 4,status='Pending for Bucket Approval' where id = '$booking_id'");
            if ($query) {
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					INNER join users `u` on b.user_id = u.id
					INNER join `groups` `g` on b.group_id = g.id
					INNER join group_authenticater `ga` on ga.id = g.authenticater_id
					INNER join subgroups `sg` on b.subgroup_id = sg.id
					INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                    INNER join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $ref_no = $booking_details['reference_no'];
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                //Generate employee details for email
                $sqlt = mysqli_query($this->db, "SELECT
						p.*
						from people_hotel_bookings `pb`
						left join people `p` on pb.people_id = p.id
						where pb.booking_id = '$booking_id'");
                $oes = array();
                while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
                    $oes[] = $resultt;
                }
                //Email to Employees
                /* foreach($oes as $oe)
                {
                $mail_body = hotelBookingRejected($booking_details,$oes,'oe',$oe["people_name"]);
                sendEmail( $oe['people_email'],"$ref_no - Booking Rejected By Approver",$mail_body);
                } */
                //Email to approvers
                if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = "Dear Sir/Ma'am,<br><br>TaxiVaxi has requested higher bucket approval. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>Area: " . $booking_details['city'] . "<br>Check-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "<br>Room Type: " . $booking_details['room_type_name'] . "<br>Room Occupancy: " . $booking_details['room_occupancy'] . "<br>New Bucket Requested: " . $bucket . "<br>Reason for Request: " . $reason . "<br><br>Please call at " . $taxivaxi_support_numbers . " for any query.<br><br>Regards,<br>TaxiVaxi Corporate";
                    $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'] . "," . $booking_details['approver2_email'], "$ref_no | Request for Higher Bucket Approval", $mail_body,"", "hotel@cotrav.co","","","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $mail_body = "Dear Sir/Ma'am,<br><br>Cotrav has requested higher bucket approval. Request you to do the needful.<br><br>ID: " . $booking_details['reference_no'] . "<br>Area: " . $booking_details['city'] . "<br>Check-In Date: " . date('d M Y', strtotime($booking_details['arrival_datetime'])) . "<br>Room Type: " . $booking_details['room_type_name'] . "<br>Room Occupancy: " . $booking_details['room_occupancy'] . "<br>New Bucket Requested: " . $bucket . "<br>Reason for Request: " . $reason . "<br><br>Please call at " . $taxivaxi_support_numbers . " for any query.<br><br>Regards,<br>Cotrav";
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver1_email'] . "," . $booking_details['approver2_email'], "$ref_no | Request for Higher Bucket Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                }
                $result = array('booking_id' => $booking_id, 'message' => 'Requested New Bucket Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Process Your Request!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    //Get All Bookings with Details
    private function getAllHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT b.*,rt.name `room_name`,u.user_name,u.user_contact from bookings `b` left join user_bookings `ub` on ub.booking_id = b.id left join users `u` on u.id = ub.user_id left join cities `c` on b.to_city = c.id left join room_types `rt` on b.room_type = rt.id order by arrival_datetime desc");
            $current_time = time();
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql)) {
                    //$bk_time = strtotime($rlt['pickup_datetime']) + (12*60*60);
                    /* if($type == '1') //Active Bookings
                    {
                    if($bk_time > $current_time)
                    array_push($result, $rlt);
                    }
                    elseif($type == '2') //Old Bookings
                    {
                    if($bk_time < $current_time)
                    array_push($result, $rlt);
                    }
                    elseif($type == '3') // Rejected Bookings
                    {
                    array_push($result, $rlt);
                    } */
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getAllTaxivaxiHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_id = $this->_request['user_id'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            switch ($type) {
                case '1': //Active (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,c.tbo_city_code,a.is_self_payment,a.has_auth_level_after_options, is_hotel_options_required_pre_approval, 
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,s.name as state_name,sga.email `approver1_email`,ga.email `approver2_email`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,
                         IF(bwch.booking_id IS NOT NULL, 1, 0) as contractual_hotel_flag,
                            bwch.hotel_id,
                            bwch.mail_sent,
                            bwch.mail_sent_date,
                            bwch.contractual_price,
                            h.tbo_code as hotel_tbo_code,
                             h.hotel_name as hotel_name,coun.country_code
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						INNER join users `u` on b.user_id = u.id
						INNER join `groups` `g` on b.group_id = g.id
        				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
        				INNER join subgroups `sg` on b.subgroup_id = sg.id
        				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
						INNER join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                        left join cities `c` ON c.id = b.city_id
                        left join states `s` ON s.id = c.state_id
                        left join countries `coun` ON s.country_id = coun.id
                        LEFT JOIN taxivaxi_admins tr_sub 
                            ON u.hotel_rm_ids IS NOT NULL 
                            AND u.hotel_rm_ids != '' 
                            AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                             LEFT JOIN booking_wise_contractual_hotel `bwch` ON bwch.booking_id = b.id
                         LEFT JOIN hotels `h` ON h.id = bwch.hotel_id
                        where b.status_auth_taxivaxi in (0,1,4)
                        and (
                            (a.is_hotel_options_required_pre_approval = 1 AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (0,1,4) OR b.status_auth2 in (0,1,4)))
                            OR (b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) )    
                        ) ";
                        break;
                        // where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";
                    }
                case '10': //Active (Unassigned) - Tango April 2023
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.ass_code = 'Tango April 2023' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
                case '4': //Archived Assigned
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.is_invoice = 0 ";
                        break;
                    }
                case '3': //Archived Unassigned
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";
                        break;
                    }
                case '5': //Cancelled /Rejected
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 2 OR b.status_employee = 2 OR b.status_auth1 = 2 OR b.status_auth2 = 2 OR b.status_auth_taxivaxi = 2  and DATE_SUB(NOW(), INTERVAL 30 DAY) > b.arrival_datetime ";
                        break;
                    }
                case '2': //Active (Assigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                       left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                       LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.dep_datetime > NOW() ";
                        break;
                    }
                case '6': // Today's Check-ins
                    {
                        $cur_date = date('Y-m-d');
                        $next_date = date('Y-m-d', strtotime(' +1 day'));
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                    where b.arrival_datetime>='$cur_date' and b.arrival_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)
                    ";
                        break;
                    }
                case '7': // Today's Check-outs
                    {
                        $prev_date = date('Y-m-d', strtotime('-1 day')); 
                        $cur_date = date('Y-m-d');
                        $next_date = date('Y-m-d', strtotime(' +3 day'));
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join admins `a` on g.admin_id = a.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                    left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                    where b.dep_datetime>='$prev_date' and b.dep_datetime<'$next_date' and b.status_spoc NOT IN (2) and b.status_employee NOT IN (2) and b.status_auth1 NOT IN (2) and b.status_auth2 NOT IN (2) and b.status_auth_taxivaxi NOT IN (2)
                    ";
                        break;
                    }
                case '8': //TBA (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.no_of_seats = 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";
                        break;
                    }
                case '9': //TBA (Assigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join hotel_invoice `i` on i.id = b.invoice_id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.no_of_seats = 0 and i.is_billed = 0";
                        break;
                    }
                case '1-0': //Active (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`,h.hotel_name `soft_assign_hotel_name`
                            from hotel_bookings `b`
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            left join users `u` on b.user_id = u.id
                            left join `groups` `g` on b.group_id = g.id
                            left join admins `a` on g.admin_id = a.id
                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                            left join hotels `h` on b.tba_hotel_id = h.id
                            LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                            where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4)";
                        break;
                    }
                case '1-1': //Active Non TBA(Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`
                                from hotel_bookings `b`
                                left join room_types `rt` on b.room_type = rt.id
                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                left join users `u` on b.user_id = u.id
                                left join `groups` `g` on b.group_id = g.id
                                left join admins `a` on g.admin_id = a.id
                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                                where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
                case '1-2': //Active (Unassigned)
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`
                                    from hotel_bookings `b`
                                    left join room_types `rt` on b.room_type = rt.id
                                    left join room_types `rt2` on b.room_type_2 = rt2.id
                                    left join users `u` on b.user_id = u.id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join admins `a` on g.admin_id = a.id
                                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                   left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                   LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                                    where b.admin_id!=1 AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
                case '3-0': //TBA Pending
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                            u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
                                            from hotel_bookings `b`
                                            left join room_types `rt` on b.room_type = rt.id
                                            left join room_types `rt2` on b.room_type_2 = rt2.id
                                            left join users `u` on b.user_id = u.id
                                            left join `groups` `g` on b.group_id = g.id
                                            left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                            left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                            left join admins `a` on g.admin_id = a.id where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";
                        break;
                    }
                case '3-1': //TBA Updated
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
                                                from hotel_bookings `b`
                                                left join room_types `rt` on b.room_type = rt.id
                                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                                left join users `u` on b.user_id = u.id
                                                left join `groups` `g` on b.group_id = g.id
                                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                                left join admins `a` on g.admin_id = a.id where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";
                        break;
                    }
                case '3-2': //Non TCS Bookings
                    {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                                u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
                                                from hotel_bookings `b`
                                                left join room_types `rt` on b.room_type = rt.id
                                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                                left join users `u` on b.user_id = u.id
                                                left join `groups` `g` on b.group_id = g.id
                                                left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                                left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                                left join admins `a` on g.admin_id = a.id where b.admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime ";
                        break;
                    }
                case '1-3': //TCS Non TBA Bookings
                    {
                       $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
                                    u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`,IFNULL(GROUP_CONCAT(DISTINCT tr_sub.username ORDER BY tr_sub.username SEPARATOR ', '), '') `spoc_rm`
                                    from hotel_bookings `b`
                                    left join room_types `rt` on b.room_type = rt.id
                                    left join room_types `rt2` on b.room_type_2 = rt2.id
                                    left join users `u` on b.user_id = u.id
                                    left join `groups` `g` on b.group_id = g.id
                                    left join admins `a` on g.admin_id = a.id
                                    left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                                   left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
                                   LEFT JOIN taxivaxi_admins tr_sub ON u.hotel_rm_ids IS NOT NULL AND u.hotel_rm_ids != '' AND FIND_IN_SET(tr_sub.id, u.hotel_rm_ids) > 0
                                    where b.admin_id=1 AND b.status_spoc = 1 and  b.no_of_seats > 0  AND b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ";
                        break;
                    }
            }
             if ($type != '10') {
                $query .= " AND b.ass_code != 'IISF 2025'  GROUP BY b.id";
            }
            if ($type == '1' || $type == '1-0' || $type == '1-1' || $type == '1-2' || $type == '1-3') {
                $TBAPending = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where b.is_tba_booking=1 and b.no_of_seats= 0 AND b.ass_code != 'IISF 2025' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");
                $countRow = mysqli_fetch_assoc($TBAPending);
                $activeTBAPendCount = $countRow['COUNT(b.id)'];
                $TBAUpdated = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 AND b.ass_code != 'IISF 2025' and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");
                $countRow = mysqli_fetch_assoc($TBAUpdated);
                $activeTBAUpdatedCount = $countRow['COUNT(b.id)'];
                $NonTCS = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where b.admin_id!=1 AND b.ass_code != 'IISF 2025' AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");
                $countRow = mysqli_fetch_assoc($NonTCS);
                $TCSBookingCount = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where b.admin_id=1 AND b.ass_code != 'IISF 2025' AND  b.no_of_seats > 0  AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");
                $countTCSRow = mysqli_fetch_assoc($TCSBookingCount);
                // $activeNonTCSBookingCount = $countRow['COUNT(b.id)'];           
               if($countRow['COUNT(b.id)']==NULL || $countRow['COUNT(b.id)']==0){
                    $activeNonTCSBookingCount = 0;
                } else {
                    $activeNonTCSBookingCount = $countRow['COUNT(b.id)'];
                }
                if($countTCSRow['COUNT(b.id)']==NULL || $countTCSRow['COUNT(b.id)']==0){
                    $activeTCSBookingCount = 0;
                } else {
                    $activeTCSBookingCount = $countTCSRow['COUNT(b.id)'];
                }
                $allBookings = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where b.ass_code != 'Tango April 2023' AND b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) ");
                $countRow = mysqli_fetch_assoc($allBookings);
                $activeallBookingCount = $countRow['COUNT(b.id)'];
            }
            if ($type == '3' || $type == '3-0' || $type == '3-1' || $type == '3-2') {
                $TBAPending = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b` where b.is_tba_booking=1 and b.no_of_seats= 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");
                $countRow = mysqli_fetch_assoc($TBAPending);
                $TBAPendCount = $countRow['COUNT(b.id)'];
                $TBAUpdated = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b` where (b.is_tba_booking = 1 OR b.is_tba_booking = 0) and b.no_of_seats > 0 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");
                $countRow = mysqli_fetch_assoc($TBAUpdated);
                $TBAUpdatedCount = $countRow['COUNT(b.id)'];
                $NonTCS = mysqli_query($this->db, "SELECT COUNT(b.id) from hotel_bookings `b`
                where admin_id!=1 and b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");
                $countRow = mysqli_fetch_assoc($NonTCS);
                $TCSBookingCount = mysqli_query($this->db, "SELECT COUNT(b.id) from hotel_bookings `b`
                where admin_id=1 and b.status_spoc = 1 and b.no_of_seats > 0 AND b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime AND b.ass_code != 'Tango April 2023'");
                $countTCSRow = mysqli_fetch_assoc($TCSBookingCount);
                // $NonTCSBookingCount = $countRow['COUNT(b.id)'];
               if($countRow['COUNT(b.id)']==NULL || $countRow['COUNT(b.id)']==0){
                    $NonTCSBookingCount = 0;
                } else {
                    $NonTCSBookingCount = $countRow['COUNT(b.id)'];
                }
                if($countTCSRow['COUNT(b.id)']==NULL || $countTCSRow['COUNT(b.id)']==0){
                    $activeTCSBookingCount = 0;
                } else {
                    $activeTCSBookingCount = $countTCSRow['COUNT(b.id)'];
                }
                $allBookings = mysqli_query($this->db, "SELECT COUNT(b.id)
                from hotel_bookings `b`
                where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) and b.status_auth_taxivaxi in (0,1,4) AND b.ass_code != 'Tango April 2023' and b.is_invoice = 0 and DATE_SUB(NOW(), INTERVAL 24 HOUR) > b.arrival_datetime");
                $countRow = mysqli_fetch_assoc($allBookings);
                $allBookingCount = $countRow['COUNT(b.id)'];
            }
            // Get Operation Management Access Details
            $user_id = $this->_request['user_id'];
            $sql_get_access = mysqli_query($this->db, "SELECT admin_id from admin_oms where om_id = '$user_id' and service_type_id = 6");
            $rslt_access = "";
            while ($rlt = mysqli_fetch_array($sql_get_access, MYSQLI_ASSOC)) {
                //array_push($rslt_access, $rlt);
                $rslt_access = $rlt['admin_id'] . ",";
            }
            if (mysqli_num_rows($sql_get_access) > 0) {
                $query .= " AND b.admin_id IN ('$rslt_access')";
            }
            if ($type == '9' || $type == '8' || $type == '1' || $type == '1-0' || $type == '1-1' || $type == '1-2' || $type == '1-3' || $type == '10' || $type == '2') {
                $query .= " order by b.arrival_datetime asc";
            } else {
                $query .= " order by b.arrival_datetime desc";
            }
            // END Get Operation Management Access Details
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $booking_id = $rlt['id'];
                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from
						hotel_booking_accept_log `hbal`
						left join taxivaxi_admins `ta` on hbal.taxivaxi_user_id = ta.id
						WHERE hbal.booking_id = '$booking_id' ORDER BY hbal.accept_time desc LIMIT 1");
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];
                    } else {
                        $rlt['accepted_by_name'] = '';
                    }
                    $rlt['employee_name'] = 'NA';
                    $rlt['employee_contact'] = 'NA';
                    $rlt['employee_email'] = 'NA';
                    $rlt['employee_cid'] = 'NA';
                  $sql2 = mysqli_query($this->db, "select p.id as people_id,p.people_name `employee_name`,p.people_contact `employee_contact`,p.people_email `employee_email`,p.people_cid `employee_cid` from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    $people = array();
                    while ($rlt2 = mysqli_fetch_array($sql2)) {
                        array_push($people, $rlt2);
                    }
                    $rlt['People'] = $people;
                    /*  $sqlslslsl = "SELECT tbts.*,ta.username from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id where tbts.booking_id = '$booking_id' ORDER BY tbts.created desc LIMIT 1";
                    $sql3 = mysqli_query($this->db, $sqlslslsl);
                    if ($rlt3 = mysqli_fetch_array($sql3)) {
                        $taxivaxi_comment1 = "<strong>" . $rlt3['username'] . "</strong>" . " [" . date('d M Y', strtotime($rlt3['status_date'])) . "] : " . $rlt3['tracking_status'] . "<br>";
                        $taxivaxi_comment2 = "<strong> By :" . $rlt3['assign_by_name'] . "<br/>  Assign to " . $rlt3['assign_to_name'] . " </strong>";
                    } else {
                        $taxivaxi_comment1 = "";
                        $taxivaxi_comment2 = "";
                    }
                    $rlt['taxi_booking_status'] = $taxivaxi_comment1;
                    $rlt['taxi_booking_assign_string'] = $taxivaxi_comment2;*/
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result, 'TBAPendingBookingCount' => $TBAPendCount, 'TBAUpdateBookingCount' => $TBAUpdatedCount, 'NonTCSBookCount' => $NonTCSBookingCount, 'allBookingCount' => $allBookingCount, 'activeTBAPendCount' => $activeTBAPendCount, 'activeTBAUpdatedCount' => $activeTBAUpdatedCount, 'activeNonTCSBookingCount' => $activeNonTCSBookingCount, 'activeallBookingCount' => $activeallBookingCount,'activeTCSBookingCount'=>$activeTCSBookingCount);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $query);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function acceptTaxivaxiHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $sql = mysqli_query($this->db, "SELECT id from hotel_bookings WHERE id = '$booking_id' and status_auth_taxivaxi in (1,3)");
            if (mysqli_num_rows($sql) > 0) {
                $response = array('success' => "0", 'error' => "Hotel Booking # $booking_id is already accepted.");
                $this->response($this->json($response), 200);
            }
            $sql = mysqli_query($this->db, "SELECT ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings
            left join admins `a` on a.id = hotel_bookings.admin_id
            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
            WHERE hotel_bookings.id = '$booking_id'");
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
            $is_sms_sent = $booking_details['is_sms_sent'];
            $status = '';
            if ($sms_sender_id == 'TXIVXI'){
                $status = 'Accepted By TaxiVaxi';
            }else if ($sms_sender_id == 'COTRAV'){
                $status = 'Accepted By Vendor';
            }
            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '1', taxivaxi_accept_time=now(),status='$status', assigned_to='$auth_id' where id = '$booking_id'");
            if ($query) {
                mysqli_query($this->db, "INSERT INTO hotel_booking_accept_log (booking_id, taxivaxi_user_id) VALUES ('$booking_id', '$auth_id')");
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Accepted Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Accept!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
        	 private function rejectTaxivaxiHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $reason = $this->_request['reason_cancel'];
        $cancelled_by = $this->_request['cancelled_by'];
        $cancellation_rate = $this->_request['cancellation_rate'];
        $cancellation_charge = $this->_request['cancellation_charge'];
        $tax_rate = $this->_request['tax_rate'];
        $tax = $this->_request['tax'];
        $taxivaxi_charge = $this->_request['taxivaxi_charge'];
        $taxivaxi_tax_rate = $this->_request['taxivaxi_tax_rate'];
        $taxivaxi_tax_charge = $this->_request['taxivaxi_tax_charge'];
        $sub_total = $this->_request['sub_total'];
        $sms_nodes = array();
        $image_url = $this->_request['image'];
        $cancellation_paid_by_taxivaxi = $this->_request['cancellation_paid_by_taxivaxi'];
        $is_billable = $this->_request['is_billable'];
        if (!$cancelled_by) {
            $cancelled_by = 'TaxiVaxi';
        }

         $sql = mysqli_query($this->db, "SELECT hotel_invoice.status as invoice_status from hotel_invoice where  booking_id = '$booking_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $invoice_status =   $result['invoice_status'];
                if($invoice_status != null && $invoice_status != 0){
                    if($invoice_status != 1 && $invoice_status != 2 && $invoice_status != 3 && $invoice_status != 4 && $invoice_status != 6 && $invoice_status != 7){
                        $response = array('success' => "0", 'message' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.','error' => 'The booking has been either billed or already shared with the client for billing. Please contact your administrator to make any changes.');
                        $this->response($this->json($response), 200);
                    }
                }
            }

        try {
            $sql = mysqli_query($this->db, "SELECT ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings
            left join admins `a` on a.id = hotel_bookings.admin_id
            left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
            WHERE hotel_bookings.id = '$booking_id'");
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
            $is_sms_sent = $booking_details['is_sms_sent'];
            $status = '';
            if ($sms_sender_id == 'TXIVXI'){
                $status = 'Rejected By TaxiVaxi';
            }else if ($sms_sender_id == 'COTRAV'){
                $status = 'Rejected By Vendor';
            }
            if ($cancelled_by) {
                switch ($cancelled_by) {
                    case 'Spoc':{
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set
							status_spoc = '2' , spoc_cancel_date = now(), spoc_cancel_reason = '$reason',status='Cancelled By SPOC'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 1':{
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set
							status_auth1 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 1'
							where id = '$booking_id'");
                            break;
                        }
                    case 'Approver 2':{
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set
							status_auth2 = '2' , auth_reject_time = now(), auth_reject_reason = '$reason',status='Rejected By Approver 2'
							where id = '$booking_id'");
                            break;
                        }
                    case 'TaxiVaxi':{
                            $query = mysqli_query($this->db, "UPDATE hotel_bookings set status_auth_taxivaxi = '2' , taxivaxi_reject_time = now(), taxivaxi_reject_reason = '$reason',cancelled_email='$image_url',status='$status' where id = '$booking_id'");
                            break;
                        }
                }
            }
            if ($query) {
                mysqli_query($this->db, "INSERT INTO hotel_booking_reject_log (booking_id, taxivaxi_user_id, reject_reason) VALUES ('$booking_id', '$auth_id', '$reason')");
                mysqli_query($this->db, "UPDATE hotel_bookings set is_cancelled=1,last_rejected_by = '$auth_id',last_reject_reason = '$reason',last_reject_date = now() where id = '$booking_id'");
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,a.corporate_name,a.contact_name `corporate_contact_name`,a.contact_no `corporate_contact_no`,a.email `corporate_contact_email`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
					from hotel_bookings `b`
					left join room_types `rt` on b.room_type = rt.id
					left join users `u` on b.user_id = u.id
					left join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where b.id = '$booking_id'");
                $is_assign = 0;
                $admin_id = 0;
                $is_invoice = 0;
                $invoice_id = 0;
                $checkin_date = "";
                $sms_spoc = '';
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $is_assign = $booking_details['is_assign'];
                    $admin_id = $booking_details['admin_id'];
                    $is_invoice = $booking_details['is_invoice'];
                    $invoice_id = $booking_details['invoice_id'];
                    $reference_no = $booking_details['reference_no'];
                    $checkin_date = date('d M Y', strtotime($booking_details['arrival_datetime']));
                    $oes = [];
                    $sql2 = mysqli_query($this->db, "SELECT p.* from people_hotel_bookings `pb` left join people `p` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Rejected");
                    $this->response($this->json($response), 200);
                }

                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $ref_no = $booking_details['reference_no'];
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $user_id=$booking_details['user_id'];
                $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
                $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;


                 $portalUsedRes = mysqli_query($this->db, "
                    SELECT portal_used 
                    FROM  hotel_bookings 
                    WHERE id = '$booking_id'
                    LIMIT 1
                ");

        
                $portalRow = mysqli_fetch_assoc($portalUsedRes);
                $portal_used = trim($portalRow['portal_used']);

                if (!empty($portal_used)) {

                    $portalRes = mysqli_query($this->db, "
                        SELECT p.id AS portal_id, pw.wallet_balance
                        FROM portals p
                        LEFT JOIN portal_wallets pw ON pw.portal_id = p.id
                        WHERE p.name = '$portal_used'
                        LIMIT 1
                    ");
                    if (mysqli_num_rows($portalRes) > 0) {

                        $portal = mysqli_fetch_assoc($portalRes);

                        $portal_id      = $portal['portal_id'];
                        $balance_before = floatval($portal['wallet_balance']);
                        $balance_after  = $balance_before + $cancellation_paid_by_taxivaxi;

              
                        mysqli_query($this->db, "
                            UPDATE portal_wallets
                            SET wallet_balance = '$balance_after',
                                modified_by = '$admin_id',
                                modified_at = NOW()
                            WHERE portal_id = '$portal_id'
                        ");

                   
                        $remarks = mysqli_real_escape_string(
                            $this->db,
                            'Refund due to hotel booking cancel'
                        );

                        mysqli_query($this->db, "
                            INSERT INTO wallet_passbook
                            (portal_id, service_type, transaction_type, amount,
                            balance_before, balance_after,
                            transaction_date, booking_id,
                            created_by, created_at, remarks)
                            VALUES
                            ('$portal_id', 'Flight', 'credit', '$cancellation_paid_by_taxivaxi',
                            '$balance_before', '$balance_after',
                            NOW(), '$reference_no',
                            '$admin_id', NOW(), '$remarks')
                        ");
                    }
                }

                if($taxivaxi_rm_numbers=='')
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                else
                 $taxivaxi_support_numbers =$taxivaxi_rm_numbers;
                if ($is_assign == 0) {
                    //Email to spoc
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingRejected($booking_details, $oes, 'spoc');
                        $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingRejectedSpoc($booking_details, $oes,'Vendor', 'spoc',$booking_details['user_name'],$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                    //Email to Employees
                    foreach ($oes as $oe) 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingRejected($booking_details, $oes, 'oe', $oe["people_name"]);
                                if($oe['people_email'] != $booking_details['email'])
                                $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,"", "hotel@cotrav.co","","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                $mail_body = cthotelBookingRejected($booking_details, $oes,'Vendor',  'oe', $oe["people_name"],$email_content_details);
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }else{
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | Hotel Booking Rejected", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
                            }
                    }
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $regards = $email_content_details['regards'];
                    
                    $action_by = $email_content_details['action_by'];
                    if ($sms_sender_id == 'TXIVXI'){
                        //SMS to SPOC
                        $sms_spoc = "Dear " . $booking_details['user_name'] . ",\n\nYour Hotel Booking is rejected by TaxiVaxi.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: $checkin_date\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        sendESMS($booking_details['user_contact'], $sms_spoc);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $template_name = "booking_rejected_by_cotrav"; 
                        $placeholders = [
                            'name' => $booking_details['user_name'],
                            'reference_no' => $booking_details['reference_no'],
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['user_contact'],
                            'placeholders' => $placeholders
                        ];
                        $user_name = $booking_details['user_name'];
                        $refno = $booking_details['reference_no'];
                        // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                        $dynamicData = [$user_name,$refno,'Hotel',$action_by,$taxivaxi_support_numbers,$regards];
                        if($is_whatsapp_sent){
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($booking_details['user_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);
                        }
                    } 
                    foreach ($oes as $oe) {
                        if ($sms_sender_id == 'COTRAV'){
                            $template_name = "booking_rejected_by_cotrav"; 
                            $placeholders = [
                                'name' => $oe['people_name'],
                                'reference_no' => $booking_details['reference_no'],
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $oe['people_contact'],
                                'placeholders' => $placeholders
                            ];
                            $user_name = $oe['people_name'];
                            $refno = $booking_details['reference_no'];
                            // $dynamicData = [$user_name,$refno,'Hotel',TAXIVAXI_HOTEL_NUMBER];
                            $dynamicData = [$user_name,$refno,'Hotel',$action_by,$taxivaxi_support_numbers,$regards];
                            if($is_whatsapp_sent){
                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($oe['people_contact'],'booking_rejected_by_cotrav_to_user', $dynamicData);
                            }
                        }
                    }
                }
                  if ($is_invoice == 1) {
                    mysqli_query($this->db, "UPDATE hotel_bookings SET status = 'Invoice Cancelled' where id = '$booking_id' ");
                    if($is_billable == 1){
                        mysqli_query($this->db, "UPDATE hotel_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='1',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi',paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");
                    }else{
                        mysqli_query($this->db, "UPDATE hotel_invoice set is_cancelled = 1, cancelled_by = '$cancelled_by', cancellation_charge = '$cancellation_charge',cancellation_rate = '$cancellation_rate',tax_rate = '$tax_rate',tax = '$tax', taxivaxi_charge = '$taxivaxi_charge', taxivaxi_tax_rate = '$taxivaxi_tax_rate', taxivaxi_tax_charge = '$taxivaxi_tax_charge',sub_total = '$sub_total',cancel_request_proof = '$image_url', status='8',cancellation_paid_by_taxivaxi='$cancellation_paid_by_taxivaxi',paid_by_taxivaxi='$cancellation_paid_by_taxivaxi' where id = '$invoice_id' ");
                    }
                    }else{
                        mysqli_query($this->db, "UPDATE hotel_bookings SET status = '$status' where id = '$booking_id' ");
                    }
                // newsmstemplatefunction($sms_nodes,$sms_sender_id);
                $result = array('booking_id' => $booking_id, 'message' => 'Booking Id '.$reference_no.' has been cancelled successfully.', 'SMS SPOC' => $sms_spoc);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Could not Reject!!');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
     private function editVendorBilling()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['invoice_id'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        //$paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        $is_vendor_registered = $this->_request['is_vendor_registered'];
        $vendor_gst_id = $this->_request['vendor_gst_id'];
        $vendor_bill_no = $this->_request['vendor_bill_no'];
        $vendor_bill_date = $this->_request['vendor_bill_date'];
        $sac_code = $this->_request['sac_code'];
        $vendor_tax_amount = $this->_request['vendor_tax_amount'];
        $vendor_tax_category = $this->_request['vendor_tax_category'];
        $vendor_taxable_amount = $this->_request['vendor_taxable_amount'];
        $vendor_non_taxable_amount = $this->_request['vendor_non_taxable_amount'];
        $vendor_amount_paid_to = $this->_request['vendor_amount_paid_to'];
        $vendor_tax_paid_to = $this->_request['vendor_tax_paid_to'];
        $vendor_room_nights = $this->_request['vendor_room_nights'];
        $commission_earned = $this->_request['commission_earned'];
        $vendor_invoice_comment = $this->_request['vendor_invoice_comment'];
        $is_vendor_gst_applicable = $this->_request['is_vendor_gst_applicable'];
        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];
        //$vendor_tax_amount = $vendor_igst + $vendor_cgst + $vendor_sgst;
        // $paid_by_taxivaxi =  $vendor_non_taxable_amount ;
         $per_night_price = $paid_by_taxivaxi / $vendor_room_nights; 

         $sql = mysqli_query($this->db, "SELECT dep_datetime from hotel_bookings where id = '$booking_id' LIMIT 1");
         $rltt = mysqli_fetch_array($sql, MYSQLI_ASSOC);


        if ($is_vendor_gst_applicable == '1') 
            {
                if($rltt['dep_datetime'] >= '2025-09-22'){
                                if($per_night_price > 7875) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.05,2);
                                }
                            }else{
                                if($per_night_price > 8400) {
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.18,2);
                                }else{
                                    $vendor_taxable_amount = round($paid_by_taxivaxi/1.12,2);
                                }
                            }

            		$vendor_tax_amount = $paid_by_taxivaxi - $vendor_taxable_amount;  
                    $vendor_non_taxable_amount=0;
            }else {
            		$vendor_taxable_amount = 0 ;
            		$vendor_tax_amount = '0.00';
            }
        //Do Not Allow Reassign if the booking has been assigned
        if($auth_id != '8' && $auth_id != '6' && $auth_id != '103' && $auth_id != '156' && $auth_id != '133')
        {
            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");
            if (mysqli_num_rows($sqlpaymentraised) > 0) {
                $response = array('success' => "0", 'message' => 'Vendor Details cannot be changed.','error' => 'Vendor Details cannot be changed. Kindly contact your administrator for further assistance in making any changes.');
                $this->response($this->json($response), 200);
            }
        }
        try {
            if ($invoice_id) {
                mysqli_query($this->db, "UPDATE hotel_invoice set is_vendor_gst_applicable ='$is_vendor_gst_applicable' ,paid_by_taxivaxi = '$paid_by_taxivaxi' , is_vendor_registered = '1', vendor_gst_id ='' , vendor_bill_no = '$vendor_bill_no', vendor_bill_date = '$vendor_bill_date', sac_code = '$sac_code' , vendor_tax_amount = '$vendor_tax_amount', vendor_taxable_amount = '$vendor_taxable_amount', vendor_non_taxable_amount = '$vendor_non_taxable_amount', vendor_amount_paid_to = '$vendor_amount_paid_to', vendor_tax_paid_to = '$vendor_tax_paid_to', vendor_room_nights = '$vendor_room_nights', vendor_tax_category = '$vendor_tax_category', commission_earned = '$commission_earned' WHERE  id = '$invoice_id'");
                if (mysqli_error($this->db)) {
                    $response = array('success' => "0", 'error' => mysqli_error($this->db));
                    $this->response($this->json($response), 200);
                }
                mysqli_query($this->db, "INSERT INTO hotel_vendor_invoice_log(booking_id,taxivaxi_user_id,vendor_bill_no,vendor_bill_date,vendor_room_nights,vendor_non_taxable_amount,vendor_taxable_amount,vendor_tax_amount,vendor_tax_category,commission_earned,comment) VALUES ('$booking_id','$auth_id','$vendor_bill_no','$vendor_bill_date','$vendor_room_nights','$vendor_non_taxable_amount','$vendor_taxable_amount','$vendor_tax_amount','$vendor_tax_category','$commission_earned','$vendor_invoice_comment')");
            } else {
                $response = array('success' => "0", 'error' => 'Invoice ID Not Supplied');
                $this->response($this->json($response), 200);
            }

             $getisprepaid = mysqli_query($this->db, "SELECT is_prepaid_booking FROM hotel_bookings WHERE id = '$booking_id' LIMIT 1");
            $row_prepaid = mysqli_fetch_assoc($getisprepaid);

            $is_prepaid_booking = $row_prepaid['is_prepaid_booking'];

            if ($is_prepaid_booking == 1) {
                $update_sql = "UPDATE hotel_bookings SET is_payment_complete = 0 WHERE id = '$booking_id'";
                if (!mysqli_query($this->db, $update_sql)) {
                    //throw new Exception("Failed to update is_payment_complete for booking_id $booking_id: " . mysqli_error($this->db));
                }
            }




            $result = array('message' => 'Vendor Billing Edited Successfully', 'invoice_id' => $invoice_id);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function addHotelBookingEmployees()
    {
        $token_id = $this->_request['access_token'];
        $spoc_id = $this->checkEmployee($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $no_of_seats = $this->getRequestIntOrDefault('no_of_seats', 0, 0);
        $from_city = $this->_request['from_city'];
        if ($no_of_seats == '1') {
            $room_occupancy = 'Single';
        } else {
            $room_occupancy = 'Double';
        }
        $arrival_datetime = '0000-00-00';
        $dep_datetime = '0000-00-00';
        $sqlp = mysqli_query($this->db, "select arrival_datetime, dep_datetime FROM hotel_bookings WHERE id = '$booking_id'");
        if (mysqli_num_rows($sqlp) > 0) {
            $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);
            $arrival_datetime = $rltp['arrival_datetime'];
            $dep_datetime = $rltp['dep_datetime'];
        } else {
            $response = array('success' => "0", 'error' => 'Booking Not Found');
            $this->response($this->json($response), 200);
        }
        mysqli_query($this->db, "DELETE FROM people_hotel_bookings WHERE booking_id = '$booking_id'");
        for ($i = 1; $i <= (int) $no_of_seats; $i++) {
            $people_id = $this->getRequestIntOrDefault('employee_id_' . $i, 0, 0);
            //Insert into people_bookings
            /*$q = "SELECT b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id 
            WHERE (b.status_spoc != 2 AND b.status_auth1 != 2 AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 
            AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) OR ('$dep_datetime' 
            BETWEEN b.arrival_datetime AND b.dep_datetime)) AND pb.people_id = '$people_id'";*/
            $q = "SELECT b.id, reference_no from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON b.id = pb.booking_id 
                    WHERE b.admin_id = 1  
                    AND (b.status_spoc != 2 and b.status_employee != 2 AND b.status_auth1 != 2
                    AND b.status_auth2 != 2 AND b.status_auth_taxivaxi != 2) 
                    AND (b.is_early_checkout = 1 AND b.early_checkout_datetime > '$arrival_datetime') 
                    AND (('$arrival_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime) 
                    OR ('$dep_datetime' BETWEEN b.arrival_datetime AND b.dep_datetime))  
                    AND pb.people_id = '$people_id' LIMIT 1";
            //$response = array('success' => "0", 'error' => $q);
            //$this->response($this->json($response),200);
            $sql = mysqli_query($this->db, $q);
            if (mysqli_num_rows($sql) > 0) 
            {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $rlt['admin_id'];
                if($admin_id == '1')
                {
                    $response = array('success' => "0", 'error' => 'One of the guest has an active booking in between the check-in and check-out date');
                    $this->response($this->json($response), 200);
                }
            }
        }
        for ($i = 1; $i <= (int) $no_of_seats; $i++) {
            $people_id = $this->getRequestIntOrDefault('employee_id_' . $i, 0, 0);
            //$this->sendErrorResponse("$people_id");
            mysqli_query($this->db, "INSERT INTO people_hotel_bookings (booking_id, people_id) VALUES ('$booking_id', '$people_id')");
        }
        $passenger_name_contact_no = '';
        $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
        if(mysqli_num_rows($sql) > 0)
        {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
            }
            $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
        }
        mysqli_query($this->db, "UPDATE hotel_bookings set no_of_seats = '$no_of_seats', room_occupancy = '$room_occupancy', tba_update_date = NOW(), passenger_details = '$passenger_name_contact_no',from_city='$from_city' WHERE id = '$booking_id'");
        $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,
					u.user_name, u.email `user_email`, u.user_contact,u.user_cid,ssi.sender_id `sms_sender_id`, rt.name `room_type_name`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join users `u` on b.user_id = u.id
					left join room_types `rt` on b.assigned_room_type = rt.name
					left join admins `a` on b.admin_id = a.id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where  b.id = '$booking_id' LIMIT 1");
        $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
        $booking_details = $resultb;
        $sms_sender_id = $booking_details['sms_sender_id'];
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        $is_sms_sent = $booking_details['is_sms_sent'];
        if ($booking_details['status_auth_taxivaxi'] == '3') { //If assigned, create voucher
            $oes = array();
            $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
            if (mysqli_num_rows($sqlp) > 0) {
                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                    $oes[] = $rltp;
                }
            }
            $booking_details['People'] = $oes;
            if ($sms_sender_id == 'TXIVXI'){
                $voucher_html = $this->createVoucherHTML($booking_details);
                $file_path = $this->createPDF($booking_details, $voucher_html);
            }else if ($sms_sender_id == 'COTRAV'){
                $file_path = $this->generateHotelVoucherDompdf($booking_details);
                // $file_path = $this->createCotravPDF($booking_details, $voucher_html);
            }
            $voucher = $file_path;
            foreach ($oes as $oe) {
                if ($oe['people_email'] != '') {
                    $people_name = $oe["people_name"];
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingAssigned($booking_details, $oes, 'employee', $oe["people_name"]);
                        $this->sendAsyncEmail("sendEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"", "hotel@cotrav.co","","",$file_path);
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingAssignedEmployee($booking_details, $oes, 'employee', $oe["people_name"],$email_content_details);
                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], $booking_details['reference_no'] . " | Hotel Details Confirmed", $mail_body,"",'hotel@cotrav.co',"","",$file_path);
                    }
                }
            }
        }
        $result = array('access_token' => $token_id, 'Message' => 'Employee Added Successfully for selected booking ID');
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    private function getRoomPrice()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        //$admin_id = $this->_request['admin_id'];
        $room_type = $this->_request['room_type'];
        $days = $this->_request['days'];
        $query = "SELECT price_1 `room_price` FROM room_types where name = '$room_type'";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) {
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $room_price = $rlt['room_price'];
            $rlt1['per_day_room_price'] = $room_price;
            $rlt1['room_price'] = $room_price * $days;
            $this->sendSuccessResponse("result", array('RoomPrice' => $rlt1), "", $token_id);
        } else {
            $this->sendErrorResponse("Price Not Found");
        }
    }
    private function getAllHotelInvoices()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_type = $this->_request['user_type'];
        $page_no = isset($this->_request['page_no']) ? (int) $this->_request['page_no'] : 0;
        $page_size = isset($this->_request['page_size']) ? (int) $this->_request['page_size'] : 0;
        $paginate = false;
        if ($page_size > 0) {
            $paginate = true;
            if ($page_no < 1) {
                $page_no = 1;
            }
            if ($page_size < 25) {
                $page_size = 25;
            }
            if ($page_size > 500) {
                $page_size = 500;
            }
        }
        $needs_approver_join = ($user_type == 'approver1' || $user_type == 'approver2');
        $approver_join_sql = "";
        if ($needs_approver_join) {
            $approver_join_sql = " INNER join subgroups `sg` on b.subgroup_id = sg.id
                                INNER join subgroup_authenticater `sga` on sg.authenticater_id = sga.id
                                INNER join `groups` `g` on b.group_id = g.id
                                INNER join group_authenticater `ga` on g.authenticater_id = ga.id ";
        }
        switch ($user_type) {
            case 'taxivaxi': //TaxiVaxi User
                $auth_id = $this->checkTaxivaxiAdmin($token_id);
                break;
            case 'cadmin': //Corporate Admin
                $admin = $this->checkAdmin($token_id);
                $auth_id = $admin['admin_id'];
                break;
            case 'approver1': //Approver 1
                $auth_id = $this->checkAuthone($token_id);
                break;
            case 'approver2':
                $auth_id = $this->checkAuthtwo($token_id);
                break;
            case 'spoc':
                $auth_id = $this->checkEmployee($token_id);
                break;
        }
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            if($type == '100') 
            {
                 $query = "SELECT
                                b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
                                i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                                u.user_cid, u.user_name, u.user_contact,
                                a.corporate_code, a.corporate_name
                                from hotel_bookings `b`
                                left join room_types `rt` on b.room_type = rt.id
                                left join room_types `rt2` on b.room_type_2 = rt2.id
                                INNER join users `u` on b.user_id = u.id
                                " . $approver_join_sql . "
                                left join hotel_invoice `i` on b.invoice_id = i.id
                                left join bills `bl` on i.bill_id = bl.id
                                INNER join admins `a` on b.admin_id=a.id
                                where b.is_invoice = 1 and i.status IN (1,2,3,6,7) AND b.booking_date > '2023-04-01'";
            }
            elseif ($type != '3') { //This can be 3 or 7
                $query = "SELECT
                            b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by,i.is_cancelled, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                            u.user_cid, u.user_name, u.user_contact,
                            a.corporate_code, a.corporate_name
                            from hotel_bookings `b`
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            INNER join users `u` on b.user_id = u.id
                            " . $approver_join_sql . "
                            left join hotel_invoice `i` on b.invoice_id = i.id
                            left join bills `bl` on i.bill_id = bl.id
                            left join admins `a` on b.admin_id=a.id
                            where b.is_invoice = 1 and i.status = '$type'";
            } 
            else {
                $query = "SELECT
                            b.*,bl.bill_reference_no, rt.name `room_type_name`, rt2.name `room_type_name2`,
                            i.sub_total `bill_amount`, i.status `invoice_status`, i.previous_status `invoice_previous_status`, i.comment_taxivaxi `invoice_comment_taxivaxi`, i.comment_client `invoice_comment_client`,  i.bill_id, i.accepted_by, i.rejected_by, i.created `invoice_created`, i.spoc_accept_time,i.paid_by_taxivaxi,
                            u.user_cid, u.user_name, u.user_contact,
                            a.corporate_code, a.corporate_name
                            from hotel_bookings `b`
                            left join room_types `rt` on b.room_type = rt.id
                            left join room_types `rt2` on b.room_type_2 = rt2.id
                            INNER join users `u` on b.user_id = u.id
                            " . $approver_join_sql . "
                            left join hotel_invoice `i` on b.invoice_id = i.id
                            INNER join admins `a` on b.admin_id=a.id
                            left join bills `bl` on i.bill_id = bl.id
                            where b.is_invoice = 1 and (i.status =3 or i.status=7)";
            }
            switch ($user_type) {
                case 'cadmin': //Corporate Admin
                    $query .= " and b.admin_id = '$auth_id'";
                    break;
                case 'approver1': //Approver 1
                    $query .= " and sga.id = '$auth_id'";
                    break;
                case 'approver2':
                    $query .= " and ga.id = '$auth_id'";
                    break;
                case 'spoc':
                    $query .= " and b.user_id = '$auth_id'";
                    break;
            }
            $query .= " order by b.id desc";
            $offset = 0;
            if ($paginate) {
                $offset = ($page_no - 1) * $page_size;
                if ($offset < 0) {
                    $offset = 0;
                }
                $limit = $page_size + 1;
                $query .= " LIMIT $offset, $limit";
            }
            /* $response = array('success' => "0", 'error' => $query);
            $this->response($this->json($response),200); */
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $has_previous = false;
                $has_next = false;
                $total_records = null;
                $total_pages = null;
                if ($paginate) {
                    $has_previous = ($page_no > 1);
                    if (count($result) > $page_size) {
                        $has_next = true;
                        $result = array_slice($result, 0, $page_size);
                    }
                    if (!$has_next) {
                        $total_records = $offset + count($result);
                        $total_pages = $page_no;
                    }
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                if ($paginate) {
                    $result['Pagination'] = array(
                        'page' => $page_no,
                        'per_page' => $page_size,
                        'total_records' => $total_records,
                        'total_pages' => $total_pages,
                        'has_previous' => $has_previous,
                        'has_next' => $has_next
                    );
                }
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                if ($paginate) {
                    $result = array(
                        'access_token' => $token_id,
                        'Bookings' => array(),
                        'Pagination' => array(
                            'page' => $page_no,
                            'per_page' => $page_size,
                            'total_records' => (($page_no > 1) ? (($page_no - 1) * $page_size) : 0),
                            'total_pages' => (($page_no > 1) ? $page_no : 0),
                            'has_previous' => ($page_no > 1),
                            'has_next' => false
                        )
                    );
                    $success = array('success' => "1", "error" => "", "response" => $result);
                    $this->response($this->json($success), 200);
                    return;
                }
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // ************* Payments Start ************* //
       private function initiatePaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $request_type = $this->_request['request_type'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $hotel_id = $this->_request['hotel_id'];
        $booking_refno = $this->_request['booking_refno'];
        $taxivaxi_user_id = $this->_request['taxivaxi_user_id'];
        $taxivaxi_username = $this->_request['taxivaxi_username'];
     
     $payment_link = $this->_request['payment_link'];
      $payment_request_proof = $this->_request['payment_request_proof'];


        if (!$this->_request['requested_date_of_payment']) {
            $requested_date_of_payment = date('Y-m-d', time());
        } else {
            $requested_date_of_payment = $this->_request['requested_date_of_payment'];
        }
        $requested_amount = $this->_request['requested_amount'];
        $requested_account_no = mysqli_escape_string($this->db, $this->_request['requested_account_no']);
        $bank_name = $this->_request['bank_name'];
        $ifsc_code = $this->_request['ifsc_code'];
        $beneficiary_name = mysqli_escape_string($this->db, $this->_request['beneficiary_name']);
        $request_comment = mysqli_escape_string($this->db, $this->_request['request_comment']);
        $upi_qr_code = $this->_request['upi_qr_code'];
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try 
        {
            //Check if the payments already raised and the requested amount going past total vendor amount
            $sql_r = mysqli_query($this->db, "SELECT SUM(requested_amount) `raised_amount` FROM hotel_payment_requests WHERE booking_id = '$booking_id' AND is_deleted = 0");
            $rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC);
            $raised_amount = $rlt_r['raised_amount'];
            $total_raised_amount = $requested_amount;
            if($raised_amount)
            {
                $total_raised_amount = $requested_amount + $raised_amount;
            }
            //Insert
            $sql = mysqli_query($this->db, "SELECT b.*, hi.vendor_taxable_amount, hi.vendor_tax_amount, "
                    . "hi.vendor_gst_id, hi.vendor_amount_paid_to, hi.vendor_tax_paid_to, hi.seller_voucher, "
                    . "hi.hotel_voucher, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1, "
                    . "hi.vendor_room_nights, hi.is_vendor_gst_applicable "
                    . "from hotel_bookings `b` "
                    . "left join hotel_invoice `hi` on hi.booking_id=b.id "
                    . "left join room_types `rt3` on b.assigned_room_type = rt3.name "
                    . "where b.id='$booking_id' ");
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $admin_id = $booking_details['admin_id'];
            $checkout_date = $booking_details['dep_datetime'];
            $paid_by_taxivaxi = $booking_details['paid_by_taxivaxi'];
            $is_budget_approved = $booking_details['is_budget_approved'];
            $is_prepaid_booking = $booking_details['is_prepaid_booking'];

            if(($total_raised_amount > $paid_by_taxivaxi) && $auth_id != '8')
            {
                $response = array('success' => "0", 'error' => "Requested Amount exceeding Total Vendor Amount!!!");
                $this->response($this->json($response), 200);
            }
            $hourdiff = floor((time() - strtotime($checkout_date)) / 3600);

            $sql1=mysqli_query($this->db,"select id from hotel_payment_requests where booking_id='$booking_id'");

            $hasRequest = (mysqli_num_rows($sql1) > 0);
            if($hourdiff >= 240 && ($auth_id != '8' && !($auth_id == '46' && ! $hasRequest) && !($auth_id == '156')))
            {
                $response = array('success' => "0", 'error' => 'Checkout date has been passed by more than 10 days. Payment cannot be raised. Please contact your Site Administrator.');
                $this->response($this->json($response), 200);
            }
            $assigned_room_type = $booking_details['assigned_room_type'];
            $reference_no = $booking_details['reference_no'];
            $hotel_name = $booking_details['assigned_hotel'];
            $city = $booking_details['city'];
            $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];
            $vendor_nights = $booking_details['vendor_room_nights'];
            $per_night_price = $paid_by_taxivaxi / $vendor_nights;
            $client_total = $booking_details['client_total'];
            $per_night_price_ex_tax = $per_night_price;
            $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi;
            if($is_vendor_gst_applicable == '1')
            {
                if($booking_details['dep_datetime'] >= '2025-09-22'){
                    if ($per_night_price > 7875) {
                        $per_night_price_ex_tax = round($per_night_price/1.18,2);
                        $paid_by_taxivaxi_ex_tax = round($paid_by_taxivaxi/1.18,2);
                    }else{
                        $per_night_price_ex_tax = round($per_night_price/1.05,2);
                        $paid_by_taxivaxi_ex_tax = round($paid_by_taxivaxi/1.05,2);
                    }
                }else{
                     if ($per_night_price > 8400) {
                         $per_night_price_ex_tax = $per_night_price/1.18;
                        $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.18;
                     }else{
                        $per_night_price_ex_tax = $per_night_price/1.12;
                        $paid_by_taxivaxi_ex_tax = $paid_by_taxivaxi/1.12;
                     }
                
                }
            }
            if($admin_id == '1')
            {
                switch($assigned_room_type)
                {
                    case 'Bucket 1':
                    {
                        if($per_night_price_ex_tax <= 1000)
                            $payment_status = 4;
                        else
                            $payment_status = 2;
                        break;
                    }
                    case 'Bucket 2':
                    {
                        if($per_night_price_ex_tax <= 1200)
                            $payment_status = 4;
                        else
                            $payment_status = 2;
                        break;
                    }
                    case 'Bucket 3':
                    {
                        /*if($per_night_price_ex_tax <= 1400)
                            $payment_status = 4;
                        else*/
                            $payment_status = 2;
                        break;
                    }
                    case 'Bucket 4':
                    {
                        /*if($per_night_price_ex_tax <= 1800)
                            $payment_status = 4;
                        else*/
                            $payment_status = 2;
                        break;
                    }
                    default:
                    {
                        if ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=25) //If margin is greater than equal to 25%, then budget is approved
                             $payment_status = 4;
                        else
                            $payment_status = 2;
                    }
                }
            }
            elseif($admin_id == '89') //DEXIT - Compare both prices are equal
            {
                if($client_total == $paid_by_taxivaxi)
                    $payment_status = 4;
                else
                    $payment_status = 2;
            }
            elseif ((($client_total - $paid_by_taxivaxi_ex_tax)/$client_total)*100 >=15) //If margin is greater than equal to 15%, then budget is approved
                $payment_status = 4;
             else 
                $payment_status = 2;

             if($is_budget_approved == 1)
                $payment_status = 3;

            if ($is_prepaid_booking == 1) {
            $update_sql = "UPDATE hotel_bookings SET is_payment_complete = 0 WHERE id = '$booking_id'";
            if (!mysqli_query($this->db, $update_sql)) {
                //throw new Exception("Failed to update is_payment_complete for booking_id $booking_id: " . mysqli_error($this->db));
            }
        }
           
            mysqli_query($this->db, "INSERT INTO hotel_payment_requests(request_taxivaxi_user_id, booking_id, requested_date_of_payment, requested_amount, requested_account_no,requested_beneficiary_name,requested_bank_name,requested_ifsc_code, request_comment, hotel_id, upi_qr_code,  payment_link, payment_status, request_type,is_budget_approved,payment_request_proof)
                VALUES ('$auth_id', '$booking_id',now(),'$requested_amount','$requested_account_no','$beneficiary_name','$bank_name','$ifsc_code','$request_comment','$hotel_id','$upi_qr_code', '$payment_link', $payment_status, '$request_type','$is_budget_approved','$payment_request_proof')");
            $p_r_id = (string) mysqli_insert_id($this->db);
            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$p_r_id','Payment Request Raised',NOW(),'Initial Payment Request','$auth_id')");
            mysqli_query($this->db, "UPDATE hotel_bookings set request_payment_status = 1 WHERE id = '$booking_id'");
            $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
            $payment_records = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $payment_records[] = $rlt;
                }
            }
            $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$p_r_id' ");
            $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
            //sendEmail("neeraj.tayal@taxivaxi.com","Payment Request | $hotel_name | $city | $reference_no",$mail_body,'TaxiVaxi Corporate<corporate@taxivaxi.com>', ["praveen@taxivaxi.com", "vipin@taxivaxi.com"]);
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
     private function processPaymentRequest()
    {



        $token_id = $this->_request['access_token'];



        $auth_id = $this->checkTaxivaxiAdmin($token_id);



        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);



        $payment_req_id = $this->_request['payment_req_id'];



        $amount_paid = $this->_request['amount_paid'];



        $payment_date = $this->_request['payment_date'];



        $response_comment = $this->_request['response_comment'];



        $comment_count = $this->_request['comment_count'];



        $paid_by_taxivaxi = $this->_request['paid_by_taxivaxi'];



        if (!$payment_req_id) {



            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');



            $this->response($this->json($response), 200);



        }



        try {



            // Update



            if ($response_comment) {



                if ($comment_count == '1') {



                    $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



                } else if ($comment_count == '2') {



                    $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



                } else if ($comment_count == '3') {



                    $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



                } else if ($comment_count == '4') {



                    $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



                } else if ($comment_count == '5') {



                    $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment', response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



                }



            } else {



                $query = "UPDATE hotel_payment_requests set response_taxivaxi_user_id='$auth_id', responded_at=now(), amount_paid='$amount_paid', payment_date='$payment_date',payment_status=5 where id = '$payment_req_id'";



            }

            

            



            mysqli_query($this->db, $query);



            $sql = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid` FROM hotel_payment_requests WHERE booking_id='$booking_id'");



            $payment_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $sql_tds = mysqli_query($this->db, "SELECT SUM(tds_amount) as total_tds FROM hotel_payment_requests WHERE booking_id='$booking_id'");
            $tds_details = mysqli_fetch_array($sql_tds, MYSQLI_ASSOC);



            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_req_id','Payment Paid',NOW(),'$response_comment','$auth_id')");



          if (floatval($payment_details['amount_paid']) + floatval($tds_details['total_tds']) >= floatval($paid_by_taxivaxi)) {

             $query1 = "UPDATE hotel_bookings set is_payment_complete = 1 WHERE id='$booking_id'";

             mysqli_query($this->db, $query1);

        }



            $sql = mysqli_query($this->db, "SELECT b.*,a.is_whatsapp_sent,hpr.voucher as request_voucher,hpr.amount_paid,hpr.payment_date,ta.username,ta.contact_no as user_contact,ta.email as user_email,h.hotel_email as hotelemail,h.hotel_contact as hotelcontact,h.hotel_name as hotelname,c.name as cityname,a.sms_sender_id,hi.vendor_room_nights,hi.is_vendor_gst_applicable,hi.paid_by_taxivaxi 



            from hotel_payment_requests `hpr` 



            left join hotel_bookings `b` on hpr.booking_id = b.id 



            left join hotel_invoice `hi` on hi.booking_id = b.id 



            left join hotels `h` on hpr.hotel_id = h.id 

            

            left join cities `c` on c.id = h.city_id 



            left join taxivaxi_admins `ta` on ta.id = hpr.request_taxivaxi_user_id 



            left join admins `a` on a.id = b.admin_id 



            where hpr.id = '$payment_req_id'");



            if (mysqli_num_rows($sql) > 0) {



                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);



                $reference_no = $booking_details['reference_no'];



                $sms_sender_id = $booking_details['sms_sender_id'];

                $admin_id = $booking_details['admin_id'];



                $hotel_email = $booking_details['hotelemail'];

                

                $city_name = $booking_details['cityname'];

                

                $hotel_name = $booking_details['hotelname'];

                

                $hotel_email = $booking_details['hotelemail'];



                $hotel_contact = $booking_details['hotelcontact'];



                $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];



                $voucher = $booking_details['request_voucher'];



                $booking_id = $booking_details['id'];

                

                $payment_raised_email = $booking_details['user_email'];

                

                $payment_raised_name = $booking_details['username'];

                

                $payment_raised_contact = $booking_details['user_contact'];



                $sqlpeople = mysqli_query($this->db, "SELECT p.* from people p 



                left join people_hotel_bookings phb on phb.people_id = p.id



                where phb.booking_id = '$booking_id'");



                $oes = [];



                if (mysqli_num_rows($sqlpeople) > 0) {



                    while($rltpeople = mysqli_fetch_array($sqlpeople, MYSQLI_ASSOC)){



                        array_push($oes,$rltpeople);



                    }



                }



                $is_gst='';



                if($is_vendor_gst_applicable){



                    $is_gst = 'Yes';



                }else{



                    $is_gst = 'No';



                }

                

                

                if($hotel_email != null){

                

                    if ($this->isValidEmail($hotel_email)) {

        

                        if($sms_sender_id == '1'){

        

                            $mail_body = paymentConfirmation($booking_details);

                            $this->sendAsyncEmail("sendEmail",$hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body,"",'hotel@cotrav.co',"","",$voucher);

                        }else if($sms_sender_id == '5'){

        

                            $mail_body = ctpaymentConfirmation($booking_details);

                            $this->sendAsyncEmail("sendCotravEmail",$hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body,"",'hotel@cotrav.co',"","",$voucher);

                        }

                    }

                }

                

                

                foreach($oes as $oe){

                   

                    if($oe['people_email'] != null){

                    

                        if ($this->isValidEmail($oe['people_email'])) {

    

                            if($sms_sender_id == '1'){

        

                                $mail_body = paymentConfirmationEmployee($booking_details,$oe['people_name']);

    
                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body,"", "hotel@cotrav.co","","","");
        

                            }else if($sms_sender_id == '5'){

                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                                $mail_body = ctpaymentConfirmationEmployee($booking_details,$oe['people_name']);

                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],'',"","");

                                // sendCotravEmail($oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body, '', '');

        

                            }

                        }

                    }



                }

                

                

                

                $vendor_room_nights =$booking_details['vendor_room_nights'];



                $paid_by_taxivaxi =$booking_details['paid_by_taxivaxi'];



                $amount_paid =$booking_details['amount_paid'];



                $payment_date =$booking_details['payment_date'];



                $payment_date = date("d F Y", strtotime($payment_date));



                $username =$booking_details['username'];



                $contact_no =$booking_details['contact_no'];

                $user_contact=$booking_details['user_contact'];

                

                
                $hotel_contact = preg_replace('/\D/', '', $hotel_contact);
                if ($this->isValidMobile($hotel_contact)) {

                    $dynamicData = ['Sir / Madam', "$reference_no", "$vendor_room_nights", "$paid_by_taxivaxi", "$is_gst", "$amount_paid", "$payment_date", "$username", "$user_contact"];

                

                    // if ($sms_sender_id == '1') {

                    //     sendWhatsappMessage('payment_confirmation_hotel_vendors', $dynamicData, $voucher, '91' . $hotel_contact, $reference_no);

                    // } elseif ($sms_sender_id == '5') {

                        sendCheerioWhatsTXIVXIappMessage($hotel_contact, 'payment_confirmation_hotel_vendor', $dynamicData, $voucher, $reference_no);

                    // }

                }

                

                

                





                

                

                if ($is_whatsapp_sent) {

                    foreach ($oes as $oe) {

                        $contact = $oe['people_contact'];

                        $name = $oe['people_name'];

                

                        if ($this->isValidMobile($contact)) {

                            if ($sms_sender_id == '1') {
                                $dynamicData = [$name, "$reference_no"];

                                sendWhatsappMessageTaxivaxi('hotel_payment_confirmation', $dynamicData, '91' . $contact);

                            } elseif ($sms_sender_id == '5') {

                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                $regards = $email_content_details['regards'];

                                $dynamicData = [$name, "$reference_no",$regards];

                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact, 'payment_confirmation_hotel', $dynamicData);

                            }

                        }

                    }

                }

                

                

                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];

                

                if($hotel_name)

                    $name = $hotel_name . '(' . $city_name . ')';

                else 

                    $name = 'NA';



                if ($this->isValidMobile($payment_raised_contact)) {

                    $dynamicData = ["$payment_raised_name", "$reference_no", "$name", "$amount_paid", "$is_gst", "$payment_date"];

                

                    sendCheerioWhatsTXIVXIappMessage($payment_raised_contact, 'payment_request_completed_rm', $dynamicData, $voucher, $reference_no);

                }

                

                

                

            }



            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');



            $success = array('success' => "1", "error" => '', "response" => $result);



            $this->response($this->json($success), 200);



        } catch (Exception $e) {



            $response = array('success' => "0", 'error' => $e->getMessage());



            $this->response($this->json($response), 200);



        }



    }
    private function sharePaymentDetails()
    {
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $amount_paid = $this->_request['total_amount_paid'];
        $payment_date = $this->_request['last_payment_date'];
        try {
            $sql = mysqli_query($this->db, "SELECT b.*,hpr.voucher,ta.username,ta.contact_no as user_contact,h.hotel_email,h.hotel_contact,a.sms_sender_id,hi.vendor_room_nights,hi.is_vendor_gst_applicable,hi.paid_by_taxivaxi 
            from hotel_payment_requests `hpr` 
            left join hotel_bookings `b` on hpr.booking_id = b.id 
            left join hotel_invoice `hi` on hi.booking_id = b.id 
            left join hotels `h` on hpr.hotel_id = h.id 
            left join taxivaxi_admins `ta` on ta.id = hpr.request_taxivaxi_user_id 
            left join admins `a` on a.id = b.admin_id  
            where b.id = '$booking_id' and hpr.payment_status = 5 group by b.id");
            if (mysqli_num_rows($sql) > 0) {
                $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $booking_details['amount_paid'] = $amount_paid;
                $booking_details['payment_date'] = $payment_date;
                $reference_no = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $hotel_email = $booking_details['hotel_email'];
                $hotel_contact = $booking_details['hotel_contact'];
                $is_vendor_gst_applicable = $booking_details['is_vendor_gst_applicable'];
                $voucher = $booking_details['voucher'];
                $is_gst='';
                if($is_vendor_gst_applicable){
                    $is_gst = 'Yes';
                }else{
                    $is_gst = 'No';
                }
                if ($this->isValidEmail($hotel_email)){
                    if($sms_sender_id == '1'){
                        $mail_body = paymentConfirmation($booking_details);
                        $this->sendAsyncEmail("sendEmail",$hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body,"",'hotel@cotrav.co',"","",$voucher);
                    }else if($sms_sender_id == '5'){
                        $mail_body = ctpaymentConfirmation($booking_details);
                        $this->sendAsyncEmail("sendCotravEmail",$hotel_email, "Payment Confirmation Mail | $reference_no", $mail_body,"",'hotel@cotrav.co',"","",$voucher);
                    }
                }
                $vendor_room_nights =$booking_details['vendor_room_nights'];
                $paid_by_taxivaxi =$booking_details['paid_by_taxivaxi'];
                $amount_paid =$booking_details['amount_paid'];
                $payment_date =$booking_details['payment_date'];
                $payment_date = date("d F Y", strtotime($payment_date));
                $username =$booking_details['username'];
                $contact_no =$booking_details['contact_no'];
                if ($this->isValidMobile($hotel_contact)) {
                    if($sms_sender_id == '1'){
                        $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];
                        sendWhatsappMessage('payment_confirmation_hotel_vendors', $dynamicData, $voucher, '91'.$hotel_contact,$reference_no);
                    }else if($sms_sender_id == '5'){
                        $dynamicData = ['Sir / Madam',"$reference_no","$vendor_room_nights","$paid_by_taxivaxi","$is_gst","$amount_paid","$payment_date","$username","$contact_no"];
                        sendCheerioWhatsTXIVXIappMessage($hotel_contact,'payment_confirmation_hotel_vendor', $dynamicData,$voucher,$reference_no);
                    }
                }
            }else{
                $result = array('booking_id' => $booking_id, 'message' => 'Payment not done yet.');
                $success = array('success' => "0", "error" => '', "response" => $result);
                $this->response($this->json($success), 200);
            }
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');
            $success = array('success' => "1", "error" => '', "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function deletePaymentRequest()
    {
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    $payment_req_id = $this->_request['payment_req_id'];
    $deleted_reason = isset($this->_request['deleted_reason']) ? $this->_request['deleted_reason'] : null;

    if (!$payment_req_id) {
        $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
        $this->response($this->json($response), 200);
    }

    try {

       
        $result = mysqli_query($this->db, "SELECT payment_status FROM hotel_payment_requests WHERE id = '$payment_req_id'");
        $row = mysqli_fetch_assoc($result);

        if (!$row) {
            $response = array('success' => "0", 'error' => 'Payment Request Not Found');
            $this->response($this->json($response), 200);
        }

        $payment_status = $row['payment_status'];

       
        if (in_array($payment_status, [1,2])) {
           
            $allowDelete = true;

        } elseif (in_array($payment_status, [3,4])) {
         
            if ($auth_id == 8 || $auth_id == 156) {
                $allowDelete = true;
            } else {
                $allowDelete = false;
            }

        } else {
            $allowDelete = false;
        }

     
        if (!$allowDelete) {
            $response = array('success' => "0", 'error' => 'You are not allowed to delete this request');
            $this->response($this->json($response), 200);
        }

      
        $query = "UPDATE hotel_payment_requests 
                  SET is_deleted = 1,
                      deleted_by = '$auth_id',
                      deleted_date = NOW(),
                      deleted_reason = '".mysqli_real_escape_string($this->db, $deleted_reason)."'
                  WHERE id = '$payment_req_id'";

        mysqli_query($this->db, $query);

        if (mysqli_affected_rows($this->db) == 0) { 
            $response = array('success' => "0", 'error' => 'Payment Request Cannot be deleted');
            $this->response($this->json($response), 200);
        } else {

        
            mysqli_query($this->db, "
                INSERT INTO hotel_payment_request_delete_logs 
                    (payment_request_id, booking_id, deleted_by, deleted_date, deleted_reason)
                SELECT 
                    id, booking_id, '$auth_id', NOW(),
                    '".mysqli_real_escape_string($this->db, $deleted_reason)."'
                FROM hotel_payment_requests
                WHERE id = '$payment_req_id'
            ");

            $result = array('message' => 'Request Deleted Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}
    private function addResponseCommentPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $payment_req_id = $this->_request['payment_req_id'];
        $response_comment = $this->_request['response_comment'];
        $comment_count = $this->_request['comment_count'];
        if (!$payment_req_id) {
            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            // Update
            if ($comment_count == '1') {
                $query = "UPDATE hotel_payment_requests set response_comment = '$response_comment' where id = '$payment_req_id'";
            } else if ($comment_count == '2') {
                $query = "UPDATE hotel_payment_requests set response_comment_2 = '$response_comment' where id = '$payment_req_id'";
            } else if ($comment_count == '3') {
                $query = "UPDATE hotel_payment_requests set response_comment_3 = '$response_comment' where id = '$payment_req_id'";
            } else if ($comment_count == '4') {
                $query = "UPDATE hotel_payment_requests set response_comment_4 = '$response_comment' where id = '$payment_req_id'";
            } else if ($comment_count == '5') {
                $query = "UPDATE hotel_payment_requests set response_comment_5 = '$response_comment' where id = '$payment_req_id'";
            }
            mysqli_query($this->db, $query);
            $result = array('response_comment' => $response_comment, 'message' => 'Payment request updated Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function reminderPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $payment_req_id = $this->_request['payment_req_id'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        if (!$payment_req_id) {
            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, hi.total_ex_tax `client_total`, hi.paid_by_taxivaxi, rt3.price_1,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings `b` left join hotel_invoice `hi` on hi.booking_id=b.id left join room_types `rt3` on b.assigned_room_type = rt3.name left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id='$booking_id' ");
            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $reference_no = $booking_details['reference_no'];
            $sms_sender_id = $booking_details['sms_sender_id'];
            $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
            $is_sms_sent = $booking_details['is_sms_sent'];
            $hotel_name = $booking_details['assigned_hotel'];
            $city = $booking_details['city'];
            $admin_id = $booking_details['admin_id'];
            $sql = mysqli_query($this->db, "SELECT * from hotel_payment_requests where booking_id = '$booking_id' and responded_at IS NOT NULL ");
            $payment_records = array();
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $payment_records[] = $rlt;
                }
            }
            $sql = mysqli_query($this->db, "SELECT h.*, t.username from hotel_payment_requests `h` left join taxivaxi_admins `t` on h.request_taxivaxi_user_id=t.id where h.id='$payment_req_id' ");
            $current_payment_record = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            if ($sms_sender_id == 'TXIVXI'){
                $mail_body = paymentRequest($booking_details, $payment_records, $current_payment_record);
                $this->sendAsyncEmail("sendEmail","vinod@taxivaxi.com", "Payment Request Reminder | $hotel_name | $city | $reference_no", $mail_body,"", "hotel@cotrav.co",array('vinod@cotrav.co'),"","");
            }
            else if ($sms_sender_id == 'COTRAV'){
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $mail_body = ctpaymentRequest($booking_details, $payment_records, $current_payment_record,$email_content_details);
                $this->sendAsyncEmail("sendCotravEmail","vinod@taxivaxi.com", "Payment Request Reminder | $hotel_name | $city | $reference_no", $mail_body,"", "hotel@cotrav.co",array('vinod@cotrav.co'),"","");
            }
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request initiated Successfully', 'booking_details' => $booking_details, 'payment_records' => $payment_records);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function bookingPaymentRequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
             $query="SELECT h.*,u.username, ht.hotel_name, hte.upi_qr_code AS hotel_qr_code FROM hotel_payment_requests h
            LEFT JOIN taxivaxi_admins u ON h.request_taxivaxi_user_id = u.id
            LEFT JOIN hotels ht ON ht.id = h.hotel_id
            LEFT JOIN hotel_billing_entities hte ON ht.id = hte.hotel_id
            AND hte.is_deleted = 0 AND hte.is_verified = 1 AND hte.id = (
                SELECT MAX(id) FROM hotel_billing_entities WHERE hotel_id = ht.id AND is_deleted = 0 AND is_verified = 1
            ) WHERE h.booking_id= '$booking_id' ORDER BY h.id DESC";
            
            $sql = mysqli_query($this->db, $query);
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                if($rlt['upi_qr_code'] == '')
                    $rlt['upi_qr_code'] = $rlt['hotel_qr_code'];
                $result[] = $rlt;
            }
            $result = array('access_token' => $token_id, 'Payments' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function allPaymentBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            if ($type == '0') { // Payments No Action
                $query = "SELECT hb.*, hi.paid_by_taxivaxi
          FROM hotel_bookings `hb`
          left join hotel_invoice `hi` on hb.id=hi.booking_id
          WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '0') OR
          (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
           ( SELECT COUNT(*) FROM hotel_payment_requests where booking_id = hb.id ) = 0
          ))
          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
            } else if ($type == '1') { // Payments Pending/Partial
                $query = "SELECT hb.*, hi.paid_by_taxivaxi
          FROM hotel_bookings `hb`
          left join hotel_invoice `hi` on hb.id=hi.booking_id
          WHERE
          (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' and
           ( SELECT COUNT(*) FROM hotel_payment_requests where booking_id = hb.id ) != 0
          )
          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
            } else { // Payments Done
                $query = "SELECT hb.*, hi.paid_by_taxivaxi
          FROM hotel_bookings `hb`
          left join hotel_invoice `hi` on hb.id=hi.booking_id
          WHERE ((hb.is_prepaid_booking = '1' and hb.is_prepaid_payment_verified = '1') OR (hb.is_prepaid_booking = '0' and hb.is_payment_complete = '1'))
          and hb.status_auth_taxivaxi = 3 and hb.id>879 order by hb.id desc";
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['id'];
                    if ($is_prepaid_booking) {
                        $rlt['amount_paid'] = 'NA';
                    } else {
                        $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid` FROM hotel_payment_requests WHERE booking_id='$booking_id'");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        if ($payment_details['amount_paid']) {
                            $rlt['amount_paid'] = $payment_details['amount_paid'];
                        } else {
                            $rlt['amount_paid'] = 0;
                        }
                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, pr.requested_date_of_payment,pr.requested_account_no FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' order by pr.requested_date_of_payment desc LIMIT 1");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        $rlt['requested_by'] = $payment_details['requested_by'];
                        $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                    }
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function markHotelPrepaidPaymentComplete()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        if (!$booking_id) {
            $response = array('success' => "0", 'error' => 'Booking ID Not Passed');
            $this->response($this->json($response), 200);
        }
        try {
            // Update
            $query = "UPDATE hotel_bookings set is_prepaid_payment_verified='1' where id = '$booking_id'";
            mysqli_query($this->db, $query);
            $result = array('booking_id' => $booking_id, 'message' => 'Payment request updated Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // ************* Payments End ************* //
    private function bookingsSellerInvoicePending()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            if ($type == '1') { // Invoices Pending
                $query = "SELECT hb.*, hi.paid_by_taxivaxi, hi.id `invoice_id`
          FROM hotel_bookings `hb`
          left join hotel_invoice `hi` on hb.id=hi.booking_id
          WHERE hb.portal_used != 'Direct Hotel' and hi.seller_voucher='' and hb.status_auth_taxivaxi = 3 order by hb.id desc";
            } else { // Invoices Done
                $query = "SELECT hb.*, hi.paid_by_taxivaxi, hi.id `invoice_id`
          FROM hotel_bookings `hb`
          left join hotel_invoice `hi` on hb.id=hi.booking_id
          WHERE hb.portal_used != 'Direct Hotel' and hi.seller_voucher IS NOT NULL and hb.status_auth_taxivaxi = 3 order by hb.id desc";
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

	private function viewHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            
            // $sq = mysqli_query($this->db, "SELECT b.* from hotel_bookings b WHERE b.id = '$booking_id'");
            // if (mysqli_num_rows($sq) > 0) {
            //     $res = mysqli_fetch_array($sq, MYSQLI_ASSOC);
            //     $ref_no = $res['reference_no'];
            //     $url = "https://corporate.taxivaxi.com/sxlsx/create_ofb_hotel_vouchers.php?is_booking_email=1&bids=" . $ref_no;
            //     file_get_contents($url);
                
            // }
            
          $sql = mysqli_query($this->db, "SELECT b.*,i.vendor_gst_bill_voucher,ta.username `created_by`, a.send_checkout_mail,a.corporate_name,a.is_self_payment,
            rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, 
            rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
            u.user_name, u.email `user_email`, u.user_contact, hbe.upi_qr_code,
            i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,
            i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,
            i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, 
            i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, 
            i.is_vendor_registered, i.vendor_gst_id, i.voucher,i.hotel_voucher, i.vendor_bill_no, 
            i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
            i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, 
            i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,  
            i.is_vendor_gst_applicable, i.cancellation_fee_igst,
            i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,
            i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.cancellation_paid_by_taxivaxi,
            i.commission_earned, hbe.beneficiary_name, hbe.beneficiary_account_no, hbe.bank_name, hbe.ifsc_code,
            h.hotel_name,h.is_verified,h.hotel_email `assign_hotel_email`,h.hotel_google_address,h.hotel_address,h.hotel_contact `assign_hotel_contact`,
            h.reception_number `assign_reception_number`,
            sga.contact_no `approver1_contact`,sga.name `approver1_name`,  
            sga.email `approver1_email`, sga.cid `approver1_cid`,
            ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`,
            s.name as state_name,c.tbo_city_code,c.name as city_name,
            cta.username AS cancelled_name_taxivaxi,e.event_code,e.event_name,ct.country_code,ct.country_name,i.extras,i.client_extras,i.ofb_hotel_voucher,i.paid_by_taxivaxi,
                    (
            SELECT ROUND(COALESCE(SUM(
                CASE 
                    WHEN b2.is_payment_complete = 1
                        AND b2.is_early_checkout = 1 
                        AND b2.early_checkout_datetime IS NOT NULL
                    THEN 
                        (
                            GREATEST(
                                DATEDIFF(b2.dep_datetime, b2.early_checkout_datetime),
                                0
                            )
                            *
                            (
                                CASE 
                                    WHEN b2.days > 0 
                                    THEN hi2.paid_by_taxivaxi / b2.days
                                    ELSE 0
                                END
                            )
                        )
                    ELSE 0
                END
            ), 0), 0)
            FROM hotel_bookings b2
            LEFT JOIN hotel_invoice hi2 ON hi2.booking_id = b2.id
            WHERE b2.hotel_id = b.hotel_id
            AND b2.arrival_datetime >= '2025-10-01'
        ) AS outstanding_amount
                
            FROM hotel_bookings `b`
            LEFT JOIN hotels `h` on b.hotel_id = h.id
            LEFT JOIN users `u` on b.user_id = u.id
            LEFT JOIN hotel_invoice `i` on b.invoice_id = i.id
            LEFT JOIN room_types `rt` on b.room_type = rt.id
            LEFT JOIN room_types `rt2` on b.room_type_2 = rt2.id
            LEFT JOIN room_types `rt3` on b.assigned_room_type = rt3.name
            LEFT JOIN taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
            LEFT JOIN admins `a` on b.admin_id = a.id
            LEFT JOIN bills on i.bill_id = bills.id
            LEFT JOIN events `e` ON b.event_id = e.id
            LEFT JOIN (
                SELECT hotel_id,
                    beneficiary_name,
                    upi_qr_code,
                    beneficiary_account_no,
                    bank_name,
                    ifsc_code
                FROM (
                    SELECT hbe.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY hotel_id
                            ORDER BY CASE WHEN is_approved = 1 THEN id ELSE 0 END DESC, id DESC
                        ) AS rn,
                        MAX(is_approved) OVER (PARTITION BY hotel_id) AS max_approved
                    FROM hotel_billing_entities hbe
                ) t
                WHERE rn = 1 AND max_approved = 1
            ) hbe ON h.id = hbe.hotel_id

            INNER JOIN `groups` `g` on b.group_id = g.id
            INNER JOIN group_authenticater `ga` on ga.id = g.authenticater_id
            INNER JOIN subgroups `sg` on b.subgroup_id = sg.id
            INNER JOIN subgroup_authenticater `sga` on sga.id = sg.authenticater_id
            LEFT JOIN cities `c` ON c.id = b.city_id
            LEFT JOIN states `s` ON s.id = c.state_id
            LEFT JOIN countries `ct` on b.country_id = ct.id
            LEFT JOIN taxivaxi_admins `cta` ON b.last_rejected_by = cta.id
            WHERE b.id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Pending SPOC Approval';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Pending Admin Approval';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Comment By Client';
                        break;
                    case '4':
                        $result['invoice_status_str'] = 'Billed';
                        break;
                    case '5':
                        $result['invoice_status_str'] = 'Paid';
                        break;
                    case '6':
                        $result['invoice_status_str'] = 'Cleared for Billing';
                        break;
                    case '7':
                        $result['invoice_status_str'] = 'Invoice Rejected By Client';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Not to be Billed';
                        break;
                    case '9':
                        $result['invoice_status_str'] = 'Pending for Billing Approval';
                        break;
                    case '10':
                        $result['invoice_status_str'] = 'Proforma Invoice Generated';
                        break;
                }
                //Booking Category
                $status_auth_taxivaxi = $result['status_auth_taxivaxi'];
                $status_taxivaxi = $result['status_auth_taxivaxi'];
                $status_spoc = $result['status_spoc'];
                $status_employee = $result['status_employee'];
                $status_taxivaxi_color = 'blue';
                $booking_category = '';
                $status_auth1 = $result['status_auth1'];
                $status_auth2 = $result['status_auth2'];
                $status_company = '';
                $status_company_color = 'blue';
                $result['booking_type'] = '';
                $result['booking_category'] = $booking_category;
                if ($status_spoc == '2') {
                    $status_company = 'Cancelled | SPOC';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                }elseif ($status_employee == '2') {
                    $status_company = 'Cancelled | Employee';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                    $status_company = 'Pending | Approver';
                    $status_company_color = 'orange';
                } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                    $status_company = 'Rejected | Approver';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } else {
                    $status_company = 'Approved';
                    $status_company_color = 'green';
                }
                switch ($status_taxivaxi) {
                    case '0':{
                            $status_taxivaxi = 'Pending';
                            $status_taxivaxi_color = 'orange';
                            break;
                        }
                    case '1':{
                            $status_taxivaxi = 'Accepted';
                            $status_taxivaxi_color = 'blue';
                            break;
                        }
                    case '2':{
                            $status_taxivaxi = 'Rejected';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    case '3':{
                            $status_taxivaxi = 'Assigned';
                            $status_taxivaxi_color = 'green';
                            break;
                        }
                    case '4':{
                        $status_taxivaxi = 'Higher Bucket Requested';
                        $status_taxivaxi_color = 'red';
                        break;
                    }
                }
                $checkin_datetime = $result['arrival_datetime'];
                if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                    $result['booking_type'] = 'rejected';
                    $booking_category = "Cancelled Booking";
                } elseif ($result['is_invoice'] == '1') {
                    switch ($result['invoice_status']) {
                        case '1':
                            $booking_category = "Unbilled Invoices";
                            break;
                        case '2':
                            $booking_category = "Cleared By SPOC";
                            break;
                        case '3':
                            $booking_category = "Correction Needed";
                            break;
                        case '4':
                            $booking_category = "Billed Invoices";
                            break;
                        case '5':
                            $booking_category = "Paid Invoices";
                            break;
                        case '6':
                            $booking_category = "Cleared for Billing";
                            break;
                        case '7':
                            $booking_category = "Correction Needed";
                            break;
                    }
                } elseif (time() < (strtotime($checkin_datetime) + 86400)) {
                    if ($status_taxivaxi == 'Assigned') {
                        $booking_category = "Active Assigned";
                    } else {
                        $booking_category = "Active Unassigned";
                    }
                } else {
                    $booking_category = "Archived Unassigned";
                    if ($status_auth_taxivaxi == '4') {
                        $booking_category = "Active Unassigned";
                    }
                }
                $result['status_company'] = $status_company;
                $result['status_company_color'] = $status_company_color;
                $result['status_taxivaxi'] = $status_taxivaxi;
                $result['status_taxivaxi_color'] = $status_taxivaxi_color;
                $result['booking_category'] = $booking_category;
                $no_of_seats = $result['no_of_seats'];
                if ($result['is_invoice'] == '1') {
                    $days = $result['days'];
                    $total_ex_tax = $result['total_ex_tax'];
                    $result['bucket_price'] = number_format(round($total_ex_tax / $days, 2), 2, '.', '');
                } else {
                    if ($no_of_seats == '1') {
                        $result['bucket_price'] = $result['price_1'];
                    }
                    if ($no_of_seats == '2') {
                        $result['bucket_price'] = $result['price_2'];
                    }
                }
                $sqlfeedback = mysqli_query($this->db, "SELECT *
					from feedback_types
					where  service_id = 0 OR service_id = 18");
				$resultfeedback = array();
				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                    array_push($resultfeedback, $rltfeedabck);
                }
				$result['Feedback_type'] = $resultfeedback;
                $sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
            		CASE
                        WHEN tsf.user_type = 'employee' THEN p.people_name
                            ELSE u.user_name
                        END AS user_name,
                        (SELECT AVG(rating) FROM hotel_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from hotel_services_feedback `tsf`
					left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                    where booking_id = '$booking_id'");
				$resultfeedbackd = array();
				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {
                    array_push($resultfeedbackd, $rltfeedabckd);
                }
				$result['Feedback_details'] = $resultfeedbackd;
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email,
							d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id
							LEFT JOIN designations d ON d.id = p.designation
							LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
							where pb.booking_id = '$booking_id'
							group by p.id");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $meal = $rlt2['hotel_meal_plan'];
                        $meal_values = explode(',', $meal);
                        $meal_names = array();
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        $rlt2['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        $tier = $rlt2['hotel_tier'];
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt2['hotel_eligibility_tier'] = $tier_name;
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;
                $taxivaxi_comment = '';
                $result['assigned_by'] = 'NA';
                $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by`, hal.assign_date from
							hotel_assign_log `hal`
							left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id
							where hal.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    if ($rlt2['comment'] == '') {
                        $rlt2['comment'] = 'NA';
                    }
                    $taxivaxi_comment .= $rlt2['comment_by'] . ": " . $rlt2['comment'] . "<br>";
                    $result['assigned_by'] = $rlt2['comment_by'];
                    $result['assign_date'] = $rlt2['assign_date'];
                }
                $result['taxivaxi_comment'] = $taxivaxi_comment;
                $taxivaxi_external_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							hotel_comments_for_admin `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_external_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_external_comments'] = $taxivaxi_external_comment;
                $taxivaxi_internal_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							taxivaxi_hotel_booking_comments `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_internal_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_internal_comments'] = $taxivaxi_internal_comment;
                $checkout_mail_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_checkout_mail_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $checkout_mail_log[] = $rlt2;
                }
                $result['checkout_mail_log'] = $checkout_mail_log;
                $payment_confirmation_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_payment_confirmation_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $payment_confirmation_log[] = $rlt2;
                }
                $result['payment_confirmation_log'] = $payment_confirmation_log;
                $payment_request_log = array();
                $sqlhpr = mysqli_query($this->db, "SELECT hpr.voucher,hpr.amount_paid from
							hotel_payment_requests `hpr`
							where hpr.booking_id = '$booking_id' and hpr.payment_status =5 and hpr.is_request_bounce = 0 AND hpr.is_deleted = 0 and hpr.reject_request = 0");
                while ($rlthpr = mysqli_fetch_assoc($sqlhpr)) {
                    array_push($payment_request_log,$rlthpr);
                }
                $result['payment_request_log'] = $payment_request_log;
                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
	
    private function sendHotelCheckoutMail()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $sql = mysqli_query($this->db, "SELECT b.*, ta.username `created_by`,
					rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
					u.user_name, u.email `user_email`, u.user_contact,
					i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,
					i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.commission_earned, h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					left join hotels `h` on b.hotel_id = h.id
					left join users `u` on b.user_id = u.id
					left join hotel_invoice `i` on b.invoice_id = i.id
					left join room_types `rt` on b.room_type = rt.id
					left join room_types `rt2` on b.room_type_2 = rt2.id
					left join room_types `rt3` on b.assigned_room_type = rt3.name
					left join taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
					left join bills on i.bill_id = bills.id
                    left join admins `a` on b.admin_id = a.id
			        left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					where  b.id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $checkin_datetime = $result['arrival_datetime'];
                $sms_sender_id = $result['sms_sender_id'];
                $is_whatsapp_sent = $result['is_whatsapp_sent'];
                $is_sms_sent = $result['is_sms_sent'];
                $admin_id = $result['admin_id'];
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id
							where pb.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;
                //sendEmail($result['People'][0]['people_email'],"Hotel Check-out | ".$result['tr_no']." | ".$result['city']." | ".$result['reference_no'],$mail_body,"TaxiVaxi Corporate<corporate@taxivaxi.com>",array('vinod@taxivaxi.com','huawei@taxivaxi.in','travelhelpdesk.huawei@manpoweronline.in','sahil.bhasin@oyorooms.com','seema.singh@oyorooms.com'));
                 if ($sms_sender_id == 'TXIVXI'){
                    $mail_body = hotelCheckoutMail($result);
                    $this->sendAsyncEmail("sendEmail",$result['People'][0]['people_email'], "Hotel Check-out | " . $result['tr_no'] . " | " . $result['city'] . " | " . $result['reference_no'], $mail_body,"", "hotel@cotrav.co",array('vinod@taxivaxi.com', 'huawei@taxivaxi.in'),"","");
                }else if ($sms_sender_id == 'COTRAV'){
                    $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                    $mail_body = cthotelCheckoutMail($result,$email_content_details);
                    $cc = 'vinod@taxivaxi.com';
                    $cc .= ' huawei@taxivaxi.in';
                    $cc .= $email_content_details['cc_emails'];
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$result['People'][0]['people_email'], "Hotel Check-out | " . $result['tr_no'] . " | " . $result['city'] . " | " . $result['reference_no'], $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc,"","");
                }
                $email_sent_to = $result['People'][0]['people_email'] . ", vinod@taxivaxi.com, huawei@taxivaxi.in";
                mysqli_query($this->db, "INSERT INTO hotel_checkout_mail_logs (booking_id, taxivaxi_user_id, email_sent_to) VALUES ('$booking_id', '$auth_id','$email_sent_to')");
                $result = array('access_token' => $token_id, 'BookingDetail' => $result, 'message' => 'Checkout Mail Sent Successfully');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function sendHotelPaymentConfirmationMail()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);

        try {

            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no, b.city, b.arrival_datetime, b.dep_datetime, b.assigned_hotel `hotel_name`, p.people_name, p.people_contact, p.people_email,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from hotel_bookings `b` INNER JOIN people_hotel_bookings `pb` ON pb.booking_id = b.id INNER JOIN people `p` ON pb.people_id = p.id left join admins `a` on b.admin_id = a.id left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id' LIMIT 1");

            if (mysqli_num_rows($sql) > 0) {

                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);

                $reference_no = $result['reference_no'];

                $city = $result['city'];

                $sms_sender_id = $result['sms_sender_id'];

                $sqlpeople = mysqli_query($this->db, "SELECT p.* from people p 

                left join people_hotel_bookings phb on phb.people_id = p.id

                where phb.booking_id = '$booking_id'");

                $oes = [];

                if (mysqli_num_rows($sqlpeople) > 0) {

                    while($rltpeople = mysqli_fetch_array($sqlpeople, MYSQLI_ASSOC)){

                        array_push($oes,$rltpeople);

                    }

                }

                $booking_details['reference_no'] = $result['reference_no'];

                foreach($oes as $oe){

                    if ($this->isValidEmail($oe['people_email'])) {

                        if($sms_sender_id == 'TXIVXI'){

                            $mail_body = paymentConfirmationEmployee($booking_details,$oe['people_name']);

                            $this->sendAsyncEmail("sendEmail",$oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if($sms_sender_id == 'COTRAV'){

                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');

                            $mail_body = ctpaymentConfirmationEmployee($booking_details,$oe['people_name']);

                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "Payment Confirmation Mail | $reference_no", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],'',"","");

                        }

                     }

                }

                $is_whatsapp_sent = $result['is_whatsapp_sent'];

                $is_sms_sent = $result['is_sms_sent'];

                if($is_whatsapp_sent){

                    foreach($oes as $oe){

                        $contact = $oe['people_contact'];

                        $name = $oe['people_name'];

                        if ($this->isValidMobile($contact)) {

                            if($sms_sender_id == 'TXIVXI'){

                                $dynamicData = ["$name","$reference_no"];

                                sendWhatsappMessageTaxivaxi('hotel_payment_confirmation', $dynamicData, '91'.$contact);

                            }else if($sms_sender_id == 'COTRAV'){

                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                
                                $regards = $email_content_details['regards'];

                                $dynamicData = [$name, "$reference_no",$regards];

                                sendCheerioWhatsTXIVXIappMessageWithoutHeader($contact,'payment_confirmation_hotel', $dynamicData);

                            }

                        }

                    }

                }

                mysqli_query($this->db, "INSERT INTO hotel_payment_confirmation_logs (booking_id, taxivaxi_user_id, sms_sent_to) VALUES ('$booking_id', '$auth_id','$people_contact')");

                $result = array('access_token' => $token_id, 'BookingDetail' => $result, 'message' => 'Payment Confirmation Sent Successfully');

                $success = array('success' => "1", "error" => "", "response" => $result);

                $this->response($this->json($success), 200);

            } else {

                $response = array('success' => "0", 'error' => 'No Result Found');

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }
    /* Add Hotel Voucher */
    private function addHotelVoucher()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Request Parameters
        $invoice_id = $this->_request['invoice_id'];
        $seller_voucher = $this->_request['hotel_voucher'];
        try {
            $query = "update hotel_invoice set hotel_voucher = '$seller_voucher' where id = '$invoice_id'";
            mysqli_query($this->db, $query);
            $result = array('invoice_id' => $invoice_id, 'image' => $seller_voucher);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function addOTAVoucher()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Request Parameters
        $invoice_id = $this->_request['invoice_id'];
        $seller_voucher = $this->_request['seller_voucher'];
        try {
            $query = "update hotel_invoice set seller_voucher = '$seller_voucher' where id = '$invoice_id'";
            mysqli_query($this->db, $query);
            $result = array('invoice_id' => $invoice_id, 'image' => $seller_voucher);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "OTA Voucher Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function addHotelPaymentVoucher()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Request Parameters
        $payment_req_id = $this->_request['payment_req_id'];
        $voucher = $this->_request['voucher'];
        try {
            $query = "update hotel_payment_requests set voucher = '$voucher' where id = '$payment_req_id'";
            mysqli_query($this->db, $query);
            $success = array('success' => "1", 'message' => "Hotel Voucher Added Successfully!!!", 'error' => "");
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function spocCommentHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkEmployee($token_id);
        $rejected_by = $this->_request['rejected_by'];
        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=3,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', spoc_reject_time=now() WHERE id = $invoice_id");
        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    private function spocClearHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin_id = $this->checkEmployee($token_id);
        $accepted_by = $this->_request['accepted_by'];
        $sql = mysqli_query($this->db, "SELECT a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level from hotel_invoice `i` left join hotel_bookings `b` on i.booking_id = b.id left join admins `a` on b.admin_id = a.id where i.id = '$invoice_id'");
        $has_billing_spoc_auth_level = 0;
        $has_billing_admin_auth_level = 0;
        if (mysqli_num_rows($sql) > 0) {
            $result_a = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $has_billing_spoc_auth_level = $result_a['has_billing_spoc_auth_level'];
            $has_billing_admin_auth_level = $result_a['has_billing_admin_auth_level'];
        }
        if ($has_billing_spoc_auth_level == '1' && $has_billing_admin_auth_level == '0') {
            $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=2,
				status=6, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        } else {
            $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status,
				status=2, accepted_by='$accepted_by', spoc_accept_time=now() WHERE id = $invoice_id");
        }
        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    //-----------------------------------------Utility-----------------------------------//
private function getAllCities()
{
    $token_id = $this->_request['access_token'];
    // $employee_id = $this->checkEmployee($token_id);
    $admin_id = $this->_request['admin_id'];
    $search = trim(isset($this->_request['search']) ? $this->_request['search'] : '');
    $has_page_no = isset($this->_request['page_no']) && trim((string) $this->_request['page_no']) !== '';
    $page_no = $has_page_no ? max(1, (int) $this->_request['page_no']) : 1;
    $per_page = (int) $this->_request['per_page'];
    $city_name = trim(isset($this->_request['city_name']) ? $this->_request['city_name'] : '');
    if ($per_page <= 0) {
        $per_page = 50;
    }
    if ($per_page > 200) {
        $per_page = 200;
    }

    try {
        $cache_dir = __DIR__ . DIRECTORY_SEPARATOR . 'cache';
        $cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'all_cities_cache.json';
        $all_cities = array();

        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0777, true);
        }

        if (is_file($cache_file)) {
            $cached_cities_json = @file_get_contents($cache_file);
            if ($cached_cities_json !== false && $cached_cities_json !== '') {
                $cached_payload = json_decode($cached_cities_json, true);
                if (isset($cached_payload['cities']) && is_array($cached_payload['cities'])) {
                    $all_cities = $cached_payload['cities'];
                } elseif (is_array($cached_payload)) {
                    $all_cities = $cached_payload;
                }
            }
        }

        if (empty($all_cities)) {
            $sql = mysqli_query($this->db, "select c.id,c.name,c.city_code,c.std_code,c.tbo_city_code,c.city_alias,c.is_meal,s.name `state_name`,ct.country_code,ct.country_name from cities `c` INNER JOIN states `s` ON c.state_id=s.id INNER JOIN countries `ct` ON s.country_id=ct.id where c.is_hotel=1 ORDER BY c.id ASC");
            if ($sql && mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_assoc($sql)) {
                    $all_cities[] = $rlt;
                }
                mysqli_free_result($sql);
                @file_put_contents($cache_file, json_encode($all_cities), LOCK_EX);
            } elseif ($sql) {
                mysqli_free_result($sql);
            }
        }

        if (!empty($all_cities)) {
            if ($city_name !== '') {
                $city_name_lc = strtolower($city_name);
                $all_cities = array_values(array_filter($all_cities, function ($city) use ($city_name_lc) {
                    return strpos(strtolower(isset($city['name']) ? $city['name'] : ''), $city_name_lc) !== false;
                }));
            }

            // Guard: avoid expensive filtering on very short search terms
            if ($search !== '' && strlen($search) < 3) {
                $result = array(
                    'access_token' => $token_id,
                    'Cities' => array()
                );
                if ($has_page_no) {
                    $result['pagination'] = array(
                        'page_no' => $page_no,
                        'per_page' => $per_page,
                        'total_records' => 0,
                        'total_pages' => 0
                    );
                }
                $success = array('success' => "1", "error" => "", "response" => $result);
                return $this->response($this->json($success), 200);
            }

            if ($search !== '') {
                $search_lc = strtolower($search);
                $all_cities = array_values(array_filter($all_cities, function ($city) use ($search_lc) {
                    $haystack = strtolower(
                        (isset($city['id']) ? $city['id'] : '') . ' ' .
                        (isset($city['name']) ? $city['name'] : '') . ' ' .
                        (isset($city['city_code']) ? $city['city_code'] : '') . ' ' .
                        (isset($city['state_name']) ? $city['state_name'] : '') . ' ' .
                        (isset($city['country_name']) ? $city['country_name'] : '')
                    );
                    return strpos($haystack, $search_lc) !== false;
                }));
            }

            $result = array(
                'access_token' => $token_id,
                'Cities' => $all_cities
            );

            if ($has_page_no) {
                $total_records = count($all_cities);
                $total_pages = (int) ceil($total_records / $per_page);
                $offset = ($page_no - 1) * $per_page;
                $result['Cities'] = array_slice($all_cities, $offset, $per_page);
                $result['pagination'] = array(
                    'page_no' => $page_no,
                    'per_page' => $per_page,
                    'total_records' => $total_records,
                    'total_pages' => $total_pages
                );
            }

            $success = array('success' => "1", "error" => "", "response" => $result);
            return $this->response($this->json($success), 200);
        } else {
            $response_result = array('access_token' => $token_id, 'Cities' => array());
            if ($has_page_no) {
                $response_result['pagination'] = array(
                    'page_no' => $page_no,
                    'per_page' => $per_page,
                    'total_records' => 0,
                    'total_pages' => 0
                );
            }
            $response = array('success' => "0", 'error' => 'No Result Found', 'response' => $response_result);
            return $this->response($this->json($response), 200);
        }
    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        return $this->response($this->json($response), 200);
    }
}


    private function addCity() {
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $state_id = isset($this->_request['state_id']) ? (int) $this->_request['state_id'] : 0;
        $state_name = mysqli_escape_string($this->db, isset($this->_request['state_name']) ? $this->_request['state_name'] : '');
        $country_name = mysqli_escape_string($this->db, isset($this->_request['country_name']) ? $this->_request['country_name'] : '');
        $city_name = mysqli_escape_string($this->db, isset($this->_request['city_name']) ? $this->_request['city_name'] : '');
        $tbo_city_code = mysqli_escape_string($this->db, isset($this->_request['tbo_city_code']) ? $this->_request['tbo_city_code'] : '');

        if (!$city_name) {
            $this->sendErrorResponse('City name is required');
        }

        if ($country_name && strtolower(trim($country_name)) !== 'india') {
            $state_name = $country_name;
        }

        if (!$state_id && $state_name) {
            $state_sql = mysqli_query($this->db, "SELECT id FROM states WHERE LOWER(name) = LOWER('$state_name') LIMIT 1");
            if ($state_sql && mysqli_num_rows($state_sql) > 0) {
                $state_row = mysqli_fetch_array($state_sql, MYSQLI_ASSOC);
                $state_id = (int) $state_row['id'];
            }
            if ($state_sql) {
                mysqli_free_result($state_sql);
            }
        }

        if (!$state_id) {
            $this->sendErrorResponse('State not found');
        }

        $duplicate_sql = mysqli_query($this->db, "SELECT id FROM cities WHERE LOWER(TRIM(name)) = LOWER(TRIM('$city_name')) AND state_id = '$state_id' LIMIT 1");
        if ($duplicate_sql && mysqli_num_rows($duplicate_sql) > 0) {
            mysqli_free_result($duplicate_sql);
            $this->sendErrorResponse('City already exists for this state');
        }
        if ($duplicate_sql) {
            mysqli_free_result($duplicate_sql);
        }

        mysqli_query($this->db, "INSERT INTO cities (name,state_id,city_code,tbo_city_code,is_hotel,is_active_for_other_service) VALUES ('$city_name','$state_id','$city_name','$tbo_city_code','1','1')");

        $new_city_id = mysqli_insert_id($this->db);
        if (!$new_city_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $cache_dir = __DIR__ . DIRECTORY_SEPARATOR . 'cache';
            $cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'all_cities_cache.json';
            $all_cities = array();

            if (!is_dir($cache_dir)) {
                @mkdir($cache_dir, 0777, true);
            }

            if (is_file($cache_file)) {
                @unlink($cache_file);
            }

            $sql = mysqli_query($this->db, "select c.id,c.name,c.city_code,c.std_code,c.tbo_city_code,c.city_alias,c.is_meal,s.name `state_name`,ct.country_code,ct.country_name,c.is_active_for_other_service,c.is_hotel from cities `c` INNER JOIN states `s` ON c.state_id=s.id INNER JOIN countries `ct` ON s.country_id=ct.id ORDER BY c.id ASC");
            if ($sql && mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_assoc($sql)) {
                    $all_cities[] = $rlt;
                }
                mysqli_free_result($sql);
                @file_put_contents($cache_file, json_encode($all_cities), LOCK_EX);
            } elseif ($sql) {
                mysqli_free_result($sql);
            }

            $this->sendSuccessResponse('response', array(), "City Added Successfully", $access_token);
        }
    }

    private function editCity() {
        $access_token = $this->_request['access_token'];
        // $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $city_id = (int) $this->_request['city_id'];
        $state_id = isset($this->_request['state_id']) ? (int) $this->_request['state_id'] : 0;
        $state_name = mysqli_escape_string($this->db, isset($this->_request['state_name']) ? $this->_request['state_name'] : '');
        $country_name = mysqli_escape_string($this->db, isset($this->_request['country_name']) ? $this->_request['country_name'] : '');
        $city_name = mysqli_escape_string($this->db, isset($this->_request['city_name']) ? $this->_request['city_name'] : '');
        $tbo_city_code = mysqli_escape_string($this->db, isset($this->_request['tbo_city_code']) ? $this->_request['tbo_city_code'] : '');
        $is_hotel = $this->_request['is_hotel'];
        $is_active_for_other_service = $this->_request['is_active_for_other_service'];

        if (!$city_id) {
            $this->sendErrorResponse('City not found');
        }

        $existing_city_sql = mysqli_query($this->db, "SELECT c.id, c.name, c.state_id, c.tbo_city_code, s.name AS state_name, ct.country_name FROM cities c INNER JOIN states s ON c.state_id = s.id INNER JOIN countries ct ON s.country_id = ct.id WHERE c.id = '$city_id' LIMIT 1");
        if (!$existing_city_sql || mysqli_num_rows($existing_city_sql) <= 0) {
            if ($existing_city_sql) {
                mysqli_free_result($existing_city_sql);
            }
            $this->sendErrorResponse('City not found');
        }

        $existing_city = mysqli_fetch_array($existing_city_sql, MYSQLI_ASSOC);
        mysqli_free_result($existing_city_sql);

        if (!$city_name) {
            $city_name = mysqli_escape_string($this->db, $existing_city['name']);
        }
        if (!$state_name) {
            $state_name = mysqli_escape_string($this->db, $existing_city['state_name']);
        }
        if (!$country_name) {
            $country_name = mysqli_escape_string($this->db, $existing_city['country_name']);
        }
        if ($tbo_city_code === '') {
            $tbo_city_code = mysqli_escape_string($this->db, $existing_city['tbo_city_code']);
        }

        if ($country_name && strtolower(trim($country_name)) !== 'india') {
            $state_name = $country_name;
        }

        if (!$state_id && $state_name) {
            $state_sql = mysqli_query($this->db, "SELECT id FROM states WHERE LOWER(name) = LOWER('$state_name') LIMIT 1");
            if ($state_sql && mysqli_num_rows($state_sql) > 0) {
                $state_row = mysqli_fetch_array($state_sql, MYSQLI_ASSOC);
                $state_id = (int) $state_row['id'];
            }
            if ($state_sql) {
                mysqli_free_result($state_sql);
            }
        }

        if (!$state_id) {
            $state_id = (int) $existing_city['state_id'];
        }

        $duplicate_sql = mysqli_query($this->db, "SELECT id FROM cities WHERE id != '$city_id' AND LOWER(TRIM(name)) = LOWER(TRIM('$city_name')) AND state_id = '$state_id' LIMIT 1");
        if ($duplicate_sql && mysqli_num_rows($duplicate_sql) > 0) {
            mysqli_free_result($duplicate_sql);
            $this->sendErrorResponse('City already exists for this state');
        }
        if ($duplicate_sql) {
            mysqli_free_result($duplicate_sql);
        }

        mysqli_query($this->db, "UPDATE cities SET name = '$city_name', state_id = '$state_id', city_code = '$city_name', tbo_city_code = '$tbo_city_code',is_active_for_other_service='$is_active_for_other_service',is_hotel='$is_hotel' WHERE id = '$city_id'");

        if (mysqli_error($this->db)) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $cache_dir = __DIR__ . DIRECTORY_SEPARATOR . 'cache';
            $cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'all_cities_cache.json';
            $all_cities = array();

            if (!is_dir($cache_dir)) {
                @mkdir($cache_dir, 0777, true);
            }

            if (is_file($cache_file)) {
                @unlink($cache_file);
            }

            $sql = mysqli_query($this->db, "select c.id,c.name,c.city_code,c.std_code,c.tbo_city_code,c.city_alias,c.is_meal,s.name `state_name`,ct.country_code,ct.country_name,c.is_active_for_other_service,c.is_hotel from cities `c` INNER JOIN states `s` ON c.state_id=s.id INNER JOIN countries `ct` ON s.country_id=ct.id ORDER BY c.id ASC");
            if ($sql && mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_assoc($sql)) {
                    $all_cities[] = $rlt;
                }
                mysqli_free_result($sql);
                @file_put_contents($cache_file, json_encode($all_cities), LOCK_EX);
            } elseif ($sql) {
                mysqli_free_result($sql);
            }

            $this->sendSuccessResponse('response', array(), "City Updated Successfully", $access_token);
        }
    }

 private function getAllHotels()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $query = "SELECT 
    h.*, 
    hbe.beneficiary_name, 
    hbe.beneficiary_account_no, 
    hbe.bank_name, 
    hbe.ifsc_code, 
    hbe.pan_no, 
    hbe.upi_qr_code, 
    hbe.upi_id, 
    hbe.is_service_tax_applicable, 
    hbe.service_tax_number, 
    hbe.gst_id, 
    hbe.gst_billing_address, 
    hbe.gst_entity_name, 
    c.name AS city_name
FROM hotels h
INNER JOIN cities c 
    ON h.city_id = c.id
LEFT JOIN hotel_billing_entities hbe 
    ON hbe.id = (
        SELECT MAX(hbe2.id) 
        FROM hotel_billing_entities hbe2
        WHERE hbe2.hotel_id = h.id 
          AND hbe2.is_deleted = 0 
          AND hbe2.is_verified = 1
    )
WHERE h.is_deleted = 0";
            if ($booking_id) {
                $query = "SELECT 
    h.*,
    hbe.beneficiary_name,
    hbe.beneficiary_account_no,
    hbe.bank_name,
    hbe.ifsc_code,
    hbe.pan_no,
    hbe.upi_qr_code,
    hbe.upi_id,
    hbe.is_service_tax_applicable,
    hbe.service_tax_number,
    hbe.gst_id,
    hbe.gst_billing_address,
    hbe.gst_entity_name,
    c.name AS city_name
FROM hotels h
INNER JOIN cities c 
    ON h.city_id = c.id
INNER JOIN hotel_bookings b 
    ON b.city_id = c.id
LEFT JOIN hotel_billing_entities hbe 
    ON hbe.id = (
        SELECT MAX(hbe2.id)
        FROM hotel_billing_entities hbe2
        WHERE hbe2.hotel_id = h.id
          AND hbe2.is_deleted = 0
          AND hbe2.is_verified = 1
    ) WHERE b.id = '$booking_id' AND h.is_deleted = 0";
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $hotel_id = $rlt['id'];
                    /*$sql_r = mysqli_query($this->db, "SELECT * from hotel_rates WHERE hotel_id = '$hotel_id'");
                    $room_price = array();
                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {
                        $room_price[] = $rlt_r;
                    }
                    $rlt['RoomPrice'] = $room_price;*/
                    $sql_r = mysqli_query($this->db, "SELECT hrd.*,hrc.category from hotel_room_pricing_details `hrd` left JOIN hotel_room_category `hrc` ON hrc.id=hrd.category_id WHERE hrd.hotel_id = '$hotel_id'");
                    $room_details = array();
                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {
                        $room_details[] = $rlt_r;               
                    }
                    $rlt['roomDetails'] = $room_details;
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Hotels' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllHotelsWithCity()
    {
        $token_id = $this->_request['access_token'];
        try {
            $query = "SELECT h.id,h.hotel_name ,c.name `city_name` from hotels `h` left JOIN cities `c` on h.city_id = c.id WHERE h.is_deleted = 0";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Hotels' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

     private function addHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $hotel_details = $this->_request['hotel_details'];
        $contacts = $hotel_details['contacts'];
        $room_pricings = $hotel_details['room_pricings'];
        $single_room_price = $hotel_details['single_room_price'];
        $double_room_price = $hotel_details['double_room_price'];

        $hotel_details['hotel_name'] = mysqli_escape_string($this->db, $hotel_details['hotel_name']);
        $hotel_details['hotel_contact'] = mysqli_escape_string($this->db, $hotel_details['hotel_contact']);
        $hotel_details['hotel_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_address']);
        $hotel_details['hotel_google_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_google_address']);
        $hotel_details['contact_name'] = mysqli_escape_string($this->db, $hotel_details['contact_name']);
        $hotel_details['contact_no'] = mysqli_escape_string($this->db, $hotel_details['contact_no']);
        $hotel_details['upi_qr_code'] = $hotel_details['upi_qr_code'];
        $hotel_details['is_verified'] = mysqli_escape_string($this->db, $hotel_details['is_verified']);

        $current_date = date("Y-m-d H:i:s");

        try {
            $query = "INSERT INTO hotels (taxivaxi_user_id, hotel_name, hotel_email, hotel_contact, hotel_address,website,contact_name,contact_email,contact_no,city_id,reception_number,hotel_google_address,no_of_rooms,is_conference_room,seating_capacity,is_verified,verified_by,verified_date) 
                    VALUES ($auth_id, '" . $hotel_details['hotel_name'] . "','" . $hotel_details['hotel_email'] . "','" . $hotel_details['hotel_contact'] . "','" . $hotel_details['hotel_address'] . "','" . $hotel_details['website'] . "','" . $hotel_details['contact_name'] . "','" . $hotel_details['contact_email'] . "','" . $hotel_details['contact_no'] . "','" . $hotel_details['city_id'] . "','" . $hotel_details['reception_number'] . "','" . $hotel_details['hotel_google_address'] . "','" . $hotel_details['no_of_rooms'] . "','" . $hotel_details['is_conference_room'] . "','" . $hotel_details['seating_capacity'] . "','" . $hotel_details['is_verified'] . "','$auth_id','$current_date')";
            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $hotel_id = mysqli_insert_id($this->db);

        
                if (!empty($hotel_details['beneficiary_account_no'])) {
                    $query = "INSERT INTO hotel_billing_entities 
                            (hotel_id, beneficiary_name,beneficiary_account_no,bank_name,ifsc_code,pan_no,pan_copy,upi_qr_code,upi_id,cancelled_cheque,is_service_tax_applicable,service_tax_number,gst_id, gst_billing_address,gst_entity_name,gst_certificate_copy,is_gst_tds,taxivaxi_user_id,is_default,bank_email) 
                            VALUES 
                            ($hotel_id, '" . $hotel_details['beneficiary_name'] . "','" . $hotel_details['beneficiary_account_no'] . "','" . $hotel_details['bank_name'] . "','" . $hotel_details['ifsc_code'] . "','" . $hotel_details['pan_no'] . "','" . $hotel_details['pan_copy'] . "','" . $hotel_details['upi_qr_code'] . "','" . $hotel_details['upi_id'] . "','" . $hotel_details['cancelled_cheque'] . "','" . $hotel_details['is_service_tax_applicable'] . "','" . $hotel_details['service_tax_number'] . "','" . $hotel_details['gst_id'] . "','" . $hotel_details['gst_billing_address'] . "','" . $hotel_details['gst_entity_name'] . "','" . $hotel_details['gst_certificate_copy'] . "','" . $hotel_details['is_gst_tds'] . "',$auth_id,1,'" . $hotel_details['bank_email'] . "')";
                    mysqli_query($this->db, $query);

                    if (mysqli_error($this->db)) {
                        $response = array('success' => "0", 'error' => mysqli_error($this->db));
                        $this->response($this->json($response), 200);
                    }
                }

                // Insert contacts
                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {
                        $contacts[$i]['name'] = mysqli_escape_string($this->db, $contacts[$i]['name']);
                        $query = "INSERT INTO hotel_contacts (hotel_id, name, email, phone) 
                                VALUES ('$hotel_id','" . $contacts[$i]['name'] . "','" . $contacts[$i]['email'] . "','" . $contacts[$i]['phone'] . "')";
                        mysqli_query($this->db, $query);
                    }
                }

                // Insert room pricings
                for ($i = 0; $i < count($room_pricings); $i++) {
                    if ($room_pricings[$i]['pricing_type']) {
                        $categoryId = $this->getRoomCategoryId($room_pricings[$i]['room_type']);
                        $query = "INSERT INTO hotel_room_pricing_details 
                                (hotel_id, pricing_type, category_id, capacity,no_of_rooms,price,effective_from,effective_till,added_by) 
                                VALUES 
                                ('$hotel_id','" . $room_pricings[$i]['pricing_type'] . "','$categoryId','" . $room_pricings[$i]['capacity'] . "',
                                '" . $room_pricings[$i]['no_of_rooms'] . "','" . $room_pricings[$i]['price'] . "','" . $room_pricings[$i]['effective_from'] . "'
                                ,'" . $room_pricings[$i]['effective_till'] . "','" . $room_pricings[$i]['auth_id'] . "')";
                        mysqli_query($this->db, $query);
                    }
                }

                $result = array('access_token' => $token_id, 'message' => 'Hotel Added Successfully!', 'Hotel' => $hotel_details);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);

            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

     private function editHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $hotel_id = $this->_request['hotel_id'];
        $hotel_details = $this->_request['hotel_details'];
        $contacts = $hotel_details['contacts'];
        $single_room_price = $hotel_details['single_room_price'];
        $double_room_price = $hotel_details['double_room_price'];

        // sanitize inputs
        $hotel_details['hotel_name'] = mysqli_escape_string($this->db, $hotel_details['hotel_name']);
        $hotel_details['hotel_contact'] = mysqli_escape_string($this->db, $hotel_details['hotel_contact']);
        $hotel_details['hotel_address'] = mysqli_escape_string($this->db, $hotel_details['hotel_address']);
        $hotel_details['beneficiary_name'] = mysqli_escape_string($this->db, $hotel_details['beneficiary_name']);

        try {
            // update main hotel table
            $query = "UPDATE hotels 
                    SET hotel_name = '" . $hotel_details['hotel_name'] . "', 
                        hotel_email = '" . $hotel_details['hotel_email'] . "', 
                        hotel_contact = '" . $hotel_details['hotel_contact'] . "',
                        hotel_address = '" . $hotel_details['hotel_address'] . "',
                        website = '" . $hotel_details['website'] . "',
                        city_id = '" . $hotel_details['city_id'] . "',
                        contact_name = '" . $hotel_details['contact_name'] . "',
                        contact_email = '" . $hotel_details['contact_email'] . "',
                        contact_no = '" . $hotel_details['contact_no'] . "',
                        reception_number = '" . $hotel_details['reception_number'] . "',
                        hotel_google_address = '" . $hotel_details['hotel_google_address'] . "',
                        no_of_rooms = '" . $hotel_details['no_of_rooms'] . "',
                        is_conference_room = '" . $hotel_details['is_conference_room'] . "',
                        seating_capacity = '" . $hotel_details['seating_capacity'] . "',
                        pricing_type = '" . $hotel_details['pricing_type'] . "',
                        is_verified = 0,
                        verified_by = NULL,
                        verified_date = NULL,
                        verified_comment = NULL
                    WHERE id = '$hotel_id'";
            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                // update contacts
                for ($i = 0; $i < count($contacts); $i++) {
                    if ($contacts[$i]['name'] && $contacts[$i]['email'] && $contacts[$i]['phone']) {
                        $name = $contacts[$i]['name'];
                        $email = $contacts[$i]['email'];
                        $phone = $contacts[$i]['phone'];
                        $query = "INSERT INTO hotel_contacts (hotel_id, name, email, phone) 
                                VALUES ('$hotel_id', '$name', '$email', '$phone') 
                                ON DUPLICATE KEY UPDATE name='$name';";
                        mysqli_query($this->db, $query);
                    }
                }

                // update hotel rates
                mysqli_query($this->db, "UPDATE hotel_rates 
                                        SET per_night_price = '$single_room_price' 
                                        WHERE hotel_id = '$hotel_id' AND room_occupancy = 'Single'");
                mysqli_query($this->db, "UPDATE hotel_rates 
                                        SET per_night_price = '$double_room_price' 
                                        WHERE hotel_id = '$hotel_id' AND room_occupancy = 'Double'");

                // success response
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Hotel Edited Successfully!!!',
                    'Hotel' => $hotel_details
                );
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);

            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function deleteHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $hotel_id = $this->_request['hotel_id'];
        try {
            $query = "UPDATE hotels set is_deleted = 1 where id = '$hotel_id'";
            mysqli_query($this->db, $query);
            if (!mysqli_error($this->db)) {
                $result = array('access_token' => $token_id, 'message' => 'Hotel Deleted Successfully!!!');
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getAllRoomTypes()
    {
        $token_id = $this->_request['access_token'];
        //$employee_id = $this->checkEmployee($token_id);
        try {
            $sql = mysqli_query($this->db, "select * from room_types");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'RoomTypes' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function viewHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $hotel_id = $this->_request['hotel_id'];
        try {
            $sql = mysqli_query($this->db, "SELECT h.*,hbe.gst_id,hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.pan_no,hbe.pan_copy,hbe.upi_qr_code,hbe.upi_id,hbe.cancelled_cheque,hbe.is_service_tax_applicable,hbe.service_tax_number,hbe.gst_billing_address,hbe.gst_entity_name,hbe.gst_certificate_copy,hbe.is_gst_tds,hbe.bank_email,c.name as city_name from hotels `h` LEFT JOIN hotel_billing_entities `hbe` ON h.id=hbe.hotel_id LEFT JOIN cities `c` ON h.city_id=c.id where h.id = '$hotel_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT name,email,phone from hotel_contacts where hotel_id = '$hotel_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result2, $rlt2);
                }
                $result['Contacts'] = $result2;
                // need to comment
                $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price from hotel_rates where hotel_id = '$hotel_id'");
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    $room_occupancy = $rlt2['room_occupancy'];
                    if ($room_occupancy == 'Single') {
                        $result['single_room_price'] = $rlt2['per_night_price'];
                    } else {
                        $result['double_room_price'] = $rlt2['per_night_price'];
                    }
                }
                $result3 = array();
                $sql3 = mysqli_query($this->db, "SELECT h.*,hc.category `category_name` from hotel_room_pricing_details `h` INNER JOIN hotel_room_category `hc` ON hc.id=h.category_id where h.hotel_id = '$hotel_id'");
                while ($rlt3 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                    array_push($result3, $rlt3);
                }
                $result['hotel_room_pricing_details'] = $result3;
                $result = array('access_token' => $token_id, 'Hotel' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getAllPortals()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
            $sql = mysqli_query($this->db, "SELECT * from portals WHERE is_hotel='1' order by name");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Portals' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function adminClearHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $accepted_by = $this->_request['accepted_by'];
        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status,
				status=6, accepted_by='$accepted_by', admin_accept_time=now() WHERE id = $invoice_id");
        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    private function adminCommentHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $rejected_by = $this->_request['rejected_by'];
        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=7,
				comment_client='$comment', comment_taxivaxi='', rejected_by='$rejected_by', admin_reject_time=now() WHERE id = $invoice_id");
        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    public function createBillHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_ids = rtrim($this->_request['invoice_ids'], ",");
        $invoice_count = count(explode(',', $invoice_ids));
        $booking_ids = rtrim($this->_request['booking_ids'], ",");
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $query2 = "SELECT b.reference_no, b.admin_id, a.corporate_code, b.billing_entity,i.* FROM hotel_invoice `i` 
        INNER JOIN hotel_bookings `b` on b.invoice_id = i.id 
        INNER JOIN admins `a` ON b.admin_id = a.id
        WHERE i.id IN ($invoice_ids)";
        $sql = mysqli_query($this->db, $query2);
        $basic_value = 0;
        $basic_service_tax = 0;
        $service_tax = 0;
        $service_tax_mgmt_fee = 0;
        $total_tax = 0;
        $sub_total = 0;
        $tax = 0;
        $tds = 0;
        $gst = 0;
        $taxivaxi_charge = 0;
        $taxable_amount = 0;
        $billing_entity = '';
        $admin_id = 0;
        $corporate_code = ''; 
        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
            if ($rlt['bill_id']) {
                $response = array('success' => "0", 'error' => 'One of the invoice is already Billed');
                $this->response($this->json($response), 200);
            }
            if($corporate_code == '')
            {
                $admin_id = $rlt['admin_id'];
                $corporate_code = $rlt['corporate_code'];
            }
            $taxivaxi_charge += $rlt['taxivaxi_charge'];
            $taxable_amount = $rlt['total_ex_tax'];
            $basic_price = $taxable_amount; // + $rlt['extras'];
            $basic_value += $basic_price;
            $gst += $rlt['tax_on_room'] + $rlt['taxivaxi_tax_charge'];
            $total_tax = $gst;
            $sub_total += $rlt['sub_total'];
            $billing_entity = $rlt['billing_entity'];
        }
        $tds = 0.02 * ($basic_value + $taxivaxi_charge);
        $payable_amount = $sub_total - $tds;
        mysqli_query($this->db, "INSERT INTO bills(invoice_ids, booking_ids, bill_amount, bill_type, admin_id, invoice_count, 
        payable_amount, tds, outstanding_amount, billing_entity, total_tax, is_tax_invoice) 
        VALUES ('$invoice_ids', '$booking_ids', '$sub_total', 5, '$admin_id','$invoice_count', '$payable_amount', '$tds', 
        '$payable_amount', '$billing_entity', '$total_tax', 0)");
        $bill_id = (string) mysqli_insert_id($this->db);
        $sql_query = "UPDATE hotel_invoice SET previous_status=status, status=4, bill_id=" . $bill_id . ", is_billed=1 WHERE id IN(" . $invoice_ids . ")";
        $query = mysqli_query($this->db, $sql_query);
        $bill_ref_no = $corporate_code . "BILL" . str_pad($bill_id, 4, "0", STR_PAD_LEFT);
        $sql_query = "UPDATE bills SET bill_reference_no='" . $bill_ref_no . "' WHERE id=" . $bill_id;
        $query = mysqli_query($this->db, $sql_query);
        $success = array('success' => "1", "error" => "", "response" => $result['sub_total'], "bill_id" => $bill_ref_no);
        $this->response($this->json($success), 200);
    }
    public function saveBillPDF()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Request Parameters
        $bill_id = $this->_request['bill_id'];
        $sms_nodes = array();
        try {
            $sql = mysqli_query($this->db, "SELECT b.id, b.reference_no,b.city,b.days,b.booking_date,b.arrival_datetime, b.dep_datetime, b.assigned_hotel, b.assigned_room_type, p.people_name, p.people_contact, u.user_name, u.user_contact, b.checkout_acknowledge_mail,
					i.total_ex_tax, i. tax_on_room, i.total, i.taxivaxi_charge,i.taxivaxi_tax_charge,i.sub_total, i.mgmt_fee_igst_rate, i.mgmt_fee_cgst_rate, i.mgmt_fee_sgst_rate, i.mgmt_fee_igst, i.mgmt_fee_cgst, i.mgmt_fee_sgst,i.cancellation_charge,
					bills.bill_reference_no, bills.created_at `bill_date`, bills.bill_amount, bills.bill_type,
					a.billing_name, a.billing_address_line1,a.billing_address_line2, a.billing_address_line3,a.contact_name, a.contact_no,bills.billing_entity,
					be.entity_name, be.gst_id `entity_gst_id`, be.address_1, be.address_2, be.address_3, be.contact_name, be.contact_no, a.billing_state_id, a.gst_id, b.admin_id,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
					from hotel_bookings `b`
					inner join people_hotel_bookings `pb` on pb.booking_id = b.id
					inner join people `p` on pb.people_id = p.id
					inner join users `u` on b.user_id = u.id
					inner join admins `a` on a.id = b.admin_id
                    left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
					inner join hotel_invoice `i` on i.booking_id = b.id
					inner join bills on i.bill_id = bills.id
					left join billing_entities `be` on be.admin_id = a.id and bills.billing_entity = be.entity_name
					where b.is_invoice = 1 and i.bill_id = '$bill_id' LIMIT 1");
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $days = $rlt['days'];
                $sms_sender_id = $rlt['sms_sender_id'];
                $is_whatsapp_sent = $rlt['is_whatsapp_sent'];
                $is_sms_sent = $rlt['is_sms_sent'];
                $per_day_price = round($rlt['total_ex_tax'] / $days, 2);
                $rlt['per_night_price'] = number_format($per_day_price, 2, '.', ',');
                $gst_id = '';
                if (!$rlt['entity_gst_id']) {
                    $gst_id = $rlt['gst_id'];
                } else {
                    $gst_id = $rlt['entity_gst_id'];
                }
                $gst_code = substr($gst_id, 0, 2);
                $rlt['gst_id'] = $gst_id;
                $room_igst = 0;
                $room_cgst = 0;
                $room_sgst = 0;
                $room_igst_rate = 0;
                $room_cgst_rate = 9;
                $room_sgst_rate = 9;
                /* if($per_day_price >= 1000 && $per_day_price < 2500)
                {
                if($gst_code == '07')
                {
                $room_cgst_rate = 6;
                $room_sgst_rate = 6;
                }
                else
                {
                $room_igst_rate = 12;
                }
                }
                elseif($per_day_price >= 2500 && $per_day_price < 7500)
                {
                if($gst_code == '07')
                {
                $room_cgst_rate = 9;
                $room_sgst_rate = 9;
                }
                else
                {
                $room_igst_rate = 18;
                }
                }
                elseif($per_day_price >= 7500)
                {
                if($gst_code == '07')
                {
                $room_cgst_rate = 14;
                $room_sgst_rate = 14;
                }
                else
                {
                $room_igst_rate = 28;
                }
                } */
                $tax = floatval($rlt['tax_on_room']);
                $taxivaxi_charge = floatval($rlt['taxivaxi_charge']);
                $taxivaxi_tax_charge = floatval($rlt['taxivaxi_tax_charge']);
                $rlt['is_room_price_taxable'] = 1;
                if ($tax == 0) {
                    $rlt['is_room_price_taxable'] = 0;
                }
                if ($gst_code == '07') { //Delhi
                    $cgst = number_format($tax / 2, 2, '.', ',');
                    $sgst = number_format($tax / 2, 2, '.', ',');
                    $room_cgst_rate = number_format($room_cgst_rate, 2, '.', ',');
                    $room_sgst_rate = number_format($room_sgst_rate, 2, '.', ',');
                    if ($tax > 0) {
                        $rlt['gst_html'] = '<tr><th align="left">CGST [' . $room_cgst_rate . '%]</th><td>' . $cgst . '</td></tr><tr><th align="left">SGST [' . $room_sgst_rate . '%]</th><td>' . $sgst . '</td></tr><tr>
							<th align="left">IGST</th><td>NA</td></tr>';
                    }
                    if ($taxivaxi_charge > 0) {
                        $taxivaxi_charge = number_format($taxivaxi_charge, 2, '.', ',');
                        $mgmt_fee_cgst = number_format($taxivaxi_tax_charge / 2, 2, '.', ',');
                        $mgmt_fee_sgst = number_format($taxivaxi_tax_charge / 2, 2, '.', ',');
                        $rlt['gst_html'] .= '<tr><th>Booking Fee: </th><td>' . $taxivaxi_charge . '</td></tr><tr><th align="left">CGST [9.00%]</th><td>' . $mgmt_fee_cgst . '</td></tr><tr><th align="left">SGST [9.00%]</th><td>' . $mgmt_fee_sgst . '</td></tr><tr>
								<th align="left">IGST</th><td>NA</td></tr>';
                    }
                } else {
                    $igst = number_format($tax, 2, '.', ',');
                    $room_igst_rate = number_format($room_igst_rate, 2, '.', ',');
                    if ($tax > 0) {
                        $rlt['gst_html'] = '<tr><th align="left">CGST</th><td>NA</td></tr><tr><th align="left">SGST</th><td>NA</td></tr><tr><th align="left">IGST [' . $room_igst_rate . '%]</th><td>' . $igst . '</td></tr>';
                    }
                }
                $rlt['mgmt_fee_html'] = '';
                if ($taxivaxi_charge > 0) {
                    $rlt['mgmt_fee_html'] = '<tr><th align="left">Management Fee</th><td>' . number_format($taxivaxi_charge, 2) . ' (Taxable)</td></tr><tr>
							<th align="left">IGST [18%]</th><td>' . number_format($taxivaxi_tax_charge, 2) . '</td></tr>';
                }
                //Billing Address
                $billing_address = '';
                if ($rlt['address_1']) {
                    $billing_address = $rlt['address_1'] . "<br>" . $rlt['address_2'] . "<br>" . $rlt['address_3'];
                } else {
                    $billing_address = $rlt['billing_address_line1'] . "<br>" . $rlt['billing_address_line2'] . "<br>" . $rlt['billing_address_line3'];
                }
                $rlt['billing_address'] = $billing_address;
                if (!$rlt['billing_entity']) {
                    $rlt['billing_entity'] = $rlt['billing_name'];
                }
                $ref_no = $rlt['bill_reference_no'];
                /*if ($cancellation_charge != 0) {
                    $rlt['total'] = $cancellation_charge;
                }*/
                if ($sms_sender_id == 'COTRAV'){
                    $html = $this->createCotravBillHTML($rlt);
                }else{
                    $html = $this->createBillHTML($rlt);
                }
                $filename = $this->createBillPDF($rlt, $html);
                sleep(2); //Wait for 2 seconds to save the file.
                $result = array('access_token' => $token_id, 'bill_file' => $filename, 'bill_reference_no' => $ref_no);
                $success = array('success' => "1", 'message' => "", 'error' => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'Problem in Generating Hotel Bill PDF');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getCityId($city_name)
    {
        $sql = mysqli_query($this->db, "SELECT id FROM cities WHERE name = '$city_name' LIMIT 1");
        if (mysqli_num_rows($sql) > 0) {
            $res = mysqli_fetch_array($sql);
            $city_id = $res['id'];
            return $city_id;
        }
        return 0;
    }
    public function checkAdmin($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select al.admin_id,al.id `admin_login_id` from admins_access_tokens `at` inner join admin_logins `al` on al.id = at.admin_id where at.access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $admin = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $admin_id = $admin['admin_id'];
                //return $admin_id;
                return $admin;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    public function checkEmployee($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select user_id from users_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['user_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    public function checkAuthone($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT
					subgroup_authenticater_id from subgroup_authenticater_acess_tokens
 					where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['subgroup_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    public function checkAuthtwo($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select group_authenticater_id from group_authenticater_access_tokens
 where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['group_authenticater_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    public function checkTaxivaxiAdmin($token_id)
    {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }
        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "select taxivaxi_admin_id from taxivaxi_admins_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $user = mysqli_fetch_array($sql);
                $user_id = $user['taxivaxi_admin_id'];
                return $user_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    public function save_image($base64_string, $image_ext, $folder_name, $image_name = null)
    {
        $output_path = getcwd();
        $pos = strrpos($output_path, "/api");
        $output_path = substr($output_path, 0, $pos + 1);
        if ($image_name) {
            $img_name = $image_name . "." . $image_ext;
        } else {
            $img_name = time() . "." . $image_ext;
        }
        $output_path = "/home/taxivaxiin/public_html/business/images/" . $folder_name . "/" . $img_name;
        //$output_path .= "images/".$folder_name."/".$img_name;
        $output = base64_to_image($base64_string, $output_path);
        return $img_name; //return image name to save in database
    }
    private function getAllCodes()
    {
        $token_id = $this->_request['access_token'];
        //$employee_id = $this->checkEmployee($token_id);
        $admin_id = $this->_request['admin_id'];
        try {
            $sql = mysqli_query($this->db, "select id,code,name from assessment_codes where admin_id='$admin_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $rlt['name'] = clean($rlt['name']);
                    array_push($result, $rlt);
                }
                $result2 = array('access_token' => $token_id, 'AssCodes' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result2);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function taxivaxiAdminCommentHotelInvoice()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = intval($this->_request['invoice_id']);
        $comment = $this->_request['comment'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $query = mysqli_query($this->db, "UPDATE hotel_invoice SET previous_status=status, status=1, comment_taxivaxi='$comment' WHERE id = $invoice_id");
        $success = array('success' => "1", "error" => "", "response" => "Success");
        $this->response($this->json($success), 200);
    }
    private function addInternalComment()
    { //Comment for TaxiVaxi Users
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $comment = mysqli_escape_string($this->db, $this->_request['comment']);
        mysqli_query($this->db, "INSERT INTO taxivaxi_hotel_booking_comments (taxivaxi_user_id,booking_id,comment) VALUES ('$taxivaxi_user_id','$booking_id','$comment')");
        $comment_id = mysqli_insert_id($this->db);
        if (!$comment_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $this->sendSuccessResponse('response', array(), "Comment Added Successfully", $access_token);
        }
    }
    private function addExternalComment()
    { //Comment for Corporate Admin
        $access_token = $this->_request['access_token'];
        $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $comment = mysqli_escape_string($this->db, $this->_request['comment']);
        mysqli_query($this->db, "INSERT INTO hotel_comments_for_admin (taxivaxi_user_id,booking_id,comment) VALUES ('$taxivaxi_user_id','$booking_id','$comment')");
        $comment_id = mysqli_insert_id($this->db);
        if (!$comment_id) {
            $this->sendErrorResponse(mysqli_error($this->db));
        } else {
            $this->sendSuccessResponse('response', array(), "Comment Added Successfully", $access_token);
        }
    }
    private function getHotelInvoicesSumAmountByType()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        if (empty($type)) {
            $type = 0;
        }
        $query = "select SUM(vendor_room_nights) as 'inv_vendor_room_nights',SUM(paid_by_taxivaxi) as 'inv_total_room_price',SUM(tax_on_room) as 'inv_total_roomtax',SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' from hotel_invoice `i` where i.status ='$type'";
        if($type == '100')
        {
            $query = "select SUM(vendor_room_nights) as 'inv_vendor_room_nights',SUM(paid_by_taxivaxi) as 'inv_total_room_price',SUM(tax_on_room) as 'inv_total_roomtax',SUM(sub_total) as 'inv_total_sub', SUM(taxivaxi_tax_charge) as 'inv_total_gst' , SUM(taxivaxi_charge) as 'inv_total_mgmt' from hotel_invoice `i` where i.status IN (1,2,3,6,7)";
        }
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'sum_amount' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function addHotelBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $status_booking_id = $this->_request['status_booking_id'];
        $booking_status = $this->_request['booking_status'];
        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,status_date) VALUES ('$booking_status','$status_booking_id','$admin_id',NOW())");
        $booking_status_id = mysqli_insert_id($this->db);
        if (!$booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db),
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array(
                'success' => "1",
                'error' => 'Status Added Successfully',
            );
            $this->response($this->json($response), 200);
        }
    }
    private function addHotelBookingAssignTo()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $booking_status = $this->_request['booking_status'];
        $agent_id = $this->_request['agent_id'];
        mysqli_query($this->db, "INSERT INTO hotel_booking_tracking_status (tracking_status,booking_id,user_id,assigned_by,assigned_to,status_date) VALUES ('$booking_status','$booking_id','$admin_id','$admin_id','$agent_id',NOW())");
        $booking_status_id = mysqli_insert_id($this->db);
        if ($agent_id) {
            mysqli_query($this->db, "UPDATE hotel_bookings set assigned_by = '$admin_id', assigned_to = '$agent_id'where id = '$booking_id'");
        }
        if (!$booking_status_id) {
            $response = array(
                'success' => "0",
                'error' => mysqli_error($this->db),
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array(
                'success' => "1",
                'error' => 'Status Added Successfully',
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getHotelBookingTrackingStatus()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        if (empty($type)) {
            $type = 0;
        }
        $query = "select tbts.*,ta.username from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id order by tbts.created desc";
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Trackings' => $result,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found',
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getHotelBookingTrackingStatusByID()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        if (empty($type)) {
            $type = 0;
        }
        $query = "select tbts.*,ta.username,tb.username `assign_by_name`,tc.username `assign_to_name` from hotel_booking_tracking_status tbts left join taxivaxi_admins `ta` ON tbts.user_id = ta.id
        left join taxivaxi_admins `tb` ON tbts.assigned_by = tb.id
        left join taxivaxi_admins `tc` ON tbts.assigned_to = tc.id
        where tbts.booking_id = '$booking_id'";
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Trackings' => $result,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => $query,
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function editHotelBookingPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $id = $this->_request['id'];
        $requested_amount = $this->_request['requested_amount'];
        $requested_account_no = $this->_request['requested_account_no'];
        $requested_date_of_payment = $this->_request['requested_date_of_payment'];
        $agent_id = $this->_request['agent_id'];
        $amount_paid = $this->_request['amount_paid'];
        $payment_date = $this->_request['payment_date'];
        $response_comment = $this->_request['response_comment'];
        $request_comment = $this->_request['request_comment'];
        $payment_link = $this->_request['payment_link'];
        $upi_qr_code = $this->_request['upi_qr_code'];
        try {
            mysqli_query($this->db, "UPDATE hotel_payment_requests set requested_amount = '" . $requested_amount . "', requested_account_no = '" . $requested_account_no . "', requested_date_of_payment='" . $requested_date_of_payment . "', request_taxivaxi_user_id='" . $agent_id . "', amount_paid='" . $amount_paid . "', payment_date='" . $payment_date . "',response_comment='" . $response_comment . "', request_comment='" . $request_comment . "',     payment_link = '" . $payment_link . "',
                upi_qr_code = '" . $upi_qr_code . "' where id = '$id'");
            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Edit Request',NOW(),'Edit Payment Request','$admin_id')");
            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
            $response = array('success' => "1", 'error' => '', 'Data' => 'Request Updated Success');
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function updatePaymentVoucherSlip()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $payment_voucher_id = $this->_request['payment_voucher_id'];
        $document = $this->_request['document'];
        try {
            $query = "UPDATE hotel_payment_requests SET voucher='" . $document . "' WHERE id='" . $payment_voucher_id . "'";
            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_voucher_id','Voucher Update',NOW(),'Payment Voucher Update','$auth_id')");
            mysqli_query($this->db, $query);
            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Voucher Updated Successfully!',
                    'Matrix_id' => $operator_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function spocExtenHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkEmployee($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $arrival_datetime = $this->_request['arrival_datetime'];
        $dep_datetime = $this->_request['dep_datetime'];
        $admin_id = $this->_request['admin_id'];
        $send_email = '1';
        $send_sms = '1';
        $sms_nodes = array();
        try {
            $days = $this->calculateRoomDays($arrival_datetime, $dep_datetime);
            if ($days > 15 && $admin_id == '1') {
                $response = array('success' => "0", 'error' => 'You cannot raise request for more than 15 Nights.');
                $this->response($this->json($response), 200);
            }
            $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");
            $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);
            $has_auth_level = $rlt_auth_check['has_auth_level'];
            $booking_ststus = 1;
            if ($has_auth_level == '1') {
                $booking_ststus = 0;
            }
            $sql = mysqli_query($this->db, "SELECT a.corporate_code, b.reference_no, b.admin_id from hotel_bookings `b` INNER JOIN admins `a` ON b.admin_id = a.id where b.id = '$booking_id' LIMIT 1");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $corporate_code = $rlt['corporate_code'];
            $reference_no = $rlt['reference_no'];
            $admin_id = $rlt['admin_id'];
            $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
            $reason_booking = "Extension of $reference_no";
            $query = "INSERT into hotel_bookings (room_type, room_type_2,from_city,city,city_id,
                            booking_date,arrival_datetime, dep_datetime, arrival_details, preferred_hotel,preferred_hotel_address, days, tr_no, contact_1, daily_breakfast,created, modified,user_id,admin_id,group_id, subgroup_id, reason_booking, no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,status,status_auth1, status_auth2,auth_accept_time,assessment_city, billing_entity, is_tba_booking, is_offline, taxivaxi_user_id, booking_email, zone_name, is_extension)
                            SELECT room_type, room_type_2,from_city,city,city_id,
                            booking_date,'$arrival_datetime', '$dep_datetime', arrival_details, preferred_hotel,preferred_hotel_address, '$days', tr_no, contact_1, daily_breakfast,now(), now(),user_id,admin_id,group_id, subgroup_id, '$reason_booking', no_of_seats, nearby_location, ass_code, room_occupancy, extra_bed,'Booking Requested',$booking_ststus, 0,now(),assessment_city, billing_entity, is_tba_booking, 0, '$taxivaxi_admin_id', booking_email, zone_name, 1 FROM hotel_bookings WHERE id = '$booking_id'";
            mysqli_query($this->db, $query);
            if (!mysqli_error($this->db)) {
                $new_booking_id = mysqli_insert_id($this->db);
                $reference_no = "TV" . $corporate_code . "HTL" . $new_booking_id;
                $query = "UPDATE hotel_bookings set reference_no = '$reference_no' where id = '$new_booking_id'";
                mysqli_query($this->db, $query);
                $query = "SELECT people_id from people_hotel_bookings WHERE booking_id = '$booking_id'";
                $sql_p = mysqli_query($this->db, $query);
                while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                    $people_id = $rlt_p['people_id'];
                    mysqli_query($this->db, "INSERT INTO people_hotel_bookings(booking_id, people_id) VALUES ('$new_booking_id', '$people_id')");
                }
                $passenger_name_contact_no = '';
                $sql= mysqli_query($this->db, "SELECT p.people_name, p.people_contact FROM people_hotel_bookings `pb` INNER JOIN people `p` ON pb.people_id = p.id WHERE pb.booking_id = '$booking_id'");
                if(mysqli_num_rows($sql) > 0)
                {
                    while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                    {
                        $passenger_name_contact_no .= $rlt['people_name']. " (".$rlt['people_contact'].")<br>";
                    }
                    $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");
                    mysqli_query($this->db, "UPDATE hotel_bookings set passenger_details = '$passenger_name_contact_no' where id = '$new_booking_id'");
                }
                $sql = mysqli_query($this->db, "select b.*,rt.name `room_type_name`,u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
				from hotel_bookings `b`
				left join room_types `rt` on b.room_type = rt.id
				INNER join users `u` on b.user_id = u.id
				INNER join `groups` `g` on b.group_id = g.id
				INNER join group_authenticater `ga` on ga.id = g.authenticater_id
				INNER join subgroups `sg` on b.subgroup_id = sg.id
				INNER join subgroup_authenticater `sga` on sga.id = sg.authenticater_id
                INNER join admins `a` on a.id = b.admin_id
                inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
				where b.id = '$booking_id'");
                $booking_details = array();
                if (mysqli_num_rows($sql) > 0) {
                    $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                    $oes = array();
                    $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");
                    while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $oes[] = $rlt2;
                    }
                } else {
                    $response = array('success' => "0", 'error' => "Booking Not Added");
                    $this->response($this->json($response), 200);
                }
                $booking_details['booking_id'] = $booking_details['reference_no'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
                $ref_no = $booking_details['reference_no'];
                $checkin_date = date('d M Y H:i', strtotime($booking_details['arrival_datetime']));
                //Communication to Spoc
                if ($send_email == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $mail_body = hotelBookingCreatedToSPOC($booking_details, $oes);
                         $this->sendAsyncEmail("sendEmail",$booking_details['email'], "$ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co","","","");
                    }else if ($sms_sender_id == 'COTRAV'){
                        $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                        $mail_body = cthotelBookingCreatedToSPOC($booking_details, $oes,$email_content_details);
                        if(empty($email_content_details['cc_emails']))
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                    }
                }
                //Email to Employee
                $sms_oe = '';
                foreach ($oes as $oe) {
                    if ($send_email == '1') 
                    {
                            if ($sms_sender_id == 'TXIVXI'){
                                $mail_body = hotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);
                                if($oe['people_email'] != $booking_details['email'])
                                 $this->sendAsyncEmail("sendEmail",$oe['people_email'], "$ref_no | New Hotel Booking", $mail_body,"", "hotel@cotrav.co","","","");
                            }else if ($sms_sender_id == 'COTRAV'){
                                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                                $mail_body = cthotelBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                                if(empty($email_content_details['cc_emails'])){
                                    if($oe['people_email'] != $booking_details['email'])
                                        $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }else{
                                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$oe['people_email'], "$ref_no | New Hotel Booking", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                                }
                            }
                    }
                    //sms to employee
                    if ($send_sms == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $template_name = "Hotel Booking Created"; 
                            $placeholders = [
                                'name' => $oe['people_name'],
                                'reference_no' => $booking_details['reference_no'],
                                'area' => $booking_details['city'],
                                'checkedin_date' => $checkin_date,
                                'room_type' => $booking_details['room_type_name'],
                                'room_occupancy' => $booking_details['room_occupancy'],
                                'number' => $taxivaxi_support_numbers
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $oe['people_contact'],
                                'placeholders' => $placeholders
                            ];
                        }
                        // else if ($sms_sender_id == 'COTRAV'){
                        //     $template_name = "booking_received"; 
                        //     $placeholders = [
                        //         'name' => $oe['people_name'],
                        //         'reference_no' => $booking_details['reference_no'],
                        //     ];
                        //     $sms_nodes[] = [
                        //         'template_name' => $template_name,
                        //         'contact_no' => $oe['people_contact'],
                        //         'placeholders' => $placeholders
                        //     ];
                        // }
                        // $sms_oe = "Dear " . $oe['people_name'] . ",\n\nYour Hotel Booking is created and sent for approval.\n\nID: " . $booking_details['reference_no'] . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $checkin_date . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                        // sendESMS($oe['people_contact'], $sms_oe);
                    }
                }
                //Communication to Approvers
                $sms_approver = '';
                if ($has_auth_level == '1') {
                    if ($send_email == '1') {
                        if ($sms_sender_id == 'TXIVXI'){
                            $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$booking_details['approver2_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,"", "hotel@cotrav.co","","","");
                            $mail_body = hotelBookingCreatedToApprover($booking_details, $oes);
                            $this->sendAsyncEmail("sendEmail",$booking_details['approver1_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,"", "hotel@cotrav.co","","","");
                        }else if ($sms_sender_id == 'COTRAV'){
                            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                            $mail_body = cthotelBookingCreatedToApprover($booking_details, $oes,$email_content_details);
                            $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver2_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                            if($booking_details['approver2_email'] != $booking_details['approver1_email'])
                                $mail_body = cthotelBookingCreatedToApprover($booking_details, $oes,$email_content_details);
                                $this->sendAsyncEmail("sendCotravCustomizeEmail",$booking_details['approver1_email'], "$ref_no | Hotel Booking Need Approval", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails'],"","");
                        }
                    }
                    // foreach ($oes as $oe) {
                    //     if ($sms_sender_id == 'COTRAV'){
                    //         $template_name = "booking_pending_for_approval"; 
                    //         $placeholders = [
                    //             'name' => $oe['people_name'],
                    //             'reference_no' => $booking_details['reference_no'],
                    //         ];
                    //         $sms_nodes[] = [
                    //             'template_name' => $template_name,
                    //             'contact_no' => $oe['people_contact'],
                    //             'placeholders' => $placeholders
                    //         ];
                    //     }
                    // }
                    if ($send_sms == '1') {
                        // if ($sms_sender_id == 'COTRAV'){
                        //     $template_name = "booking_pending_for_approval"; 
                        //     $placeholders = [
                        //         'name' => $booking_details['user_name'],
                        //         'reference_no' => $booking_details['reference_no'],
                        //     ];
                        //     $sms_nodes[] = [
                        //         'template_name' => $template_name,
                        //         'contact_no' => $booking_details['user_contact'],
                        //         'placeholders' => $placeholders
                        //     ];
                        // } 
                        if ($sms_sender_id == 'TXIVXI'){
                            $template_name = "Hotel Booking For Approval"; 
                            $placeholders = [
                                'name' => $booking_details['approver2_name'],
                                'user_name' => $booking_details['user_name'],
                                'reference_no' => $ref_no,
                                'area_type' => $booking_details['city'],
                                'area_name' => '',
                                'checkedin_date' => $checkin_date,
                                'room_type' => $booking_details['room_type_name'],
                                'room_occupancy' => $booking_details['room_occupancy'],
                                'number' => $taxivaxi_support_numbers
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $booking_details['approver2_contact'],
                                'placeholders' => $placeholders
                            ];
                        }else if ($sms_sender_id == 'COTRAV'){
                            $template_name = "booking_to_be_approved"; 
                            $placeholders = [
                                'name' => $booking_details['approver2_name'],
                                'reference_no' => $ref_no,
                            ];
                            $sms_nodes[] = [
                                'template_name' => $template_name,
                                'contact_no' => $booking_details['approver2_contact'],
                                'placeholders' => $placeholders
                            ];
                        }
                        // $sms_approver = "Dear " . $booking_details['approver2_name'] . ",\n\nWe have got a hotel booking from " . $booking_details['user_name'] . ". Please make the appropriate action.\n\nID: " . $ref_no . "\nArea: " . $booking_details['city'] . "\nCheck-In Date: " . $checkin_date . "\nRoom Type: " . $booking_details['room_type_name'] . "\nRoom Occupancy: " . $booking_details['room_occupancy'] . "\n\nPlease call at " . $taxivaxi_support_numbers . " for any query.\n\nRgrds,\nTaxiVaxi.";
                    }
                }
                //sms to approver 2
                //sms to spoc
                if ($send_sms == '1') {
                    if ($sms_sender_id == 'TXIVXI'){
                        $template_name = "Hotel Booking Created"; 
                        $placeholders = [
                            'name' => $booking_details['user_name'],
                            'reference_no' => $booking_details['reference_no'],
                            'area' => $booking_details['city'],
                            'checkedin_date' => $checkin_date,
                            'room_type' => $booking_details['room_type_name'],
                            'room_occupancy' => $booking_details['room_occupancy'],
                            'number' => $taxivaxi_support_numbers
                        ];
                        $sms_nodes[] = [
                            'template_name' => $template_name,
                            'contact_no' => $booking_details['user_contact'],
                            'placeholders' => $placeholders
                        ];
                    } 
                    // else if ($sms_sender_id == 'COTRAV'){
                    //     if ($has_auth_level == '0') {
                    //         $template_name = "booking_received"; 
                    //         $placeholders = [
                    //             'name' => $booking_details['user_name'],
                    //             'reference_no' => $booking_details['reference_no'],
                    //         ];
                    //         $sms_nodes[] = [
                    //             'template_name' => $template_name,
                    //             'contact_no' => $booking_details['user_contact'],
                    //             'placeholders' => $placeholders
                    //         ];
                    //     }
                    // }  
                }
                if($is_sms_sent){
                    newsmstemplatefunction($sms_nodes,$sms_sender_id);
                }
                $message = "Booking Extended Successfully - $reference_no";
                $result = array('access_token' => $token_id, 'message' => $message);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
	private function allPendingPaymentBookings()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $show_only_rm_bookings = 0;
        /*if($auth_id != '6' && $auth_id != '8' && $auth_id != '46')
        {
            $show_only_rm_bookings = 1;
        }*/
        
        try {
            if ($type == '1') { // 3 Days or Less than 3 days
                $query = "SELECT 
                    hb.*, a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, hbe.beneficiary_name, hbe.upi_qr_code, 
                    hbe.beneficiary_account_no, hbe.bank_name, hbe.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, 
                    hi.is_vendor_gst_applicable, u.user_name, u.user_contact, hi.is_vender_gst_verified, h.hotel_name,   
                    hi.vendor_gst_verified_remark
                FROM hotel_bookings hb
                INNER JOIN users u 
                    ON hb.user_id = u.id
                LEFT JOIN taxivaxi_admins `tb` ON FIND_IN_SET(tb.id, u.hotel_rm_ids)
                LEFT JOIN hotel_invoice hi 
                    ON hb.id = hi.booking_id
                LEFT JOIN (
                    SELECT hotel_id, beneficiary_name, upi_qr_code, beneficiary_account_no,
                        bank_name, ifsc_code
                    FROM (
                        SELECT hbe.*,
                            ROW_NUMBER() OVER (
                                PARTITION BY hotel_id
                                ORDER BY 
                                    CASE WHEN is_approved = 1 THEN id ELSE 0 END DESC,
                                    id DESC
                            ) AS rn
                        FROM hotel_billing_entities hbe
                    ) t
                    WHERE rn = 1 AND is_approved = 1
                ) hbe 
                    ON hb.hotel_id = hbe.hotel_id
                LEFT JOIN admins a 
                    ON hb.admin_id = a.id
                LEFT JOIN hotels h               
                    ON hb.hotel_id = h.id
                WHERE "; 

                if($show_only_rm_bookings == 1) 
                    $query.= "tb.id = '$auth_id' AND ";

                $query.= "hb.is_payment_complete = 0
                AND hb.dep_datetime BETWEEN (CURDATE() - INTERVAL 8 DAY) AND (CURDATE() + INTERVAL 4 DAY)
                AND hb.status_auth_taxivaxi = 3
                GROUP BY hb.id 
                ORDER BY hb.dep_datetime;";
            } 
            else if ($type == '2') { //More than 3 Days
                $query = "SELECT 
                    hb.*,
                    a.corporate_name,
                    hi.total_ex_tax,
                    hi.paid_by_taxivaxi,
                    hbe.beneficiary_name,
                    hbe.upi_qr_code,
                    hbe.beneficiary_account_no,
                    hbe.bank_name,
                    hbe.ifsc_code,
                    hi.vendor_room_nights,
                    hi.vendor_amount_paid,
                    hi.is_vendor_gst_applicable,
                    u.user_name,
                    u.user_contact,
                    hi.is_vender_gst_verified,
                    hi.vendor_gst_verified_remark
                FROM hotel_bookings hb
                INNER JOIN users u ON hb.user_id = u.id
                LEFT JOIN taxivaxi_admins `tb` ON FIND_IN_SET(tb.id, u.hotel_rm_ids)
                LEFT JOIN hotel_invoice hi ON hb.id = hi.booking_id
                LEFT JOIN (
                    SELECT hotel_id, beneficiary_name, upi_qr_code, beneficiary_account_no,
                        bank_name, ifsc_code
                    FROM (
                        SELECT hbe.*,
                            ROW_NUMBER() OVER (
                                PARTITION BY hotel_id
                                ORDER BY 
                                    CASE WHEN is_approved = 1 THEN id ELSE 0 END DESC,
                                    id DESC
                            ) AS rn
                        FROM hotel_billing_entities hbe
                    ) t
                    WHERE rn = 1 AND is_approved = 1
                ) hbe ON hb.hotel_id = hbe.hotel_id
                LEFT JOIN admins a ON hb.admin_id = a.id
                WHERE "; 
                if($show_only_rm_bookings == 1) 
                    $query.= "tb.id = '$auth_id' AND ";

                $query.= "hb.is_payment_complete = 0
              
                AND hb.dep_datetime > (CURDATE() + INTERVAL 4 DAY)
                AND hb.status_auth_taxivaxi = 3
                GROUP BY hb.id 
                ORDER BY hb.dep_datetime
                LIMIT 1000;";
            } 
            else if ($type == '4') { //Payments Raised | Pending Budget Approval
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    WHERE r.payment_status IN (1,2)  and hb.is_payment_complete = '0' AND r.is_budget_approved != 3 AND r.requested_amount > 0 and hb.status_auth_taxivaxi = 3 AND r.is_deleted = 0 group by r.id order by hb.dep_datetime";
            } else if ($type == '5') { //Pending Account Verification
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    WHERE r.payment_status = 3  and hb.is_payment_complete = '0' AND r.is_deleted = 0 AND r.requested_amount > 0
                    and hb.status_auth_taxivaxi = 3 order by hb.dep_datetime";
            } 
            else if ($type == '6') { //Verification Done/Pending Paymnet
                $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,r.accept_request,r.accepted_by,r.accepted_date,ta.username
                ,al.action_date AS approved_action_date,al.username AS approved_action_by,hbe.pan_no,hbe.pan_copy,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join taxivaxi_admins `ta` on r.accepted_by = ta.id
                     left join hotel_billing_entities `hbe` 
                        ON h.id = hbe.hotel_id
                    AND hbe.is_deleted = 0 
                    AND hbe.is_verified = 1
                    AND hbe.id = (
                            SELECT MAX(id) 
                            FROM hotel_billing_entities 
                            WHERE hotel_id = h.id 
                            AND is_verified = 1 
                            AND is_deleted = 0
                        )
                    LEFT JOIN (
                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username
                        FROM hotel_payment_request_action_logs hpral
                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id
                        WHERE hpral.action = 'Approved Payment'
                        GROUP BY hpral.request_id
                    ) AS al ON al.request_id = r.id
                    WHERE r.payment_status IN (3,4) and r.accept_request = 0 and r.reject_request = 0 AND r.requested_amount > 0  and hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = 0
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";
            } else if ($type == '21') { //Bounce Paymnet
                $query = "SELECT hpbr.id as bounce_id,hpbr.amount as bounce_amount,hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    left join hotel_payment_bounce_requests `hpbr` on hpbr.payment_request_id = r.id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id
                    WHERE r.payment_status = 5  AND (hb.is_payment_complete = '1' OR hb.is_payment_complete = '0') AND r.is_request_bounce = 1 AND r.is_deleted = 0
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";
                    // and hb.dep_datetime between CURDATE() AND (CURDATE() + INTERVAL 7 DAY)
            } 
            else if ($type == '20') { //Verification Done/Pending Paymnet
                $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,r.accept_request,r.accepted_by,r.accepted_date,ta.username
                ,al.action_date AS approved_action_date,al.username AS approved_action_by,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join taxivaxi_admins `ta` on r.accepted_by = ta.id
                    LEFT JOIN (
                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username
                        FROM hotel_payment_request_action_logs hpral
                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id
                        WHERE hpral.action = 'Approved Payment'
                        GROUP BY hpral.request_id
                    ) AS al ON al.request_id = r.id
                    WHERE r.payment_status IN (3,4) and r.accept_request = 1  and hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.requested_amount > 0 AND r.is_deleted = 0
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";
            } 
            else if ($type == '22') { //Verification Done/Pending Paymnet



                $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,r.accept_request,r.accepted_by,r.accepted_date,ta.username

                ,al.action_date AS approved_action_date,al.username AS approved_action_by,r.tds_amount



                    FROM hotel_payment_requests `r`



                    left join hotel_bookings `hb` on hb.id = r.booking_id



                    inner join users `u` ON hb.user_id = u.id



                    left join hotel_invoice `hi` on hb.id=hi.booking_id



                    left join hotels `h` on hb.hotel_id = h.id



                    left join admins `a` on hb.admin_id = a.id

                    

                    left join taxivaxi_admins `ta` on r.accepted_by = ta.id

                    

                    LEFT JOIN (

                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username

                        FROM hotel_payment_request_action_logs hpral

                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id

                        WHERE hpral.action = 'Approved Payment'

                        GROUP BY hpral.request_id

                    ) AS al ON al.request_id = r.id



                    WHERE r.payment_status IN (3,4) and r.reject_request = 1  and hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = 0



                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";



            } 
            else if ($type == '7') { //Payment Partially Completed
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id
                    WHERE r.payment_status = 5  AND hb.is_payment_complete = '0' AND r.is_request_bounce = 0 AND r.is_deleted = 0
                    and (r.payment_date between (CURDATE() - INTERVAL 10 DAY) AND CURDATE())
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";
            } else if ($type == '8') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_status,
                    MAX(hpr.payment_date) AS last_payment_date
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    WHERE hi.is_vendor_gst_applicable = 1 AND (hi.is_vendor_gst_paid = 0 OR hi.is_vender_gst_verified = 2)
                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 2 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 2 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime 
                    LIMIT 1000";
            } 
            else if ($type == '9') {
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_status,
                    MAX(hpr.payment_date) AS last_payment_date
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 1
                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime 
                    LIMIT 1000";
            } 
            else if ($type == '10') { //Payment Fully Completed
                $query = "SELECT hb.*, a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,r.requested_bank_name,r.requested_beneficiary_name,r.requested_ifsc_code,ta.username as payment_done_by, SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised`,r.tds_amount
                    FROM hotel_payment_requests `r`
                    INNER JOIN hotel_bookings `hb` on hb.id = r.booking_id
                    INNER JOIN users `u` ON hb.user_id = u.id
                    INNER JOIN hotel_invoice `hi` on hb.id = hi.booking_id
                    INNER JOIN hotels `h` on hb.hotel_id = h.id
                    INNER JOIN admins `a` on hb.admin_id = a.id
                    left join taxivaxi_admins `ta` on r.response_taxivaxi_user_id = ta.id
                    WHERE hb.is_payment_complete = '1' AND r.is_request_bounce = 0 AND r.is_deleted = 0
                    and (r.payment_date between (CURDATE() - INTERVAL 10 DAY) AND CURDATE())
                    and hb.status_auth_taxivaxi = 3 group by r.id order by r.payment_date ASC";
            }
            else if ($type == '11') { //verify
                $query = "SELECT hb.*,a.corporate_name, hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, hi.vendor_room_nights
                    ,hi.taxivaxi_gst_code,hi.vendor_gst_code,hi.vendor_gst_rate,hi.vendor_gst_paid,hi.is_vendor_gst_paid,hi.vendor_gst_bill_voucher, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
                    IFNULL(SUM(hpr.amount_paid), 0) AS total_payment_request,s.name as state_name,
                    CASE 
                        WHEN IFNULL(SUM(hpr.amount_paid), 0) >= (hi.paid_by_taxivaxi * 0.8) THEN '80% or Greater'
                        ELSE 'Less than 80%'
                    END AS payment_status,
                    MAX(hpr.payment_date) AS last_payment_date
                    FROM hotel_bookings `hb`
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                    left join states `s` on hi.vendor_state_id = s.id
                    LEFT JOIN hotel_payment_requests hpr ON hb.id = hpr.booking_id
                    WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hi.is_vender_gst_verified = 0
                    and hb.status_auth_taxivaxi = 3 and YEAR(hb.arrival_datetime) >= YEAR(CURRENT_DATE - INTERVAL 1 MONTH) AND MONTH(hb.arrival_datetime) >= MONTH(CURRENT_DATE - INTERVAL 1 MONTH) AND hb.dep_datetime < CURRENT_TIMESTAMP 
                    GROUP BY hb.id 
                    HAVING 
                        SUM(hpr.amount_paid) >= (hi.paid_by_taxivaxi * 0.8)
                        OR hb.is_prepaid_booking = 1
                    ORDER BY hb.dep_datetime 
                    LIMIT 1000";
            }
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $is_prepaid_booking = $rlt['is_prepaid_booking'];
                    $booking_id = $rlt['id'];
                    // if ($is_prepaid_booking) {
                    //     $rlt['amount_paid'] = 'NA';
                    // } 
                    // else 
                    // {
                        if($type != '10')
                        {
                                $sql2 = mysqli_query($this->db, "SELECT SUM(amount_paid) `amount_paid`, SUM(requested_amount) `total_amount_raised` FROM hotel_payment_requests WHERE booking_id='$booking_id' AND is_budget_approved != 3");
                            $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                            if ($payment_details['amount_paid']) {
                                $rlt['amount_paid'] = $payment_details['amount_paid'];
                            } else {
                                $rlt['amount_paid'] = 0;
                            }
                            if ($payment_details['total_amount_raised']) {
                                $rlt['total_amount_raised'] = $payment_details['total_amount_raised'];
                            } else {
                                $rlt['total_amount_raised'] = 0;
                            }
                        }
                        if (!$rlt['request_type']) {
                            $rlt['request_type'] = 'Not Urgent';
                        }
                        $sql2 = mysqli_query($this->db, "SELECT ta.username `requested_by`, pr.requested_date_of_payment,pr.requested_account_no, pr.payment_status, pr.is_budget_approved, pr.payment_reject_reason FROM hotel_payment_requests `pr` inner join taxivaxi_admins `ta` on pr.request_taxivaxi_user_id = ta.id WHERE booking_id='$booking_id' order by pr.requested_at desc LIMIT 1");
                        $payment_details = mysqli_fetch_array($sql2, MYSQLI_ASSOC);
                        $payment_status = $payment_details['payment_status'];
                        $is_budget_approved = $payment_details['is_budget_approved'];
                        $payment_reject_reason = $payment_details['payment_reject_reason'];
                        $is_previous_payment_rejected = '0';
                        if ($payment_status == 1 or $payment_status == 2) {
                            $payment_status = 'Payments Raised | Pending Budget Approval';
                            if($is_budget_approved == '3')  //If Payment Request Was Rejected
                            {
                                $payment_status = "Payments Request Rejected ($payment_reject_reason)";
                                $is_previous_payment_rejected = '1';
                            }
                        } elseif ($payment_status == 3 or $payment_status == 4) {
                            $payment_status = 'Budget Approved | Pending Payment';
                        } elseif ($payment_status == 5) {
                            $payment_status = 'Completed';
                        } else {
                            $payment_status = 'Payment Not Raised';
                        }
                        $rlt['last_payment_status'] = $payment_status;
                        $rlt['is_previous_payment_rejected'] = $is_previous_payment_rejected;
                        $rlt['requested_date_of_payment'] = $payment_details['requested_date_of_payment'];
                        $rlt['requested_by'] = $payment_details['requested_by'];
                        $rlt['requested_account_no'] = $payment_details['requested_account_no'];
                   // }
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
	
	
	private function verifyMultipleInvoicePayment()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $bookings = $this->_request['bookings'];
        $status = 1;
        $action = '';
        if ($type == "4" || $type == 4 || $type == "5" || $type == 5) {
            $status = 4;
            $action = 'Approved Payment';
        }
        /* else if ($type == "5" || $type == 5){
        $status = 4;
        $action = 'Bank Details Verified';
        } */
        try {
            $idsss = explode(",", $bookings);
            foreach ($idsss as $id) {
                $id = trim($id);
                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";
                $sql = mysqli_query($this->db, $query);
                if (mysqli_num_rows($sql) > 0) {
                    $query_paid2 = "UPDATE hotel_payment_requests SET payment_status = $status WHERE id=" . $id;
                    mysqli_query($this->db, $query_paid2);
                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'','$auth_id')");
                }
            }
            $success = array(
                'success' => "1",
                'message' => "Multiple Invoice Verified Successully",
                'error' => '',
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rejectMultipleHotelPaymentRequests()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $request_ids = $this->_request['request_ids'];
        $action = 'Payment Rejected';
        $reject_reason = $this->_request['reject_reason'];
        try {
            $idsss = explode(",", $request_ids);
            foreach ($idsss as $id) {
                $id = trim($id);
                $query = "SELECT id FROM hotel_payment_requests where id = '$id' AND payment_status NOT IN (4, 5)";
                $sql = mysqli_query($this->db, $query);
                if (mysqli_num_rows($sql) > 0) {
                    $query_paid2 = "UPDATE hotel_payment_requests SET is_budget_approved = 3, payment_reject_reason = '$reject_reason' WHERE id=" . $id;
                    mysqli_query($this->db, $query_paid2);
                    mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,`action`,action_date,action_comment,user_id)VALUES('$id','$action',NOW(),'$reject_reason','$auth_id')");
                }
            }
            $success = array(
                'success' => "1",
                'message' => "Multiple Invoice Rejected Successully",
                'error' => '',
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function bookingPaymentRequestsById()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $query = "SELECT h.*, u.username, ht.hotel_name, ht.upi_qr_code FROM hotel_payment_requests `h` left join taxivaxi_admins `u` on h.request_taxivaxi_user_id=u.id LEFT JOIN hotels `ht` on ht.id=h.hotel_id WHERE h.id='$booking_id'";
            $sql = mysqli_query($this->db, $query);
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }
            $result = array('access_token' => $token_id, 'Payments' => $result);
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function addGstDetailsInvoicePayment()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['invoice_id'];
        $comment = $this->_request['vendor_gst_paid'];
        $vendor_gst_bill_voucher = $this->_request['vendor_gst_bill_voucher'];
        $gst_voucher_unique_id = $this->_request['gst_voucher_unique_id'];
        $updateFields = "is_vender_gst_verified=0, comment='$comment', is_vendor_gst_paid=1,vendor_gst_paid_date=now()";
        if (!empty($vendor_gst_bill_voucher)) {
            $updateFields .= ", vendor_gst_bill_voucher='$vendor_gst_bill_voucher'";
        }
        try {
            if($gst_voucher_unique_id){
            $sql = mysqli_query($this->db, "SELECT id from hotel_invoice where gst_details_unique_id='$gst_voucher_unique_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {   
                    $invoice_id=$rlt['id'];
                    mysqli_query($this->db,"UPDATE hotel_invoice SET $updateFields WHERE id= '$invoice_id'");
                }
            }
            }else{
            $invoice_ids = $invoice_id;
            $invoice_id_string = implode(',', $invoice_ids); 
            $invoice_id_array = explode(',', $invoice_id_string); 
            $gstUniqueId="TVGST".$invoice_id_array[0];
            foreach($invoice_id_array as $invoice_id){
                mysqli_query($this->db,"UPDATE hotel_invoice SET $updateFields WHERE id= '$invoice_id'");
                mysqli_query($this->db,"UPDATE hotel_invoice SET gst_details_unique_id='$gstUniqueId' WHERE id= '$invoice_id'");
            }
            }
            $result = array('access_token' => $token_id, 'message' => "GST Invoice Uploaded Successfully.");
            $success = array('success' => "1", "error" => $query, "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function updategstPaymentVoucherSlip()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['invoice_id'];
        $vendor_gst_bill_voucher = $this->_request['vendor_gst_bill_voucher'];
        try {
            $query = "UPDATE hotel_invoice SET vendor_gst_bill_voucher='$vendor_gst_bill_voucher' WHERE id='$invoice_id'";
            mysqli_query($this->db, $query);
            if (!mysqli_error($this->db)) {
                $operator_id = mysqli_insert_id($this->db);
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Voucher Updated Successfully!',
                    'Matrix_id' => $operator_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getVendorPaymentRequestActionLogs()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['payment_voucher_id'];
        $query = "SELECT bbal.*,DATE_FORMAT(bbal.created, '%d-%m-%Y %H:%i') as action_date, (SELECT ca.username FROM taxivaxi_admins ca WHERE ca.id = bbal.user_id) AS employee_name FROM hotel_payment_request_action_logs bbal WHERE bbal.request_id = '$type'";
        try {
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    array_push($result, $rlt);
                    // $result[] = $rlt;
                }
                $result = array(
                    'access_token' => $token_id,
                    'Logs' => $result,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => 'No Result Found',
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    public function assignHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $hotel_id = $this->_request['hotel_id'];
        $instruction_to_hotel = $this->_request['instruction_to_hotel'];
        $sqlo = mysqli_query($this->db, "SELECT * from hotels where id = '$hotel_id'");
        $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
        $name = mysqli_escape_string($this->db, $resulto['hotel_name']);
        $email = $resulto['hotel_email'];
        $contact_no = $resulto['hotel_contact'];
        //Do Not Allow Reassign if the booking has been assigned
        if($auth_id != '8' && $auth_id != '6')
        {
            $sqlpaymentraised = mysqli_query($this->db, "SELECT id from hotel_bookings where id = '$booking_id' and status_auth_taxivaxi = '3'");
            if (mysqli_num_rows($sqlpaymentraised) > 0) {
                $response = array('success' => "0", 'message' => 'Hotel cannot be reassigned.','error' => 'Hotel cannot be reassigned. Kindly contact your administrator for further assistance in making any changes.');
                $this->response($this->json($response), 200);
            }
        }
        $sqlo = mysqli_query($this->db, "SELECT * from hotel_contacts where hotel_id = '$hotel_id'");
        if (mysqli_num_rows($sqlo) > 0) {
            $resulto = mysqli_fetch_array($sqlo, MYSQLI_ASSOC);
            if ($resulto['email']) {
                $email .= "," . $resulto['email'];
            }
        }
        mysqli_query($this->db, "UPDATE hotel_bookings SET hotel_id='$hotel_id', hotel_name = '$name',hotel_email = '$email',hotel_contact = '$contact_no', instruction_to_hotel = '$instruction_to_hotel' where id = '$booking_id'");
        $sqll = mysqli_query($this->db, "SELECT b.*, c.name `city`, g.group_name,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
			from hotel_bookings `b`
			left join `groups` `g` on b.group_id = g.id
			left join cities `c` on b.city_id = c.id
            left join admins `a` on b.admin_id = a.id
			left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
			where b.id = '$booking_id'");
        $resultl = mysqli_fetch_array($sqll, MYSQLI_ASSOC);
        $r_no = $resultl['reference_no'];
        $sms_sender_id = $resultl['sms_sender_id'];
        $is_whatsapp_sent = $resultl['is_whatsapp_sent'];
        $is_sms_sent = $resultl['is_sms_sent'];
        $admin_id = $resultl['admin_id'];
        // Generete common varialble for email
        // $pickup_datetime = date();
        $city_id = $resultl['city_id'];
        $booking_ref_no = $resultl['reference_no'];
        $booking_details['booking_id'] = $resultl['reference_no'];
        $booking_details['city'] = $resultl['city'];
        $booking_details['arrival_datetime'] = date("d M Y - h:i a", strtotime($resultl['arrival_datetime']));
        $booking_details['nearby_location'] = $resultl['nearby_location'];
        $booking_details['instruction_to_hotel'] = $resultl['instruction_to_hotel'];
        // Assign Booking to reflect on Operator Portal (Will be replaced with external API)
        mysqli_query($this->db, "UPDATE hotel_bookings set hotel_id = '$hotel_id', WHERE booking_id = '$booking_id'");
        // Generate employee details for email
        $sqlt = mysqli_query($this->db, "SELECT
			p.people_cid, p.people_name, p.people_email, p.people_contact
			from people_hotel_bookings `pb`
			left join people `p` on pb.people_id = p.id
			where pb.booking_id = '$booking_id'");
        $employee_details = '';
        while ($resultt = mysqli_fetch_array($sqlt, MYSQLI_ASSOC)) {
            $e_id = $resultt['people_cid'];
            $n = $resultt['people_name'];
            $c = $resultt['people_contact'];
            $e = $resultt['people_email'];
            $employee_details = $employee_details . 'Employee Id          : ' . $e_id . '<br>Name          : ' . $n . '<br>Contact No          : ' . $c . '<br>Email          : ' . $e . '<br><br>';
        }
        // Communication to Operator
        if ($sms_sender_id == 'TXIVXI'){
            $mail_body = bookingDetailsToOperator($booking_details, $employee_details);
            $this->sendAsyncEmail("sendEmail",$email, "TaxiVaxi Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]", $mail_body,"", "hotel@cotrav.co","","","");
        }
        // else if ($sms_sender_id == 'COTRAV'){
            // $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
        //     $mail_body = ctbookingDetailsToOperator($booking_details, $employee_details,$email_content_details);
        //     sendCotravEmail($email, "Cotrav Booking | [" . $booking_details['booking_id'] . "] | [" . $booking_details['pickup_datetime'] . "]", $mail_body);
        // }
        // sms to operator
        $sqlt = mysqli_query($this->db, "SELECT
			p.people_cid, p.people_name, p.people_email, p.people_contact
			from people_hotel_bookings `pb`
			left join people `p` on pb.people_id = p.id
			where pb.booking_id = '$booking_id' LIMIT 1");
        $resulttmp = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
        // Send Response
        $result = array(
            'access_token' => $token_id,
            'Message' => 'Details Sent Successfully',
            "sql_result" => $resulttmp,
        );
        $success = array(
            'success' => "1",
            "error" => "",
            "response" => $result,
        );
        $this->response($this->json($success), 200);
    }
    private function sendErrorResponse($error_msg)
    {
        $response = array('success' => "0", 'error' => $error_msg);
        $this->response($this->json($response), 200);
    }
    private function sendSuccessResponse($resultArrLabel, $resultArr, $success_msg, $access_token)
    {
        if ($resultArrLabel != '') {
            $result = array('access_token' => $access_token, "$resultArrLabel" => $resultArr, 'message' => $success_msg);
        } else {
            $result = array('access_token' => $access_token, 'message' => $success_msg);
        }
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }
    public function getRoomCategory()
    {
        $token_id = $this->_request['access_token'];
        try {
            $query = mysqli_query($this->db, "select * from hotel_room_category");
            while ($rlt = mysqli_fetch_array($query, MYSQLI_ASSOC)) {
                $rltt[] = $rlt;
            }
            $result = array('message' => "record Fetch Successfully", 'data' => $rltt);
            $success = array('success' => "1", "error" => 0, "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function addHotelRoomDetails()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $pricing_type = $this->_request['pricing_type'];
        $categoryId = $this->_request['room_type_ids'];
        $hotel_id = $this->_request['hotel_id'];
        $no_of_rooms = $this->_request['no_of_rooms'];
        $capacity = $this->_request['capacity'];
        $price = $this->_request['expected_price'];
        $effective_from = $this->_request['effective_from'];
        $effective_till = $this->_request['effective_till'];
        try {
            $sql = mysqli_query($this->db, "select * from hotel_room_pricing_details where hotel_id='$hotel_id' and category_id='$categoryId'");
            if (mysqli_num_rows($sql) > 0) {
                mysqli_query($this->db, "UPDATE hotel_room_pricing_details SET pricing_type='$pricing_type',capacity='$capacity',no_of_rooms='$no_of_rooms',price='$price',effective_from='$effective_from',effective_till='$effective_till' where hotel_id='$hotel_id' and category_id='$categoryId'");
            } else {
                mysqli_query($this->db, "INSERT INTO hotel_room_pricing_details (hotel_id, pricing_type, category_id, capacity,no_of_rooms,price,effective_from,effective_till,added_by) VALUES ('$hotel_id','$pricing_type','$categoryId','$capacity','$no_of_rooms','$price', '$effective_from' ,'$effective_till','$auth_id')");
                if (mysqli_error($this->db)) {
                    $this->response($this->json(array('success' => "0", "error" => 1, "message" => mysqli_error($this->db))), 200);
                }
            }
            $success = array('success' => "1", "error" => 0, "message" => "Room Details Added Successfully");
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "1", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function editHotelRoomDetails()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $room_id = $this->_request['room_id'];
        $pricing_type = $this->_request['pricing_type'];
        $categoryId = $this->_request['room_type_ids'];
        $hotel_id = $this->_request['hotel_id'];
        $no_of_rooms = $this->_request['no_of_rooms'];
        $capacity = $this->_request['capacity'];
        $price = $this->_request['expected_price'];
        $effective_from = $this->_request['effective_from'];
        $effective_till = $this->_request['effective_till'];
        try {
                mysqli_query($this->db, "UPDATE hotel_room_pricing_details SET pricing_type='$pricing_type',capacity='$capacity',no_of_rooms='$no_of_rooms',price='$price',effective_from='$effective_from',effective_till='$effective_till' where id=$room_id");
                if (mysqli_error($this->db)) {
                    $this->response($this->json(array('success' => "0", "error" => 1, "message" => mysqli_error($this->db))), 200);
                }
            $success = array('success' => "1", "error" => 0, "message" => "Room Details Edited Successfully");
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "1", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function getHotelAnalyticsDetails() {
        try {
            $token_id = $this->_request['access_token'];
            $city_ids = $this->_request['city_id'];
            $city_id_strings = !empty($city_ids) ? implode(',', $city_ids) : '';
            $query = "SELECT h.id, h.hotel_name, hb.days AS `total_nights`, hi.paid_by_taxivaxi AS `paid_by_taxivaxi`, hi.total_ex_tax AS `paid_by_client`, c.name AS `city_name`, hi.vendor_room_nights, hi.is_vendor_gst_applicable,hb.dep_datetime
                      FROM hotel_bookings `hb` 
                      INNER JOIN hotels `h` ON hb.hotel_id = h.id 
                      INNER JOIN cities `c` ON h.city_id = c.id
                      INNER JOIN hotel_invoice `hi` ON hb.id = hi.booking_id 
                      WHERE hb.booking_date >= '2023-04-01'";
            if (!empty($city_id_strings)) {
                $query .= " AND h.city_id IN ($city_id_strings)";
            }
            $sql = mysqli_query($this->db, $query);
            $hotel_data = [];
            if (mysqli_num_rows($sql) > 0) {
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $hotel_name = $rlt['hotel_name'];
                    $vendor_price = $rlt['paid_by_taxivaxi'];
                    $vendor_room_nights = $rlt['vendor_room_nights'];
                    $client_room_nights = $rlt['total_nights'];
                    $client_price = $rlt['paid_by_client'];
                    $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];
                    $vendor_price_ex_tax = $this->calculateVendorPriceExTax($vendor_price, $vendor_room_nights, $is_vendor_gst_applicable,$rlt['dep_datetime']);
                    if (!isset($hotel_data[$hotel_name])) {
                        $hotel_data[$hotel_name] = [
                            'total_bookings' => 0,
                            'total_nights' => 0,
                            'paid_by_taxivaxi' => 0,
                            'paid_by_client' => 0,
                            'vendor_room_nights' => 0,
                            'client_room_nights' => 0,
                            'single_room_price' => 0,
                            'double_room_price' => 0,
                            'id' => $rlt['id'],
                            'city_name' => $rlt['city_name'],
                        ];
                    }
                    // Update hotel data
                    $hotel_data[$hotel_name]['total_bookings'] += 1;
                    $hotel_data[$hotel_name]['total_nights'] += $client_room_nights;
                    $hotel_data[$hotel_name]['paid_by_taxivaxi'] += $vendor_price_ex_tax;
                    $hotel_data[$hotel_name]['paid_by_client'] += $client_price;
                    $hotel_data[$hotel_name]['vendor_room_nights'] += $vendor_room_nights;
                    $hotel_data[$hotel_name]['client_room_nights'] += $client_room_nights;
                    // Fetch room prices
                    $this->updateRoomPrices($hotel_data[$hotel_name], $rlt['id']);
                }
            }
            // final result
            $result = $this->prepareFinalResult($hotel_data);
            $success = [ 'success' => "1", 'error' => 0,  'message' => "Data fetched successfully", 'data' => $result  ];
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = ['success' => "0", 'error' => $e->getMessage()];
            $this->response($this->json($response), 200);
        }
    }
    private function calculateVendorPriceExTax($vendor_price, $vendor_room_nights, $is_vendor_gst_applicable,$dep_datetime) {
        $vendor_price_ex_tax = $vendor_price;
        $vendor_per_night_price = $vendor_price / $vendor_room_nights; 
        if ($is_vendor_gst_applicable == '1') {
            if($dep_datetime >= '2025-09-22'){
                if ($vendor_per_night_price >= 7850) {
                    $vendor_price_ex_tax = $vendor_price / 1.18;
                }else{
                    $vendor_price_ex_tax = round($vendor_price/1.05,2);
                }
            }else{
                if ($vendor_per_night_price > 8400) {
                    $vendor_price_ex_tax = $vendor_price / 1.18;
                }else{
                    $vendor_price_ex_tax = round($vendor_price/1.12,2);
                }
            }
        }
        return $vendor_price_ex_tax;
    }
    private function updateRoomPrices(&$hotel_data, $hotel_id) {
        $sqlt = mysqli_query($this->db, "SELECT MAX(CASE WHEN hr.room_occupancy = 'Single' THEN hr.per_night_price END) AS `single_room_price`, MAX(CASE WHEN hr.room_occupancy = 'Double' THEN hr.per_night_price END) AS `double_room_price` 
                                      FROM hotels `h` 
                                      LEFT JOIN hotel_rates `hr` ON h.id = hr.hotel_id 
                                      WHERE h.id = '$hotel_id'");
        if (mysqli_num_rows($sqlt) > 0) {
            $rlt1 = mysqli_fetch_array($sqlt, MYSQLI_ASSOC);
            $hotel_data['single_room_price'] = $rlt1['single_room_price'];
            $hotel_data['double_room_price'] = $rlt1['double_room_price'];
        }
    }
    private function prepareFinalResult($hotel_data) {
        $result = [];
        foreach ($hotel_data as $hotel_name => $data) {
            $data['paid_by_taxivaxi'] = number_format((float)$data['paid_by_taxivaxi'], 2, '.', '');
            $data['paid_by_client'] = number_format((float)$data['paid_by_client'], 2, '.', '');
            $data['avg_per_night_price'] = number_format(($data['paid_by_client'] / $data['total_nights']), 2, '.', '');
            $result[] = array_merge(['hotel_name' => $hotel_name], $data);
        }
        return $result;
    }
    public function downloadHotelsRepots(){
        try{
            $token_id = $this->_request['access_token'];
            $filter_by = $this->_request['filter_by']; //  0-Hotel, 1-city, 2-company
            $hotel_id = $this->_request['hotel_id'];
            $city_id = $this->_request['city_id'];
            $company_id = $this->_request['company_id'];
            $from_date = $this->_request['from_date'];
            $to_date = $this->_request['to_date'];
            $sql="SELECT h.hotel_name,hb.days `total_nights`, hi.paid_by_taxivaxi `paid_by_taxivaxi`,hi.total_ex_tax `paid_by_client`,c.name `city_name`,s.name `state_name`,
            hi.vendor_room_nights, hi.is_vendor_gst_applicable,hb.dep_datetime from hotel_bookings `hb` 
            INNER JOIN hotels `h` ON hb.hotel_id=h.id 
            LEFT JOIN cities `c` ON h.city_id=c.id 
            LEFT JOIN states `s` ON c.state_id=s.id
            INNER JOIN hotel_invoice `hi` ON hb.id=hi.booking_id 
            where hb.booking_date >= '$from_date' AND hb.booking_date <= '$to_date'";
            if($filter_by == 0){
                if(!empty($hotel_id)){
                    $sql.=" AND hb.hotel_id=$hotel_id"; 
                }else{
                    $sql.=" AND 1=1";  
                }
            }else if($filter_by == 1){
                if(!empty($city_id)){ 
                    $sql.=" AND h.city_id=$city_id";  
                } else {
                    $sql.=" AND 1=1"; 
                }
            }else if($filter_by == 2){
                if(!empty($company_id)){ 
                    $sql.=" AND hb.admin_id=$company_id";
                } else{
                    $sql.=" AND 1=1"; 
                }
            }
            $query = mysqli_query($this->db, $sql);
            $hotel_data = [];
            if(mysqli_num_rows($query)){
                while($rlt=mysqli_fetch_array($query,MYSQLI_ASSOC)){
                    $hotel_name = $rlt['hotel_name'];
                    $vendor_price = $rlt['paid_by_taxivaxi'];
                    $vendor_room_nights = $rlt['vendor_room_nights'];
                    $client_room_nights = $rlt['total_nights']; // Using days as client room nights
                    $client_price = $rlt['paid_by_client'];
                    $is_vendor_gst_applicable = $rlt['is_vendor_gst_applicable'];
                    $vendor_per_night_price = $vendor_price / $vendor_room_nights;
                    $vendor_price_ex_tax = $vendor_price;
                    if ($is_vendor_gst_applicable == '1') {
                        if($rlt['dep_datetime'] >= '2025-09-22'){
                            if ($vendor_per_night_price > 7875) {
                                $vendor_price_ex_tax = $vendor_price / 1.18;
                            }else{
                                $vendor_price_ex_tax = round($vendor_price/1.05,2);
                            }
                        }else{
                            if ($vendor_per_night_price > 8400) {
                                $vendor_price_ex_tax = $vendor_price / 1.18;
                            }else{
                                $vendor_price_ex_tax = round($vendor_price/1.12,2);
                            }
                        }
                       
                    }
                    $margin = (($client_price - $vendor_price_ex_tax) / $client_price) * 100;
                    if (!isset($hotel_data[$hotel_name])) {
                        $hotel_data[$hotel_name] = [
                            'total_bookings' => 0,
                            'total_nights' => 0,
                            'paid_by_taxivaxi' => 0,
                            'paid_by_client' => 0,
                            'vendor_room_nights' => 0,
                            'client_room_nights' => 0,
                        ];
                    }
                    $hotel_data[$hotel_name]['total_bookings'] += 1;
                    $hotel_data[$hotel_name]['total_nights'] += $rlt['total_nights'];;
                    $hotel_data[$hotel_name]['paid_by_taxivaxi'] += $vendor_price_ex_tax;
                    $hotel_data[$hotel_name]['paid_by_client'] += $client_price;
                    // $hotel_data[$hotel_name]['vendor_room_nights'] += $vendor_room_nights;
                    // $hotel_data[$hotel_name]['client_room_nights'] += $client_room_nights;
                }
                $result = [];
                foreach ($hotel_data as $hotel_name => $data) {
                    $data['paid_by_taxivaxi'] = number_format((float)$data['paid_by_taxivaxi'], 2, '.', '');
                    $data['paid_by_client'] = number_format((float)$data['paid_by_client'], 2, '.', '');
                    $data['avg_per_night_price'] = number_format(($data['paid_by_client']/$data['total_nights']),2, '.', '');
                    $result[] = array_merge(['hotel_name' => $hotel_name], $data);
                }
            }
            $success = array('success' => "1", "error" => 0, "message" =>  $hotel_id  ,'data'=>$result);
            $this->response($this->json($success), 200);
            } catch (Exception $e) {
                $response = array('success' => "0", 'error' => $e->getMessage());
                $this->response($this->json($response), 200);
            }
    }
    public function getPricingDetails(){
        try{
            $hotel_id=$this->_request['hotel_id'];
            // $sql2 = mysqli_query($this->db, "SELECT room_occupancy, per_night_price from hotel_rates where hotel_id = '$hotel_id'");
            $sql2 = mysqli_query($this->db, "SELECT hrd.*,hrc.category from hotel_room_pricing_details `hrd` left JOIN hotel_room_category `hrc` ON hrc.id=hrd.category_id WHERE hrd.hotel_id = '$hotel_id'");
            $result=array();
            if(mysqli_num_rows($sql2)>0){
                while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                        $rlt['category'] = $rlt2['category'];
                        $rlt['price'] = $rlt2['price'];
                        $result[]=$rlt;
                }
                $result = array('access_token' => $token_id, 'hotel_price' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function assignHotelForBooking()
    {
        try{
            $token_id = $this->_request['access_token'];
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
            $hotel_id = $this->_request['hotel_id'];
            $payment_mode = $this->_request['payment_mode'];
            $room_type = $this->_request['room_type'];
            $cc_email = $this->_request['cc_email'];
            $comment = $this->_request['comment'];
            $query = "SELECT b.reference_no,b.arrival_datetime,b.dep_datetime,b.days,ssi.sender_id `sms_sender_id` from hotel_bookings `b`
            left join admins `a` on a.id = b.admin_id
            inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id where b.id = '$booking_id'";
            $query1 = "SELECT hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code 
            from  hotel_billing_entities `hbe` where hbe.hotel_id=$hotel_id";
            $sql=mysqli_query($this->db,$query);
            if (mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result['reference_no']=$rlt['reference_no'];
                $result['checkin_date']=$rlt['arrival_datetime'];
                $result['checkout_date']=$rlt['dep_datetime'];
                $result['no_of_nights']=$rlt['days'];
                $sms_sender_id=$rlt['sms_sender_id'];
                $admin_id=$rlt['admin_id'];
            }
            $sql1=mysqli_query($this->db,$query1);
            if (mysqli_num_rows($sql1) > 0) {
                $rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
                if(empty($rlt['beneficiary_name'])){ 
                    $result['beneficiary_name'] = 'NA';
                } else { 
                    $result['beneficiary_name'] = $rlt['beneficiary_name'];
                }
                if(empty($rlt['beneficiary_account_no'])){ 
                    $result['beneficiary_account_no'] = 'NA';
                } else { 
                    $result['beneficiary_account_no'] = $rlt['beneficiary_account_no'];
                }
                if(empty($rlt['bank_name'])){ 
                    $result['bank_name'] = 'NA';
                } else { 
                    $result['bank_name'] = $rlt['bank_name'];
                }
                if(empty($rlt['ifsc_code'])){ 
                    $result['ifsc_code'] = 'NA';
                } else { 
                    $result['ifsc_code'] = $rlt['ifsc_code'];
                }
                if(empty($rlt['upi_id'])){ 
                    $result['upi_id'] = 'NA';
                } else { 
                    $result['upi_id'] = $rlt['upi_id'];
                }
            }
            $result['payment_mode'] = $payment_mode;
            $result['room_type'] = $room_type;
            $result['cc_email'] = $cc_email;
            $result['comment'] = $comment;
            $cc_emails = explode(',', $cc_email);
            $query2 = mysqli_query($this->db,"SELECT hotel_contact,hotel_email,hotel_name from  hotels where id=$hotel_id");
            $rltt = mysqli_fetch_array($query2, MYSQLI_ASSOC);
            $hotel_email=$rltt['hotel_email'];
            $hotel_name=$rltt['hotel_name'];
            if ($sms_sender_id == 'TXIVXI'){
                $mail_body = assignHotelMailToHotel($result);
                //sendEmail($hotel_email, "TaxiVaxi Booking | [" . $result['reference_no'] . "]", $mail_body, "hotel@cotrav.co",$cc_emails);
            }else if ($sms_sender_id == 'COTRAV'){
                $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
                $mail_body = cassignHotelMailToHotel($result,$email_content_details);
                //sendCotravEmail($hotel_email, "Cotrav Booking | [" . $result['reference_no'] . "]", $mail_body, "Cotrav<bookings@cotrav.co>",$cc_emails);
            }
            if ($sms_sender_id == 'COTRAV'){
                $refno =$result['reference_no'] ;
                $number =TAXIVAXI_HOTEL_NUMBER;
                $dynamicData = [$refno,$number];
                //sendCheerioWhatsTXIVXIappMessageWithoutHeader($rltt['hotel_contact'],'hotel_assign_to_hotel', $dynamicData);
            }
            mysqli_query($this->db,"UPDATE hotel_bookings SET hotel_assign_status = 1,payment_mode='$payment_mode',hotel_comment='$comment' where id=$booking_id");
            mysqli_query($this->db, "INSERT INTO hotel_assign_log(booking_id,taxivaxi_user_id,hotel_name,room_type,voucher_no,
            comment,total, daily_breakfast, meal_plan,hotel_comment) VALUES ('$booking_id','$admin','$hotel_name',
            '$room_type','','','', '', '','$comment')");
            $success = array('success' => "1", "error" => 0, "message" => "Email send to hotel Successfully" ,'data'=> array());
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getRoomCategoryId($room_type){
        $sql = mysqli_query($this->db, "select * from hotel_room_category where category='$room_type'");
        if (mysqli_num_rows($sql) > 0) {
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $categoryId = $rlt['id'];
            }
        } else {
            mysqli_query($this->db, "INSERT INTO hotel_room_category(category) VALUES ('$room_type')");
            $categoryId = mysqli_insert_id($this->db);
        }
        return $categoryId;
    }
    private function json($data)
    {
        if (is_array($data)) {
            return json_encode($data);
        }
    }
    
    private function getEmailContentData($admin_id,$service_type){
        if (empty($service_type)) 
        $service_type='';
        $email_content_record = mysqli_query($this->db, "SELECT id FROM admin_email_customize where admin_email_customize.admin_id = '$admin_id'");
        if (mysqli_num_rows($email_content_record) > 0) {
            $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = '$admin_id' AND service_type='$service_type'");
        
            if (mysqli_num_rows($email_content) > 0) {
                $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }else{
               $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = '$admin_id' AND service_type=''");
             $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);
            }
        }else{
             
           $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
            where admin_email_customize.admin_id = 0 AND service_type='$service_type'");
          
            if (mysqli_num_rows($email_content) == 0) {
                $email_content = mysqli_query($this->db, "SELECT admin_email_customize.*,admin_email_customize.from_email_name as short_name FROM admin_email_customize 
                where admin_email_customize.admin_id = 0 AND service_type=''");
            }
            $email_content_details = mysqli_fetch_array($email_content, MYSQLI_ASSOC);  
        }
            
        return $email_content_details;
    }

    private function addHotelFeedbackBooking()
    {
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $rating = $this->_request['rating'];
        $issue_type = $this->_request['issue_type'];
        $issue_detail = $this->_request['issue_detail'];
        $comment = $this->_request['comment'];
        $user_id = $this->_request['user_id'];
        $user_type = $this->_request['user_type'];
        try{
            mysqli_query($this->db, "INSERT INTO hotel_services_feedback (booking_id, user_id, user_type, rating, issue_type, comment,issue_detail) VALUES ('$booking_id', '$user_id', '$user_type', '$rating', '$issue_type','$comment','$issue_detail')");
            if (!mysqli_error($this->db)) {
                $success = array('success' => "1", "error" => "", "message" => "Feedback Added Successfully");
                $this->response($this->json($success), 200);
            }else{
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function uploadhotelbookingemail()
    {
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $booking_email = $this->_request['booking_email'];
        mysqli_query($this->db, "UPDATE hotel_bookings set booking_email = '$booking_email' where id = '$booking_id'");
        if (!mysqli_error($this->db)) {
            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, booking_email) VALUES ('$booking_id','$booking_email')");
            $result = array('access_token' => $token_id, 'message' => 'Booking Eamil Upload Successfully');
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        } else {
            $response = array('success' => "0", 'error' => mysqli_error($this->db));
            $this->response($this->json($response), 200);
        }
    }
    private function verifyHotelGstDetails()
    {
        $token_id = $this->_request['access_token'];
        //$auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['verify_gst_voucher_unique_id'];
        $verification_status = $this->_request['verification_status'];
        $vender_gst_remark = $this->_request['vender_gst_remark'];
        $vendor_state_id = $this->_request['vendor_state'];
        try {
            $query = "UPDATE hotel_invoice SET is_vender_gst_verified='$verification_status',vendor_gst_verified_remark='$vender_gst_remark',vendor_state_id ='$vendor_state_id' WHERE gst_details_unique_id='$invoice_id' ";
            $sql = mysqli_query($this->db, $query);
            $result = array('access_token' => $token_id, 'message' => "Update Invoice Successfully");
            $success = array('success' => "1", "error" => $query, "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function hotelGstInputReceived()
    {
        $token_id = $this->_request['access_token'];
        $invoice_id = $this->_request['update_gst_invoice_unique_id'];
        $gst_received_or_not = $this->_request['gst_received_or_not'];
        $comment = mysqli_escape_string($this->db, $this->_request['comment']);
        try {
            $query = "UPDATE hotel_invoice SET gst_input_received_status='$gst_received_or_not',gst_input_comment='$comment',gst_input_date=now() WHERE gst_details_unique_id='$invoice_id' ";
            $sql = mysqli_query($this->db, $query);
            $result = array('access_token' => $token_id, 'message' => "Update Invoice Successfully");
            $success = array('success' => "1", "error" => $query, "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function updategstEnteredinBusy()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $busy_gst_voucher_unique_id= $this->_request['busy_gst_voucher_unique_id'];
        $invoice_id = $this->_request['invoice_id'];
        $entered_in_busy = $this->_request['entered_in_busy'];
        try {
            if($busy_gst_voucher_unique_id){
            $sql = mysqli_query($this->db, "SELECT id from hotel_invoice where gst_details_unique_id='$busy_gst_voucher_unique_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {   
                    $invoice_id=$rlt['id'];
                    mysqli_query($this->db,"UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$invoice_id'");
                }
            }
            }else{
            $query = "UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$invoice_id'";
            mysqli_query($this->db, $query);
            }
            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Updated Successfully!',
                    'Matrix_id' => $invoice_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function updategstEntriesinBusy()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $invoice_id = $this->_request['invoice_id'];
        $entered_in_busy = $this->_request['entered_in_busy'];
        $invoice_ids = explode(',', $invoice_id);
        try {
            foreach ($invoice_ids as $id) {
                $query = "UPDATE hotel_invoice SET entered_in_busy=1 WHERE id='$id'";
                mysqli_query($this->db, $query);
            }
            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Updated Successfully!',
                    'Matrix_id' => $invoice_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function getHotelAnalytic(){
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $year = isset($this->_request['year']) ? (int)$this->_request['year'] : null;
        $month = isset($this->_request['month']) ? (int)$this->_request['month'] : null;
        if (!$year) {
            $year = date('Y'); 
        }
        if (!$month) {
            $month = date('m');
        }
        $year = (int)$year;
        $month = (int)$month;
        if ($month < 1 || $month > 12) {
            $response = array('success' => "0", 'message' => "Invalid month provided.");
            $this->response($this->json($response), 400); 
            return;
        }
        // mysqli_query($this->db, "UPDATE bus_invoice set ticket = '$ticket_url', operator_total='$operator_total', operator_commission='$operator_commission'
        $query = "Select 
            COUNT(CASE WHEN b.admin_id = 1 THEN 1 END) AS tcs_count,
            COUNT(CASE WHEN b.admin_id != 1 THEN 1 END) AS non_tcs_count,
            SUM(CASE WHEN b.admin_id = 1 THEN b.days ELSE 0 END) AS tcs_seats,
            SUM(CASE WHEN b.admin_id != 1 THEN b.days ELSE 0 END) AS non_tcs_seats,
            SUM(CASE WHEN b.admin_id = 1 THEN i.total_ex_tax  ELSE 0 END) AS tcs_ticket,
            SUM(CASE WHEN b.admin_id != 1 THEN i.total_ex_tax  ELSE 0 END) AS non_tcs_ticket,
            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_charge ELSE 0 END) AS tcs_mngt,
            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_charge ELSE 0 END) AS non_tcs_mngt,
            SUM(CASE WHEN b.admin_id = 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS tcs_gst,
            SUM(CASE WHEN b.admin_id != 1 THEN i.taxivaxi_tax_charge ELSE 0 END) AS non_tcs_gst,
            SUM(CASE 
                WHEN b.is_cancelled = 1 AND b.admin_id = 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi
                WHEN b.is_cancelled = 0 AND b.admin_id = 1 THEN i.total_ex_tax  - i.paid_by_taxivaxi
                ELSE i.total_ex_tax  - i.paid_by_taxivaxi
            END) AS tcs_profit,
            SUM(CASE 
                WHEN b.is_cancelled = 1 AND b.admin_id != 1 THEN i.cancellation_charge - i.cancellation_paid_by_taxivaxi
                WHEN b.is_cancelled = 0 AND b.admin_id != 1 THEN i.total_ex_tax  - i.paid_by_taxivaxi
                ELSE i.total_ex_tax  - i.paid_by_taxivaxi
            END) AS non_tcs_profit
            from hotel_bookings `b`
            left join hotel_invoice i on i.booking_id = b.id
            WHERE YEAR(b.arrival_datetime) = $year AND MONTH(b.arrival_datetime) = $month";
        $sql = mysqli_query($this->db, $query);
        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $rlt['tcs_gross_profit'] = $rlt['tcs_profit'] + $rlt['tcs_mngt']; 
        $rlt['non_tcs_gross_profit'] = $rlt['non_tcs_profit'] + $rlt['non_tcs_mngt']; 
        $response = array('success' => "1", 'data'=> $rlt);
        $this->response($this->json($response), 200);
    }
    //SBT Hotel API's
    private function sbtCityList() {
       // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        // $country_code = $this->_request['country_code'];
        $username = 'TBOStaticAPITest'; 
        $password = 'Tbo@11530818'; 
        $data1 = json_decode(file_get_contents('php://input'), true);
        $country_code = $data1['CountryCode'];
        // echo (strlen($data1)); die;
        try {
            // API URL
            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/CityList";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            // Set the POST fields (body of the request)
            $data = json_encode([
                'CountryCode' => $country_code,
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            $auth = base64_encode($username . ":" . $password);  
            $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelCodesList() {
        // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        // Capture POST data
        $data = json_decode(file_get_contents('php://input'), true);
        //  $this->response($this->json($data), 200);
        if (!$data || !isset($data['CityCode'])) {
            $response = [
                'success' => "0",
                'error' => 'CityCode is required',
            ];
            $this->response($this->json($response), 400); // Return 400 Bad Request if missing required data
            return;
        }
        // Extract data from request
        $city_code = $data['CityCode'];
        $is_detail_response = isset($data['IsDetailedResponse']) ? $data['IsDetailedResponse'] : false;
        // API credentials
        $username = 'TBOStaticAPITest';
        $password = 'Tbo@11530818';
        // Prepare API request
        // $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/hotelcodelist";
        
        $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/TBOHotelCodeList";
        try {
            // Initialize cURL session
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            // Prepare POST data
            $postData = json_encode([
                'CityCode' => $city_code,
                'IsDetailedResponse' => $is_detail_response
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            // Basic Authentication
            $auth = base64_encode($username . ":" . $password);
            $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // Set headers
            // Execute cURL request
            $response = curl_exec($ch);
            // Check for cURL errors
            if (curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            if ($apiResponse) {
                // Success, return API data to client
                $this->response($this->json($apiResponse), 200);
            } else {
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Handle exceptions and return error response
            $response = [
                'success' => "0",
                'error' => $e->getMessage(),
            ];
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelCodesSearch() {
        // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            header("Access-Control-Allow-Origin: *"); 
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); 
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); 
            http_response_code(200); 
            exit;
        }
        header("Access-Control-Allow-Origin: *"); 
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); 
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); 
        // Capture POST data
        $data = json_decode(file_get_contents('php://input'), true);
        // Check if the required parameters are present
        if (!isset($data['CheckIn']) || !isset($data['CheckOut']) || !isset($data['HotelCodes']) || !isset($data['GuestNationality']) || !isset($data['PaxRooms'])) {
            $response = array('success' => "0", 'error' => "Missing required fields.");
            $this->response($this->json($response), 400); // 400 Bad Request
            return;
        }
        // Extract data from request
        $check_in = $data['CheckIn'];
        $check_out = $data['CheckOut'];
        $hotel_codes = $data['HotelCodes'];
        $guest_nationality = $data['GuestNationality'];
        $pax_rooms = $data['PaxRooms'];
        $response_time = isset($data['ResponseTime']) ? $data['ResponseTime'] : null;
        $is_detailed_response = isset($data['IsDetailedResponse']) ? $data['IsDetailedResponse'] : false;
        $filters = isset($data['Filters']) ? $data['Filters'] : null;
        $username = 'Bai';
        $password = 'Bai@12345';
        try {
            $url = "https://affiliate.tektravels.com/HotelAPI/Search";
            // Initialize cURL session
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            // Prepare POST data
            $postData = json_encode([
                'CheckIn' => $check_in,
                'CheckOut' => $check_out,
                'HotelCodes' => $hotel_codes,
                'GuestNationality' => $guest_nationality,
                'PaxRooms' => $pax_rooms,
                'ResponseTime' => $response_time,
                'IsDetailedResponse' => $is_detailed_response,
                'Filters' => $filters
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
            // Basic Authentication Header
            $auth = base64_encode($username . ":" . $password);
            $headers = [
                'Authorization: Basic ' . $auth,
                'Content-Type: application/json',
                'Accept: application/json',
                'Cache-Control: no-cache'
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for cURL errors
            if (curl_errno($ch)) {
                $error_message = 'cURL error: ' . curl_error($ch);
                curl_close($ch);
                throw new Exception($error_message);
            }
            // Close the cURL session
            curl_close($ch);
            // Check if the response is empty or invalid
            if (!$response) {
                throw new Exception('No response received from API');
            }
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // echo $response;die;
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Handle exceptions and return the error
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 500); // 500 Internal Server Error
        }
    }
    private function sbtHotelDetails() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $Hotelcodes = $data['Hotelcodes'];
        $Language = $data['Language'];
        $username = 'TBOStaticAPITest'; 
        $password = 'Tbo@11530818'; 
        try {
            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/Hoteldetails";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'Hotelcodes' => $Hotelcodes,
                'Language' => $Language
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelPreBook() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $Hotelcodes = $data['BookingCode'];
        $Language = $data['PaymentMode'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "https://affiliate.tektravels.com/HotelAPI/PreBook";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'BookingCode' => $Hotelcodes,
                'PaymentMode' => $Language
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelBook() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $usernamel = 'BAI'; 
        $passwordl = 'Bai@1234'; 
        $ClientId = 'ApiIntegrationNew';
        $data = json_decode(file_get_contents('php://input'), true);
        $Hotelcodes = $data['BookingCode'];
        $IsVoucherBooking = $data['IsVoucherBooking'];
        $GuestNationality = $data['GuestNationality'];
        $EndUserIp = $data['EndUserIp'];
        $RequestedBookingMode = $data['RequestedBookingMode'];
        $NetAmount = $data['NetAmount'];
        $HotelRoomsDetails = $data['HotelRoomsDetails'];
        $urll = "http://Sharedapi.tektravels.com/SharedData.svc/rest/Authenticate";
        $chl = curl_init();
        curl_setopt($chl, CURLOPT_URL, $urll);
        curl_setopt($chl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($chl, CURLOPT_POST, 1);
        $datal = json_encode([
            'ClientId' => $ClientId,
            'UserName' => $usernamel,
            'Password' => "Bai@12345",
            'EndUserIp' => $EndUserIp,
        ]);
        curl_setopt($chl, CURLOPT_POSTFIELDS, $datal);
        $authl = base64_encode($usernamel . ":" . $passwordl);
        $headersl = [
            'Authorization: Basic ' . $authl, 
            'Content-Type: application/json',
            'Accept: application/json',
            'Cache-Control: no-cache', 
        ];
        curl_setopt($chl, CURLOPT_HTTPHEADER, $headersl); 
        $responsel = curl_exec($chl);
        $apiResponsel = json_decode($responsel, true);
        $tokenId = $apiResponsel['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $urle = "https://HotelBE.tektravels.com/hotelservice.svc/rest/book";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $urle);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'BookingCode' => $Hotelcodes,
                'IsVoucherBooking' => $IsVoucherBooking,
                'GuestNationality' => $GuestNationality,
                'EndUserIp' => $EndUserIp,
                'RequestedBookingMode' => $RequestedBookingMode,
                'NetAmount' => $NetAmount,
                'HotelRoomsDetails' => $HotelRoomsDetails,
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Execute the cURL request
            $response = curl_exec($ch);
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            if ($apiResponse) {
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $result['enduserip'] = $EndUserIp;
                    $result['tokenid'] = $tokenId;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function addsbthoteloptions(){
        try{
            $data = json_decode(file_get_contents('php://input'), true);
            $options = $data['Options'];
            $approver_emails = $data['approver_email'];
            $admin_id = $data['admin_id'];
            $cc_email = $data['cc_email'];
            $additional_email = $data['additional_email'];
            $remark = $data['remark'];
            
            $flag=$data['flag'];
            
            $htmlContent=$data['htmlContent'];
            $send_emails = []; 
            if (!empty($approver_emails)) {
                $send_emails = array_merge($send_emails, array_filter((array) $approver_emails));
            }
            if (!empty($additional_email)) {
                $send_emails = array_merge($send_emails, array_filter((array) $additional_email));
            }
            $send_emails = array_filter($send_emails); 
            $cc_email=$data['cc_email'];
            $booking_id = $data['booking_id'];
            $checkin_date = $data['checkin_date'];
            $checkout_date = $data['checkout_date'];
            $no_of_seats = $data['no_of_seats'];
            $city = $data['city'];
            foreach ($options as $option) {
                $hotel_code = $option['hotel_code'];
                $booking_code = $option['booking_code'];
                $total_fare = $option['total_fare'];
                $tax = $option['tax'];
                $hotel_name = mysqli_real_escape_string($this->db, $option['hotel_name']);
                $hotel_address = mysqli_real_escape_string($this->db, $option['hotel_address']);
                
                $gst_total = $option['gst_total'];
                
                $source = $option['source'];
                $Rooms = $option['Rooms'];
                if($flag == 'send'){
                    $query = "INSERT into hotel_sbt_options (booking_id, hotel_code,booking_code,total_fare,tax,checkin_date,checkout_date,no_of_seats,city,hotel_name,source,hotel_address,gst_total)
                    values ('$booking_id','$hotel_code','$booking_code', '$total_fare','$tax','$checkin_date','$checkout_date','$no_of_seats','$city','$hotel_name','$source','$hotel_address','$gst_total')";
        
                    mysqli_query($this->db, $query);
        
                    $hotel_option_id = mysqli_insert_id($this->db);
                }

                
                foreach ($Rooms as $Room) {
                    $room_type=$Room['RoomType'];
                    $meal_plan=$Room['MealPlan'];
                    $base_fare=$Room['BaseFare'];
                    $tax=$Room['Tax'];
                    $total_fare=$Room['TotalFare'];
                    $base_price=$Room['base_price'];
                    $markup=$Room['markup'];
                    $updated_total_price=$Room['updated_total_price'];
                    $updated_markup=$updated_total_price - $base_price;
                    $number_of_nights = $Room['numberOfNights'];
                    $per_night_price = $Room['per_night_price'];
                    
                    $gst_total = $Room['gst_total'];
                    $per_night_gst = $Room['per_night_gst'];
                    $CancellationSummary = $Room['CancellationSummary'];
                  
                    if($flag == 'send'){
                        mysqli_query($this->db, "UPDATE hotel_bookings SET if_hotel_sbt_option_avaiilable = 1,sbt_option_remark='$remark' WHERE id = '$booking_id'");
                        mysqli_query($this->db,"INSERT into hotel_options_room_types (hotel_option_id, room_type,meal_plan,base_fare,tax,total_fare,markup,price_without_markup,updated_markup,number_of_nights, per_night_price, updated_total_price,gst_total,per_night_gst,CancellationSummary) values ('$hotel_option_id','$room_type','$meal_plan', '$base_fare','$tax','$total_fare','$markup','$base_price','$updated_markup','$number_of_nights','$per_night_price','$updated_total_price','$gst_total','$per_night_gst','$CancellationSummary')");
                    }
                }
            }
            
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');   
            $query = "Select * from hotel_bookings where id='$booking_id'";
            $sql = mysqli_query($this->db, $query);
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            
            if($rlt > 0){
                $booking_id = $rlt['id'];
                $reference_no = $rlt['reference_no'];
                
                $check_in_datetime = new DateTime($rlt['arrival_datetime']);
                $checkin = $check_in_datetime->format('d M Y');
                $check_in_formatted = $check_in_datetime->format('d M Y | H:i');
                $check_out_datetime = new DateTime($rlt['dep_datetime']);
                $checkout = $check_out_datetime->format('d M Y');
                $check_out_formatted = $check_out_datetime->format('d M Y | H:i');
                $no_of_nights = $rlt['days'];
            }else{
                $check_in_datetime = new DateTime($checkin_date);
                $check_in_formatted = $check_in_datetime->format('d M Y');
                $checkin = $check_in_datetime->format('d M Y');
                $check_out_datetime = new DateTime($checkout_date);
                $check_out_formatted = $check_out_datetime->format('d M Y');
                $checkout = $check_out_datetime->format('d M Y');
                $interval = $check_in_datetime->diff($check_out_datetime);
                $no_of_nights = $interval->days;
            }
            
            
            $subject = $reference_no." - Hotel Results for ". $city . " ( " . $checkin. "-".$checkout . " )";
         
            $mail_body = cotravHotelOptionEmailBody($options,$rlt,$booking_id,$check_in_formatted,$check_out_formatted,$city,$no_of_seats,$no_of_nights,$email_content_details,$remark);

            $to_emails = implode(',', $send_emails);
            $cc_emails = is_array($cc_email) ? implode(',', $cc_email) : $cc_email;
            if($flag == 'send'){
                if(count($cc_email)==0){
                    
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to_emails, $subject, $htmlContent,$email_content_details['short_name'],$email_content_details['from_email_id'], "","","");
                    // $test=sendCotravCustomizeEmail($to_emails,  $reference_no." - Hotel Results for ". $city, $htmlContent,$email_content_details['short_name'],$email_content_details['from_email_id'],"","","");  
                }else{
                    $this->sendAsyncEmail("sendCotravCustomizeEmail",$to_emails,$subject, $htmlContent,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc_emails,"","");
                    // $test= sendCotravCustomizeEmail($to_emails, $reference_no." - Hotel Results for ". $city, $htmlContent,$email_content_details['short_name'],$email_content_details['from_email_id'], $cc_emails,"","");
                
                }
            }
            
            
          
            if($flag == 'send'){
            $response = array('success' => "1", 'message' => "Hotel options for booking ID $booking_id added successfully");
            $this->response($this->json($response), 200);
            }else{
               $response = array('success' => "1", 'message' => 'Email body send successfully', 'data' => $mail_body,'subject' => $subject);
                $this->response($this->json($response), 200); 
            }
        }catch(Exception $e){
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function create_order_razorpay(){
        $api = new Api('rzp_test_go8VcTslr3QSxe', 'vQJRXCJnE5uIZ5y8Q4KjMbhV');
        $amount = $this->_request['amount'];
        try {
            $orderData = [
                'amount' => $amount, 
                'currency' => 'INR'
            ];
            $order = $api->order->create($orderData);
            if ($order) {
                $response = [
                    'id' => $order->id,
                    'amount' => $order->amount, 
                    'amount_due' => $order->amount_due,
                    'amount_paid' => $order->amount_paid,
                    'currency' => $order->currency,
                    'status' => $order->status,
                    'created_at' => $order->created_at,
                    'receipt' => $order->receipt,  
                ];
                $this->response($this->json($response), 200);
            } else {
                echo json_encode(['error' => 'Order creation failed', 'response' => $order]);
            }
        } catch (Exception $e) {
            // Handle any exception (API errors, etc.)
            echo json_encode([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }
    private function verify_payment_razorpay(){
        $secret = 'Q4QDWZNx4aMEi@@'; 
        $input = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'];
        $api = new Api('rzp_test_go8VcTslr3QSxe', 'vQJRXCJnE5uIZ5y8Q4KjMbhV');
        try {
            $api->utility->verifyWebhookSignature($input, $signature, $secret);
            $data = json_decode($input, true);
            if ($data['event'] == 'payment.captured') {
                $paymentId = $data['payload']['payment']['entity']['id'];
                $orderId = $data['payload']['payment']['entity']['order_id'];
                $amount = $data['payload']['payment']['entity']['amount'];
                echo "Payment ID: $paymentId, Order ID: $orderId, Amount: $amount";
            } else {
                echo "Received event: " . $data['event'];
            }
        } catch (Exception $e) {
            http_response_code(400); 
            echo "Error: " . $e->getMessage();
        }
    }
    private function sbtCityLists() {
       // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        // $country_code = $this->_request['country_code'];
        $username = 'TBOStaticAPITest'; 
        $password = 'Tbo@11530818'; 
        $data1 = json_decode(file_get_contents('php://input'), true);
        $country_code = $data1['CountryCode'];
        // echo (strlen($data1)); die;
        try {
            // API URL
            $url = "http://api.tbotechnology.in/TBOHolidays_HotelAPI/CityList";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            // Set the POST fields (body of the request)
            $data = json_encode([
                'CountryCode' => $country_code,
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            $auth = base64_encode($username . ":" . $password);  
            $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                $cities = $apiResponse['CityList'];
                foreach ($cities as $city) {
                    $cityName = $city['Name']; 
                    $cityCode = $city['Code'];
                    $cityParts = explode(',', $cityName);
                    $cityName = trim($cityParts[0]); 
                    $stateName = isset($cityParts[1]) ? trim($cityParts[1]) : '';
                    $query = "select * from cities";
                    $sql = mysqli_query($this->db, $query);
                    if (mysqli_num_rows($sql) > 0) {
                        $result = array();
                        while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                        {
                            $city_name = $rlt['name'];
                            if($city_name == $cityName){
                                $id = $rlt['id'];
                                $result[] = $id;
                            }
                        }
                        if (count($result) > 1 && !empty($stateName)) {
                            $filteredResults = array();
                            foreach ($result as $id) {
                                $stateQuery = "SELECT states.name as state_name FROM cities left join states on states.id = cities.state_id WHERE cities.id = $id";
                                $stateSql = mysqli_query($this->db, $stateQuery);
                                if ($stateSql && mysqli_num_rows($stateSql) > 0) {
                                    $stateRow = mysqli_fetch_array($stateSql, MYSQLI_ASSOC);
                                    $dbState = $stateRow['state_name'];
                                    if ($dbState == $stateName) {
                                        $filteredResults[] = $id;
                                    }
                                }
                            }
                            if (!empty($filteredResults)) {
                                foreach ($filteredResults as $filteredId) {
                                    $updateQuery = "UPDATE cities SET tbo_city_code = '$cityCode' WHERE id = '$filteredId'";
                                    mysqli_query($this->db, $updateQuery);
                                }
                            }
                        }else {
                            if (!empty($result)) {
                                foreach ($result as $id) {
                                    $updateQuery = "UPDATE cities SET tbo_city_code = '$cityCode' WHERE id = '$id'";
                                    mysqli_query($this->db, $updateQuery);
                                }
                            }
                        }
                    }
                }
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function addSbtHotelBookingDetails(){
        // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $EndUserIp = $data['EndUserIp'];
        $BookingId = $data['BookingId'];
        $TokenId = $data['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/GetBookingDetail";
            $username = 'BAI'; 
        $password = 'Bai@12345'; 
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'EndUserIp' => $EndUserIp,
                'BookingId' => $BookingId,
                'TokenId' => $TokenId
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }    
    }
    private function addSbtHotelBookingGenerateVoucher(){
        // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $EndUserIp = $data['EndUserIp'];
        $BookingId = $data['BookingId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "https://HotelBE.tektravels.com/hotelservice.svc/rest/GenerateVoucher";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'EndUserIp' => $EndUserIp,
                'BookingId' => $BookingId
           ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }    
    }
    private function getPeoplewithId() {
        $data = json_decode(file_get_contents('php://input'), true);
        $people_ids = $data['people_ids'];
        if (isset($people_ids) && is_array($people_ids) && count($people_ids) > 0) {
            $result = array();
            try {
                // Loop through all the people_ids
                foreach ($people_ids as $people_id) {
                    // Sanitize the people_id to prevent SQL injection
                    $people_id = mysqli_real_escape_string($this->db, $people_id);
                    // Prepared statement to prevent SQL injection
                    $query = "SELECT * FROM people WHERE id = ?";
                    if ($stmt = mysqli_prepare($this->db, $query)) {
                        mysqli_stmt_bind_param($stmt, "s", $people_id); // 's' indicates string
                        mysqli_stmt_execute($stmt);
                        $sql_result = mysqli_stmt_get_result($stmt);
                        // Fetch result
                        $rlt = mysqli_fetch_array($sql_result, MYSQLI_ASSOC);
                        if ($rlt) {
                            // If we have data, push it to the result array
                            array_push($result, $rlt);
                        }
                        // Close the statement
                        mysqli_stmt_close($stmt);
                    } else {
                        throw new Exception("Error preparing the query.");
                    }
                }
                // After the loop, check if we have any results
                if (count($result) > 0) {
                    // If we have data, return it as a success response
                    $success = array(
                        'success' => "1",
                        "error" => "",
                        "response" => $result
                    );
                    $this->response($this->json($success), 200);
                } else {
                    // If no results found, return a failure response
                    $response = array(
                        'success' => "0",
                        'error' => 'No Result Found'
                    );
                    $this->response($this->json($response), 200);
                }
            } catch (Exception $e) {
                // Catch any exceptions and return an error response
                $response = array(
                    'success' => "0",
                    'error' => $e->getMessage(),
                );
                $this->response($this->json($response), 200);
            }
        } else {
            // If the input is invalid (missing or empty people_ids)
            $response = array(
                'success' => "0",
                'error' => 'Invalid input, people_ids must be a non-empty array.',
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelSendChangeRequest() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $BookingMode = $data['BookingMode'];
        $RequestType = $data['RequestType'];
        $Remarks = $data['Remarks'];
        $BookingId = $data['BookingId'];
        $EndUserIp = $data['EndUserIp'];
        $TokenId = $data['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/SendChangeRequest";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'BookingMode' => $BookingMode,
                'RequestType' => $RequestType,
                'Remarks' => $Remarks,
                'BookingId' => $BookingId,
                'EndUserIp' => $EndUserIp,
                'TokenId' => $TokenId
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function sbtHotelGetChangeRequest() {
         // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $BookingMode = $data['BookingMode'];
        $ChangeRequestId = $data['ChangeRequestId'];
        $EndUserIp = $data['EndUserIp'];
        $TokenId = $data['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/GetChangeRequestStatus";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'BookingMode' => $BookingMode,
                'ChangeRequestId' => $ChangeRequestId,
                'EndUserIp' => $EndUserIp,
                'TokenId' => $TokenId
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function showHotelOptionsToApprover(){
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try{
            $query = "SELECT * from hotel_sbt_options `b` WHERE b.booking_id = $booking_id";
            $sql2 = mysqli_query($this->db, $query);
            $result = array();   
            if (mysqli_num_rows($sql2) > 0) {
                while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    $option_id=$row['id'];
                    $query1 = "SELECT id `option_room_id`,room_type,meal_plan,base_fare,tax,total_fare,is_approved,gst_total,per_night_price,per_night_gst from hotel_options_room_types `b` WHERE b.hotel_option_id = $option_id";
                
                    $sql3 = mysqli_query($this->db, $query1);
                    $rltt=array();

                      while ($row1 = mysqli_fetch_array($sql3, MYSQLI_ASSOC)) {
                        $rltt[]=$row1;
                      }
                      $row['Rooms']=$rltt;
                    array_push($result, $row);           
                }
            }
            if(!empty($result)){
                $response = array(
                    'success' => "1",
                    'result' => $result,
                );
                $this->response($this->json($response), 200);
            }else{
                $response = array(
                    'success' => "0",
                    'error' => "No Result Found",
                );
                $this->response($this->json($response), 200);
            }  
        }catch (Exception $e) {
                // Catch any exceptions and return an error response
                $response = array(
                    'success' => "0",
                    'error' => $e->getMessage(),
                );
                $this->response($this->json($response), 200);
        }         
    }
    private function hotelSbtOptionsApproved(){
        $ids = $this->_request['option_room_ids'];
        $option_ids = json_decode($ids);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $status_auth1 = $this->_request['status_auth1'];
        $status_auth2 = $this->_request['status_auth2'];
        try{
           
            foreach($option_ids as $option_id){
                mysqli_query($this->db, "Update hotel_options_room_types set is_approved = 1 where id='$option_id'");
            }

             mysqli_query($this->db, "Update hotel_bookings set status_auth1 = '$status_auth1',status_auth2='$status_auth2' where id='$booking_id'");

            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }
            $response = array(
                'success' => "1",
                'message' => "The selected hotels have been successfully approved.",
            );
            $this->response($this->json($response), 200);
        }catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function showHotelOptionsApproved(){
        $booking_id = $this->_request['booking_id'];
        try{
            $query = "SELECT 
                ort.*,
                b.booking_id,
                b.hotel_code,
                b.booking_code,
                b.total_fare AS `option_fare`,
                b.tax AS `option_tax`,
                b.checkin_date,
                b.checkout_date,
                b.no_of_seats,
                b.city,
                b.hotel_name,
                b.hotel_address,
                b.source,
                b.gst_total as total_gst,
                hb.city_id,
                c.state_id,
                s.country_id,
                coun.country_code
            FROM hotel_sbt_options `b`
            INNER JOIN hotel_options_room_types `ort` 
                ON b.id = ort.hotel_option_id
            INNER JOIN hotel_bookings hb 
                ON b.booking_id = hb.id
            INNER JOIN cities c 
                ON hb.city_id = c.id
            INNER JOIN states s 
                ON c.state_id = s.id
            INNER JOIN countries coun 
                ON s.country_id = coun.id
            WHERE ort.is_approved = 1 and b.booking_id = $booking_id";
            $sql2 = mysqli_query($this->db, $query);
            $result = array();   
            if (mysqli_num_rows($sql2) > 0) {
                while ($row = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) {
                    array_push($result, $row);           
                }
            }
            if(!empty($result)){
                $response = array(
                    'success' => "1",
                    'result' => $result,
                );
                $this->response($this->json($response), 200);
            }else{
                $response = array(
                    'success' => "0",
                    'error' => "No Result Found",
                );
                $this->response($this->json($response), 200);
            }  
        }catch (Exception $e) {
                // Catch any exceptions and return an error response
                $response = array(
                    'success' => "0",
                    'error' => $e->getMessage(),
                );
                $this->response($this->json($response), 200);
        }
    }
    private function getTravelPolicyByPeople(){
        $token_id = $this->_request['access_token'];
        // $people_id = $this->checkPeople($token_id);
        $people_id = $this->_request['people_id'];
        $query = "SELECT 
            d.name AS designation_name,
            hbp.max_budget AS hotel_budget,hbp.tier as hotel_tier,hbp.meal_plan as hotel_meal_plan, GROUP_CONCAT(DISTINCT c.name ORDER BY c.name ASC) AS hotel_city_names,
            GROUP_CONCAT(DISTINCT hc.hotel_category ORDER BY hc.hotel_category ASC) AS hotel_categories
        FROM people p
        LEFT JOIN designations d ON d.id = p.designation
        INNER JOIN hotel_budget_policies hbp ON hbp.designation_id = d.id
        LEFT JOIN cities c ON FIND_IN_SET(c.id, hbp.cities)
        LEFT JOIN hotel_categories hc ON FIND_IN_SET(hc.id, hbp.hotel_category_id)
        WHERE p.id = '$people_id' 
        group by p.id,hbp.tier";
        $sql = mysqli_query($this->db, $query);
        if (mysqli_num_rows($sql) > 0) 
        {
            $logs = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
            {
                        $meal = $rlt['hotel_meal_plan'];
                        $meal_values = explode(',', $meal);
                        $meal_names = array();
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        $rlt['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        $tier = $rlt['hotel_tier'];
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt['hotel_eligibility_tier'] = $tier_name;
                array_push($logs,$rlt);
            }
            $response = array(
                'success' => "1",
                'error' => "0",
                'result' => $logs
            );
            $this->response($this->json($response), 200);
        }else{
            $response = array(
                'success' => "0",
                'error' => "1",
                'message' => "No Result Found"
            );
            $this->response($this->json($response), 200);
        }
    }
    
    private function getSpocWiseHotelRmAnalytics(){
    try{
        $year = $this->_request['year'];
        $month = $this->_request['month'];
        $filter_by = $this->_request['filter_by'];
        $filter_from_date = $this->_request['filter_from_date']. " 00:00:00";
        $filter_to_date = $this->_request['filter_to_date']. " 23:59:59";
        $spoc_id = $this->_request['spoc_id'];
        $query="SELECT ta.username, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS Pending,
          SUM(CASE WHEN b.status_auth_taxivaxi = '1' THEN 1 ELSE 0 END) AS Accepted,
          SUM(CASE WHEN b.status_auth_taxivaxi = '3' THEN 1 ELSE 0 END) AS Assigned,
          SUM(CASE WHEN b.status_auth_taxivaxi = '2' THEN 1 ELSE 0 END) AS Cancelled FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) ";
          if(!$year && !$month && !$filter_by){
               $query .=" AND b.arrival_datetime > now()"; 
          }
            if($year)
            $query .=" AND YEAR(b.arrival_datetime)='$year' AND MONTH(b.arrival_datetime)='$month'";
            if($filter_by == '0'){
			if( $filter_from_date == $filter_to_date){}
			else
			$query .= " AND b.booking_date between '$filter_from_date' and '$filter_to_date'";
			}	
			elseif($filter_by == '1'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.arrival_datetime between '$filter_from_date' and '$filter_to_date'";
			}elseif($filter_by == '2'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.tba_update_date between '$filter_from_date' and '$filter_to_date'";
			}elseif($filter_by == '3'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.taxivaxi_assign_time between '$filter_from_date' and '$filter_to_date'";
			}
			elseif($filter_by == '4'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.dep_datetime between '$filter_from_date' and '$filter_to_date'";
			}
		if($spoc_id){
		    $query .=" AND u.id='$spoc_id'";
		}
        $query .=" GROUP BY ta.id ORDER BY ta.username";
        $sql=mysqli_query($this->db,$query);
        $result=array();
        while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
            $result[]=$rlt;
        }
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }catch(Exception $e){
     $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);   
    }
    }
    private function getSpocWiseTCSBookingRmAnalytics(){
        try{
            $query="SELECT ta.id, ta.username, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS Pending, SUM(CASE WHEN b.status_auth_taxivaxi = '3' AND b.taxivaxi_assign_time >= CURDATE() THEN 1 ELSE 0 END) AS Assigned FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats > 0 GROUP BY ta.id ORDER BY ta.username;";

            /*$query="SELECT u.id, u.user_name `username`, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS Pending, SUM(CASE WHEN b.status_auth_taxivaxi = '3' AND b.taxivaxi_assign_time >= CURDATE() THEN 1 ELSE 0 END) AS Assigned FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id LEFT JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats > 0 GROUP BY u.id HAVING Pending > 0 OR Assigned > 0 ORDER BY u.user_name";*/

            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }   
    }
    private function getSpocWiseNonTCSBookingRmAnalytics(){
        try{
            $query="SELECT a.id, a.corporate_name, SUM(CASE WHEN b.status_auth_taxivaxi IN (0,1) THEN 1 ELSE 0 END) AS pending, SUM(CASE WHEN b.status_auth_taxivaxi = '3' AND b.taxivaxi_assign_time >= CURDATE() THEN 1 ELSE 0 END) AS assigned FROM `hotel_bookings` `b` INNER JOIN admins `a` ON b.admin_id = a.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id != 1 AND b.arrival_datetime > '2025-04-01' GROUP BY a.id HAVING pending > 0 ORDER BY `pending` DESC;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }   
    }
    private function getTCSBookingTBAAnalytics(){
        try{
            $query="SELECT b.city_id, c.name `city_name`, u.user_name `spoc_name`, COUNT(b.id) AS pending_bookings, SUM(b.days) AS pending_nights FROM `hotel_bookings` `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN cities `c` ON b.city_id = c.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats = 0 AND b.status_auth_taxivaxi IN (0,1) GROUP BY b.city_id HAVING pending_bookings > 0 ORDER BY `pending_bookings` DESC;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }   
    }
    private function getTCSTBASoftAssignBookingAnalytics(){
        try{
            $query="SELECT b.city_id, c.name `city_name`, h.hotel_name, COUNT(b.id) AS pending_bookings, SUM(b.days) AS pending_nights FROM `hotel_bookings` `b` INNER JOIN hotels `h` ON b.tba_hotel_id = h.id INNER JOIN cities `c` ON h.city_id = c.id WHERE b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.admin_id = 1 AND b.no_of_seats = 0 AND (b.is_offline = 0 AND b.booking_email = '') AND b.status_auth_taxivaxi IN (0,1) GROUP BY b.tba_hotel_id HAVING pending_bookings > 0 ORDER BY `pending_bookings` DESC";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }   
    }
    private function getSpocWiseHotelRmAnalyticsWithTAT(){
    try{
        $spoc_id = $this->_request['spoc_id'];
        $filter_by = $this->_request['filter_by'];
        $filter_from_date = $this->_request['filter_from_date']. " 00:00:00";
        $filter_to_date = $this->_request['filter_to_date']. " 23:59:59";
        $year = $this->_request['year'];
        $month = $this->_request['month'];
       
        // Compute TAT hours once per booking, then aggregate by RM.
        $query="SELECT
                ta.id,
                ta.username,
                SUM(CASE WHEN tat.tat_hours < 12 THEN 1 ELSE 0 END) AS `Pending (<12 Hrs)`,
                SUM(CASE WHEN tat.tat_hours BETWEEN 12 AND 24 THEN 1 ELSE 0 END) AS `Pending (12-24 Hrs)`,
                SUM(CASE WHEN tat.tat_hours > 24 THEN 1 ELSE 0 END) AS `Pending (>24 Hrs)`
            FROM (
                SELECT
                    b.user_id,
                    TIMESTAMPDIFF(
                        HOUR,
                        CASE
                            WHEN b.auth_accept_time IS NOT NULL AND b.tba_update_date IS NOT NULL THEN GREATEST(b.auth_accept_time, b.tba_update_date)
                            WHEN b.auth_accept_time IS NOT NULL AND b.tba_update_date IS NULL AND b.is_tba_booking = 0 THEN b.auth_accept_time
                            WHEN b.auth_accept_time IS NULL AND b.tba_update_date IS NOT NULL THEN b.tba_update_date
                            ELSE NULL
                        END,
                        b.arrival_datetime
                    ) AS tat_hours
                FROM hotel_bookings `b`
                WHERE b.arrival_datetime > NOW()
                    AND b.no_of_seats > 0
                    AND b.status_spoc = 1
                    AND (b.status_auth1 = 1 OR b.status_auth2 = 1)
                    AND (b.status_auth1 != 2 AND b.status_auth2 != 2)
                    AND b.status_employee = 1
                    AND b.status_auth_taxivaxi IN (0,1)"; 
		if($spoc_id){
		    $query .=" AND b.user_id='$spoc_id'";
		}
		if($year)
        $query .=" AND YEAR(b.arrival_datetime)='$year' AND MONTH(b.arrival_datetime)='$month'";
		if($filter_by == '0'){
			if( $filter_from_date == $filter_to_date){}
			else
			$query .= " AND b.booking_date between '$filter_from_date' and '$filter_to_date'";
			}	
			elseif($filter_by == '1'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.arrival_datetime between '$filter_from_date' and '$filter_to_date'";
			}elseif($filter_by == '2'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.tba_update_date between '$filter_from_date' and '$filter_to_date'";
			}elseif($filter_by == '3'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.taxivaxi_assign_time between '$filter_from_date' and '$filter_to_date'";
			}
			elseif($filter_by == '4'){
				if( $filter_from_date == $filter_to_date){}
				else
				$query .= " AND b.dep_datetime between '$filter_from_date' and '$filter_to_date'";
			}
        $query .=" ) tat
            INNER JOIN users `u` ON tat.user_id = u.id
            INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids)
            WHERE tat.tat_hours IS NOT NULL
            GROUP BY ta.id
            ORDER BY ta.username";
        $sql=mysqli_query($this->db,$query);
        $result=array();
        while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
            $result[]=$rlt;
        }
        $success = array('success' => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    }catch(Exception $e){
     $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);   
    }
    }
    private function getPreviousHotelOfSameCity(){
        try{
            $city_id = $this->_request['city_id'];
            $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
            $query="SELECT DISTINCT hb2.reference_no,hb2.booking_date,h.id `hotel_id`,h.hotel_name, h.hotel_contact, ROUND(hi2.paid_by_taxivaxi / hi2.vendor_room_nights, 2) AS per_night_price, CASE WHEN hi2.is_vendor_gst_applicable = 1 THEN 'Yes' ELSE 'No' END AS gst_status
                FROM hotel_bookings hb2 INNER JOIN hotels h ON hb2.hotel_id = h.id INNER JOIN hotel_invoice hi2 ON hb2.id = hi2.booking_id
                WHERE hb2.city_id = '$city_id'
                AND hb2.id != '$booking_id' GROUP BY hb2.hotel_id ORDER BY hb2.created DESC LIMIT 3; ";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }
    }
    private function downloadPendingPayments()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $type = $this->_request['gst_type'];
        $download_gst_date = $this->_request['download_gst_date'];
        $filter_by = $this->_request['filter_by'];
        list($from_date, $to_date) = explode(' - ', $download_gst_date);
        $query = "SELECT hb.*, a.corporate_name,hi.total_ex_tax, hi.paid_by_taxivaxi, h.upi_qr_code,h.beneficiary_name, h.beneficiary_account_no, h.bank_name, h.ifsc_code, r.request_taxivaxi_user_id, r.requested_date_of_payment,r.requested_amount,r.requested_account_no,r.upi_qr_code, r.request_type, r.request_comment,r.requested_at,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.payment_date, r.voucher,r.responded_at,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid, hi.is_vendor_gst_applicable, u.user_name, u.user_contact,hi.is_vender_gst_verified,hi.vendor_gst_verified_remark,
        r.requested_beneficiary_name,r.requested_bank_name,r.requested_ifsc_code,hbe.pan_no,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                    left join admins `a` on hb.admin_id = a.id
                     left join hotel_billing_entities `hbe` 
                        ON h.id = hbe.hotel_id
                    AND hbe.is_deleted = 0 
                    AND hbe.is_verified = 1
                    AND hbe.id = (
                            SELECT MAX(id) 
                            FROM hotel_billing_entities 
                            WHERE hotel_id = h.id 
                            AND is_verified = 1 
                            AND is_deleted = 0
                        )
                    WHERE r.payment_status IN (3,4) and r.accept_request = 0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0'
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime ";
        $sql = mysqli_query($this->db, $query);
        try {
            $result = array();
            $sr_no = 1;
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $rlt2 = array();
                $booking_id = $rlt['id'];
                $rlt2['Transaction Type (N ├втВмтАЬ NFET, R ├втВмтАЬ RTGS & I - Fund Transfer in HDFC Bank account)'] = $sr_no;
                $rlt2['PAN NO'] = $rlt['pan_no'];
                $rlt2['Beneficiary Code (Mandatory In case of Fund Transfer only)'] = '';
                $rlt2['Beneficiary Account Number'] = "'" . $rlt['requested_account_no'] . "";
                $rlt2['Instrument Amount'] = $rlt['requested_amount'];
                $rlt2['TDS Amount'] = $rlt['tds_amount'];
                $rlt2['Net Payable'] =floatval($rlt['paid_by_taxivaxi']) - floatval($rlt['amount_paid'])-floatval($rlt['tds_amount']);
                $rlt2['Beneficiary Name (Upto 40 character without any special character)'] = $rlt['requested_beneficiary_name'];
                $rlt2['Drawee Location'] = '';
                $rlt2['Print Location'] = '';
                $rlt2['Bene Address 1'] = '';
                $rlt2['Bene Address 2'] = '';
                $rlt2['Bene Address 3'] = '';
                $rlt2['Bene Address 4'] = '';
                $rlt2['Bene Address 5'] = '';
                $rlt2['Instruction Reference Number'] = '';
                $rlt2['Customer Reference Number(Which needs to be reflected in statement upto character upto 20)'] = $rlt['reference_no'];
                $rlt2['Payment details 1'] = '';
                $rlt2['Payment details 2'] ='';
                $rlt2['Payment details 3'] = '';
                $rlt2['Payment details 4'] = '';
                $rlt2['Payment details 5'] = '';
                $rlt2['Payment details 6'] = '';
                $rlt2['Payment details 7'] = '';
                $rlt2['Cheque Number'] = '';
                $rlt2['Chq / Trn Date (DD/MM/YYYY)'] = '';
                $rlt2['MICR Number'] = '';
                $rlt2['IFSC Code'] = $rlt['requested_ifsc_code'];
                $rlt2['Bene Bank Name'] = $rlt['requested_bank_name'];
                $rlt2['Bene Bank Branch Name'] = '';
                $rlt2['Beneficiary email id'] = '';
                $rlt2['Payment Details'] = $rlt['requested_account_no'];
                $rlt2['Payment Request Date'] = $rlt['requested_date_of_payment'];
                
                $sr_no++;
                array_push($result, $rlt2);
            }
            if (count($result) > 0) {
                $response = array('success' => "1", 'Bookings' => $result);
                $this->response($this->json($response), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    public function softAssignHotelForBooking()
    {
        try{
            $token_id = $this->_request['access_token'];
            $admin = $this->checkTaxivaxiAdmin($token_id);
            $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
            $hotel_id = $this->_request['hotel_id'];
            mysqli_query($this->db,"UPDATE hotel_bookings SET tba_hotel_id='$hotel_id' where id='$booking_id'");
            if (mysqli_error($this->db)) {
                $response = array('success' => "0", 'error' => mysqli_error($this->db));
                $this->response($this->json($response), 200);
            }else{
                mysqli_query($this->db, "INSERT INTO hotel_soft_assign_log(booking_id,hotel_id,assign_by,assign_at) VALUES ('$booking_id','$hotel_id','$admin',NOW())");
                $success = array('success' => "1", "error" => 0, "message" => "Hotel Soft Assign Successfully." );
                $this->response($this->json($success), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function acceptmultipleRequest()
    {
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $bookings = $this->_request['bookings'];
        try {
            $idsss = explode(",", $bookings);
            foreach ($idsss as $id) {
                $id = trim($id);
                $query_paid2 = "UPDATE hotel_payment_requests SET accept_request = 1,accepted_by  = '$auth_id',accepted_date=NOW()  WHERE id=" . $id;
                mysqli_query($this->db, $query_paid2);
                mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Accept',NOW(),'','$auth_id')");
            }
            $success = array(
                'success' => "1",
                'message' => "Payment Request Accepted Successfully",
                'error' => '',
            );
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function getvendorgsthotel(){
        try{
            $hotel_id = $this->_request['hotel_id'];
            $query="SELECT 
                CASE 
                    WHEN hi2.is_vendor_gst_applicable IN (1, 2, 3) THEN 1 
                    ELSE 0 
                END AS is_vendor_gst_applicable
            FROM 
                hotel_bookings hb2 
            INNER JOIN 
                hotels h ON hb2.hotel_id = h.id 
            INNER JOIN 
                hotel_invoice hi2 ON hb2.id = hi2.booking_id 
            WHERE 
                hb2.hotel_id = '$hotel_id' 
            group by hb2.hotel_id
            ORDER BY 
                hb2.created DESC 
            LIMIT 3;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }
    }
    function isValidMobile($mobile) {
        // Check if not empty, numeric, does not start with 0, and is exactly 10 digits
        return (!empty($mobile) && is_numeric($mobile) && strlen($mobile) == 10 && $mobile[0] != '0') ? 1 : 0;
    }
    function isValidEmail($email) {
        // Check if it's a string, not empty, and a valid email format
        return (is_string($email) && !empty(trim($email)) && filter_var($email, FILTER_VALIDATE_EMAIL)) ? 1 : 0;
    }
    private function updateBounceEntry()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $bounce_request_id = $this->_request['payment_request_id'];
        $bounce_amount = $this->_request['amount'];
        $bounce_remark = $this->_request['remark'];
        try {
            $query="SELECT voucher from hotel_payment_requests where id='$bounce_request_id'";
            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $voucher = $rlt['voucher'];
            $query = "INSERT into hotel_payment_bounce_requests (booking_id, payment_request_id, amount, bounce_added_by,remark,old_payment_voucher)
					values ('$booking_id','$bounce_request_id','$bounce_amount','$auth_id','$bounce_remark','$voucher')";
            mysqli_query($this->db, $query);
            $query = "UPDATE hotel_payment_requests SET is_request_bounce=1 WHERE id='$bounce_request_id'";
            mysqli_query($this->db, $query);
            $query = "UPDATE hotel_bookings SET is_payment_complete=0 
            WHERE id='$booking_id'"; 
            mysqli_query($this->db, $query);
            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$bounce_request_id','Bounce',NOW(),'','$auth_id')");
            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Updated Successfully!',
                    'Matrix_id' => $bounce_request_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function editBounceEntry()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $payment_request_id = $this->_request['payment_request_id'];
        $bounce_id = $this->_request['bounce_request_id'];
        $bounce_bank_name = $this->_request['bounce_bank_name'];
        $bounce_beneficiary_name = $this->_request['bounce_beneficiary_name'];
        $bounce_account_no = $this->_request['bounce_account_no'];
        $bounce_ifsc = $this->_request['bounce_ifsc'];
        $upi_qr_code = $this->_request['upi_qr_code'];
        
        try {
            $query = "UPDATE hotel_payment_bounce_requests SET account_number='$bounce_account_no',beneficiary_name='$bounce_beneficiary_name',
            ifsc_code='$bounce_ifsc',beneficiary_bank_name='$bounce_bank_name',upi_qr_code='$upi_qr_code' WHERE id='$bounce_id'";
            mysqli_query($this->db, $query);
            $query = "UPDATE hotel_payment_requests SET is_request_bounce=0,requested_account_no='$bounce_account_no',requested_beneficiary_name='$bounce_beneficiary_name',
            requested_ifsc_code='$bounce_ifsc',requested_bank_name	='$bounce_bank_name',payment_status =4 ,accept_request = 0 ,upi_qr_code='$upi_qr_code'
            WHERE id='$payment_request_id'";
            mysqli_query($this->db, $query);
            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_request_id','Bounce - Payment Re-raised',NOW(),'','$auth_id')");
            $query = "UPDATE hotel_bookings SET is_payment_complete=0 
            WHERE id='$booking_id'"; 
            mysqli_query($this->db, $query);
            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Updated Successfully!',
                    'Matrix_id' => $bounce_id,
                );
                $success = array(
                    'success' => "1",
                    "error" => "",
                    "response" => $result,
                );
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db),
                );
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }
    }
    private function pendingpaymentrequestids() {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        $file_booking = $this->_request['file_booking'];
        try {
            // Download the Excel file from S3
            $temp_file = tempnam(sys_get_temp_dir(), 'xlsx_');
            file_put_contents($temp_file, file_get_contents($file_booking)); // You may need to auth this download
            $xlsx = new SimpleXLSX($temp_file);
            $rows = $xlsx->rows();
            unlink($temp_file); // Clean up temp file
            if (count($rows) < 2) {
                throw new Exception("Excel file is empty or has no data rows.");
            }
            array_shift($rows); // Skip header
            $inserted = 0;
            $insertLogQuery = "INSERT INTO hotel_excel_entered_in_busy (excel, auth_id) VALUES ('$file_booking', '$admin_id')";
                mysqli_query($this->db, $insertLogQuery);
                $excel_insert_id = mysqli_insert_id($this->db);
            foreach ($rows as $row) {
                $booking_id = mysqli_escape_string($this->db, trim($row[0]));
                $query="select invoice_id from hotel_bookings where reference_no= '$booking_id'";
                $sql=mysqli_query($this->db,$query);
                $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
                $invoice_id = $rlt['invoice_id'];
                $query = "UPDATE hotel_invoice SET entered_in_busy=1, hotel_excel_entered_id = '$excel_insert_id' WHERE id='$invoice_id'";
                mysqli_query($this->db, $query);
                $inserted++;
            }
            $response = array(
                'success' => "1",
                'message' => "$inserted records updated successfully.",
                'error' => ''
            );
            $this->response($this->json($response), 200);
        } catch (Exception $e) {
            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );
            $this->response($this->json($response), 200);
        }
    }

        private function getPendingInvoiceAnalyticsDetails(){
        try{

            $token_id = $this->_request['access_token'];
            // $auth_id = $this->checkTaxivaxiAdmin($token_id);

            $query="SELECT COUNT(hi.id) AS tcs_invoice_pending_count, SUM(hi.vendor_tax_amount) AS total_gst,SUM(hi.vendor_taxable_amount) tcs_pending_invoice_base_amount,SUM(hi.paid_by_taxivaxi) tcs_pending_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 AND hb.status_auth_taxivaxi = 3 AND hb.admin_id = 1 AND hb.dep_datetime >='2024-04-01' AND hb.dep_datetime < NOW()";


            $query2="SELECT COUNT(CASE WHEN hi.is_vendor_gst_paid = 1 THEN 1 ELSE NULL END) AS count_gst_invoice_uploaded, SUM(hi.vendor_tax_amount) AS uploaded_invoice_total_gst,SUM(hi.vendor_taxable_amount) AS uploaded_invoice_total_base_amount,SUM(hi.paid_by_taxivaxi) AS uploaded_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id
            WHERE hi.is_vendor_gst_paid = 1 AND hi.status != '8' AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW();";


            $query1="SELECT COUNT(hi.id) AS non_tcs_invoice_pending_count, SUM(hi.vendor_tax_amount) AS total_gst,SUM(hi.vendor_taxable_amount) non_tcs_pending_invoice_base_amount,SUM(hi.paid_by_taxivaxi) non_tcs_pending_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 AND hb.status_auth_taxivaxi = 3 AND hb.admin_id != 1 AND hb.dep_datetime >='2024-04-01' AND hb.dep_datetime < NOW();";

            $query3="SELECT COUNT(hb.id) AS count_gst_invoice_rejected, SUM(hi.vendor_tax_amount) AS rejected_invoice_total_gst,SUM(hi.vendor_taxable_amount) AS rejected_invoice_total_base_amount,SUM(hi.paid_by_taxivaxi) AS rejected_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vender_gst_verified = 2 and hb.status_auth_taxivaxi = 3 AND hb.dep_datetime>'2024-04-01' AND hb.dep_datetime<NOW() AND hi.status !=8 ORDER BY hb.dep_datetime DESC;";

            $query4="SELECT COUNT(hi.id) AS gst_invoice_not_receive_count, SUM(hi.vendor_tax_amount) AS total_gst,SUM(hi.vendor_taxable_amount) gst_invoice_not_receive_base_amount,SUM(hi.paid_by_taxivaxi) gst_invoice_not_receive_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 1 AND hb.status_auth_taxivaxi = 3 AND hi.gst_input_received_status = 2 AND hi.entered_in_busy = 1 AND hb.dep_datetime >='2024-04-01' AND hb.dep_datetime < NOW()";

            $query5="SELECT COUNT(hi.id) AS total_invoice_pending_count, SUM(hi.vendor_tax_amount) AS total_gst,SUM(hi.vendor_taxable_amount) total_pending_invoice_base_amount,SUM(hi.paid_by_taxivaxi) total_pending_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id WHERE hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 AND hb.status_auth_taxivaxi = 3 AND hb.dep_datetime >='2024-04-01' AND hb.dep_datetime < NOW()";


            $sql=mysqli_query($this->db,$query);

            $sql1=mysqli_query($this->db,$query1);

            $sql2=mysqli_query($this->db,$query2);

            $sql3=mysqli_query($this->db,$query3);

            $sql4=mysqli_query($this->db,$query4);

            $sql5=mysqli_query($this->db,$query5);



            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

            $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);

            $rlt2=mysqli_fetch_array($sql2,MYSQLI_ASSOC);

            $rlt3=mysqli_fetch_array($sql3,MYSQLI_ASSOC);

            $rlt4=mysqli_fetch_array($sql4,MYSQLI_ASSOC);

            $rlt5=mysqli_fetch_array($sql5,MYSQLI_ASSOC);

            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>['tcs_invoice_pending_data'=>$rlt,'non_tcs_invoice_pending_data'=>$rlt1,'invoice_uploaded_data'=>$rlt2,'rejected_invoice_data'=>$rlt3,'input_not_receive_data'=>$rlt4,'total_invoice_pending_data'=>$rlt5]);

            $this->response($this->json($success), 200);

        }catch (Exception $e) {

            $response = array( 'success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }

    }

    // All slab data of TCS not applied any condition
    private function getTcsSlabBaseAnalyticsData(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT 
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN 1 ELSE 0 END) AS count_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN 1 ELSE 0 END) AS count_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN 1 ELSE 0 END) AS count_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN 1 ELSE 0 END) AS count_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN 1 ELSE 0 END) AS count_greater_120_days,
                --  (total nights)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_greater_120_days,
                -- (Total taxable Amount amounts)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_greater_120_days,
                -- (GST amounts)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_greater_120_days
                FROM hotel_bookings hb 
                INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id 
                WHERE hb.admin_id = 1 
                    AND hi.status != '8' 
                    AND hb.dep_datetime>= '2024-04-01'  
                    AND hi.is_vendor_gst_applicable = 1 
                    AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0";
            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$rlt);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // All slab data of Non TCS not applied any condition
    private function getNonTcsSlabBaseAnalyticsData(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT 
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN 1 ELSE 0 END) AS count_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN 1 ELSE 0 END) AS count_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN 1 ELSE 0 END) AS count_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN 1 ELSE 0 END) AS count_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN 1 ELSE 0 END) AS count_greater_120_days,
                --  (total nights)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_room_nights ELSE 0 END) AS total_night_greater_120_days,
                -- (Total Amount amounts)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_taxable_amount ELSE 0 END) AS total_amount_greater_120_days,
                -- (GST amounts)
                SUM(CASE WHEN hb.dep_datetime <= NOW() AND hb.dep_datetime > NOW() - INTERVAL 30 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_within_30_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 30 DAY AND hb.dep_datetime > NOW() - INTERVAL 60 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_30_and_60_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 60 DAY AND hb.dep_datetime > NOW() - INTERVAL 90 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_60_and_90_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 90 DAY AND hb.dep_datetime > NOW() - INTERVAL 120 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_between_90_and_120_days,
                SUM(CASE WHEN hb.dep_datetime <= NOW() - INTERVAL 120 DAY THEN hi.vendor_tax_amount ELSE 0 END) AS gst_greater_120_days
                FROM hotel_bookings hb 
                INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id 
                WHERE hb.admin_id != 1 
                    AND hi.status != '8' 
                    AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW()
                    AND hi.is_vendor_gst_applicable = 1 
                    AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0";
            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$rlt);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // All statewise TCS & Non TCS data
    private function stateWiseHotelInvoiceGstAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT s.name AS state_name, COUNT(hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights,SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount
               FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN cities c ON hb.city_id = c.id
            INNER JOIN states s ON c.state_id = s.id
            WHERE hi.status != '8' AND hb.admin_id = '1' AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW() AND hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0
            GROUP BY s.id
            ORDER BY gst_amount DESC;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result['tcs_state_wise_analytics_data'][]=$rlt;
            }
            $query1="SELECT s.name AS state_name, COUNT(hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights,SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount
               FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN cities c ON hb.city_id = c.id
            INNER JOIN states s ON c.state_id = s.id
            WHERE hi.status != '8' AND hb.admin_id != '1' AND hb.dep_datetime>= '2024-04-01' AND hb.dep_datetime < NOW() AND hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0
            GROUP BY s.id
            ORDER BY gst_amount DESC";
            $sql1=mysqli_query($this->db,$query1);
            $result['non_tcs_state_wise_analytics_data']=[];
            while($rlt=mysqli_fetch_array($sql1,MYSQLI_ASSOC)){
                $result['non_tcs_state_wise_analytics_data'][]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // All hotelwise TCS & Non TCS data
    private function hotelWiseHotelInvoiceGstAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT h.hotel_name, c.name AS city_name, COUNT(DISTINCT hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights, SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount FROM hotel_bookings hb 
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id 
            INNER JOIN hotels h ON hb.hotel_id = h.id 
            INNER JOIN cities c ON h.city_id = c.id WHERE hb.admin_id = 1 AND hi.status != '8' AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW() AND hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 GROUP BY hb.hotel_id ORDER BY gst_amount DESC;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result['tcs_hotel_wise_analytics_data'][]=$rlt;
            }
            $query1="SELECT h.hotel_name, c.name AS city_name, COUNT(DISTINCT hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights, SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount FROM hotel_bookings hb 
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id 
            INNER JOIN hotels h ON hb.hotel_id = h.id 
            INNER JOIN cities c ON h.city_id = c.id WHERE hb.admin_id != 1 AND hi.status != '8' AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW() AND hi.is_vendor_gst_applicable = 1 AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 GROUP BY hb.hotel_id ORDER BY gst_amount DESC;";
            $sql1=mysqli_query($this->db,$query1);
            while($rlt=mysqli_fetch_array($sql1,MYSQLI_ASSOC)){
                $result['non_tcs_hotel_wise_analytics_data'][]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    // All portal used wise data
    private function portalUsedWiseHotelInvoiceGstAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT hb.portal_used, COUNT(hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights, SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id                         
                     WHERE hi.status != '8' AND hb.dep_datetime>= '2024-04-01' AND hb.dep_datetime < NOW() 
                    AND hi.is_vendor_gst_applicable = 1 
                    AND hi.is_vendor_gst_paid = 0 AND hi.paid_by_taxivaxi > 0 GROUP BY hb.portal_used ORDER BY gst_amount DESC";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    private function rmWiseHotelInvoiceGstAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            $query="SELECT ta.username, COUNT(hb.id) AS total_bookings, SUM(hi.vendor_room_nights) AS total_nights, SUM(hi.paid_by_taxivaxi) AS total_amount, SUM(hi.vendor_tax_amount) AS gst_amount FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id              
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids)
                    WHERE hi.status != 8 AND hb.dep_datetime >= '2024-04-01' AND hb.dep_datetime < NOW()
                    AND hi.is_vendor_gst_applicable = 1 AND hb.admin_id = 1
                    AND hi.is_vendor_gst_paid = 0 GROUP BY ta.username ORDER BY gst_amount DESC";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
            
    private function getUploadedInvoiceAnalyticsDetails(){
        try{

            $token_id = $this->_request['access_token'];
            $auth_id = $this->checkTaxivaxiAdmin($token_id);
            
            $filter_by=$this->_request['filter_by'];
            $filter_from_date = $this->_request['filter_from_date']. " 00:00:00";
            $filter_to_date = $this->_request['filter_to_date']. " 23:59:59";
            
            $query="SELECT COUNT(CASE WHEN hi.is_vendor_gst_paid = 1 THEN 1 ELSE NULL END) AS count_gst_invoice_uploaded, SUM(hi.vendor_tax_amount) AS uploaded_invoice_total_gst,SUM(hi.vendor_taxable_amount) AS uploaded_invoice_total_base_amount,SUM(hi.paid_by_taxivaxi) AS uploaded_invoice_total_amount
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id
            WHERE hi.is_vendor_gst_paid = 1 AND hi.status != '8' ";

            if($filter_by==1){
            $query .= " AND hi.vendor_gst_paid_date between '$filter_from_date' and '$filter_to_date'";
            }else{
            $query.=" AND DATE(hi.vendor_gst_paid_date) = CURDATE()";
            }

            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);

            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' => $rlt );
            $this->response($this->json($success), 200);

        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

    }
    
    private function getSpocWiseIncommingHotelRmAnalyticsWithTAT(){
        try{
            $spoc_id = $this->_request['spoc_id'];

            $query="SELECT ta.id, ta.username, COUNT(CASE WHEN b.arrival_datetime > NOW() AND b.arrival_datetime < NOW() + INTERVAL 12 HOUR THEN 1 ELSE NULL END) AS `Pending (<12 Hrs)`,
                    COUNT(CASE WHEN b.arrival_datetime >= NOW() + INTERVAL 12 HOUR AND b.arrival_datetime < NOW() + INTERVAL 24 HOUR THEN 1 ELSE NULL END) AS `Pending (12-24 Hrs)`,
                    COUNT(CASE WHEN b.arrival_datetime >= NOW() + INTERVAL 24 HOUR THEN 1 ELSE NULL END) AS `Pending (>24 Hrs)`
                    FROM hotel_bookings `b` INNER JOIN users `u` ON b.user_id = u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids) WHERE b.arrival_datetime > now() AND b.no_of_seats > 0 AND b.status_spoc = 1 AND (b.status_auth1 = 1 OR b.status_auth2 = 1) AND (b.status_auth1 != 2 AND b.status_auth2 != 2) AND b.status_employee = 1 AND b.status_auth_taxivaxi IN (0,1) AND b.admin_id=1 GROUP BY ta.id ORDER BY ta.username;";

            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1", "error" => "", "response" => $result);
            $this->response($this->json($success), 200);
        }catch(Exception $e){
        $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);   
        }
    }

    private function bookingAnalytics(){
        try{

            $token_id = $this->_request['access_token'];
            $auth_id = $this->checkTaxivaxiAdmin($token_id);

            $filter_by = $this->_request['filter_by'];
            $fromDate= $this->_request['from_date'];
            $toDate= $this->_request['to_date'];
            $from_date = $this->_request['from_date']."  00:00:00";
            $to_date = $this->_request['to_date'] . " 23:59:59";

            $result=array();
            $rltt = [
                'total_bookings' => [],
                'rm_wise_assign_data' => [],
                'client_wise_assign_data' => [],
                'spoc_wise_assign_data' => [],
                'assign_by_data' => [],
            ];

            // total booking count
            $query="SELECT COUNT(b.id) AS total_bookings 
            FROM hotel_bookings `b`
            LEFT JOIN users `u` ON b.user_id = u.id
            LEFT JOIN `groups` `g` ON b.group_id = g.id
            LEFT JOIN `group_authenticater` `ga` ON b.group_id = ga.group_id
            LEFT JOIN subgroups `sg` ON b.subgroup_id = sg.id
            LEFT JOIN subgroup_authenticater `sga` ON sga.id = sg.authenticater_id
            LEFT JOIN admins `a` ON g.admin_id = a.id";
            if($filter_by == '1'){
              $query.= " where b.arrival_datetime between '$fromDate' AND '$toDate'" ;
            }else{
            $query.="  WHERE b.status_auth_taxivaxi in (0,1,4) and ( a.has_auth_level_after_options = 1 OR (b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 in (1,4) OR b.status_auth2 in (1,4)) ) )";
            }

            $sql=mysqli_query($this->db,$query);
            $rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC);
            $rltt['total_bookings']=$rlt;

            // Total assign booking count
            $query5="SELECT count(b.id) `total_assign_bookings` from hotel_bookings `b`";

            if($filter_by == '1'){
              $query5.= " where b.taxivaxi_assign_time between '$from_date' AND '$to_date'" ;
            }else{
              $query5.= " WHERE DATE(b.taxivaxi_assign_time) = CURDATE()";  
            }

            $sql5=mysqli_query($this->db,$query5);
            $rlt5=mysqli_fetch_array($sql5,MYSQLI_ASSOC);
            $rltt['total_assign_bookings']=$rlt5;

            // Total RM wise assign booking
            $query1="SELECT COUNT(hb.id) AS total_bookings,ta.username `assigned_by_rm_name` FROM hotel_bookings `hb` INNER JOIN users `u` ON hb.user_id=u.id INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids)";
            if($filter_by == '1'){
              $query1.= " where hb.taxivaxi_assign_time between '$from_date' AND '$to_date'  GROUP BY hb.last_assigned_by";
            }else{
            $query1.=" WHERE DATE(hb.taxivaxi_assign_time) = CURDATE() GROUP BY hb.last_assigned_by";
            }

            $sql1=mysqli_query($this->db,$query1);
            while($rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC)){
                $rltt['rm_wise_assign_data'][]=$rlt1;
            }

            // Total Client wise asssing booking
            $query2="SELECT ta.username `assigned_by`,a.corporate_name,hb.booking_date,hb.arrival_datetime,hb.city FROM hotel_bookings `hb` 
                INNER JOIN taxivaxi_admins `ta` ON hb.last_assigned_by=ta.id
                INNER JOIN admins `a` ON hb.admin_id=a.id";

            if($filter_by == '1'){
              $query2.= " where hb.taxivaxi_assign_time between '$from_date' AND '$to_date'";
            }else{
            $query2.=" WHERE DATE(hb.taxivaxi_assign_time) = CURDATE()";
            }

            $sql2=mysqli_query($this->db,$query2);
            while($rlt2=mysqli_fetch_array($sql2,MYSQLI_ASSOC)){
                $rltt['client_wise_assign_data'][]=$rlt2;
            }

            // total spoc wise assign booking
            $query3="SELECT taa.username `assigned_by`,a.corporate_name `client_name`,hb.booking_date,hb.arrival_datetime,hb.city,u.user_name `spoc_name` FROM hotel_bookings `hb` 
                INNER JOIN taxivaxi_admins `taa` ON hb.last_assigned_by=taa.id
                INNER JOIN admins `a` ON hb.admin_id=a.id
                INNER JOIN users `u` ON hb.user_id=u.id";

            if($filter_by == '1'){
              $query3.= " where hb.taxivaxi_assign_time between '$from_date' AND '$to_date'";
            }else{
              $query3.=" WHERE DATE(hb.taxivaxi_assign_time) = CURDATE()";
            }

            $sql3=mysqli_query($this->db,$query3);
            while($rlt3=mysqli_fetch_array($sql3,MYSQLI_ASSOC)){
                $rltt['spoc_wise_assign_data'][]=$rlt3;
            }

            // total assign by data
            $query4="SELECT ta.username `assigned_by`,a.corporate_name,hb.booking_date,hb.arrival_datetime,hb.city,hb.created_type FROM hotel_bookings `hb` 
                INNER JOIN taxivaxi_admins `ta` ON hb.last_assigned_by=ta.id
                INNER JOIN admins `a` ON hb.admin_id=a.id";

            if($filter_by == '1'){
              $query4.= " WHERE hb.taxivaxi_assign_time between '$from_date' AND '$to_date'";
            }else{
              $query4.=" WHERE DATE(hb.taxivaxi_assign_time) = CURDATE()";
            }

            $sql4=mysqli_query($this->db,$query4);
            while($rlt4=mysqli_fetch_array($sql4,MYSQLI_ASSOC)){
                $rltt['assign_by_data'][]=$rlt4;
            }
            $result[]=$rltt;
            $response = array('success' => "1", 'error' => '','data'=>$result);
            $this->response($this->json($response), 200);

        }catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function updateVoucherNumber(){
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $voucher_number = $this->_request['voucher_number'];

        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
            $query = "UPDATE hotel_bookings set voucher_number = '$voucher_number' where id = '$booking_id'";
            mysqli_query($this->db, $query);

            mysqli_query($this->db, "INSERT INTO hotel_booking_edit_log(booking_id, voucher_number,taxivaxi_user_id) VALUES ('$booking_id','$voucher_number','$auth_id')");

            $result = array('booking_id' => $booking_id);
            $success = array('success' => "1", 'message' => "Voucher Number Updated Successfully", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }

    }

    private function getAllAdminInvoiceHotelBookings()
    {
        $token_id = $this->_request['access_token'];
        $admin = $this->checkAdmin($token_id);
        $admin_id = $admin['admin_id'];
        $month = $this->_request['month'];
        $year = $this->_request['year'];
        $startDate = $year . '-' . $month . '-01';
        $endDate = date("Y-m-t", strtotime($startDate));
        $endDate = $endDate." 23:59:59";
        $status = $this->_request['status'];
        $hotel_service_date_basis = $this->_request['hotel_service_date_basis'];
        $billing_date_basis = $this->_request['billing_date_basis'];
        
        $pending_invoices = array();
        $is_filter = $this->_request['is_filter'];
        $invoice_status = $this->_request['invoice_status'];
        
        $from_date = $this->_request['from_date'];
        $to_date = $this->_request['to_date'];
        
        $from_date_formatted = date("Y-m-d 00:00:00", strtotime($from_date));
        $to_date_formatted   = date("Y-m-d 00:00:00", strtotime($to_date));
        
        $people_id = $this->_request['people_id'];
        $spoc_id = $this->_request['spoc_id'];
        $ass_code = $this->_request['ass_code'];
        
        $assessment_codes_with_comma = '';
        if ($ass_code) { // For invoice report
            $assessment_codes_with_comma = "'" . implode("', '", $ass_code) . "'";
        }

        if (is_string($invoice_status)) {
            if($invoice_status != 'all'){
                $invoice_status = explode(',', $invoice_status);
            }
        }
        
        $booking_id = $this->_request['booking_id'];

        try {
            $query = "SELECT b.*, r.name `room_type_name`, g.zone_name, u.user_name, u.user_contact, i.created `invoice_created`, i.sub_total,i.spoc_accept_time, i.admin_accept_time, i.is_billed, i.status `invoice_status`, i.previous_status, i.is_auto_cleared_by_spoc, i.comment_client, i.rejected_by, i.spoc_reject_time, i.admin_reject_time, bills.bill_reference_no, bills.is_paid, bills.created_at `bill_date`, bills.payment_date,
                        GROUP_CONCAT(DISTINCT CONCAT(p.people_name, ' (', p.people_contact, ')') ORDER BY p.people_name SEPARATOR ', ') AS passenger_details,
				        AVG(tsf.rating) AS average_rating, 
                        GROUP_CONCAT(
                            CONCAT(
                                CASE 
                                    WHEN tsf.user_type = 'employee' THEN pf.people_name
                                    ELSE uf.user_name
                                END,
                                ' (', 
                                tsf.rating, ')'
                            ) ORDER BY tsf.rating DESC SEPARATOR ','
                        ) AS userf_name_with_ratings
						from hotel_bookings `b`
						left join room_types `r` on b.room_type_2 = r.id
						left join hotel_invoice `i` on b.invoice_id = i.id
						left join bills on i.bill_id = bills.id
						left join users `u` on b.user_id = u.id
						left join subgroups `sg` on b.subgroup_id = sg.id
						left join `groups` `g` on b.group_id = g.id
						LEFT JOIN people_hotel_bookings AS pb ON b.id = pb.booking_id
                        LEFT JOIN people AS p ON pb.people_id = p.id
                        left join hotel_services_feedback `tsf` on tsf.booking_id = b.id
                        left join feedback_types `ft` on ft.id = tsf.issue_type
                        left join feedback_details `fd` on fd.id = tsf.issue_detail
                        left join users uf on uf.id = tsf.user_id AND tsf.user_type != 'employee'
                        left join people pf on pf.id = tsf.user_id AND tsf.user_type = 'employee'
						where b.admin_id = '$admin_id' ";
					if($is_filter ==1){
                        if($billing_date_basis=='service_date'){
                            $query .= " AND b.arrival_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                $query .= " AND i.status IN ($status_list) ";
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma) ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_hotel_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
                    }elseif($is_filter == 2){   
                        
                        if($booking_id){
                            $query .= " AND (b.id = '$booking_id' or b.reference_no = '$booking_id' ) ";
                        }
                        
                        if($from_date){
                            if($billing_date_basis=='service_date'){
                                $query .= " AND b.arrival_datetime BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }else{
                                $query .= " AND b.booking_date BETWEEN '$from_date_formatted' AND '$to_date_formatted' ";
                            }
                        }
                        
                        if (!empty($invoice_status)) {
                            if($invoice_status != 'all'){
                                $status_list = implode(',', $invoice_status);
                                if($status_list){
                                    $query .= " AND i.status IN ($status_list) ";
                                }
                            }else{
                                $query .= " AND i.status IN (1,2,6,3,4,5,9,10) ";
                            }
                        }
                        
                        if($ass_code){
                            $query .= " AND b.ass_code IN ($assessment_codes_with_comma) ";
                        }
                        
                        if($spoc_id){
                            $query .= " AND b.user_id = $spoc_id ";
                        }
                        
                        if($people_id){
                            if($people_id){
                                $query .= " AND EXISTS (
                                    SELECT 1 
                                    FROM people_hotel_bookings pb2 
                                    WHERE pb2.booking_id = b.id 
                                    AND pb2.people_id = $people_id
                                ) ";
                            }
                        }
					}else{
					    if($billing_date_basis=='service_date' && $hotel_service_date_basis=='checkin'){
                            $query .= " AND b.arrival_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else if($billing_date_basis=='service_date' && $hotel_service_date_basis=='checkout'){
                            $query .= " AND b.dep_datetime BETWEEN '$startDate' AND '$endDate' ";
                        }else{
                            $query .= " AND b.booking_date BETWEEN '$startDate' AND '$endDate' ";
                        }
            
					}
            
            
            
            $query .= "GROUP BY b.id ";
            if($billing_date_basis=='service_date'){
                $query .= " order by b.arrival_datetime desc ";
            }else{
                $query .= " order by b.booking_date desc ";
            }
            
            
            // echo $query;die;
            

            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                $result1 = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    
                    $booking_id = $rlt['id'];
                    $status_auth_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_taxivaxi = $rlt['status_auth_taxivaxi'];
                    $status_spoc = $rlt['status_spoc'];
                    $status_employee = $rlt['status_employee'];
                    $status_taxivaxi_color = 'blue';
                    $status_auth1 = $rlt['status_auth1'];
                    $status_auth2 = $rlt['status_auth2'];
                    $status_company = '';
                    $status_company_color = 'blue';
                    $rlt['booking_type'] = '';
                    if ($status_spoc == '2') {
                        $status_company = 'Cancelled | SPOC';
                        $status_company_color = 'red';
                    }else if ($status_employee == '2') {
                        $status_company = 'Cancelled | Employee';
                        $status_company_color = 'red';
                    } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                        $status_company = 'Pending | Approver';
                        $status_company_color = 'orange';
                    } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                        $status_company = 'Rejected | Approver';
                        $status_company_color = 'red';
                    } else {
                        $status_company = 'Approved';
                        $status_company_color = 'green';
                    }
                    switch ($status_taxivaxi) {
                        case '0':{
                                $status_taxivaxi = 'Pending';
                                $status_taxivaxi_color = 'orange';
                                break;
                            }
                        case '1':{
                                $status_taxivaxi = 'Accepted';
                                $status_taxivaxi_color = 'blue';
                                break;
                            }
                        case '2':{
                                $status_taxivaxi = 'Rejected';
                                $status_taxivaxi_color = 'red';
                                break;
                            }
                        case '3':{
                                $status_taxivaxi = 'Assigned';
                                $status_taxivaxi_color = 'green';
                                break;
                            }
                        case '4':{
                            $status_taxivaxi = 'Higher Bucket Requested';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    }
                    $checkin_datetime = $rlt['arrival_datetime'];
                    $checkout_datetime = $rlt['dep_datetime'];
                    if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                        $rlt['booking_type'] = 'rejected';
                    } elseif ($rlt['is_invoice'] == '1') {
                        switch ($rlt['invoice_status']) {
                            case '1':
                                $rlt['booking_type'] = 'unbilled';
                                break;
                            case '2':
                                $rlt['booking_type'] = 'pending_admin_approval';
                                $pending_invoices[] = $rlt['id'];
                                break;
                            case '3':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                            case '4':
                                $rlt['booking_type'] = 'billed';
                                break;
                            case '5':
                                $rlt['booking_type'] = 'paid';
                                break;
                            case '6':
                                $rlt['booking_type'] = 'cleared_for_billing';
                                break;
                            case '7':
                                $rlt['booking_type'] = 'pending_correction';
                                break;
                        }
                    } elseif (time() < strtotime($checkout_datetime)) {
                        if ($status_taxivaxi == 'Assigned') {
                            $rlt['booking_type'] = 'assigned';
                        } else {
                            $rlt['booking_type'] = 'unassigned';
                        }
                    } else {
                        $rlt['booking_type'] = 'archived';
                    }
                    $rlt['status_company'] = $status_company;
                    $rlt['status_company_color'] = $status_company_color;
                    $rlt['status_taxivaxi'] = $status_taxivaxi;
                    $rlt['status_taxivaxi_color'] = $status_taxivaxi_color;
                    /*$passengers = array();
                    $query_p = "SELECT p.people_name,p.people_contact,p.people_email,p.people_cid from people `p` 
                    INNER JOIN people_hotel_bookings `pb` on pb.people_id = p.id 
                    WHERE pb.booking_id = '$booking_id'";
                    $sql_p = mysqli_query($this->db, $query_p);
                    if (mysqli_num_rows($sql_p) > 0) {
                        while ($rlt_p = mysqli_fetch_array($sql_p, MYSQLI_ASSOC)) {
                            $passengers[] = $rlt_p;
                        }
                    }
                    $rlt['Passengers'] = $passengers;*/
                    array_push($result, $rlt);
                    //If Active Assigned, then also show in Active Assigned Category
                    if ((time() < (strtotime($checkout_datetime))) && $status_auth_taxivaxi == '3') {
                        $rlt['booking_type'] = 'assigned';
                        array_push($result, $rlt);
                    }
                    
                    $rlt2['Booking ID'] = $rlt['reference_no'];
                        $rlt2['Raised By'] = $rlt['created_type'];
                        $rlt2['Spoc Name'] = $rlt['user_name'];
                        $rlt2['Guest(s)'] = $rlt['passenger_details'];
                        
                        $rlt2['Location'] = $rlt['city'];

                        $rlt2['Booking Date'] = $rlt['booking_date'];
                        $rlt2['Assessment Code'] = $rlt['ass_code'];
                        $rlt2['Check-In Date|Time'] = $rlt['arrival_datetime'];
                        $rlt2['Check-Out Date|Time'] = $rlt['dep_datetime'];
                        $rlt2['Room Nights'] = $rlt['days'];
                        $rlt2['Room Type'] = $rlt['room_type_name'];
                        $rlt2['Invoice Date'] = $rlt['invoice_created'];

                        $rlt2['Invoice Amount'] = $rlt['sub_total'];
                         array_push($result1, $rlt2);
                        // if(!empty($invoice_status)){
                        //     if(in_array('all', $invoice_status)){
                        //          array_push($result1, $rlt2);
                        //     }else{
                        //       if(in_array($rlt['invoice_status'], $invoice_status)) 
                        //         array_push($result1, $rlt2); 
                        //     }
                        
                        // }else{
                        //     array_push($result1, $rlt2);
                        // }
                }
                
                if($is_filter==1){
                    if(empty($result1)){
                       $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                        $this->response($this->json($response), 200); 
                    }
                    $filter_data_csv = generateCSVResponse($admin_id,$result1,$startDate,$endDate,'hotel_invoice_data');
                    $result = array('access_token' => $token_id, 'InvoicesReport' => $filter_data_csv);
                }else{
                  $result = array('access_token' => $token_id, 'Bookings' => $result, 'PendingInvoices' => $pending_invoices);  
                }
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $admin_id);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }



    private function rejectmultipleRequest()
    {



        $token_id = $this->_request['access_token'];



        $type = $this->_request['type'];



        $auth_id = $this->checkTaxivaxiAdmin($token_id);



        $bookings = $this->_request['bookings'];

        $reject_remark = $this->_request['reject_remark'];

        



        try {



            $idsss = explode(",", $bookings);



            foreach ($idsss as $id) {



                $id = trim($id);



                $query_paid2 = "UPDATE hotel_payment_requests SET reject_request = 1,rejected_by  = '$auth_id',rejected_date=NOW()  WHERE id=" . $id;



                mysqli_query($this->db, $query_paid2);



                mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$id','Reject',NOW(),'$reject_remark','$auth_id')");





            }



            $success = array(



                'success' => "1",



                'message' => "Payment Request Rejected Successfully",



                'error' => '',



            );



            $this->response($this->json($success), 200);



        } catch (Exception $e) {



            $response = array('success' => "0", 'error' => $e->getMessage());



            $this->response($this->json($response), 200);



        }



    }

    public function sendAsyncEmail($function_name,$to_email,$subject,$mail_body,$short_name,$from_email_id,$cc,$bcc,$file_path){
         $cmd = "php /home/taxivaxi/public_html/demo/public_html/api/background_email.php "
                                    . escapeshellarg($function_name) . " "
                                    . escapeshellarg($to_email) . " "
                                    . escapeshellarg($subject) . " "
                                    . escapeshellarg(base64_encode($mail_body)) . " "
                                    . escapeshellarg($short_name) . " "
                                    . escapeshellarg(base64_encode($from_email_id)) . " "
                                    . escapeshellarg($cc) . " "
                                    . escapeshellarg($bcc) . " "
                                    . escapeshellarg($file_path);
                                
        shell_exec($cmd . " > /dev/null 2>/dev/null &");
    }
    

    private function editRejectEntry()

    {

        $token_id = $this->_request['access_token'];

        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        

        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);

        $payment_request_id = $this->_request['payment_request_id'];

        $reject_account_no = $this->_request['reject_account_no'];

        $reject_beneficiary_name = $this->_request['reject_beneficiary_name'];

        $reject_bank_name = $this->_request['reject_bank_name'];

        $reject_ifsc = $this->_request['reject_ifsc'];
        $upi_qr_code = $this->_request['upi_qr_code'];
        

        try {

            

            $query = "UPDATE hotel_payment_requests SET reject_request=0,requested_account_no='$reject_account_no',requested_beneficiary_name='$reject_beneficiary_name',

            requested_ifsc_code='$reject_ifsc',requested_bank_name	='$reject_bank_name',upi_qr_code='$upi_qr_code'

            WHERE id='$payment_request_id'";

            mysqli_query($this->db, $query);


            mysqli_query($this->db, "INSERT INTO hotel_payment_request_action_logs(request_id,action,action_date,action_comment,user_id)VALUES('$payment_request_id','Reject - Payment Re-raised',NOW(),'','$auth_id')");



            if (!mysqli_error($this->db)) {

                $result = array(

                    'access_token' => $token_id,

                    'message' => 'Updated Successfully!',

                    'Matrix_id' => $bounce_id,

                );

                $success = array(

                    'success' => "1",

                    "error" => "",

                    "response" => $result,

                );

                $this->response($this->json($success), 200);

            } else {

                $response = array(

                    'success' => "0",

                    'error' => mysqli_error($this->db),

                );

                $this->response($this->json($response), 200);

            }

        } catch (Exception $e) {

            $response = array(

                'success' => "0",

                'error' => $e->getMessage(),

            );

            $this->response($this->json($response), 200);

        }

    }

    private function addgstBillVoucher()
    {
        $token_id = $this->_request['access_token'];
        $admin_id = $this->checkTaxivaxiAdmin($token_id);
        // Request Parameters
        $invoice_id = $this->_request['invoice_id'];
        $gst_voucher = $this->_request['gst_voucher'];

        try {
            $gstUniqueId = "TVGST".$invoice_id;

            $query = "update hotel_invoice set is_vendor_gst_paid=1,vendor_gst_paid_date=now(),is_vender_gst_verified=0,vendor_gst_bill_voucher = '$gst_voucher',gst_details_unique_id='$gstUniqueId' where id = '$invoice_id'";

            mysqli_query($this->db, $query);

            $result = array('invoice_id' => $invoice_id, 'image' => $gst_voucher);
            $result = array('access_token' => $token_id, 'invoice' => $result);
            $success = array('success' => "1", 'message' => "GST Bill Voucher Added Successfully!!!", 'error' => "", "response" => $result);
            $this->response($this->json($success), 200);
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    

    private function getCompanyWiseHotelPendingEmailCopyAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            
            $query="SELECT a.corporate_name `client_name`, COUNT(hb.id) AS total_bookings FROM hotel_bookings `hb`           
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    LEFT JOIN admins `a` ON hb.admin_id = a.id
                    WHERE hb.admin_id!=1 AND hb.status_auth_taxivaxi in (0,1,4)
                        and (
                            a.has_auth_level_after_options = 1 
                            OR (hb.status_spoc = 1 and hb.status_employee = 1 and (hb.status_auth1 in (1,4) OR hb.status_auth2 in (1,4)) )    
                        ) AND hb.dep_datetime >= '2025-04-01' AND hb.dep_datetime < NOW() AND hb.booking_email='' AND hb.admin_id != 76
                    GROUP BY a.id;";
            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getrmWiseHotelPendingCancelEmailAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            
            $query="SELECT a.corporate_name `client_name`, COUNT(hb.id) AS total_bookings FROM hotel_bookings `hb`           
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    LEFT JOIN admins `a` ON hb.admin_id = a.id
                    WHERE hb.status_auth_taxivaxi=2 AND hb.dep_datetime >= '2025-04-01' AND hb.dep_datetime < NOW() AND hb.cancelled_email = '' AND hb.admin_id != 76 AND hb.admin_id!=1
                    GROUP BY a.id";

            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getPendingInvoiceAnalytics(){
        try{

            $query1="SELECT count(hi.id) AS count_todays_invoice_uploaded
            FROM hotel_bookings hb
            INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id
            INNER JOIN hotels h ON hb.hotel_id = h.id
            WHERE (hi.vendor_gst_bill_voucher IS NOT NULL OR hi.vendor_gst_bill_voucher !='') AND DATE(hi.vendor_gst_paid_date) = DATE(NOW())";

            $query2="SELECT SUM(CASE WHEN hi.is_vendor_gst_applicable = 1 THEN 1 ELSE 0 END) AS gst_invoice_pending_count,
            SUM(CASE WHEN hi.is_vendor_gst_applicable = 0 THEN 1 ELSE 0 END) AS non_gst_invoice_pending_count
            FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id              
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    WHERE hb.dep_datetime >= '2025-04-01' AND hb.dep_datetime < NOW()
                    AND (hi.vendor_gst_bill_voucher IS NULL OR hi.vendor_gst_bill_voucher ='') AND hb.status_auth_taxivaxi = 3 AND hb.admin_id != 76";

            $sql1=mysqli_query($this->db,$query1);

            $sql2=mysqli_query($this->db,$query2);

            $rlt1=mysqli_fetch_array($sql1,MYSQLI_ASSOC);

            $rlt2=mysqli_fetch_array($sql2,MYSQLI_ASSOC);

            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>['count_todays_invoice_uploaded'=>$rlt1,'invoice_pending_count'=>$rlt2]);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getrmWiseInvoiceAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            
            $query="SELECT ta.username,
            SUM(CASE WHEN hi.is_vendor_gst_applicable = 1 THEN 1 ELSE 0 END) AS gst_applicable_count,
            SUM(CASE WHEN hi.is_vendor_gst_applicable = 0 THEN 1 ELSE 0 END) AS non_gst_applicable_count
            FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id              
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    INNER JOIN taxivaxi_admins `ta` ON FIND_IN_SET(ta.id, u.hotel_rm_ids)
                    WHERE hb.dep_datetime >= '2025-04-01' AND hb.dep_datetime < NOW()
                    AND (hi.vendor_gst_bill_voucher IS NOT NULL OR hi.vendor_gst_bill_voucher !='') AND hb.status_auth_taxivaxi = 3 AND hb.admin_id != 76 GROUP BY ta.username";

            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }  

    private function getClientWiseInvoiceAnalytics(){
        try{
            $token_id = $this->_request['access_token'];
            
            $query="SELECT a.corporate_name AS client_name,
            SUM(CASE WHEN hi.is_vendor_gst_applicable = 1 THEN 1 ELSE 0 END) AS gst_applicable_count,
            SUM(CASE WHEN hi.is_vendor_gst_applicable = 0 THEN 1 ELSE 0 END) AS non_gst_applicable_count
            FROM hotel_bookings hb INNER JOIN hotel_invoice hi ON hb.id = hi.booking_id              
                    INNER JOIN users `u` ON hb.user_id = u.id 
                    INNER JOIN admins `a` ON hb.admin_id = a.id
                    WHERE hb.dep_datetime >= '2025-04-01' AND hb.dep_datetime < NOW()
                    AND (hi.vendor_gst_bill_voucher IS NOT NULL OR hi.vendor_gst_bill_voucher !='') AND hb.status_auth_taxivaxi = 3 AND hb.admin_id != 76 AND hb.admin_id != 1 GROUP BY a.id";

            $sql=mysqli_query($this->db,$query);
            $result=array();
            while($rlt=mysqli_fetch_array($sql,MYSQLI_ASSOC)){
                $result[]=$rlt;
            }
            $success = array('success' => "1",'message' => "Data fetch successfully.",'data' =>$result);
            $this->response($this->json($success), 200);
        }catch (Exception $e) {
            $response = array( 'success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }  

    private function validateAccountDetails(){
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
       
             $sql = mysqli_query($this->db, " SELECT DISTINCT beneficiary_account_no, ifsc_code 
                FROM hotel_billing_entities 
                WHERE beneficiary_account_no != '' AND ifsc_code != ''
                AND beneficiary_account_no NOT IN (
                    SELECT beneficiary_account_no FROM hotel_account_validation_log
                )");
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $beneficiary_account_no = preg_replace('/\s+/', '', $rlt['beneficiary_account_no']);
                $ifsc_code = preg_replace('/\s+/', '', $rlt['ifsc_code']);

                // Validate values
                if (empty($beneficiary_account_no) || empty($ifsc_code)) {
                    continue; 
                }

                if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc_code)) {
                    continue; 
                }

                if (!preg_match('/^[0-9]{9,18}$/', $beneficiary_account_no)) {
                    continue; 
                }

                $data = [
                    'acc' => $beneficiary_account_no,
                    'ifsc' => $ifsc_code
                ];

                file_put_contents('api_payload.log', json_encode($data) . PHP_EOL, FILE_APPEND);

                $ch = curl_init('https://api.attestr.com/api/v1/public/finanx/acc');
                $headers = [
                    'Authorization: Basic T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ',
                    'Content-Type: application/json',
                    'Accept: application/json'
                ];

                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

                $response = curl_exec($ch);
                curl_close($ch);

                $responseData = json_decode($response, true);
                $result['is_valid'] = $responseData['valid'] ?? null;
                $result['name']     = $responseData['name'] ?? null;
                $result['status']   = $responseData['status'] ?? null;

                $valid = isset($responseData['valid']) ? (int)$responseData['valid'] : null;
                $name  = $result['name'];
                $status  = $result['status'];

         
                mysqli_query($this->db, "INSERT INTO hotel_account_validation_log 
                    (beneficiary_account_no, ifsc_code, response, valid, beneficiary_account_name, status,created) 
                    VALUES (
                        '".mysqli_real_escape_string($this->db, $beneficiary_account_no)."', 
                        '".mysqli_real_escape_string($this->db, $ifsc_code)."', 
                        '".mysqli_real_escape_string($this->db, json_encode($responseData))."', 
                        '".mysqli_real_escape_string($this->db, $valid)."', 
                        '".mysqli_real_escape_string($this->db, $name)."', 
                        '".mysqli_real_escape_string($this->db, $status)."', 
                        NOW()
                    )");

                $logLine = "Account No: $beneficiary_account_no | IFSC: $ifsc_code | Beneficiary Name: $name | API Response: " . json_encode($responseData) . PHP_EOL;
                file_put_contents('account_detail.log', $logLine, FILE_APPEND);
            }
              $response = ['success' => "1", 'message' => 'Account details validated and logged successfully.'];
        $this->response($this->json($response), 200);

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function validateAccountDetailsCustom(){
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);

        try {
       
             $sql = mysqli_query($this->db, " SELECT DISTINCT account_number, ifsc_code 
                FROM account_details 
                WHERE account_number != '' AND ifsc_code != ''
                AND account_number NOT IN (
                    SELECT beneficiary_account_no FROM hotel_account_validation_log
                )");
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $beneficiary_account_no = preg_replace('/\s+/', '', $rlt['account_number']);
                $ifsc_code = preg_replace('/\s+/', '', $rlt['ifsc_code']);

                // Validate values
                if (empty($beneficiary_account_no) || empty($ifsc_code)) {
                    continue; 
                }

                if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc_code)) {
                    continue; 
                }

                if (!preg_match('/^[0-9]{9,18}$/', $beneficiary_account_no)) {
                    continue; 
                }

                $data = [
                    'acc' => $beneficiary_account_no,
                    'ifsc' => $ifsc_code,
                    'fetchIfsc'=> true
                ];

                file_put_contents('api_payload.log', json_encode($data) . PHP_EOL, FILE_APPEND);

                $ch = curl_init('https://api.attestr.com/api/v1/public/finanx/acc');
                $headers = [
                    'Authorization: Basic T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ',
                    'Content-Type: application/json',
                    'Accept: application/json'
                ];

                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

                $response = curl_exec($ch);
                curl_close($ch);

                $responseData = json_decode($response, true);
                $result['is_valid'] = $responseData['valid'] ?? null;
                $result['name']     = $responseData['name'] ?? null;
                $result['status']   = $responseData['status'] ?? null;

                $valid = isset($responseData['valid']) ? (int)$responseData['valid'] : null;
                $name  = $result['name'];
                $status  = $result['status'];
                $bank_name     = $responseData['ifsc']['bank']     ?? null;
                $bank_district = $responseData['ifsc']['district'] ?? null;
                $bank_state    = $responseData['ifsc']['state']    ?? null;
                $branch_name=$responseData['ifsc']['branch']    ?? null;
                $bank_city=$responseData['ifsc']['city']    ?? null;
                $bank_address=$responseData['ifsc']['address']    ?? null;

         
                mysqli_query($this->db, "INSERT INTO hotel_account_validation_log 
                    (beneficiary_account_no, ifsc_code, response, valid, beneficiary_account_name, status,bank_name,bank_district,bank_state,branch_name,bank_city,bank_address,created) 
                    VALUES (
                        '".mysqli_real_escape_string($this->db, $beneficiary_account_no)."', 
                        '".mysqli_real_escape_string($this->db, $ifsc_code)."', 
                        '".mysqli_real_escape_string($this->db, json_encode($responseData))."', 
                        '".mysqli_real_escape_string($this->db, $valid)."', 
                        '".mysqli_real_escape_string($this->db, $name)."', 
                        '".mysqli_real_escape_string($this->db, $status)."', 
                        '".mysqli_real_escape_string($this->db, $bank_name)."', 
                        '".mysqli_real_escape_string($this->db, $bank_district)."', 
                        '".mysqli_real_escape_string($this->db, $bank_state)."', 
                        '".mysqli_real_escape_string($this->db, $branch_name)."', 
                        '".mysqli_real_escape_string($this->db, $bank_city)."', 
                        '".mysqli_real_escape_string($this->db, $bank_address)."',
                        NOW()
                    )");

                $logLine = "Account No: $beneficiary_account_no | IFSC: $ifsc_code | Beneficiary Name: $name | API Response: " . json_encode($responseData) . PHP_EOL;
                file_put_contents('account_detail.log', $logLine, FILE_APPEND);
            }
              $response = ['success' => "1", 'message' => 'Account details validated and logged successfully.'];
        $this->response($this->json($response), 200);

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function sbtHotelBookingDetail(){
        // Handle CORS Preflight (OPTIONS request)
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            // Ensure the response is 200 OK for preflight request
            header("Access-Control-Allow-Origin: *"); // Allow all origins or specify a specific one (e.g., 'https://yourfrontenddomain.com')
            header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed HTTP methods
            header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
            http_response_code(200); // Respond with 200 OK
            exit; // Exit to stop further processing for OPTIONS request
        }
        // Handle CORS for actual request (POST, GET, etc.)
        header("Access-Control-Allow-Origin: *"); // Allow all origins (or specify specific one for production)
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS"); // Allowed methods
        header("Access-Control-Allow-Headers: Content-Type, Authorization"); // Allowed headers
        $data = json_decode(file_get_contents('php://input'), true);
        $EndUserIp = $data['EndUserIp'];
        $BookingId = $data['BookingId'];
        $TokenId = $data['TokenId'];
        $username = 'BAI'; 
        $password = 'Bai@12345'; 
        try {
            $url = "https://hotelbe.tektravels.com/hotelservice.svc/rest/Getbookingdetail";
            
            // $url = "http://HotelBE.tektravels.com/internalhotelservice.svc/rest/GetBookingDetail";
            // Initialize cURL session
            $ch = curl_init();
            // Set cURL options
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);
            $data = json_encode([
                'EndUserIp' => $EndUserIp,
                'BookingId' => $BookingId,
                'TokenId' => $TokenId
            ]);
            // Set the POST fields to the JSON-encoded string
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            // Basic Authentication Header (encode username and password in Base64)
            $auth = base64_encode($username . ":" . $password);  // Combine username and password and encode in Base64
            // Set the headers, including the Basic Authentication header
           $headers = [
                'Authorization: Basic ' . $auth, // Basic Authentication header
                'Content-Type: application/json', // Content-Type header
                'Accept: application/json', // Accept header to specify JSON response
                'Cache-Control: no-cache', // Optional, to prevent caching
            ];
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);  // Set the headers in the cURL request
            // Execute the cURL request
            $response = curl_exec($ch);
            // Check for any cURL errors
            if(curl_errno($ch)) {
                throw new Exception('cURL error: ' . curl_error($ch));
            }
            // Close the cURL session
            curl_close($ch);
            // Decode the API response
            $apiResponse = json_decode($response, true);
            // Check if the API response is valid
            if ($apiResponse) {
                // Proceed with your database update logic
                // Check if the database query executed successfully
                if (!mysqli_error($this->db)) {
                    $result = $apiResponse;
                    $this->response($this->json($result), 200);
                } else {
                    // Database error handling
                    $response = array(
                        'success' => "0",
                        'error' => mysqli_error($this->db),
                    );
                    $this->response($this->json($response), 200);
                }
            } else {
                // Handle invalid API response
                throw new Exception('Invalid API response');
            }
        } catch (Exception $e) {
            // Catch any exceptions and return an error response
            $response = array(
                'success' => "0",
                'error' => $e->getMessage(),
            );
            $this->response($this->json($response), 200);
        }    
    }

   
    private function getPeopleEmailsCsv($oes) {
        $emails = [];
        foreach ($oes as $oe) {
            if (!empty($oe['people_email'])) {
                $emails[] = $oe['people_email'];
            }
        }
        return implode(',', $emails);
    }

    private function buildCcList($oes, $spoc_email, $cc_emails, $cotrav_service_email, $approver_emails) {
    $emails = [];

    if (!empty($oes)) {
        $oe_emails = $this->getPeopleEmailsCsv($oes); 
        if (!empty($oe_emails)) {
            $emails = array_merge($emails, explode(',', $oe_emails));
        }
    }

    if (!empty($spoc_email)) {
        $emails[] = $spoc_email;
    }

    if (!empty($cc_emails)) {
        $emails = array_merge($emails, explode(',', $cc_emails));
    }

    if (!empty($cotrav_service_email)) {
        $emails[] = $cotrav_service_email;
    }

    if (!empty($approver_emails)) {
        $emails = array_merge($emails, explode(',', $approver_emails));
    }

    $emails = array_filter(array_unique(array_map('trim', $emails)));

    return implode(',', $emails);
    }

    private function getEmailSendDetails($user_type, $admin_id, $oes, $booking_details, $service_type, $sms_sender_id, $has_auth_level,$cotrav_service_email,$event)
    {
         
        $emailSendDetails = array();
        // Get is_email_send_to_spoc
        if ($booking_details['no_of_seats'] == 1) {
            $people_cid = $oes[0]['people_cid'];
            if(empty($people_cid)){
               $this->response($this->json(array('success' => "0", 'error' => 'People CID is empty')), 200);
            }
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from people where people_cid = '$people_cid' LIMIT 1");
        } else {
            $sql = mysqli_query($this->db, "select is_email_send_to_spoc from admins where id = '$admin_id' LIMIT 1");
        }
        
        $sqlspoc = mysqli_query($this->db, "select has_only_spoc_notify_on_approval from admins where id = '$admin_id' LIMIT 1");
        $rltspoc = mysqli_fetch_array($sqlspoc, MYSQLI_ASSOC);
        $has_only_spoc_notify_on_approval = $rltspoc['has_only_spoc_notify_on_approval'];

        $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
        $emailSendDetails['is_email_send_to_spoc'] = $rlt['is_email_send_to_spoc'];
        $spoc_email = ($emailSendDetails['is_email_send_to_spoc'] == 1) ? $booking_details['email'] : '';
        if($booking_details['approver1_email']!=$booking_details['approver2_email'])
        $approver_emails = $booking_details['approver1_email']."," . $booking_details['approver2_email'];
        else
        $approver_emails = $booking_details['approver1_email'];
        
        $email_content_details = [];
        if ($sms_sender_id == 'COTRAV') {
            $email_content_details = $this->getEmailContentData($admin_id, $service_type);
        }
            // Get TO and CC
            if (in_array($user_type, ['Employee', 'Employee (online)'])) {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;

                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $spoc_email;
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $oes[0]['people_email'];
                            $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                         $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                        $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $oes[0]['people_email'];
                         $cc = $this->buildCcList('', $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            } else {
                if ($has_auth_level == '1') {
                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $approver_emails;
                        $cc = $this->buildCcList($oes, $spoc_email, $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Approved'){
                        if($has_only_spoc_notify_on_approval == 1){
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList('', '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                            $emailSendDetails['cc_email'] = $cc;
                        }else{
                            $emailSendDetails['to'] = $booking_details['email'];
                            $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,$approver_emails);
                            $emailSendDetails['cc_email'] = $cc;
                        }
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }else {

                    if($event=='Add-Booking'){
                        $emailSendDetails['to'] = $booking_details['email'];
                        $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], $cotrav_service_email,'');
                        $emailSendDetails['cc_email'] = $cc;
                    }elseif($event=='Assigned'){
                        $emailSendDetails['to'] = $booking_details['email'];
                         $cc = $this->buildCcList($oes, '', $email_content_details['cc_emails'], '','');
                        $emailSendDetails['cc_email'] = $cc;
                    }
                }
            }
        return $emailSendDetails;
    }
    
private function addHotelAccount()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_user_id = $this->checkTaxivaxiAdmin($token_id);


    // Sanitize fields
    $hotel_id               = mysqli_real_escape_string($this->db, $this->_request['hotel_id']);
    $beneficiary_name       = mysqli_real_escape_string($this->db, $this->_request['beneficiary_name']);
    $beneficiary_account_no = mysqli_real_escape_string($this->db, $this->_request['beneficiary_account_no']);
    $bank_name              = mysqli_real_escape_string($this->db, $this->_request['bank_name']);
    $ifsc_code              = mysqli_real_escape_string($this->db, $this->_request['ifsc_code']);
    $is_verified            = mysqli_real_escape_string($this->db, $this->_request['is_verified']);
    $gst_id                 = mysqli_real_escape_string($this->db, $this->_request['gst_id']);
    $upi_qr_code            = mysqli_real_escape_string($this->db, $this->_request['upi_qr_code']);
    $pan_no                 = mysqli_real_escape_string($this->db, $this->_request['pan_no']);
    $pan_copy               = mysqli_real_escape_string($this->db, $this->_request['pan_copy']);
    $upi_id                 = mysqli_real_escape_string($this->db, $this->_request['upi_id']);
    $cancelled_cheque       = mysqli_real_escape_string($this->db, $this->_request['cancelled_cheque']);
    $aadhaar_copy           = mysqli_real_escape_string($this->db, $this->_request['aadhaar_copy']);
    $gst_billing_address    = mysqli_real_escape_string($this->db, $this->_request['gst_billing_address']);
    $gst_entity_name        = mysqli_real_escape_string($this->db, $this->_request['gst_entity_name']);
    $gst_certificate_copy   = mysqli_real_escape_string($this->db, $this->_request['gst_certificate_copy']);
    $is_gst_tds             = mysqli_real_escape_string($this->db, $this->_request['is_gst_tds']);

     $to_mail             = mysqli_real_escape_string($this->db, $this->_request['to_mail']);



  
    $query1 = mysqli_query($this->db, "SELECT is_super_admin FROM taxivaxi_admins WHERE id='$taxivaxi_user_id' LIMIT 1");
    $res1 = mysqli_fetch_array($query1, MYSQLI_ASSOC);
    $is_super_admin = $res1['is_super_admin'];

  
    if ($is_super_admin == '1') {
        $is_approved  = '1';
        $approve_by   = "'$taxivaxi_user_id'";
        $approve_date = "NOW()";
    } else {
        $is_approved  = '0';
        $approve_by   = "NULL";
        $approve_date = "NULL";
    }

  
   if (!empty($beneficiary_account_no)) {
    $dup_check = mysqli_query($this->db,
        "SELECT id FROM hotel_billing_entities 
         WHERE hotel_id='$hotel_id' 
           AND beneficiary_account_no='$beneficiary_account_no' 
           AND is_deleted=0 
         LIMIT 1"
    );

    if (mysqli_num_rows($dup_check) > 0) {
        $response = [
            'success' => "0",
            'error'   => "Duplicate account number for this hotel"
        ];
        $this->response($this->json($response), 200);
        return;
    }
}


    // Insert hotel account
    $query = "INSERT INTO hotel_billing_entities (
        hotel_id, beneficiary_name, beneficiary_account_no, bank_name, ifsc_code, is_verified,
        gst_id, upi_qr_code, pan_no, pan_copy, aadhaar_copy, upi_id, cancelled_cheque,
        gst_billing_address, gst_entity_name, gst_certificate_copy, taxivaxi_user_id, is_gst_tds, 
        is_approved, approve_by, approve_date
    ) VALUES (
        '$hotel_id', '$beneficiary_name', '$beneficiary_account_no', '$bank_name', '$ifsc_code', '$is_verified',
        '$gst_id', '$upi_qr_code', '$pan_no', '$pan_copy', '$aadhaar_copy', '$upi_id', '$cancelled_cheque',
        '$gst_billing_address', '$gst_entity_name', '$gst_certificate_copy', '$taxivaxi_user_id', '$is_gst_tds',
        '$is_approved', $approve_by, $approve_date
    )";

    if (mysqli_query($this->db, $query)) {
        $account_id = mysqli_insert_id($this->db);

         $docQuery = mysqli_query($this->db, "
        SELECT upi_qr_code, cancelled_cheque 
        FROM hotel_billing_entities 
        WHERE id = '$account_id' 
        LIMIT 1
    ");

    $docData = mysqli_fetch_assoc($docQuery);

  
    if (!empty($docData['upi_qr_code'])) {
        $document_link = $docData['upi_qr_code'];
    } else {
        $document_link = $docData['cancelled_cheque'];
    }

 

        // Fetch hotel and city details
        $sql = mysqli_query($this->db, "SELECT 
    h.hotel_name,
    h.hotel_email,
    h.city_id,
    c.name AS city_name,
    a.*,
    t.username AS added_by_username,
    t.contact_no AS added_by_contact_no
FROM hotel_billing_entities a
LEFT JOIN hotels h ON h.id = a.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN taxivaxi_admins t ON t.id = a.taxivaxi_user_id
WHERE a.id='$account_id'");

    
        $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $hotel_name  = $hotel_details['hotel_name'];
        $hotel_city  = $hotel_details['city_name'];

        $hotel_email = "vinod@cotrav.co"; 
        $sender_number = "9881102875";

    
     
        $bodyText = "Dear sir,

New bank account details are added for *$hotel_name*. Following are the details, Please verify and to the needful.

------- *New Account Details* ----------

Hotel Name: $hotel_name,
Hotel City: $hotel_city,
Benificiary Name: $beneficiary_name,
Account Number: $beneficiary_account_no,
Bank Name: $bank_name,
IFSC Code: $ifsc_code

Supporting Document Link: $document_link

You can accept or reject the hotel account details by selecting following options";

        $to = $sender_number; 
        $booking_id = $account_id;
        $whatsapp_response = $this->sendInteractiveButtons($to, $bodyText, $booking_id);


      
      if ($is_super_admin == '1' ) {
    $mail_body = addHotelBankAccountSendEmailapprove($hotel_details, $hotel_name);

    $mail_sent = sendEmailforaccountdetail(
        $to_mail, 
        "$hotel_name | Bank Account Approved Successfully", 
        $mail_body
    );
} else {
    $mail_body = addHotelBankAccountSendEmail($hotel_details, $hotel_name);

    $mail_sent = sendEmailforaccountdetail(
        $hotel_email, 
        "$hotel_name | Bank Account Added Approve This Details", 
        $mail_body
    );
}

        // Response
        if ($mail_sent === true) {
            $this->sendSuccessResponse('response', [], "Hotel Account Added, Email + WhatsApp Sent", $access_token ?? "");
        } else {
            $this->sendSuccessResponse('response', [], "Hotel Account Added, WhatsApp Sent, BUT Email Failed: $mail_sent", $access_token ?? "");
        }

    } else {
        $response = [
            'success' => "0",
            'message' => "Error adding hotel account: " . mysqli_error($this->db)
        ];
        $this->response($this->json($response), 200);
    }
}



private function editHotelAccount()
{
    $access_token = $this->_request['access_token'];
    $taxivaxi_user_id = $this->checkTaxivaxiAdmin($access_token);

    $account_id             = mysqli_real_escape_string($this->db, $this->_request['account_id']);
    $beneficiary_name       = mysqli_real_escape_string($this->db, $this->_request['beneficiary_name']);
    $beneficiary_account_no = mysqli_real_escape_string($this->db, $this->_request['beneficiary_account_no']);
    $bank_name              = mysqli_real_escape_string($this->db, $this->_request['bank_name']);
    $ifsc_code              = mysqli_real_escape_string($this->db, $this->_request['ifsc_code']);
    $pan_no                 = mysqli_real_escape_string($this->db, $this->_request['pan_no']);
    $is_verified            = mysqli_real_escape_string($this->db, $this->_request['is_verified']);
    $cancelled_cheque       = mysqli_real_escape_string($this->db, $this->_request['cancelled_cheque']);
    $aadhaar_copy           = mysqli_real_escape_string($this->db, $this->_request['aadhaar_copy']);
    $upi_qr_code            = mysqli_real_escape_string($this->db, $this->_request['upi_qr_code']);

    // Check if superadmin
    $query1 = mysqli_query($this->db, "SELECT is_super_admin FROM taxivaxi_admins WHERE id='$taxivaxi_user_id' LIMIT 1");
    $res1 = mysqli_fetch_array($query1, MYSQLI_ASSOC);
    $is_super_admin = $res1['is_super_admin'];

    if ($is_super_admin == '1') {
        $is_approved   = '1';
        $approve_by    = $taxivaxi_user_id;
        $approve_date  = "NOW()";
    } else {
        $is_approved   = '0';
        $approve_by    = "NULL";
        $approve_date  = "NULL";
    }

    // Build UPDATE query
    $query = "UPDATE hotel_billing_entities SET
                beneficiary_name = '$beneficiary_name',
                beneficiary_account_no = '$beneficiary_account_no',
                bank_name = '$bank_name',
                ifsc_code = '$ifsc_code',
                aadhaar_copy = '$aadhaar_copy',
                is_verified = '$is_verified',
                cancelled_cheque = '$cancelled_cheque',
                upi_qr_code = '$upi_qr_code',
                edited_by = '$taxivaxi_user_id',
                is_approved = '$is_approved',
                approve_by = $approve_by,
                approve_date = $approve_date
              WHERE id = '$account_id'";

    if (mysqli_query($this->db, $query)) {
        $response = [
            'success' => "1",
            'message' => "Hotel account updated successfully"
        ];
    } else {
        $response = [
            'success' => "0",
            'message' => "Error updating hotel account: " . mysqli_error($this->db)
        ];
    }

    $this->response($this->json($response), 200);
}


 private function viewAccountDetails()
{

    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);


    $hotel_id = mysqli_real_escape_string($this->db, $this->_request['hotel_id']);

    try {
    
        $query = "SELECT hbe.*, ta.username 
FROM hotel_billing_entities hbe
LEFT JOIN taxivaxi_admins ta 
       ON hbe.taxivaxi_user_id = ta.id
WHERE hbe.hotel_id = '$hotel_id' 
ORDER BY hbe.id ASC";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }

            $response_data = [
                'access_token' => $token_id,
                'accounts' => $result
            ];

            $success = [
                'success' => "1",
                'error' => "",
                'response' => $response_data
            ];
            $this->response($this->json($success), 200);
        } else {
            // No accounts found for this hotel
            $response = [
                'success' => "0",
                'error' => "No accounts found for this hotel"
            ];
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = [
            'success' => "0",
            'error' => $e->getMessage()
        ];
        $this->response($this->json($response), 200);
    }
}


private function approveHotelAccount()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];



     $sql = mysqli_query($this->db, "SELECT 
    h.hotel_name,
    h.hotel_email,
    h.city_id,
    c.name AS city_name,
    a.*,
    t.username AS added_by_username,
    t.contact_no AS added_by_contact_no,
    t.email AS approve_email
    
FROM hotel_billing_entities a
LEFT JOIN hotels h ON h.id = a.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN taxivaxi_admins t ON t.id = a.taxivaxi_user_id
WHERE a.id='$account_details_id'");

    
        $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $hotel_name  = $hotel_details['hotel_name'];
        $hotel_city  = $hotel_details['city_name'];
         $approve_email  = $hotel_details['approve_email'];

       


 $mail_body = addHotelBankAccountSendEmailapprove($hotel_details, $hotel_name);


    $mail_sent = sendEmailforaccountdetail(
        $approve_email, 
        "$hotel_name | Bank Account Approved Successfully", 
        $mail_body
    );



    $updateQuery = "
    UPDATE hotel_billing_entities 
    SET  
        is_approved   = 1, 
        approve_by    = '$taxivaxi_admin_id', 
        approve_date  = NOW(),
        is_rejected   = '', 
        rejected_by   = '', 
        rejected_date = '',
        rejected_reason = '',
         is_deleted      = '', 
        deleted_by      = '', 
        deleted_date    = ''
    WHERE id = '$account_details_id'
";

    if (mysqli_query($this->db, $updateQuery)) {
        $result = array(
            "access_token" => $token_id,
            "message"      => "Account details approved successfully"
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}

    private function updatehotelgstComment(){
        $token_id = $this->_request['access_token'];
        $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
        $comment_booking_id = $this->_request['comment_booking_id'];
        $comment_invoice_id = $this->_request['comment_invoice_id'];
        $comment = $this->_request['comment'];

        try {
        
            $query = "INSERT INTO hotel_gst_invoice_follow_status_logs (
                booking_id, invoice_id, comment, commented_by
            ) VALUES (
                '$comment_booking_id', '$comment_invoice_id', '$comment', '$taxivaxi_admin_id'
            )";

            mysqli_query($this->db, $query);

            if (!mysqli_error($this->db)) {
                $result = array(
                    'access_token' => $token_id,
                    'message' => 'Status Added successfully'
                );
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array(
                    'success' => "0",
                    'error' => mysqli_error($this->db)
                );
                $this->response($this->json($response), 200);
            }

        } catch (Exception $e) {
            $response = [
                'success' => "0",
                'error' => $e->getMessage()
            ];
            $this->response($this->json($response), 200);
        }
    }

    private function viewAllGstStatus(){
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        

        try {
        
            $query = "SELECT hgi.*,ta.username FROM hotel_gst_invoice_follow_status_logs hgi
                    left join taxivaxi_admins ta on ta.id = hgi.commented_by
                    WHERE hgi.booking_id = '$booking_id' ";

            $sql = mysqli_query($this->db, $query);

            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }

                $response_data = [
                    'access_token' => $token_id,
                    'statuses' => $result
                ];

                $success = [
                    'success' => "1",
                    'error' => "",
                    'response' => $response_data
                ];
                $this->response($this->json($success), 200);
            } else {
                // No accounts found for this hotel
                $response = [
                    'success' => "0",
                    'error' => "No Data found"
                ];
                $this->response($this->json($response), 200);
            }

        } catch (Exception $e) {
            $response = [
                'success' => "0",
                'error' => $e->getMessage()
            ];
            $this->response($this->json($response), 200);
        }
    }

    private function getaccountallacountdetails()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $hotel_id = $this->_request['hotel_id'];

    $query = "SELECT id, beneficiary_account_no, beneficiary_name, bank_name, ifsc_code 
              FROM hotel_billing_entities 
              WHERE hotel_id = '$hotel_id' 
                AND is_approved = '1' 
                AND (is_deleted = 0 OR is_deleted = '' OR is_deleted IS NULL)
                AND beneficiary_account_no <> '' 
                AND CAST(beneficiary_account_no AS UNSIGNED) > 0";

    $result = mysqli_query($this->db, $query);

    $accounts = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $accounts[] = array(
            'account_details_id' => $row['id'],
            'account_no'         => $row['beneficiary_account_no'],
            'beneficiary_name'   => $row['beneficiary_name'],
            'bank_name'          => $row['bank_name'],
            'ifsc_code'          => $row['ifsc_code']
        );
    }

    if (!mysqli_error($this->db)) {
        $response = array(
            'success' => "1",
            'error'   => "",
            'data'    => $accounts
        );
        $this->response($this->json($response), 200);
    } else {
        $response = array(
            'success' => "0",
            'error'   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}

   private function approveHotelAccountforwhatsapp()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];


     $sql = mysqli_query($this->db, "SELECT 
    h.hotel_name,
    h.hotel_email,
    h.city_id,
    c.name AS city_name,
    a.*,
    t.username AS added_by_username,
    t.contact_no AS added_by_contact_no,
    t.email AS approve_email
    
FROM hotel_billing_entities a
LEFT JOIN hotels h ON h.id = a.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN taxivaxi_admins t ON t.id = a.taxivaxi_user_id
WHERE a.id='$account_details_id'");

    
        $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $hotel_name  = $hotel_details['hotel_name'];
        $hotel_city  = $hotel_details['city_name'];
         $approve_email  = $hotel_details['approve_email'];

 $mail_body = addHotelBankAccountSendEmailapprove($hotel_details, $hotel_name);


    $mail_sent = sendEmailforaccountdetail(
        $approve_email, 
        "$hotel_name | Bank Account Approved Successfully", 
        $mail_body
    );

    $updateQuery = "
        UPDATE hotel_billing_entities 
        SET  
            is_approved = 1, 
            approve_by = '$taxivaxi_admin_id', 
            approve_date = NOW() 
        WHERE id = '$account_details_id'
    ";

    if (mysqli_query($this->db, $updateQuery)) {

        $sql = mysqli_query($this->db, "
            SELECT 
                hbe.beneficiary_name,
                hbe.beneficiary_account_no,
                hbe.bank_name,
                hbe.ifsc_code,
                hbe.upi_qr_code,
                hbe.cancelled_cheque,
                hbe.aadhaar_copy,
                h.hotel_name,
                c.name AS city_name
            FROM hotel_billing_entities hbe
            LEFT JOIN hotels h ON h.id = hbe.hotel_id
            LEFT JOIN cities c ON c.id = h.city_id
            WHERE hbe.id = '$account_details_id'
            LIMIT 1
        ");

        $account_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $result = array(
            "access_token" => $token_id ?? "",
            "message"      => "Account details approved successfully",
            "account_info" => array(
                "hotel_name"             => $account_details['hotel_name'],
                "city_name"              => $account_details['city_name'],
                "beneficiary_name"       => $account_details['beneficiary_name'],
                "beneficiary_account_no" => $account_details['beneficiary_account_no'],
                "bank_name"              => $account_details['bank_name'],
                "ifsc_code"              => $account_details['ifsc_code'],
                "upi_qr_code"            => $account_details['upi_qr_code'],
                "cancelled_cheque"       => $account_details['cancelled_cheque'],
                "aadhaar_copy"           => $account_details['aadhaar_copy']
            )
        );

        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);

    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}



private function rejectHotelAccount()
{
    $token_id           = $this->_request['access_token'];
    $taxivaxi_admin_id  = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];
    $rejected_reason    = mysqli_real_escape_string($this->db, $this->_request['rejected_reason']);



     $sql = mysqli_query($this->db, "SELECT 
    h.hotel_name,
    h.hotel_email,
    h.city_id,
    c.name AS city_name,
    a.*,
    t.username AS added_by_username,
    t.contact_no AS added_by_contact_no,
    t.email AS rejected_email
    
FROM hotel_billing_entities a
LEFT JOIN hotels h ON h.id = a.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN taxivaxi_admins t ON t.id = a.taxivaxi_user_id
WHERE a.id='$account_details_id'");

    
        $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $hotel_name  = $hotel_details['hotel_name'];
        $hotel_city  = $hotel_details['city_name'];
         $rejected_email  = $hotel_details['rejected_email'];


   $mail_body = rejectHotelBankAccountSendEmail($hotel_details, $hotel_name, $rejected_reason);


    $mail_sent = sendEmailforaccountdetail(
        $rejected_email, 
        "$hotel_name | Bank Account Rejected", 
        $mail_body
    );

  $updateQuery = "
    UPDATE hotel_billing_entities 
    SET  
        is_rejected     = 1, 
        rejected_by     = '$taxivaxi_admin_id', 
        rejected_date   = NOW(),
        is_approved     = 0, 
        approve_by      = NULL, 
        approve_date    = NULL,
        rejected_reason = '$rejected_reason',
          is_deleted      = '', 
        deleted_by      = '', 
        deleted_date    = ''
    WHERE id = '$account_details_id'
";

    if (mysqli_query($this->db, $updateQuery)) {
        $success = array(
            "success" => "1",
            "error"   => "",
            "message" => "Hotel account rejected successfully"
        );
        $this->response($this->json($success), 200);

    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db),
            "message" => "Hotel account not rejected"
        );
        $this->response($this->json($response), 200);
    }
}


private function validateHotelAccount()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];

    // 1. Get account number and IFSC from DB
    $sql = mysqli_query($this->db, "
        SELECT beneficiary_account_no, ifsc_code 
        FROM hotel_billing_entities 
        WHERE id = '$account_details_id' LIMIT 1
    ");
    $acc_data = mysqli_fetch_array($sql, MYSQLI_ASSOC);

    if (!$acc_data) {
        $response = array(
            "success" => "0",
            "error"   => "Account details not found",
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
        return;
    }

    $account_no = $acc_data['beneficiary_account_no'];
    $ifsc_code  = $acc_data['ifsc_code'];

    // 2. If account number is empty, skip API call but return empty validation
    if (empty($account_no)) {
        $result = array(
            "access_token" => $token_id,
            "message"      => "No account number to validate",
            "validate_account_data" => null
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
        return;
    }

    // 3. Call Attestr API with Basic Auth
    $api_url = "https://api.attestr.com/api/v1/public/finanx/acc";
    $basic_token = "T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ";

    $post_data = json_encode([
        "acc" => $account_no,
        "ifsc" => $ifsc_code,
        "fetchIfsc" => true
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Accept: application/json",
        "Authorization: Basic $basic_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

    $api_response = curl_exec($ch);
    $curl_error   = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        $response = array(
            "success" => "0",
            "error"   => "API request failed: $curl_error",
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
        return;
    }

    // 4. Save API response as JSON string in DB
    $validate_account_data = mysqli_real_escape_string($this->db, $api_response);

    $updateQuery = "
        UPDATE hotel_billing_entities 
        SET validate_account_data='$validate_account_data'
        WHERE id = '$account_details_id'
    ";

    if (mysqli_query($this->db, $updateQuery)) {
        $result = array(
            "access_token" => $token_id,
            "message"      => "Account details validated successfully",
            "validate_account_data" => json_decode($api_response, true)
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db),
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
    }
}

function sendInteractiveButtons($to, $bodyText,$booking_id) {
        
        $buttons=[
            ["id" => "acc_".$booking_id, "title" => "Accept"],
            ["id" => "rcc_".$booking_id, "title" => "Reject"],
            ["id" => "vd_".$booking_id, "title" => "Verify Account"]
        ];
    // Format buttons for WhatsApp API
    $formattedButtons = array_map(function ($btn) {
        return [
            "type" => "reply",
            "reply" => [
                "id" => $btn["id"],
                "title" => $btn["title"],
            ],
        ];
    }, $buttons);

    $payload = [
        "messaging_product" => "whatsapp",
        "to" => $to,
        "type" => "interactive",
        "interactive" => [
            "type" => "button",
            "body" => [
                "text" => $bodyText,
            ],
            "action" => [
                "buttons" => $formattedButtons,
            ],
        ],
    ];

 
    $url = "https://graph.facebook.com/v19.0/102151306063237/messages";

   
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer EAAXEZA3c9ZBHEBPfZBuu4whq1ZCYFcZCzXfVVd12iYqDimaRfTZBstTz9HdVWBIvTW2FZCwpb6QnN0vhrgtpcAgaiYcDe66eSfhuEz87GoCZB0GUzx8tjKnZAJFzy8ZCvVTwOVS7b9L2VNgzlfaes2qX13LeP3xb9SYXhJs4JSygJHSwpqVLkP7Tz8IJZAiFQDSHQZDZD",
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);


    curl_close($ch);
    $decodedResponse = json_decode($response, true);
    return $response;
  
}

private function rejectHotelAccountforwhatsapp()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];
    $rejected_reason   = $this->_request['rejected_reason']; 


    $sql = mysqli_query($this->db, "SELECT 
    h.hotel_name,
    h.hotel_email,
    h.city_id,
    c.name AS city_name,
    a.*,
    t.username AS added_by_username,
    t.contact_no AS added_by_contact_no,
    t.email AS rejected_email
    
FROM hotel_billing_entities a
LEFT JOIN hotels h ON h.id = a.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN taxivaxi_admins t ON t.id = a.taxivaxi_user_id
WHERE a.id='$account_details_id'");

    
        $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $hotel_name  = $hotel_details['hotel_name'];
        $hotel_city  = $hotel_details['city_name'];
         $rejected_email  = $hotel_details['rejected_email'];


   $mail_body = rejectHotelBankAccountSendEmail($hotel_details, $hotel_name, $rejected_reason);


    $mail_sent = sendEmailforaccountdetail(
        $rejected_email, 
        "$hotel_name | Bank Account Rejected", 
        $mail_body
    );


    $updateQuery = "
        UPDATE hotel_billing_entities 
        SET  
            is_rejected     = 1, 
            rejected_by     = '$taxivaxi_admin_id', 
            rejected_date   = NOW(),
            rejected_reason = '$rejected_reason'
        WHERE id = '$account_details_id'
    ";

    if (mysqli_query($this->db, $updateQuery)) {

        $sql = mysqli_query($this->db, "
            SELECT 
                hbe.beneficiary_name,
                hbe.beneficiary_account_no,
                hbe.bank_name,
                hbe.ifsc_code,
                hbe.upi_qr_code,
                hbe.cancelled_cheque,
                hbe.aadhaar_copy,
                hbe.rejected_reason,
                h.hotel_name,
                c.name AS city_name
            FROM hotel_billing_entities hbe
            LEFT JOIN hotels h ON h.id = hbe.hotel_id
            LEFT JOIN cities c ON c.id = h.city_id
            WHERE hbe.id = '$account_details_id'
            LIMIT 1
        ");

        $account_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $result = array(
            "access_token" => $token_id ?? "",
            "message"      => "Account details rejected successfully",
            "account_info" => array(
                "hotel_name"             => $account_details['hotel_name'],
                "city_name"              => $account_details['city_name'],
                "beneficiary_name"       => $account_details['beneficiary_name'],
                "beneficiary_account_no" => $account_details['beneficiary_account_no'],
                "bank_name"              => $account_details['bank_name'],
                "ifsc_code"              => $account_details['ifsc_code'],
                "upi_qr_code"            => $account_details['upi_qr_code'],
                "cancelled_cheque"       => $account_details['cancelled_cheque'],
                "aadhaar_copy"           => $account_details['aadhaar_copy'],
                "rejected_reason"        => $account_details['rejected_reason']
            )
        );

        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);

    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}


private function validateHotelAccountDetails()
{

    $account_no = $this->_request['beneficiary_account_no'];
    $ifsc_code = $this->_request['ifsc_code'];

    if (empty($account_no)) {
        $success = array("success" => "0", "error" => "Account number should not empty.", "response" => null);
        $this->response($this->json($success), 200);
    }

    if (empty($ifsc_code)) {
        $success = array("success" => "0", "error" => "IFSC Code should not empty.", "response" => null);
        $this->response($this->json($success), 200);
    }

    $api_url = "https://api.attestr.com/api/v1/public/finanx/acc";
    $basic_token = "T1gwWGY2c3lJQTB2ekFrVmlELmE2ZTUwMjQ3ZmMwZWM1OWFjMmFkNDE1MDFjMWI4Y2FhOjU3NzMyN2VkOTAyYTE0MTcyMWZiMDQyZjVjYzQyNjFkOTU1NzA2N2RlZmQzZWMwMQ";

    $post_data = json_encode([
        "acc" => $account_no,
        "ifsc" => $ifsc_code,
        "fetchIfsc" => true
    ]);

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Accept: application/json",
        "Authorization: Basic $basic_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);

    $api_response = curl_exec($ch);
    $curl_error   = curl_error($ch);
    curl_close($ch);

    if ($curl_error) {
        $response = array(
            "success" => "0",
            "error"   => "API request failed: $curl_error",
            "validate_account_data" => null
        );
        $this->response($this->json($response), 200);
        return;
    }

    $validate_account_data = mysqli_real_escape_string($this->db, $api_response);

        $result = array(
            "access_token" => $token_id,
            "message"      => "Account details validated successfully",
            "validate_account_data" => json_decode($api_response, true)
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    
}

private function deleteHotelAccount()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];

    $updateQuery = "
        UPDATE hotel_billing_entities 
        SET  
            is_deleted      = 1, 
            deleted_by      = '$taxivaxi_admin_id', 
            deleted_date    = NOW(),
            is_rejected     = '', 
            rejected_by     = '', 
            rejected_date   = '',
            rejected_reason = '',
            is_approved     = '', 
            approve_by      = '', 
            approve_date    = ''
        WHERE id = '$account_details_id'
    ";

    if (mysqli_query($this->db, $updateQuery)) {
        $result = array(
            "access_token" => $token_id,
            "message"      => "Account details deleted successfully"
        );
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);
    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}

private function getAccountdetails()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
    $account_details_id = $this->_request['account_details_id'];

    
    $sql = mysqli_query($this->db, "
        SELECT 
            hbe.id,
            hbe.beneficiary_name,
            hbe.beneficiary_account_no,
            hbe.bank_name,
            hbe.ifsc_code,
            hbe.upi_qr_code,
            hbe.cancelled_cheque,
            hbe.aadhaar_copy,
            hbe.rejected_reason,
            h.hotel_name,
            c.name AS city_name
        FROM hotel_billing_entities hbe
        LEFT JOIN hotels h ON h.id = hbe.hotel_id
        LEFT JOIN cities c ON c.id = h.city_id
        WHERE hbe.id = '$account_details_id'
        LIMIT 1
    ");

    if ($sql && mysqli_num_rows($sql) > 0) {
        $account_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

        $result = array(
            "access_token" => $token_id ?? "",
            "account_info" => array(
                "hotel_name"             => $account_details['hotel_name'],
                "city_name"              => $account_details['city_name'],
                "beneficiary_name"       => $account_details['beneficiary_name'],
                "beneficiary_account_no" => $account_details['beneficiary_account_no'],
                "bank_name"              => $account_details['bank_name'],
                "ifsc_code"              => $account_details['ifsc_code'],
                "upi_qr_code"            => $account_details['upi_qr_code'],
                "cancelled_cheque"       => $account_details['cancelled_cheque'],
                "aadhaar_copy"           => $account_details['aadhaar_copy']
           
            )
        );

        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);

    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db) ?: "No account found"
        );
        $this->response($this->json($response), 200);
    }
}

private function getHotelRecentBookingsdetails()
{
    $token_id = $this->_request['access_token'];
    $hotel_id = $this->_request['hotel_id'];

    
    $query = mysqli_query($this->db,"SELECT b.id,b.reference_no,b.nearby_location,b.arrival_datetime,b.dep_datetime,b.days,b.room_occupancy,b.passenger_details,b.assigned_room_type,b.portal_used,b.is_payment_complete,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,b.days AS `total_nights`, hi.paid_by_taxivaxi AS `paid_by_taxivaxi`, hi.total_ex_tax AS `paid_by_client`,hi.vendor_room_nights, hi.is_vendor_gst_applicable
    from hotel_bookings `b`
    left join room_types `rt` on b.room_type = rt.id
    left join room_types `rt2` on b.room_type_2 = rt2.id
    INNER JOIN hotel_invoice `hi` ON b.id=hi.booking_id
    INNER join `groups` `g` on b.group_id = g.id
    left join admins `a` on g.admin_id = a.id where b.status_spoc = 1 and b.status_employee = 1 and (b.status_auth1 = 1 OR b.status_auth2 = 1) and b.status_auth_taxivaxi = 3 and b.hotel_id='$hotel_id' order by b.arrival_datetime DESC LIMIT 20");
    $result=array();
    if ($query && mysqli_num_rows($query) > 0) {
        while($rlt = mysqli_fetch_array($query, MYSQLI_ASSOC)){
        $vendor_price = $rlt['paid_by_taxivaxi'];
        $vendor_room_nights = $rlt['vendor_room_nights'];

        if($rlt['is_vendor_gst_applicable']=='1')
        $rlt['is_vendor_gst_applicable']='Yes';
        else
        $rlt['is_vendor_gst_applicable']='No';
        $rlt['vendor_per_night_price']= $vendor_price / $vendor_room_nights;
        array_push($result,$rlt);
        }
        $success = array("success" => "1", "error" => "", "response" => $result);
        $this->response($this->json($success), 200);

    } else {
        $response = array(
            "success" => "0",
            "error"   => mysqli_error($this->db) ?: "No account found"
        );
        $this->response($this->json($response), 200);
    }
}

private function getbookingrequest()
{
    $token_id = $this->_request['access_token'];

    try {
        $query = "SELECT 
    hb.id,
    hb.reference_no,
    hb.procurement_id,
    hb.nearby_location,
    c.name AS city_name,
    hb.preferred_hotel,
    hb.city_id,
    hb.is_hotel_list_select,
    hb.arrival_datetime,
    hb.dep_datetime,
    hb.booking_date,
    hb.room_type,
    rt.name AS room_type_name,
    hb.room_occupancy,
    a.has_auth_level_after_options
FROM 
    hotel_bookings hb
JOIN 
    cities c ON c.id = hb.city_id
LEFT JOIN 
    room_types rt ON rt.id = hb.room_type
INNER JOIN 
    `groups` g ON hb.group_id = g.id
INNER JOIN 
    admins a ON g.admin_id = a.id
WHERE 
    hb.is_hotel_list_select = '0'
    AND hb.is_assign = '0'
    AND hb.status_auth_taxivaxi IN (0, 1, 4)
    AND (
        a.has_auth_level_after_options = 1
        OR (
            hb.status_spoc = 1 
            AND hb.status_employee = 1 
            AND (hb.status_auth1 IN (1, 4) OR hb.status_auth2 IN (1, 4))
        )
    )
ORDER BY 
    hb.procurement_id DESC";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                $result[] = $rlt;
            }

            $responseData = array(
                'access_token' => $token_id,
                'Hotels'       => $result
            );

            $success = array(
                'success'  => "1",
                'error'    => "",
                'response' => $responseData
            );
            $this->response($this->json($success), 200);

        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}

private function postsendhotellist()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {
        $request  = $this->_request;
        $token_id = isset($request['access_token']) ? $request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$admin_id) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid access token"
            ]), 401);
            return;
        }

        $booking_id        = isset($request['booking_id']) ? $request['booking_id'] : '';
        $hotel_ids         = isset($request['hotel_ids']) ? $request['hotel_ids'] : [];
        $city_name         = isset($request['city_name']) ? $request['city_name'] : '';
        $arrival_datetime  = isset($request['arrival_datetime']) ? $request['arrival_datetime'] : '';
        $dep_datetime      = isset($request['dep_datetime']) ? $request['dep_datetime'] : '';
        $reference_no      = isset($request['reference_no']) ? $request['reference_no'] : '';

        $per_night_price   = isset($request['per_night_price']) ? $request['per_night_price'] : [];
        $is_vendor_gst     = isset($request['is_vendor_gst']) ? $request['is_vendor_gst'] : [];
        $meal_plan         = isset($request['meal_plan']) ? $request['meal_plan'] : [];
        $is_ac_room        = isset($request['is_ac_room']) ? $request['is_ac_room'] : [];
          $procurement_id        = isset($request['procurement_id']) ? $request['procurement_id'] : [];

        // NEW FIELDS
        $portal_used        = isset($request['portal_used']) ? $request['portal_used'] : [];
        $is_prepaid_booking = isset($request['is_prepaid_booking']) ? $request['is_prepaid_booking'] : [];
        $commission_earned  = isset($request['commission_earned']) ? $request['commission_earned'] : [];

        if (empty($booking_id) || empty($hotel_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or hotel IDs missing"
            ]), 400);
            return;
        }

        $created_at = date('Y-m-d H:i:s');

        foreach ($hotel_ids as $hotel_id) {
            $price      = isset($per_night_price[$hotel_id]) ? $per_night_price[$hotel_id] : 0;
            $gst        = isset($is_vendor_gst[$hotel_id]) ? $is_vendor_gst[$hotel_id] : 0;
            $meal       = isset($meal_plan[$hotel_id]) ? $meal_plan[$hotel_id] : '';
            $ac         = isset($is_ac_room[$hotel_id]) ? $is_ac_room[$hotel_id] : 0;

            // NEW FIELDS PER HOTEL
            $portal     = isset($portal_used[$hotel_id]) ? $portal_used[$hotel_id] : '';
            $prepaid    = isset($is_prepaid_booking[$hotel_id]) ? $is_prepaid_booking[$hotel_id] : 0;
            $commission = isset($commission_earned[$hotel_id]) ? $commission_earned[$hotel_id] : 0;

            $sqlInsert = "INSERT INTO booking_wise_hotels 
                (booking_id, hotel_id, per_night_price, is_vendor_gst, meal_plan, is_ac_room, portal_used, is_prepaid_booking, commission_earned, created_by, created_at) 
                VALUES ('$booking_id', '$hotel_id', '$price', '$gst', '".mysqli_real_escape_string($this->db, $meal)."', '$ac', '".mysqli_real_escape_string($this->db, $portal)."', '$prepaid', '$commission', '$admin_id', '$created_at')";
            $this->db->query($sqlInsert);
        }

        $selected_hotels = [];
        if (!empty($hotel_ids)) {
            $hotel_ids_str = implode(',', array_map('intval', $hotel_ids));
            $hotels_query = $this->db->query("SELECT id, hotel_name FROM hotels WHERE id IN ($hotel_ids_str)");

            while ($row = $hotels_query->fetch_assoc()) {
                $hid = $row['id'];
                $selected_hotels[] = [
                    'hotel_name'      => $row['hotel_name'],
                    'per_night_price' => isset($per_night_price[$hid]) ? $per_night_price[$hid] : 0,
                    'meal_plan'       => isset($meal_plan[$hid]) ? $meal_plan[$hid] : '',
                    'is_ac_room'      => isset($is_ac_room[$hid]) ? $is_ac_room[$hid] : 0,
                    'is_vendor_gst'   => isset($is_vendor_gst[$hid]) ? $is_vendor_gst[$hid] : 0,
                    'portal_used'     => isset($portal_used[$hid]) ? $portal_used[$hid] : '',
                    'is_prepaid_booking' => isset($is_prepaid_booking[$hid]) ? $is_prepaid_booking[$hid] : 0,
                    'commission_earned'  => isset($commission_earned[$hid]) ? $commission_earned[$hid] : 0
                ];
            }
        }

        $booking_details = [
            'city_name'        => $city_name,
            'arrival_datetime' => $arrival_datetime,
            'dep_datetime'     => $dep_datetime,
            'reference_no'     => $reference_no,
            'procurement_id'     => $procurement_id
        ];

        $mail_body = sendSelectedHotelListForTeamBEmail($booking_details, $selected_hotels);
        $approve_email = "ashok.kadam@taxivaxi.com"; 
        // $mail_sent = sendEmailforaccountdetail(
        //     $approve_email,
        //     "Selected Hotels for Booking ID: {$reference_no}",
        //     $mail_body
        // );

        $updateQuery = "UPDATE hotel_bookings 
                        SET is_hotel_list_select = 1
                        WHERE id = '$booking_id'";
        $this->db->query($updateQuery);

        $response_msg = $mail_sent ? "Hotel list sent successfully" : "Hotel list saved but email was not sent";

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => $response_msg
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}




private function getAllHotelsForCityWise()
{
    $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
    $city_id  = isset($this->_request['city_id']) ? (int)$this->_request['city_id'] : 0;

    try {
        if ($city_id <= 0) {
            $response = array('success' => "0", 'error' => 'City ID is required');
            $this->response($this->json($response), 400);
            return;
        }

       
        $query = "SELECT id, hotel_name, city_id FROM hotels WHERE is_deleted = 0 AND city_id = $city_id";
        $sql   = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row; 
            }

            $response = array(
                'success'  => "1",
                'error'    => "",
                'response' => array(
                    'access_token' => $token_id,
                    'Hotels'       => $result
                )
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}

private function getSelectedHotelForBookingWise()
{
    $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';

    try {
        $query = "SELECT bwh.id, hb.reference_no,hb.procurement_id,bwh.per_night_price, bwh.room_type AS room_type_id,bwh.is_ac_room,bwh.meal_plan,bwh.portal_used,bwh.is_prepaid_booking,bwh.commission_earned, rt.name AS room_type_name, bwh.booking_id, hb.arrival_datetime, hb.dep_datetime, h.id AS hotel_id, h.hotel_name, h.city_id, c.name AS city_name, bwh.is_sent_to_client, bwh.is_client_selected, bwh.margin, bwh.total_price, bwh.margin_added_by, bwh.is_vendor_gst FROM booking_wise_hotels bwh INNER JOIN hotels h ON h.id = bwh.hotel_id LEFT JOIN cities c ON c.id = h.city_id LEFT JOIN room_types rt ON rt.id = bwh.room_type INNER JOIN hotel_bookings hb ON hb.id = bwh.booking_id WHERE hb.is_assign=0";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }

            $response = array(
                'success'  => "1",
                'error'    => "",
                'response' => array(
                    'access_token' => $token_id,
                    'Hotels'       => $result
                )
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}


private function editselectedhotel()
{
    $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
    $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;

    if (!$booking_id) {
        $response = array('success' => "0", 'error' => 'Booking ID missing');
        $this->response($this->json($response), 200);
        return;
    }

    try {
        $query = "
SELECT 
 bwh.id,
        hb.reference_no,
    bwh.hotel_id,
    bwh.per_night_price,
    bwh.room_type AS room_type_id,
     bwh.is_vendor_gst,
     bwh.is_ac_room,
     bwh.meal_plan,
    rt.name AS room_type_name,
    bwh.booking_id,
    hb.arrival_datetime,
    hb.dep_datetime,
    h.id AS hotel_master_id,
    h.hotel_name,
    h.city_id,
    c.name AS city_name,
    bwh.is_sent_to_client,
    bwh.is_client_selected,
    bwh.portal_used,
    bwh.is_prepaid_booking,
    bwh.commission_earned
FROM booking_wise_hotels bwh
INNER JOIN hotels h ON h.id = bwh.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
LEFT JOIN room_types rt ON rt.id = bwh.room_type
INNER JOIN hotel_bookings hb ON hb.id = bwh.booking_id
WHERE bwh.booking_id = $booking_id
        ";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = [
                    'id' => $row['hotel_id'],
                    'hotel_name' => $row['hotel_name'],
                    'per_night_price' => $row['per_night_price'],
                    'room_type_id' => $row['room_type_id'],
                       'is_ac_room' => $row['is_ac_room'],
                          'meal_plan' => $row['meal_plan'],
                    'room_type_name' => $row['room_type_name'],
                    'is_vendor_gst'   => $row['is_vendor_gst'],
                     'reference_no' => $row['reference_no'],
                      'arrival_datetime' => $row['arrival_datetime'],
                          'dep_datetime' => $row['dep_datetime'],
                           'portal_used' => $row['portal_used'],
                            'is_prepaid_booking' => $row['is_prepaid_booking'],
                             'commission_earned' => $row['commission_earned']
                ];
            }

            $response = array(
                'success'  => "1",
                'error'    => "",
                'hotels'   => $result,
                'access_token' => $token_id
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No hotels found for this booking');
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}



private function updatehotellist()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {
        $request  = $this->_request;
        $token_id = isset($request['access_token']) ? $request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$admin_id) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid access token"
            ]), 401);
            return;
        }

        $booking_id          = isset($request['booking_id']) ? $request['booking_id'] : '';
        $hotel_ids           = isset($request['hotel_ids']) ? $request['hotel_ids'] : [];
        $per_night_price     = isset($request['per_night_price']) ? $request['per_night_price'] : [];
        $is_vendor_gst       = isset($request['is_vendor_gst']) ? $request['is_vendor_gst'] : [];
        $meal_plan           = isset($request['meal_plan']) ? $request['meal_plan'] : [];
        $is_ac_room          = isset($request['is_ac_room']) ? $request['is_ac_room'] : [];

           $procurement_id          = isset($request['is_ac_room']) ? $request['procurement_id'] : [];

        // New columns
        $portal_used         = isset($request['portal_used']) ? $request['portal_used'] : [];
        $is_prepaid_booking  = isset($request['is_prepaid_booking']) ? $request['is_prepaid_booking'] : [];
        $commission_earned   = isset($request['commission_earned']) ? $request['commission_earned'] : [];

        if (empty($booking_id) || empty($hotel_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or hotel IDs missing"
            ]), 400);
            return;
        }

        $now = date('Y-m-d H:i:s');
        $selected_hotels = [];

        foreach ($hotel_ids as $hotel_id) {
            $checkSql = "SELECT bwh.*, h.hotel_name 
                         FROM booking_wise_hotels bwh
                         INNER JOIN hotels h ON h.id = bwh.hotel_id
                         WHERE bwh.booking_id = '$booking_id' AND bwh.hotel_id = '$hotel_id' LIMIT 1";
            $checkRes = $this->db->query($checkSql);

            if ($checkRes && $checkRes->num_rows > 0) {
                $row = $checkRes->fetch_assoc();

                $existing_price      = $row['per_night_price'];
                $existing_gst        = $row['is_vendor_gst'];
                $existing_meal       = $row['meal_plan'];
                $existing_room       = $row['is_ac_room'];
                $existing_portal     = $row['portal_used'];
                $existing_prepaid    = $row['is_prepaid_booking'];
                $existing_commission = $row['commission_earned'];

                $new_price      = isset($per_night_price[$hotel_id]) ? $per_night_price[$hotel_id] : $existing_price;
                $new_gst        = isset($is_vendor_gst[$hotel_id]) ? $is_vendor_gst[$hotel_id] : $existing_gst;
                $new_meal       = isset($meal_plan[$hotel_id]) ? $meal_plan[$hotel_id] : $existing_meal;
                $new_room       = isset($is_ac_room[$hotel_id]) ? $is_ac_room[$hotel_id] : $existing_room;
                $new_portal     = isset($portal_used[$hotel_id]) ? $portal_used[$hotel_id] : $existing_portal;
                $new_prepaid    = isset($is_prepaid_booking[$hotel_id]) ? $is_prepaid_booking[$hotel_id] : $existing_prepaid;
                $new_commission = isset($commission_earned[$hotel_id]) ? $commission_earned[$hotel_id] : $existing_commission;

                $updateSql = "UPDATE booking_wise_hotels 
                              SET per_night_price     = '$new_price',
                                  is_vendor_gst       = '$new_gst',
                                  meal_plan           = '".mysqli_real_escape_string($this->db, $new_meal)."',
                                  is_ac_room          = '$new_room',
                                  portal_used         = '".mysqli_real_escape_string($this->db, $new_portal)."',
                                  is_prepaid_booking  = '$new_prepaid',
                                  commission_earned   = '$new_commission',
                                  updated_by          = '$admin_id',
                                  updated_at          = '$now'
                              WHERE id = '{$row['id']}'";
                $this->db->query($updateSql);

                $selected_hotels[] = [
                    'hotel_name'        => $row['hotel_name'],
                    'existing_per_night_price' => $existing_price,
                    'new_per_night_price'      => $new_price,
                    'existing_gst'             => $existing_gst,
                    'new_gst'                  => $new_gst,
                    'existing_meal_plan'       => $existing_meal,
                    'new_meal_plan'            => $new_meal,
                    'existing_is_ac_room'      => $existing_room,
                    'new_is_ac_room'           => $new_room,
                    'existing_portal_used'     => $existing_portal,
                    'new_portal_used'          => $new_portal,
                    'existing_is_prepaid'      => $existing_prepaid,
                    'new_is_prepaid'           => $new_prepaid,
                    'existing_commission'      => $existing_commission,
                    'new_commission'           => $new_commission
                ];
            }
        }

        // Fetch booking details for email
        $bookingSql = "SELECT hb.*, c.name AS city_name 
                       FROM hotel_bookings hb 
                       LEFT JOIN cities c ON c.id = hb.city_id 
                       WHERE hb.id = '$booking_id' LIMIT 1";
        $bookingRes = $this->db->query($bookingSql);

        if ($bookingRes && $bookingRes->num_rows > 0) {
            $bookingRow = $bookingRes->fetch_assoc();
            $booking_details = [
                    'procurement_id'        => $bookingRow['procurement_id'],
                'city_name'        => $bookingRow['city_name'],
                'reference_no'     => $bookingRow['reference_no'],
                'nearby_location'  => $bookingRow['nearby_location'] ?? '',
                'preferred_hotel'  => $bookingRow['preferred_hotel'] ?? '',
                'arrival_datetime' => $bookingRow['arrival_datetime'],
                'dep_datetime'     => $bookingRow['dep_datetime']
            ];

            $mail_body = sendUpdateddHotelListForTeamBEmail($booking_details, $selected_hotels);
            $approve_email = "ashok.kadam@taxivaxi.com"; 
            // sendEmailforaccountdetail(
            //     $approve_email,
            //     "Updated Hotel List for Booking ID: {$booking_details['reference_no']}",
            //     $mail_body
            // );
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Hotel list updated successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 500);
    }
}





private function addmargin()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {
        $request  = $this->_request;

     
        $token_id = isset($request['access_token']) ? $request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$admin_id) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid access token"
            ]), 401);
            return;
        }

 
        $booking_id       = isset($request['booking_id']) ? $request['booking_id'] : '';
        $table_ids        = isset($request['table_ids']) ? $request['table_ids'] : []; // main table IDs
        $per_night_prices = isset($request['per_night_prices']) ? $request['per_night_prices'] : [];
        $margins          = isset($request['margin']) ? $request['margin'] : [];

      
        if (empty($booking_id) || empty($table_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or table IDs missing"
            ]), 400);
            return;
        }

        foreach ($table_ids as $i => $table_id) {
            $per_night_price = isset($per_night_prices[$i]) ? floatval($per_night_prices[$i]) : 0;
            $margin          = isset($margins[$i]) ? floatval($margins[$i]) : 0;
            $total_price     = $per_night_price + $margin;

       
            $updateSql = "UPDATE booking_wise_hotels 
                          SET margin = '$margin', 
                              total_price = '$total_price', 
                              margin_added_by = '$admin_id', 
                              updated_at = NOW() 
                          WHERE id = '$table_id'";
            $this->db->query($updateSql);
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Margin added successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 500);
    }
}


private function sendToClient()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {
        $request  = $this->_request;
        $token_id = isset($request['access_token']) ? $request['access_token'] : '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$admin_id) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid access token"
            ]), 401);
            return;
        }

        $booking_id = isset($request['booking_id']) ? $request['booking_id'] : '';
        $hotel_ids  = isset($request['hotel_ids']) ? $request['hotel_ids'] : [];

        if (empty($booking_id) || empty($hotel_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or hotel IDs missing"
            ]), 400);
            return;
        }

        $hotel_ids_str = implode(',', array_map('intval', $hotel_ids));

        // Fetch hotel + room type details and reference_no
        $query = "
               SELECT 
                hb.reference_no,
                bwh.id AS bwh_id,
                h.hotel_name,
                rt.name AS room_type_name,
                bwh.per_night_price,
                bwh.is_ac_room,
                bwh.meal_plan,
                bwh.margin,
                bwh.total_price,
                bwh.is_vendor_gst,
                hb.arrival_datetime,
                hb.dep_datetime
            FROM booking_wise_hotels bwh
            INNER JOIN hotels h ON h.id = bwh.hotel_id
            LEFT JOIN room_types rt ON rt.id = bwh.room_type
            LEFT JOIN hotel_bookings hb ON hb.id = bwh.booking_id
            WHERE bwh.booking_id = '$booking_id' AND bwh.hotel_id IN ($hotel_ids_str)
        ";

        $result = $this->db->query($query);

        $selected_hotels = [];
        $reference_no = null;
        while ($row = $result->fetch_assoc()) {
            $reference_no = $row['reference_no']; // Fetch from table
            $selected_hotels[] = [
                'hotel_name'      => $row['hotel_name'],
                'room_type'       => $row['room_type_name'],
                'per_night_price' => $row['per_night_price'],
                    'is_ac_room' => $row['is_ac_room'],
                        'meal_plan' => $row['meal_plan'],
                'margin'          => $row['margin'],
                'total_price'     => $row['total_price'],
                'is_vendor_gst'   => $row['is_vendor_gst'],
                 'arrival_datetime'   => $row['arrival_datetime'],
                  'dep_datetime'   => $row['dep_datetime']
            ];
        }

        if (empty($selected_hotels)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "No valid hotels selected"
            ]), 400);
            return;
        }

      
        $booking_details = [
            'reference_no' => $reference_no ? $reference_no : $booking_id
        ];

       $get_spoc_sql = "SELECT u.email,u.user_name
                 FROM hotel_bookings AS hb 
                 JOIN users AS u ON hb.user_id = u.id 
                 WHERE hb.id = '$booking_id' 
                 LIMIT 1";

$result = mysqli_query($this->db, $get_spoc_sql);

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    //$spoc_email = $row['email']; 
       $spoc_username = $row['user_name']; 
     $spoc_email = "ashok.kadam@taxivaxi.com";
} else {
   
     $spoc_email = "ashok.kadam@taxivaxi.com";
}

 
        $mail_body = sendSelectedHotelListToClientEmail($booking_details, $selected_hotels, $spoc_username);

      
        $mail_sent     = sendEmailforaccountdetail(
            $spoc_email,
            "Selected Hotels for Booking ID: {$booking_details['reference_no']}",
            $mail_body
        );

        // Mark hotels as sent to client
        $updateQuery = "
            UPDATE booking_wise_hotels 
            SET is_sent_to_client = 1
            WHERE booking_id = '$booking_id' AND hotel_id IN ($hotel_ids_str)
        ";
        $this->db->query($updateQuery);

        $response_msg = $mail_sent ? "Selected hotel list sent to client successfully" : "Hotel list saved but email was not sent";

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => $response_msg
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 500);
    }
}

private function updatemargin()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {
        $request  = $this->_request;
        $token_id = $request['access_token'] ?? '';
        $admin_id = $this->checkTaxivaxiAdmin($token_id);

        if (!$admin_id) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Invalid access token"
            ]), 401);
            return;
        }

        $booking_id       = $request['booking_id'] ?? '';
        $table_ids        = $request['table_ids'] ?? [];
        $per_night_prices = $request['per_night_prices'] ?? [];
        $margins          = $request['margin'] ?? [];

        if (empty($booking_id) || empty($table_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or table IDs missing"
            ]), 400);
            return;
        }

        foreach ($table_ids as $i => $table_id) {
            $per_night_price = isset($per_night_prices[$i]) ? floatval($per_night_prices[$i]) : 0;
            $margin          = isset($margins[$i]) ? floatval($margins[$i]) : 0;
            $total_price     = $per_night_price + $margin;

            $updateSql = "UPDATE booking_wise_hotels 
                          SET margin = '$margin', 
                              total_price = '$total_price', 
                            is_sent_to_client='0',
                              margin_added_by = '$admin_id', 
                              updated_at = NOW() 
                          WHERE id = '$table_id'";
            $this->db->query($updateSql);
        }

        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => "Margin updated successfully"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 500);
    }
}


private function getselectedhoteldetails()
{
    $token_id  = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';
    $booking_id = isset($this->_request['booking_id']) ? intval($this->_request['booking_id']) : 0;
    $hotel_id   = isset($this->_request['hotel_id']) ? intval($this->_request['hotel_id']) : 0;

    if (!$booking_id) {
        $response = array('success' => "0", 'error' => 'Booking ID missing');
        $this->response($this->json($response), 200);
        return;
    }

    try {
      
        $query = "
          SELECT 
                hb.*, 
                bwh.*, 
                rt.name AS room_type_name,
                h.id AS hotel_master_id,
                h.hotel_name,
                h.city_id,
                h.hotel_address,
                h.hotel_contact,
                h.hotel_email,
                h.hotel_google_address,
                c.name AS city_name
            FROM booking_wise_hotels bwh
            INNER JOIN hotels h ON h.id = bwh.hotel_id
            LEFT JOIN cities c ON c.id = h.city_id
            LEFT JOIN room_types rt ON rt.id = bwh.room_type
            INNER JOIN hotel_bookings hb ON hb.id = bwh.booking_id
            WHERE bwh.booking_id = {$booking_id}
              AND bwh.hotel_id = {$hotel_id}
        ";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }

            $response = array(
                'success'       => "1",
                'error'         => "",
                'hotels'        => $result,
                'access_token'  => $token_id
            );
        } else {
            $response = array(
                'success' => "0",
                'error'   => 'No hotels found for this booking'
            );
        }

        $this->response($this->json($response), 200);

    } catch (Exception $e) {
        $response = array(
            'success' => "0",
            'error'   => $e->getMessage()
        );
        $this->response($this->json($response), 200);
    }
}


  

    private function getSelectedHotelAll()
{
    $token_id = isset($this->_request['access_token']) ? $this->_request['access_token'] : '';

    try {
        $query = "SELECT 
    bwh.*, 
    h.hotel_name, 
    c.name AS city_name, 
    hb.is_hotel_list_select,
    hb.preferred_hotel,
    hb.nearby_location,
    ta.username,
    hb.procurement_id,
    hb.arrival_datetime,
    hb.dep_datetime,
    hb.booking_date,
    hb.room_type,
    hb.room_occupancy,
    rt.name AS room_type_name
FROM booking_wise_hotels bwh
INNER JOIN hotels h ON h.id = bwh.hotel_id
LEFT JOIN cities c ON c.id = h.city_id
INNER JOIN hotel_bookings hb ON hb.id = bwh.booking_id
LEFT JOIN room_types rt ON rt.id = hb.room_type
INNER JOIN taxivaxi_admins ta ON ta.id = bwh.created_by
WHERE hb.is_hotel_list_select = 1 
  AND hb.is_assign = 0";

        $sql = mysqli_query($this->db, $query);

        if (mysqli_num_rows($sql) > 0) {
            $result = array();
            while ($row = mysqli_fetch_assoc($sql)) {
                $result[] = $row;
            }

            $response = array(
                'success'  => "1",
                'error'    => "",
                'response' => array(
                    'access_token' => $token_id,
                    'Hotels'       => $result
                )
            );
            $this->response($this->json($response), 200);
        } else {
            $response = array('success' => "0", 'error' => 'No Result Found');
            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}

    private function getAllEventHotels()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $query = "SELECT 
                    h.*,
                    c.name AS city_name,
                    hbe.beneficiary_name,
                    hbe.beneficiary_account_no,
                    hbe.bank_name,
                    hbe.ifsc_code,
                    hbe.pan_no,
                    hbe.upi_qr_code,
                    hbe.upi_id,
                    hbe.is_service_tax_applicable,
                    hbe.service_tax_number,
                    hbe.gst_id,
                    hbe.gst_billing_address,
                    hbe.gst_entity_name
                FROM hotels h
                INNER JOIN cities c ON h.city_id = c.id

                LEFT JOIN hotel_billing_entities hbe 
                    ON hbe.id = (
                        SELECT MAX(hbe2.id)
                        FROM hotel_billing_entities hbe2
                        WHERE hbe2.hotel_id = h.id
                        AND hbe2.is_deleted = 0
                        AND hbe2.is_verified = 1
                    )

                WHERE h.is_deleted = 0
                AND h.id IN (
                    SELECT hotel_id 
                    FROM hotel_bookings 
                    WHERE event_id > 0
                )
                ORDER BY h.id;
                "; 
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $hotel_id = $rlt['id'];
                    $sql_r = mysqli_query($this->db, "SELECT hrd.*,hrc.category from hotel_room_pricing_details `hrd` left JOIN hotel_room_category `hrc` ON hrc.id=hrd.category_id WHERE hrd.hotel_id = '$hotel_id'");
                    $room_details = array();
                    while ($rlt_r = mysqli_fetch_array($sql_r, MYSQLI_ASSOC)) {
                        $room_details[] = $rlt_r;
                    }
                    $rlt['roomDetails'] = $room_details;
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Hotels' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllTaxivaxiEventHotelBookings()
    {
       
        $token_id = $this->_request['access_token'];
        $type = $this->_request['type'];
        $user_id = $this->_request['user_id'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        try {
                        $query = "SELECT b.*,rt.name `room_type_name`, rt2.name `room_type_name2`, g.group_name, a.corporate_name,
						u.user_name `spoc_name`,u.user_contact `spoc_contact`,tb.username `assign_by_name`,tc.username `assign_to_name`
						from hotel_bookings `b`
						left join hotel_invoice `i` on i.id = b.invoice_id
						left join room_types `rt` on b.room_type = rt.id
						left join room_types `rt2` on b.room_type_2 = rt2.id
						left join users `u` on b.user_id = u.id
						left join `groups` `g` on b.group_id = g.id
						left join taxivaxi_admins `tb` ON b.assigned_by = tb.id
                        left join taxivaxi_admins `tc` ON b.assigned_to = tc.id
						left join admins `a` on g.admin_id = a.id where b.event_id!='' order by b.arrival_datetime desc";

            // END Get Operation Management Access Details
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                
                    $booking_id = $rlt['id'];
                    $sqla = mysqli_query($this->db, "SELECT ta.username `accepted_by_name` from
						hotel_booking_accept_log `hbal`
						left join taxivaxi_admins `ta` on hbal.taxivaxi_user_id = ta.id
						WHERE hbal.booking_id = '$booking_id' ORDER BY hbal.accept_time desc LIMIT 1");
                    if (mysqli_num_rows($sqla) > 0) {
                        $rlta = mysqli_fetch_array($sqla, MYSQLI_ASSOC);
                        $rlt['accepted_by_name'] = $rlta['accepted_by_name'];
                    } else {
                        $rlt['accepted_by_name'] = '';
                    }
                    $rlt['employee_name'] = 'NA';
                    $rlt['employee_contact'] = 'NA';
                    $rlt['employee_email'] = 'NA';
                    $rlt['employee_cid'] = 'NA';
                 
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'Bookings' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found', 'id' => $query);
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function viewEventHotelBooking()
    {
        $token_id = $this->_request['access_token'];
        
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
          $sql = mysqli_query($this->db, "SELECT b.*,i.vendor_gst_bill_voucher,ta.username `created_by`, a.send_checkout_mail,a.corporate_name,a.is_self_payment,
       rt.name `room_type_name`, rt2.name `room_type_2_name`, rt.price_1, rt.price_2, 
       rt3.price_1 `assigned_bucket_price_1`, rt3.price_2 `assigned_bucket_price_2`,
       u.user_name, u.email `user_email`, u.user_contact, hbe.upi_qr_code,
       i.total,i.service_tax_paid,i.taxivaxi_charge,i.taxivaxi_tax_charge,i.paid_by_taxivaxi,
       i.sub_total,i.voucher,i.seller_voucher,i.service_tax_rate,i.sbc_rate,i.kkc_rate,
       i.tax_on_room,i.total_ex_tax,i.service_tax,i.sbc,i.kkc,i.room_igst_rate, 
       i.room_cgst_rate, i.room_sgst_rate, i.room_igst, i.room_cgst, i.room_sgst, 
       i.is_vendor_registered, i.vendor_gst_id, i.voucher,i.hotel_voucher, i.vendor_bill_no, 
       i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
       i.vendor_non_taxable_amount, i.vendor_amount_paid_to, i.vendor_tax_paid_to, 
       i.vendor_room_nights, i.vendor_tax_category, i.cancellation_charge, i.is_cancelled,  
       i.is_vendor_gst_applicable, i.cancellation_fee_igst,
       i.created `invoice_created`,i.is_billed, i.bill_id, bills.bill_reference_no,bills.created_at `bill_created`,
       i.comment_client, i.comment_taxivaxi, i.status `invoice_status`,i.cancellation_paid_by_taxivaxi,
       i.commission_earned, hbe.beneficiary_name, hbe.beneficiary_account_no, hbe.bank_name, hbe.ifsc_code,
       h.hotel_name,h.hotel_email `assign_hotel_email`,h.hotel_google_address,h.hotel_address,h.hotel_contact `assign_hotel_contact`,
       h.reception_number `assign_reception_number`,
       sga.contact_no `approver1_contact`,sga.name `approver1_name`,  
       sga.email `approver1_email`, sga.cid `approver1_cid`,
       ga.contact_no `approver2_contact`,ga.name `approver2_name`,ga.email `approver2_email`,
       s.name as state_name,c.tbo_city_code,c.name as city_name,
       cta.username AS cancelled_name_taxivaxi,e.event_code,e.event_name,ct.country_code,ct.country_name
            FROM hotel_bookings `b`
            LEFT JOIN hotels `h` on b.hotel_id = h.id
            LEFT JOIN users `u` on b.user_id = u.id
            LEFT JOIN hotel_invoice `i` on b.invoice_id = i.id
            LEFT JOIN room_types `rt` on b.room_type = rt.id
            LEFT JOIN room_types `rt2` on b.room_type_2 = rt2.id
            LEFT JOIN room_types `rt3` on b.assigned_room_type = rt3.name
            LEFT JOIN taxivaxi_admins `ta` on b.taxivaxi_user_id = ta.id
            LEFT JOIN admins `a` on b.admin_id = a.id
            LEFT JOIN bills on i.bill_id = bills.id
            LEFT JOIN events `e` ON b.event_id = e.id
            LEFT JOIN (
                SELECT hotel_id,
                    beneficiary_name,
                    upi_qr_code,
                    beneficiary_account_no,
                    bank_name,
                    ifsc_code
                FROM (
                    SELECT hbe.*,
                        ROW_NUMBER() OVER (
                            PARTITION BY hotel_id
                            ORDER BY CASE WHEN is_approved = 1 THEN id ELSE 0 END DESC, id DESC
                        ) AS rn,
                        MAX(is_approved) OVER (PARTITION BY hotel_id) AS max_approved
                    FROM hotel_billing_entities hbe
                ) t
                WHERE rn = 1 AND max_approved = 1
            ) hbe ON h.id = hbe.hotel_id

            INNER JOIN `groups` `g` on b.group_id = g.id
            INNER JOIN group_authenticater `ga` on ga.id = g.authenticater_id
            INNER JOIN subgroups `sg` on b.subgroup_id = sg.id
            INNER JOIN subgroup_authenticater `sga` on sga.id = sg.authenticater_id
            LEFT JOIN cities `c` ON c.id = b.city_id
            LEFT JOIN states `s` ON s.id = c.state_id
            LEFT JOIN countries `ct` on b.country_id = ct.id
            LEFT JOIN taxivaxi_admins `cta` ON b.last_rejected_by = cta.id
            WHERE b.id = '$booking_id'");
            if (mysqli_num_rows($sql) > 0) {
                $result = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result['invoice_status_str'] = '';
                $invoice_status = $result['invoice_status'];
                switch ($invoice_status) {
                    case '1':
                        $result['invoice_status_str'] = 'Pending SPOC Approval';
                        break;
                    case '2':
                        $result['invoice_status_str'] = 'Pending Admin Approval';
                        break;
                    case '3':
                        $result['invoice_status_str'] = 'Comment By Client';
                        break;
                    case '4':
                        $result['invoice_status_str'] = 'Billed';
                        break;
                    case '5':
                        $result['invoice_status_str'] = 'Paid';
                        break;
                    case '6':
                        $result['invoice_status_str'] = 'Cleared for Billing';
                        break;
                    case '7':
                        $result['invoice_status_str'] = 'Invoice Rejected By Client';
                        break;
                    case '8':
                        $result['invoice_status_str'] = 'Not to be Billed';
                        break;
                    case '9':
                        $result['invoice_status_str'] = 'Pending for Billing Approval';
                        break;
                    case '10':
                        $result['invoice_status_str'] = 'Proforma Invoice Generated';
                        break;
                }
                //Booking Category
                $status_auth_taxivaxi = $result['status_auth_taxivaxi'];
                $status_taxivaxi = $result['status_auth_taxivaxi'];
                $status_spoc = $result['status_spoc'];
                $status_employee = $result['status_employee'];
                $status_taxivaxi_color = 'blue';
                $booking_category = '';
                $status_auth1 = $result['status_auth1'];
                $status_auth2 = $result['status_auth2'];
                $status_company = '';
                $status_company_color = 'blue';
                $result['booking_type'] = '';
                $result['booking_category'] = $booking_category;
                if ($status_spoc == '2') {
                    $status_company = 'Cancelled | SPOC';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                }elseif ($status_employee == '2') {
                    $status_company = 'Cancelled | Employee';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } elseif ($status_auth1 == '0' && $status_auth2 == '0') {
                    $status_company = 'Pending | Approver';
                    $status_company_color = 'orange';
                } elseif ($status_auth1 == '2' || $status_auth2 == '2') {
                    $status_company = 'Rejected | Approver';
                    $status_company_color = 'red';
                    $booking_category = "Cancelled Booking";
                } else {
                    $status_company = 'Approved';
                    $status_company_color = 'green';
                }
                switch ($status_taxivaxi) {
                    case '0':{
                            $status_taxivaxi = 'Pending';
                            $status_taxivaxi_color = 'orange';
                            break;
                        }
                    case '1':{
                            $status_taxivaxi = 'Accepted';
                            $status_taxivaxi_color = 'blue';
                            break;
                        }
                    case '2':{
                            $status_taxivaxi = 'Rejected';
                            $status_taxivaxi_color = 'red';
                            break;
                        }
                    case '3':{
                            $status_taxivaxi = 'Assigned';
                            $status_taxivaxi_color = 'green';
                            break;
                        }
                    case '4':{
                        $status_taxivaxi = 'Higher Bucket Requested';
                        $status_taxivaxi_color = 'red';
                        break;
                    }
                }
                $checkin_datetime = $result['arrival_datetime'];
                if ($status_auth1 == '2' || $status_auth2 == '2' || $status_spoc == '2' || $status_employee == '2' || $status_auth_taxivaxi == '2') {
                    $result['booking_type'] = 'rejected';
                    $booking_category = "Cancelled Booking";
                } elseif ($result['is_invoice'] == '1') {
                    switch ($result['invoice_status']) {
                        case '1':
                            $booking_category = "Unbilled Invoices";
                            break;
                        case '2':
                            $booking_category = "Cleared By SPOC";
                            break;
                        case '3':
                            $booking_category = "Correction Needed";
                            break;
                        case '4':
                            $booking_category = "Billed Invoices";
                            break;
                        case '5':
                            $booking_category = "Paid Invoices";
                            break;
                        case '6':
                            $booking_category = "Cleared for Billing";
                            break;
                        case '7':
                            $booking_category = "Correction Needed";
                            break;
                    }
                } elseif (time() < (strtotime($checkin_datetime) + 86400)) {
                    if ($status_taxivaxi == 'Assigned') {
                        $booking_category = "Active Assigned";
                    } else {
                        $booking_category = "Active Unassigned";
                    }
                } else {
                    $booking_category = "Archived Unassigned";
                    if ($status_auth_taxivaxi == '4') {
                        $booking_category = "Active Unassigned";
                    }
                }
                $result['status_company'] = $status_company;
                $result['status_company_color'] = $status_company_color;
                $result['status_taxivaxi'] = $status_taxivaxi;
                $result['status_taxivaxi_color'] = $status_taxivaxi_color;
                $result['booking_category'] = $booking_category;
                $no_of_seats = $result['no_of_seats'];
                if ($result['is_invoice'] == '1') {
                    $days = $result['days'];
                    $total_ex_tax = $result['total_ex_tax'];
                    $result['bucket_price'] = number_format(round($total_ex_tax / $days, 2), 2, '.', '');
                } else {
                    if ($no_of_seats == '1') {
                        $result['bucket_price'] = $result['price_1'];
                    }
                    if ($no_of_seats == '2') {
                        $result['bucket_price'] = $result['price_2'];
                    }
                }
                $sqlfeedback = mysqli_query($this->db, "SELECT *
					from feedback_types
					where  service_id = 0 OR service_id = 18");
				$resultfeedback = array();
				while ($rltfeedabck = mysqli_fetch_array($sqlfeedback, MYSQLI_ASSOC)) {
                    array_push($resultfeedback, $rltfeedabck);
                }
				$result['Feedback_type'] = $resultfeedback;
                $sqlfeedbackd = mysqli_query($this->db, "SELECT tsf.*,ft.type as issue_types,fd.feedback_detail,
            		CASE
                        WHEN tsf.user_type = 'employee' THEN p.people_name
                            ELSE u.user_name
                        END AS user_name,
                        (SELECT AVG(rating) FROM hotel_services_feedback WHERE booking_id = '$booking_id') AS average_rating
                    from hotel_services_feedback `tsf`
					left join feedback_types `ft` on ft.id = tsf.issue_type
                    left join feedback_details `fd` on fd.id = tsf.issue_detail
                    left join users u on u.id = tsf.user_id AND tsf.user_type != 'employee'
                    left join people p on p.id = tsf.user_id AND tsf.user_type = 'employee'
                    where booking_id = '$booking_id'");
				$resultfeedbackd = array();
				while ($rltfeedabckd = mysqli_fetch_array($sqlfeedbackd, MYSQLI_ASSOC)) {
                    array_push($resultfeedbackd, $rltfeedabckd);
                }
				$result['Feedback_details'] = $resultfeedbackd;
                $result2 = array();
                $sql2 = mysqli_query($this->db, "SELECT p.id,
							p.people_name, p.people_email, p.people_cid, p.people_contact, p.age, p.gender, p.id_proof_type, p.id_proof_no, p.has_dummy_email,
							d.name as desigantion,ac.center_code `assessment_center_code`,ac.center_name `assessment_center_name`
							from people `p`
							left join people_hotel_bookings `pb` on pb.people_id = p.id
							LEFT JOIN designations d ON d.id = p.designation
							LEFT JOIN assessment_center `ac` ON pb.assessment_center_id = ac.id
							where pb.booking_id = '$booking_id'
							group by p.id");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $meal = $rlt2['hotel_meal_plan'];
                        $meal_values = explode(',', $meal);
                        $meal_names = array();
                        foreach ($meal_values as $meal_value) {
                            switch (trim($meal_value)) {
                                case '1':
                                    $meal_names[] = "Breakfast";
                                    break;
                                case '2':
                                    $meal_names[] = "Lunch";
                                    break;
                                case '3':
                                    $meal_names[] = "Dinner";
                                    break;
                                case '4':
                                    $meal_names[] = "Snacks";
                                    break;
                                default:
                                    $meal_names[] = "No Limit"; 
                                    break;
                            }
                        }
                        $rlt2['hotel_eligibility_meal'] = implode(', ', $meal_names);
                        $tier = $rlt2['hotel_tier'];
                            switch ($tier) {
                                case '1':
                                    $tier_name = "Tier 1";
                                    break;
                                case '2':
                                    $tier_name = "Tier 2";
                                    break;
                                case '3':
                                    $tier_name = "Tier 3";
                                    break;
                            }
                        $rlt2['hotel_eligibility_tier'] = $tier_name;
                    array_push($result2, $rlt2);
                }
                $result['People'] = $result2;
                $taxivaxi_comment = '';
                $result['assigned_by'] = 'NA';
                $sql2 = mysqli_query($this->db, "SELECT hal.comment, ta.username `comment_by`, hal.assign_date from
							hotel_assign_log `hal`
							left join taxivaxi_admins `ta` on hal.taxivaxi_user_id = ta.id
							where hal.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    if ($rlt2['comment'] == '') {
                        $rlt2['comment'] = 'NA';
                    }
                    $taxivaxi_comment .= $rlt2['comment_by'] . ": " . $rlt2['comment'] . "<br>";
                    $result['assigned_by'] = $rlt2['comment_by'];
                    $result['assign_date'] = $rlt2['assign_date'];
                }
                $result['taxivaxi_comment'] = $taxivaxi_comment;
                $taxivaxi_external_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							hotel_comments_for_admin `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_external_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_external_comments'] = $taxivaxi_external_comment;
                $taxivaxi_internal_comment = '';
                $sql2 = mysqli_query($this->db, "SELECT hc.comment, hc.comment_date, ta.username `comment_by` from
							taxivaxi_hotel_booking_comments `hc`
							left join taxivaxi_admins `ta` on hc.taxivaxi_user_id = ta.id
							where hc.booking_id = '$booking_id' and hc.comment != ''");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $taxivaxi_internal_comment .= "<strong>" . $rlt2['comment_by'] . "</strong>" . " [" . date('d M Y', strtotime($rlt2['comment_date'])) . "] : " . $rlt2['comment'] . "<br>";
                }
                $result['taxivaxi_internal_comments'] = $taxivaxi_internal_comment;
                $checkout_mail_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_checkout_mail_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $checkout_mail_log[] = $rlt2;
                }
                $result['checkout_mail_log'] = $checkout_mail_log;
                $payment_confirmation_log = array();
                $sql2 = mysqli_query($this->db, "SELECT hcl.*, ta.username `sent_by` from
							hotel_payment_confirmation_logs `hcl`
							left join taxivaxi_admins `ta` on hcl.taxivaxi_user_id = ta.id
							where hcl.booking_id = '$booking_id'");
                while ($rlt2 = mysqli_fetch_array($sql2)) {
                    $payment_confirmation_log[] = $rlt2;
                }
                $result['payment_confirmation_log'] = $payment_confirmation_log;
                $payment_request_log = array();
                $sqlhpr = mysqli_query($this->db, "SELECT hpr.voucher,hpr.amount_paid from
							hotel_payment_requests `hpr`
							where hpr.booking_id = '$booking_id' and hpr.payment_status =5 and hpr.is_request_bounce = 0 and hpr.reject_request = 0");
                while ($rlthpr = mysqli_fetch_assoc($sqlhpr)) {
                    array_push($payment_request_log,$rlthpr);
                }
                $result['payment_request_log'] = $payment_request_log;
                $result = array('access_token' => $token_id, 'BookingDetail' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getHotelBookingCheckinDetails()
    {
        $token_id = $this->_request['access_token'];
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $query = "SELECT p.id `people_id`,p.people_cid,p.people_name,p.people_email,p.people_contact, hpm.hotel_room_id,rt.category `room_type`, phb.arrival_datetime,phb.dep_datetime,hpm.otp,hpm.hotel_room_id
                            FROM event_people_hotel_checkins `phb`
                            INNER JOIN event_hotel_people_mapping `hpm` ON phb.event_hotel_people_mapping_id=hpm.id
                            INNER JOIN people `p` ON hpm.people_id=p.id
                            INNER JOIN hotel_room_category `rt` ON hpm.room_type=rt.id
                            WHERE phb.booking_id='$booking_id'";
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) 
                {
                    array_push($result, $rlt);
                }
                $result = array('access_token' => $token_id, 'data' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

     private function getHotelGuestList() {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        
        $hotel_id = $this->_request['hotel_id'];
      
        try {
                $sql = mysqli_query($this->db, "SELECT p.id `people_id`,p.people_name,p.people_cid,p.people_email,p.people_contact,p.age,p.gender,hp.hotel_id,hp.hotel_room_id,hp.room_accupancy,h.hotel_name,hp.event_id,hp.room_type,rc.category `room_type_name`,hp.estimated_arrival_time,hp.estimated_dep_time,e.event_code,e.event_name from event_hotel_people_mapping `hp` left join hotel_room_category `rc` ON hp.room_type=rc.id INNER JOIN people `p` ON p.id=hp.people_id INNER JOIN hotels `h` on hp.hotel_id=h.id INNER JOIN events `e` ON hp.event_id=e.id WHERE hp.hotel_id='$hotel_id';");
                $resultt=array();
                if (mysqli_num_rows($sql) > 0) {
                    while($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)){
                        $resultt[]=$rlt;
                    }
                    
                    $success = array('success' => "1", "error" => "", "response" => $resultt);
                    $this->response($this->json($success), 200);
                } else {
                    
                    $this->sendErrorMessage('Data not found.');
                }
            
        } catch (Exception $e) {
             $this->sendErrorMessage($e->getMessage());
        }

    }

        private function getHotelEventAgents()
    {
        $token_id = $this->_request['access_token'];
        // $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        try {
            $query = "SELECT DISTINCT ta.id `agent_id`,ta.username, ta.contact_no, ta.email, h.hotel_name, h.id FROM taxivaxi_admins ta INNER JOIN event_hotel_people_mapping em ON FIND_IN_SET(ta.id,em.rm_ids) INNER JOIN hotels h ON em.hotel_id = h.id WHERE 1 ORDER BY ta.username ASC;"; 
            
            $sql = mysqli_query($this->db, $query);
            if (mysqli_num_rows($sql) > 0) {
                $result = array();
                while ($rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC)) {
                    $result[] = $rlt;
                }
                $result = array('access_token' => $token_id, 'data' => $result);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
            } else {
                $response = array('success' => "0", 'error' => 'No Result Found');
                $this->response($this->json($response), 200);
            }
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function getAllHotelslist()
    {
        $token_id  = $this->_request['access_token'];
        $booking_id = isset($this->_request['booking_id']) ? $this->_request['booking_id'] : '';
    
        $limit  = isset($this->_request['length']) ? (int)$this->_request['length'] : 25;
        $start  = isset($this->_request['start']) ? (int)$this->_request['start'] : 0;
        $draw   = isset($this->_request['draw']) ? (int)$this->_request['draw'] : 1;
        $search = isset($this->_request['search']['value']) ? mysqli_real_escape_string($this->db, $this->_request['search']['value']) : '';
    
        try {
    
            $countQuery = "SELECT COUNT(*) AS total FROM hotels WHERE is_deleted = 0";
            $countSql = mysqli_query($this->db, $countQuery);
            $totalRecords = mysqli_fetch_assoc($countSql)['total'];
    
            $where = "h.is_deleted = 0";
    
            if (!empty($search)) {
    
                if (strtolower($search) == 'verified') {
                    $where .= " AND h.is_verified = 1";
                } 
                elseif (strtolower($search) == 'unverified' || strtolower($search) == 'not verified') {
                    $where .= " AND h.is_verified = 0";
                } 
                else {
                   $searchTerms = explode(' ', $search);

        $where .= " AND (";

        $conditions = [];

        foreach ($searchTerms as $term) {
            $term = mysqli_real_escape_string($this->db, $term);

            $conditions[] = "(
                h.hotel_name LIKE '%$term%' 
                OR h.hotel_contact LIKE '%$term%' 
                OR h.contact_name LIKE '%$term%' 
                OR h.contact_no LIKE '%$term%' 
                OR h.hotel_address LIKE '%$term%' 
                OR c.name LIKE '%$term%'
            )";
        }

        $where .= implode(' AND ', $conditions);
        $where .= ")";
                        }
                    }
    
            $countFilterQuery = "SELECT COUNT(DISTINCT h.id) AS total FROM hotels h
                                INNER JOIN cities c ON h.city_id = c.id
                                WHERE $where";
            $countFilterSql = mysqli_query($this->db, $countFilterQuery);
            $recordsFiltered = mysqli_fetch_assoc($countFilterSql)['total'];
    
            $query = "
                SELECT 
                    h.id,
                    h.hotel_name,
                    h.hotel_contact,
                    h.contact_name,
                    h.contact_no,
                    h.is_verified,
                    h.hotel_address,
                    c.name AS city_name,
                    hbe.beneficiary_name,
                    hbe.beneficiary_account_no,
                    hbe.bank_name,
                    hbe.ifsc_code,
                    hbe.pan_no,
                    hbe.upi_qr_code,
                    hbe.upi_id,
                    hbe.is_service_tax_applicable,
                    hbe.service_tax_number,
                    hbe.gst_id,
                    hbe.gst_billing_address,
                    hbe.gst_entity_name,
    
                   
                            (
                SELECT ROUND(COALESCE(SUM(
                    CASE 
                        WHEN b.is_payment_complete = 1
                            AND b.is_early_checkout = 1 
                            AND b.early_checkout_datetime IS NOT NULL
                        THEN 
                            (
                                GREATEST(
                                    DATEDIFF(b.dep_datetime, b.early_checkout_datetime),
                                    0
                                )
                                *
                                (
                                    CASE 
                                        WHEN b.days > 0 
                                        THEN hi.paid_by_taxivaxi / b.days
                                        ELSE 0
                                    END
                                )
                            )
                        ELSE 0
                    END
                ), 0), 0)
    
                FROM hotel_bookings b
                LEFT JOIN hotel_invoice hi ON hi.booking_id = b.id
                WHERE b.hotel_id = h.id
                AND b.arrival_datetime >= '2025-10-01'
            ) AS outstanding_amount
    
                FROM hotels h
                INNER JOIN cities c ON h.city_id = c.id
    
                LEFT JOIN hotel_billing_entities hbe 
                    ON hbe.id = (
                        SELECT MAX(hbe2.id) 
                        FROM hotel_billing_entities hbe2
                        WHERE hbe2.hotel_id = h.id 
                        AND hbe2.is_deleted = 0 
                        AND hbe2.is_verified = 1
                    )
    
                WHERE $where
    
                LIMIT $start, $limit
            ";
    
            $sql = mysqli_query($this->db, $query);
    
            $data = [];
    
            while ($row = mysqli_fetch_assoc($sql)) {
    
                $row['outstanding_amount'] = isset($row['outstanding_amount']) 
                    ? (int)$row['outstanding_amount'] 
                    : 0;
    
                $roomSql = mysqli_query(
                    $this->db,
                    "SELECT hrc.category, hrd.no_of_rooms
                    FROM hotel_room_pricing_details hrd
                    LEFT JOIN hotel_room_category hrc ON hrc.id = hrd.category_id
                    WHERE hrd.hotel_id = '{$row['id']}'"
                );
    
                $rooms = [];
                while ($r = mysqli_fetch_assoc($roomSql)) {
                    $rooms[] = $r['category'] . " - " . $r['no_of_rooms'];
                }
    
                $row['roomDetails'] = implode("<br>", $rooms);
                $data[] = $row;
            }
    
            echo json_encode([
                "draw" => $draw,
                "recordsTotal" => $totalRecords,
                "recordsFiltered" => $recordsFiltered,
                "data" => $data
            ]);
            exit;
    
        } catch (Exception $e) {
            echo json_encode([
                "error" => $e->getMessage()
            ]);
            exit;
        }
    }

private function getPONumberClientWise()
{
    $token_id = $this->_request['access_token'];
    $auth_id = $this->checkTaxivaxiAdmin($token_id);
    $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);

    try {

  
        $adminQuery = "SELECT admin_id FROM hotel_bookings WHERE id = '$booking_id' LIMIT 1";
        $adminSql = mysqli_query($this->db, $adminQuery);
        $adminRow = mysqli_fetch_assoc($adminSql);

        if (empty($adminRow['admin_id'])) {
            throw new Exception("Admin ID not found for booking");
        }

        $admin_id = $adminRow['admin_id'];

       
        $poQuery = "SELECT id, po_numbers, po_date, po_amount, billed_amount, remaining_amount
                    FROM client_purchase_orders
                    WHERE admin_id = '$admin_id'
                    AND is_active = 1
                    ORDER BY id DESC";

        $poSql = mysqli_query($this->db, $poQuery);
        $poResult = array();

        while ($po = mysqli_fetch_assoc($poSql)) {
            $poResult[] = $po;
        }

        $response = array(
            'access_token' => $token_id,
            'booking_id'   => $booking_id,
            'admin_id'     => $admin_id,
            'po_list'      => $poResult
        );

        $success = array(
            'success' => "1",
            'error'   => "",
            'response'=> $response
        );

        $this->response($this->json($success), 200);

    } catch (Exception $e) {
        $response = array('success' => "0", 'error' => $e->getMessage());
        $this->response($this->json($response), 200);
    }
}

private function AddTdsAgainstPaymentRequest()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);
        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);
        $payment_req_id = $this->_request['payment_req_id'];
        $tds_amount = $this->_request['tds_amount'];

        if (!$payment_req_id) {
            $response = array('success' => "0", 'error' => 'Payment ID Not Passed');
            $this->response($this->json($response), 200);
        }

        try {
            $query = "UPDATE hotel_payment_requests set tds_amount='$tds_amount',tds_added_at=now(),tds_added_by='$auth_id' where id = '$payment_req_id'";

            mysqli_query($this->db, $query);

            $result = array('booking_id' => $booking_id, 'message' => 'TDS added Successfully');
            $success = array('success' => "1", "error" => '', "response" => $result);
            $this->response($this->json($success), 200);

        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

        private function downloadPaymentRequestDataDownload() {
        try {
             $query = "SELECT hb.*, hi.paid_by_taxivaxi, r.requested_amount,r.response_taxivaxi_user_id,r.response_comment,r.amount_paid,r.id as payment_requests_id, hi.vendor_room_nights, hi.vendor_amount_paid,
                hbe.pan_no,hbe.pan_copy,r.tds_amount
                    FROM hotel_payment_requests `r`
                    left join hotel_bookings `hb` on hb.id = r.booking_id
                    inner join users `u` ON hb.user_id = u.id
                    left join hotel_invoice `hi` on hb.id=hi.booking_id
                    left join hotels `h` on hb.hotel_id = h.id
                     left join hotel_billing_entities `hbe` 
                        ON h.id = hbe.hotel_id
                    AND hbe.is_deleted = 0 
                    AND hbe.is_verified = 1
                    AND hbe.id = (
                            SELECT MAX(id) 
                            FROM hotel_billing_entities 
                            WHERE hotel_id = h.id 
                            AND is_verified = 1 
                            AND is_deleted = 0
                        )
                    LEFT JOIN (
                        SELECT hpral.request_id, hpral.action,hpral.action_date, hpral.user_id ,ta.username
                        FROM hotel_payment_request_action_logs hpral
                        left join taxivaxi_admins `ta` on hpral.user_id = ta.id
                        WHERE hpral.action = 'Approved Payment'
                        GROUP BY hpral.request_id
                    ) AS al ON al.request_id = r.id
                    WHERE r.payment_status IN (3,4) and r.accept_request = 0 and r.reject_request = 0 AND hb.is_prepaid_booking = '0' and hb.is_payment_complete = '0' AND r.is_request_bounce = 0
                    and hb.status_auth_taxivaxi = 3 group by r.id order by hb.dep_datetime";

            $sql1=mysqli_query($this->db,$query);
            while($rlt = mysqli_fetch_array($sql1, MYSQLI_ASSOC)){
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="hotel_payment_data.csv"');
                header('Pragma: no-cache');
                header('Expires: 0');

                $output = fopen('php://output', 'w');
                fputcsv($output, ['Sr.no','Booking ID', 'Amount Pending','TDS','Net Amount Payable']);
                $sr_no=1;
                $amount_pending=$rlt['paid_by_taxivaxi']-$rlt['amount_paid'];
                $net_amount_pending=$rlt['paid_by_taxivaxi']-$rlt['amount_paid']-$rlt['tds_amount'];
                 fputcsv($output, [
                        $sr_no++,
                        $rlt['reference_no'],
                        $amount_pending,
                        $rlt['tds_amount'],
                        $net_amount_pending
                    ]);
            }
    
                    
        fclose($output);
        exit;
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


private function generateClientVoucher()
    {

        $booking_id = $this->getRequestIntOrDefault('booking_id', 0, 0);

        try 
        {

                $sqlb = mysqli_query($this->db, "SELECT b.*,a.corporate_name,a.hotel_mgmt_fee_0_7,
                    a.hotel_mgmt_fee_8_14, a.hotel_mgmt_fee_15,a.is_hotel_mgmt_fee_per_booking, 
                    a.has_billing_spoc_auth_level, a.has_billing_admin_auth_level, a.service_tax_on_room, 
                    a.billing_state_id, u.user_name, u.email `user_email`, u.user_contact,u.user_cid, 
                    rt.name `room_type_name`, rt.price_1, rt.price_2,p.people_name,p.people_contact,
                    p.people_email,i.service_tax_rate,i.sbc_rate,i.kkc_rate,i.created, 
                    i.is_vendor_registered, i.vendor_gst_id, i.hotel_voucher, i.vendor_bill_no, 
                    i.vendor_bill_date, i.sac_code, i.vendor_tax_amount, i.vendor_taxable_amount, 
                    i.vendor_amount_paid_to, i.vendor_tax_paid_to, i.vendor_room_nights,ssi.sender_id `sms_sender_id`,h.hotel_email,h.hotel_contact,
                    hbe.beneficiary_name,hbe.beneficiary_account_no,hbe.bank_name,hbe.ifsc_code,hbe.upi_id,a.is_sms_sent,a.is_whatsapp_sent,u.id `user_id`
                    from hotel_bookings `b`
                    left join hotel_invoice `i` on b.invoice_id = i.id
                    left join users `u` on b.user_id = u.id
                    left join people_hotel_bookings `pb` on pb.booking_id = b.id
                    left join people `p` on pb.people_id = p.id
                    left join room_types `rt` on b.assigned_room_type = rt.name
                    left join admins `a` on b.admin_id = a.id
                    left join hotels `h` on b.hotel_id = h.id
                left join hotel_billing_entities hbe 
                    ON h.id = hbe.hotel_id
                    AND hbe.is_deleted = 0 
                    AND hbe.is_verified = 1
                    AND hbe.id = (
                            SELECT MAX(id) 
                            FROM hotel_billing_entities 
                            WHERE hotel_id = h.id 
                            AND is_verified = 1 
                            AND is_deleted = 0
                    )

                    inner join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                    where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                
                if(empty($resultb['beneficiary_name'])){ 
                    $resultb['beneficiary_name'] = 'NA';
                } else { 
                    $resultb['beneficiary_name'] = $resultb['beneficiary_name'];
                }
                if(empty($resultb['beneficiary_account_no'])){ 
                    $resultb['beneficiary_account_no'] = 'NA';
                } else { 
                    $resultb['beneficiary_account_no'] = $resultb['beneficiary_account_no'];
                }
                if(empty($resultb['bank_name'])){ 
                    $resultb['bank_name'] = 'NA';
                } else { 
                    $resultb['bank_name'] = $resultb['bank_name'];
                }
                if(empty($resultb['ifsc_code'])){ 
                    $resultb['ifsc_code'] = 'NA';
                } else { 
                    $resultb['ifsc_code'] = $resultb['ifsc_code'];
                }
                if(empty($resultb['upi_id'])){ 
                    $resultb['upi_id'] = 'NA';
                } else { 
                    $resultb['upi_id'] = $resultb['upi_id'];
                }
                $booking_details = $resultb;
                $admin_id = $booking_details['admin_id'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $sms_sender_id_escaped = mysqli_real_escape_string($this->db, $sms_sender_id);
           
                $user_id=$booking_details['user_id'];
                $taxivaxi_rm_numbers = $this->getTaxivaxiRMNumbers($user_id);
                $booking_details['taxivaxi_rm_numbers']=$taxivaxi_rm_numbers;
                if($taxivaxi_rm_numbers=='')
                $taxivaxi_support_numbers = $this->getTaxivaxiSupportNumbers($admin_id);
                else
                $taxivaxi_support_numbers =$taxivaxi_rm_numbers;

                if ($admin_id != '1') {
                    $booking_details['room_type_name'] = $booking_details['assigned_room_type'];
                }
                if ($booking_details['is_ac_room'] == '0') {
                    $booking_details['is_ac_room'] = "No";
                } else {
                    $booking_details['is_ac_room'] = "Yes";
                }
          
                $oes = array();
                $sqlp = mysqli_query($this->db, "select p.* from people `p` inner join people_hotel_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id' ORDER BY pb.id");
                if (mysqli_num_rows($sqlp) > 0) {
                    while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                        $oes[] = $rltp;
                    }
                }
                
                $booking_details['People'] = $oes;
                $voucher = '';

                        $voucher_html = $this->createCustomVoucherHTML($booking_details);
                        $file_path = $this->createCotravPDF($booking_details, $voucher_html);

                    $voucher = $file_path;


                $result = array('booking_id' => $booking_id, 'message' =>$voucher);
                $success = array('success' => "1", "error" => "", "response" => $result);
                $this->response($this->json($success), 200);
       
        } catch (Exception $e) {
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }


    private function getAllHotelQRs()
{
    $token_id = $this->_request['access_token'];
    $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id); 
    $hotel_id = $this->_request['hotel_id'];


    $query = "SELECT id, upi_qr_code, beneficiary_name 
              FROM hotel_billing_entities 
              WHERE hotel_id = '$hotel_id' 
                AND is_approved = '1' 
                AND (is_deleted = 0 OR is_deleted IS NULL OR is_deleted = '') 
                AND upi_qr_code <> ''";

    $result = mysqli_query($this->db, $query);

    $qr_codes = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $qr_codes[] = array(
            'qr_id'       => $row['id'],
            'qr_code_url' => $row['upi_qr_code'],
            'beneficiary' => $row['beneficiary_name']
        );
    }

    if (!mysqli_error($this->db)) {
        $response = array(
            'success' => "1",
            'error'   => "",
            'data'    => $qr_codes
        );
        $this->response($this->json($response), 200);
    } else {
        $response = array(
            'success' => "0",
            'error'   => mysqli_error($this->db)
        );
        $this->response($this->json($response), 200);
    }
}

private function sendHotelListOffline()
{
    if ($this->get_request_method() != "POST") {
        $this->response($this->json([
            'success' => "0",
            'error'   => "Method Not Acceptable"
        ]), 406);
        return;
    }

    try {

        $request  = $this->_request;

           $token_id = isset($request['access_token']) ? $request['access_token'] : '';
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $booking_id       = $request['booking_id'] ?? '';
        $hotel_ids        = $request['hotel_ids'] ?? [];
        $city_name        = $request['city_name'] ?? '';
     
        $reference_no     = $request['reference_no'] ?? '';

        $room_type        = $request['room_type'] ?? [];
        $per_night_price  = $request['per_night_price'] ?? [];
        $meal_plan        = $request['meal_plan'] ?? [];

        if (empty($booking_id) || empty($hotel_ids)) {
            $this->response($this->json([
                'success' => "0",
                'error'   => "Booking ID or hotel IDs missing"
            ]), 400);
            return;
        }


         $booking_row = $this->db->query("
                    SELECT 
                        hb.reference_no,
                        hb.arrival_datetime,
                        hb.dep_datetime,
                        hb.city,
                        hb.days,
                        hb.no_of_seats,
                        hb.admin_id,
                        hb.group_id,
                        hb.subgroup_id,
                        hb.room_occupancy,
                        ga.email
                    FROM hotel_bookings hb
                    LEFT JOIN group_authenticater ga 
                        ON ga.group_id = hb.group_id
                    WHERE hb.id = $booking_id
                ")->fetch_assoc();

            $booking_admin_id = $booking_row['admin_id'];

            // $booking_admin_id = "76";

             $to_emails = $booking_row['email'];

            $reference_no = $booking_row['reference_no'];
            $city_name    = $booking_row['city'];

            $arrival_datetime = $request['arrival_datetime'] ?? '';
            $dep_datetime     = $request['dep_datetime'] ?? '';

  
            $no_of_seats = $booking_row['no_of_seats'];

                    $booking_details = [

                        'reference_no'     => $reference_no,     
                        'city_name'        => $city_name,  
                        
                        'arrival_datetime'     => $arrival_datetime,     
                        'dep_datetime'        => $dep_datetime, 

                        'arrival_datetime' => $booking_row['arrival_datetime'],
                        'dep_datetime'     => $booking_row['dep_datetime'],
                        'room_occupancy'     => $booking_row['room_occupancy'],
                        
                        'days'             => $booking_row['days'],
                        'no_of_seats'      => $booking_row['no_of_seats']
                    ];


     
      foreach ($hotel_ids as $hotel_id) {

    if (empty($room_type[$hotel_id])) continue;

    
    $hotel_row = $this->db->query("
        SELECT hotel_name, hotel_address
        FROM hotels
        WHERE id = $hotel_id
    ")->fetch_assoc();

    $hotel_name    = $hotel_row['hotel_name'] ?? '';
    $hotel_address = $hotel_row['hotel_address'] ?? '';

 
    $query = "
        INSERT INTO hotel_sbt_options
        (booking_id, hotel_code, booking_code, total_fare, tax, checkin_date, checkout_date,
         no_of_seats, city, hotel_name, source, hotel_address,is_offline,taxivaxi_user)
        VALUES (
            '$booking_id',
            '$hotel_id',
            '',
            '0',
            '0',
            '$arrival_datetime',
            '$dep_datetime',
            '$no_of_seats',
            '$city_name',
            '".mysqli_real_escape_string($this->db, $hotel_name)."',
            '',
            '".mysqli_real_escape_string($this->db, $hotel_address)."',
            '1',
            '$auth_id'
        )
    ";

    mysqli_query($this->db, $query);

    if (mysqli_error($this->db)) {
        $this->response($this->json([
            'success' => "0",
            'error'   => mysqli_error($this->db)
        ]), 200);
        return;
    }

    $hotel_option_id = mysqli_insert_id($this->db);

  
    foreach ($room_type[$hotel_id] as $index => $roomName) {

        $meal  = $meal_plan[$hotel_id][$index] ?? '';
        $price = $per_night_price[$hotel_id][$index] ?? 0;

        mysqli_query($this->db, "
            INSERT INTO hotel_options_room_types
            (hotel_option_id, room_type, meal_plan, base_fare, tax, total_fare)
            VALUES (
                '$hotel_option_id',
                '".mysqli_real_escape_string($this->db, $roomName)."',
                '".mysqli_real_escape_string($this->db, $meal)."',
                '$price',
                '0',
                '$price'
            )
        ");
    }
            }

        mysqli_query($this->db, "
            UPDATE hotel_bookings 
            SET if_hotel_sbt_option_avaiilable = 1 
            WHERE id = '$booking_id'
        ");


       
        $hotel_room_data = [];

        foreach ($hotel_ids as $hotel_id) {
            foreach ($room_type[$hotel_id] as $i => $rt) {
                $hotel_room_data[$hotel_id]['room_types'][] = $rt;
                $hotel_room_data[$hotel_id]['meal_plans'][] = $meal_plan[$hotel_id][$i] ?? '';
                $hotel_room_data[$hotel_id]['prices'][]     = $per_night_price[$hotel_id][$i] ?? 0;
            }
        }

        $selected_hotels = [];
        $hotel_ids_str = implode(',', array_map('intval', $hotel_ids));
        $hotels_query = $this->db->query("
            SELECT id, hotel_name, hotel_address
            FROM hotels
            WHERE id IN ($hotel_ids_str)
        ");

        while ($row = $hotels_query->fetch_assoc()) {
            $hid = $row['id'];
            $selected_hotels[] = [
                'hotel_name'    => $row['hotel_name'],
                'hotel_address' => $row['hotel_address'],
                'room_types'    => $hotel_room_data[$hid]['room_types'] ?? [],
                'meal_plans'    => $hotel_room_data[$hid]['meal_plans'] ?? [],
                'prices'        => $hotel_room_data[$hid]['prices'] ?? []
            ];
        }


        $email_content_details = $this->getEmailContentData($booking_admin_id, 'Hotel');

                $mail_body = sendHotelListOfflineEmail(
                $booking_details,
                $selected_hotels,
                $email_content_details
            );


            // $to_emails = "ashok.kadam@taxivaxi.com";


            $subject = $reference_no . ' - Hotel Results for ' . $city_name;


            $mail_sent = $this->sendAsyncEmail(
                "sendCotravCustomizeEmail",
                $to_emails,
                $subject,
                $mail_body,
                $email_content_details['short_name'],
                $email_content_details['from_email_id'],
                "",
                "",
                ""
            );


        $this->response($this->json([
            'success'  => "1",
            'error'    => "",
            'response' => $mail_sent
                ? "Hotel list sent successfully"
                : "Hotel list saved but email not sent"
        ]), 200);

    } catch (Exception $e) {
        $this->response($this->json([
            'success' => "0",
            'error'   => $e->getMessage()
        ]), 200);
    }
}

    public function getClientGst() {
        $clientid = $this->_request['clientid'];
        try{
            $result =array();
            $sql = mysqli_query($this->db, "SELECT e.gst_id,e.entity_name,e.billing_state_id,e.contact_email,e.contact_no `billing_contact`,a.billing_name,a.billing_address_line1,a.is_gst_benefit from admins `a` INNER JOIN billing_entities `e` ON e.admin_id=a.id where a.id = '$clientid' LIMIT 1;");
            if(mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result=$rlt;
            }
              $response = array('success' => "1", 'result' => $result);
              $this->response($this->json($response), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

    private function verifyHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_id = $this->_request['hotel_id'];
        $verified_comment = $this->_request['comment'];

        $current_date = date("Y-m-d H:i:s");

        try {

            $query = "UPDATE hotels 
                    SET is_verified='1',
                        verified_by='$auth_id',
                        verified_comment='$verified_comment',
                        verified_date='$current_date'
                    WHERE id='$hotel_id'";

            $sql = mysqli_query($this->db, $query);

            $result = array(
                'access_token' => $token_id,
                'message' => "Hotel Verified Successfully"
            );

            $success = array(
                'success' => "1",
                "error" => $query,
                "response" => $result
            );

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );

            $this->response($this->json($response), 200);
        }
    }

    private function unverifyHotel()
    {
        $token_id = $this->_request['access_token'];
        $auth_id = $this->checkTaxivaxiAdmin($token_id);

        $hotel_id = $this->_request['hotel_id'];
        $comment = $this->_request['comment'];
        $current_date = date("Y-m-d H:i:s");

        try {

            $query = "UPDATE hotels 
                    SET is_verified='0',
                        verified_by='$auth_id',
                        verified_comment='$comment',
                        verified_date='$current_date'
                    WHERE id='$hotel_id'";

            mysqli_query($this->db, $query);

            $result = array(
                'access_token' => $token_id,
                'message' => "Hotel Unverified Successfully"
            );

            $success = array(
                'success' => "1",
                "response" => $result
            );

            $this->response($this->json($success), 200);

        } catch (Exception $e) {

            $response = array(
                'success' => "0",
                'error' => $e->getMessage()
            );

            $this->response($this->json($response), 200);
        }
    }

       public function employeeByTaxivaxi(){
        $emp_ids = $this->_request['employee_id'];
        try{
            $result =array();
            foreach($emp_ids as $emp_id){
            $sql_emp = mysqli_query($this->db, "SELECT p.*,c.name `city_name`,s.name `state_name`,cn.country_code from people `p` left join cities `c` ON c.id=p.city_id left join states `s` ON s.id=c.state_id left join countries `cn` ON cn.id=s.	
            country_id where p.id = '$emp_id' LIMIT 1");
            if(mysqli_num_rows($sql_emp) > 0) {
                $rlt_emp = mysqli_fetch_array($sql_emp, MYSQLI_ASSOC);
                $result[]=$rlt_emp;
            }
            }
              $response = array('success' => "1", 'result' => $result);
              $this->response($this->json($response), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }

private function getContractualCompanyHotels()
{
    $token_id = $this->_request['access_token'];
    $admin_id = $this->_request['admin_id']; 
    $city_id = $this->_request['city_id'];

    try {

        $query = "
            SELECT c.name as city, h.*, cch.contractual_price
            FROM hotels h
            INNER JOIN contractual_company_hotels cch 
                ON h.id = cch.hotel_id
            LEFT JOIN cities AS c
                ON c.id = h.city_id
            WHERE h.is_deleted = 0 
            AND cch.admin_id = $admin_id 
            AND h.city_id = $city_id
        ";

        $sql = mysqli_query($this->db, $query);

        if ($sql && mysqli_num_rows($sql) > 0) {

            $hotels = array();

            while ($row = mysqli_fetch_assoc($sql)) {
                $hotels[] = $row;
            }

            $responseData = array(
                'access_token' => $token_id,
                'Hotels' => $hotels
            );

            $success = array(
                'success' => "1",
                'error' => "",
                'response' => $responseData
            );

            $this->response($this->json($success), 200);

        } else {

            // Custom error message when no contractual hotels in the city
            $response = array(
                'success' => "0",
                'error' => 'No contractual hotel found in this city'
            );

            $this->response($this->json($response), 200);
        }

    } catch (Exception $e) {

        $response = array(
            'success' => "0",
            'error' => $e->getMessage()
        );

        $this->response($this->json($response), 200);
    }
}

    public function southFactorHotel(){
        // $admin_ids  = $this->_request['admin_ids'];
        // $admin_ids = [499,328,338,486,491,502,507,469,508,447,310,473,456,481,480,458,519,520,521,522,523,524,525,526,527,528,529,530,531,532,533,534,535,536,537,484,466,452,489,488,472,475,518,494,490,328,457,453,493,498,497,513,316,483,460,338,471,449,516,478,492,462,501,485,500,509,477,504,482,463,454,503,451,515,479,496,465,506,517,514,464,450,476,467,310,474,459,512,511,505,461,487,470,455];
        
        $admin_ids = [310,13];
        $result =[];
        
        foreach($admin_ids as $admin_id){
            $res = $this->createStaticCotravVoucherHTML($admin_id);
            $result[] = $res;
        }
        
                $response = array('success' => "1", 'result' => $result);
                $this->response($this->json($response), 200);
        
    }
    
    public function createStaticCotravVoucherHTML($admin_id)
        {
            // $admin_id  = $this->_request['admin_id'];
            $email_content_details = $this->getEmailContentData($admin_id,'Hotel');
    
            $sql = mysqli_query($this->db, "SELECT * from admins where id = $admin_id");
            $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
            $code= $rlt['corporate_code'];
            $person_name = $rlt['contact_name'];
            $person_email = $rlt['email'];
    
            $random = rand(10000,99999);
    
            $booking_ref_no = 'TV' . $code . 'HTL' .$random;
    
            $booking_details['reference_no'] = $booking_ref_no;
    
            
    
            $html = '<!DOCTYPE html>
            <html>
            <head>
                <title>Confirmation Voucher</title>
                <!-- <link href="https://fonts.googleapis.com/css?family=Open+Sans|PT+Sans" rel="stylesheet"> -->
            </head>
            <body style="font-family: PT Sans;">
                        <tr style="float:right;">
                            <td colspan="3" style="text-align:right;float:right">
                                <img src="'.$email_content_details['icon'].'" >
                            </td>
                        </tr>
                <table border="1" cellpadding="0" style="width: 620px">
                    <table cellpadding="0" cellspacing="5" style="width: 620px">
                        <tbody>
                            <tr>
                                <td style="width: 30%">
                                    <span style="font-size:10px">15-03-2026</span>
                                </td>
                                <td colspan="2">
                                    <strong style="font-size: 16px; text-decoration: underline">Hotel Confirmation Voucher</strong><br>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <span style="font-size: 10px">'.$email_content_details['from_email_name'].' Booking Id: ' . $booking_ref_no . '</span><br>
                                </td>
                                <td style="width: 37%; text-align: right;">&nbsp;
                                    <!--<img src="https://corporate.taxivaxi.com/images/logo.png" alt="logo" style="width: 150px"><br>
                                    <span style="font-size: 12px">BAI INFOSOLUTIONS PVT LTD</span>-->
                                </td><!-- LOGO -->
                            </tr>
                        </tbody>
                    </table><!-- End of TABLE 1 -->
                    <table cellpadding="0" cellspacing="5" style="width: 620px">
                        <tbody>
                            <tr>
                                <td colspan="3"><strong style="font-size: 13px">Dear ' . $person_name . '</strong></td>
                            </tr>
                            <tr>
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr bgcolor="'.$email_content_details['header_color_code'].'">
                                <td colspan="3" style="text-align: center; vertical-align: middle; height: 30px; font-weight: bold; font-size: 13px; color: #fff">
                                    Your Booking is Confirmed
                                </td>
                            </tr>
                            <tr>
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr>
                                <td style="font-size: 10px;border-right: 2px solid #ccc; width: 300px">
                                    <span>Thank You For using '.$email_content_details['site_link'].' to book your hotels.</span><br>
                                    <span>For Your Reference,</span><br>
                                    <span>Your '.$email_content_details['from_email_name'].' Booking ID is <b>' . $booking_ref_no . '</b></span><br>
                                    <span>Agent Booking ID is <b></b></span><br>
                                    <span>Your Voucher ID(To be Used at the Hotel) is <b></b></span><br><br>
                                </td>
                                <td width="10px">&nbsp;</td>
                                <td width="300px" style="font-size: 10px;">
                                    <span>User Details</span><br>
                                    <span><b>Name: </b> ' . $person_name . '</span><br>
                                    <span><b>Email :</b> ' . $person_email . '</span><br><br>';
                    $html .= '</td>
                            </tr>
                            <tr>
                                <td colspan="3">&nbsp;</td>
                            </tr>
                            <tr>
                                <td colspan="3" bgcolor="'.$email_content_details['footer_color_code'].'" style="padding: 8px;padding-bottom: 4px; text-align: center; width: 600px">
                                    <span style="font-size: 10px;float: none;">This is your hotel confirmation voucher.</span><br>
                                    <span style="font-size: 10px;float: none;">Please make sure to bring a printed copy when you check in at the hotel.</span>
                                </td>
                            </tr>
                        </tbody>
                    </table><!-- End of TABLE 2 -->
                    <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%;">
                        <tbody>
                            <tr>
                                <td colspan="2"><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Details</strong></td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>
                            <tr>
                                <td width="200px" style="font-size: 10px;">
                                    <span>The Villa White House Ajmer</span><br>
                                    <span style="margin: 0">Behind CRPF GC1, Adarsh NagarAjmer, Rajasthan - 305001</span><br>
                                    <br>
                                    <span style="margin: 0">Contact: 9730997357</span><br>
                                    <span style="margin: 0">E-Mail: hotel@gamil.com</span>
                                </td>
                                <td width="396px">
                                    <table width="400px">
                                        <thead>
                                        <tr style="font-size: 10px; text-align: left">
                                            <th>Check in</th>
                                            <th>Check out</th>
                                            <th>#Nights</th>
                                            <th>Travellers</th>
                                            <th>Is Room AC</th>
                                            <th>Meal Plan</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                            <tr style="font-size: 10px;">
                                                <td>10-02-2026<br>(02:30 PM)</td>
                                                <td>11-03-2026 <br>((10:30 AM))</td>
                                                <td>29</td>
                                                <td>2</td>
                                                <td>Yes</td>
                                                <td>CP (Breakfast)</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    <br>
                                    <span style="font-size: 12px;"><b>Room Type:</b> Executive Room</span>
                                </td>
                            </tr>
                        </tbody>
                    </table><!-- End of TABLE 3 -->
                    <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                        <tbody>
                            <tr>
                                <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Hotel Cancellation Policy</strong>
                                <hr style="border: 2px solid #3498DB; margin: 0px">
                                </td>
                            </tr>
                            <!--<tr>
                                <td>
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>-->
                            <tr>
                                <td>
                                    <span style="font-size: 10px;margin: 0;">The Standard cancellation charges will apply as per the contract or as communicated at the time of booking.</span>
                                    <!--<ul style="margin: 0;font-size: 10px;">
                                        <li>The standard cancellation charges shall be applicable as per the contract or as conveyed by our team at the time of booking.</li>
                                        <ul>
                                            <li>If the booking is cancelled 7 days before the check-in, no charges shall apply.</li>
                                            <li>  If the booking is cancelled within 7 days of the check-in but before 3 days from check-in 50% of the total charge shall be applicable.</li>
                                            <li>If the booking is cancelled within 3 days of check-in 100% of the total charge shall be applicable.</li>
                                        </ul>
                                        <li> Please note that some of the hotels have different cancellation policy and it may vary from the above. In case of variable cancellation charges, the same shall be applicable on actual</li>
                                    </ul>-->
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                        <tbody>
                            <tr>
                                <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">General Hotel Policy</strong>
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>
                            <!--<tr>
                                <td>
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>-->
                            <tr>
                                <td>
                                    <ul style="margin: 0;font-size: 10px;">
                                        <li>The Standard check-in time: 12:00 PM</li>
                                        <li>The Standard check-out time: 12:00 PM</li>
                                        <li>Early check-in or late check-out is subject to availability and may incur additional charges.</li>
                                        <li>Any request for early check-in or late check-out must be confirmed directly with the hotel.</li>
                                        <li>All guests are required to present valid ID proof at check-in.</li>
                                        <li>Locals (within a 30 km radius) and unmarried couples are not allowed.</li>
                                        <li>Most hotels do not permit check-in for unmarried or unrelated couples. This decision is at the discretion of hotel management, and no refund will be issued if check-in is denied under such circumstances. </li>
                                        <li>'.$email_content_details['from_email_name'].' is not responsible for any changes in the hotel├втВмтДвs check-in, check-out, or other policies.</li>
                                    </ul>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                        <tbody>
                            <tr>
                                <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">Terms & Conditions</strong>
                                <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>
                            <!--<tr>
                                <td>
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>-->
                            <tr>
                                <td>
                                    <span style="font-size: 10px; margin: 0;">'.$email_content_details['from_email_name'].' provides a platform to facilitate transactions between agents, clients, users, and customers.</span>
                                    <span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is responsible for:</span>
                                        <ul style="margin: 0;font-size: 10px;">
                                            <li>Issuing a valid hotel voucher (accepted by the hotel).</li>
                                            <li>Offering support in case of cancellations.</li>
                                            <li>Providing customer support and assistance if needed.</li>
                                        </ul>
                                    <span style="font-size: 12px;margin: 0;">'.$email_content_details['from_email_name'].' is not responsible for:</span>
                                        <ul style="margin: 0;font-size: 10px;">
                                            <li>Rude behaviour from hotel staff.</li>
                                            <li>Service issues from the agent or hotel.</li>
                                            <li>Hotel cancellations due to unavoidable reasons.</li>
                                        </ul>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <table cellpadding="0" cellspacing="5" style="width:620px;margin-top: 2%">
                        <tbody>
                            <tr>
                                <td><strong style="font-size: 13px;border-bottom: 2px solid #3498DB;padding-bottom: 2px;display: block;margin-bottom: 2px;">'.$email_content_details['from_email_name'].' Contact Information</strong>
                                <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>
                            <!--<tr>
                                <td>
                                    <hr style="border: 2px solid #3498DB;">
                                </td>
                            </tr>-->
                            <tr>
                                <td style="display: inline-block;">
                                    <span style="font-size: 10px;margin: 0;"><b>Email: </b>'.$email_content_details['support_email'].'</span><br>
                                    <!--<span style="font-size: 10px;margin: 0;"><b>Contact: </b>011 3959 5267</span>-->
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </table><!-- End of MAIN TABLE -->
            </body>
            </html>';
    
            
    
            // $file_path = $this->createCotravPDF($booking_details, $html);
            
            $file_path = $this->createStaticCotravPDF($booking_details, $html, $email_content_details['from_email_name']);
            
            $array['admin'] = $email_content_details['from_email_name'];
            $array['path'] =$file_path ;
            
            return $array;
    
            
        }
    
    public function createStaticCotravPDF($rlt, $html, $admin_id = null)
    {
        $reference_no = $rlt['reference_no'];
    
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
        // Document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Cotrav');
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');
    
        // Remove default header/footer
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
    
        // Font & margins
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        $pdf->SetAutoPageBreak(true, PDF_MARGIN_BOTTOM);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
    
        if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
            require_once dirname(__FILE__) . '/lang/eng.php';
            $pdf->setLanguageArray($l);
        }
    
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 10, '', true);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');
    
        // ├втАЭтВм├втАЭтВм BUILD FOLDER PATH ├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм
        // Base output directory
        $base_path = $_SERVER['DOCUMENT_ROOT'] . "images/south_factor/";
    
        // Per-admin subfolder: use admin_id if provided, else 'general'
        $admin_folder = $admin_id ? $admin_id : 'general';
    
        // Full directory path: images/south_factor/admin_310/
        $output_path = $base_path . $admin_folder . "/";
    
        // Create directories if they don't exist (recursive)
        if (!is_dir($output_path)) {
            mkdir($output_path, 0755, true);
        }
        // ├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм├втАЭтВм
    
        // Filename: REFERENCE_NO_timestamp.pdf
        $file_name = $reference_no . '_' . time() . '.pdf';
    
        // Save PDF to disk
        $pdf->Output($output_path . $file_name, 'F');
    
        // Return public URL
        $pdf_url = $this->get_image_url() . "south_factor/" . $admin_folder . "/" . $file_name;
    
        return $pdf_url;
    }

    public function getTaxivaxiGst() {
        $booking_id = $this->_request['booking_id'];
        try{
            $result =array();
            $sql1 = mysqli_query($this->db, "select s.id,s.name from hotel_bookings `hb` INNER JOIN cities `c` ON hb.city_id=c.id INNER JOIN states `s` ON s.id=c.state_id WHERE hb.id= '$booking_id' LIMIT 1;");
            $rlt1 = mysqli_fetch_array($sql1, MYSQLI_ASSOC);
            $stateid = str_pad($rlt1['id'], 2, '0', STR_PAD_LEFT);
            $state_name=$rlt1['name'];
            $sql = mysqli_query($this->db, "SELECT * from taxivaxi_billing_entities where billing_state = '$state_name' LIMIT 1;");
            if(mysqli_num_rows($sql) > 0) {
                $rlt = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $result=$rlt;
            }
              $response = array('success' => "1", 'result' => $result);
              $this->response($this->json($response), 200);
        }catch(Exception $e){
            $response = array('success' => "0", 'error' => $e->getMessage());
            $this->response($this->json($response), 200);
        }
    }
    
private function sendHotelBookingMail()
{

    $token_id   = $this->_request['access_token'];
    $booking_id = $this->_request['booking_id'];
    $hotel_id   = $this->_request['hotel_id'];
    $user_type = $this->_request['user'];

       if ($this->_request['user'] == 'Spoc') {
            $spoc_id = $this->checkEmployee($token_id);

         } elseif ($this->_request['user'] == 'Employee') {
           $employee_id = $this->checkPeopleAccess($token_id);

        } else {
            $taxivaxi_admin_id = $this->checkTaxivaxiAdmin($token_id);
          }


    $sql = mysqli_query($this->db,"
        SELECT
            b.*,
            bwch.hotel_id,
            h.hotel_name,
            h.contact_name,
            h.hotel_email,
            c.name AS city_name
        FROM hotel_bookings b
        LEFT JOIN booking_wise_contractual_hotel bwch
            ON bwch.booking_id = b.id
        LEFT JOIN hotels h
            ON h.id = bwch.hotel_id
        LEFT JOIN cities c
            ON c.id = h.city_id
        WHERE b.id='$booking_id'
        AND bwch.hotel_id='$hotel_id'
        LIMIT 1
    ");

    if(mysqli_num_rows($sql) == 0){

        $response = array(
            "success" => "0",
            "error"   => "Booking not found"
        );

        $this->response($this->json($response),200);
        return;
    }

    $hotel_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

    $passengers = [];

    $passenger_sql = mysqli_query($this->db,"
        SELECT 
            p.people_name,
            p.people_contact,
            p.people_email
        FROM people_hotel_bookings pb
        LEFT JOIN people p 
            ON p.id = pb.people_id
        WHERE pb.booking_id='$booking_id'
    ");

    while($row = mysqli_fetch_assoc($passenger_sql)){
        $passengers[] = $row['people_name'];
        $passengers[] = $row['people_contact'];
        $passengers[] = $row['people_email']; 
    }

    $primary_guest   = isset($passengers[0]) ? $passengers[0] : '';
    $primary_contact = isset($passengers[1]) ? $passengers[1] : '';
    $primary_email   = isset($passengers[2]) ? $passengers[2] : ''; 

    $hotel_details['passengers'] = $passengers;

    $hotel_name = $hotel_details['hotel_name'];

    $contact_number = "7887301699";
    $template_name  = "confirm_contract_hotel_booking";

    $checkin  = date("d M Y, h:i A", strtotime($hotel_details['arrival_datetime']));
    $checkout = date("d M Y, h:i A", strtotime($hotel_details['dep_datetime']));

    $nights = $hotel_details['days'];

    $dynamicData = [
        $hotel_details['reference_no'],
        $hotel_details['hotel_name'],
        $hotel_details['city_name'],
        $hotel_details['no_of_seats'],
        $checkin,
        $checkout,
        $primary_guest,
        $primary_contact
    ];

    $whatsappResponse = sendCheerioWhatsTXIVXIappMessageWithoutHeader(
        $contact_number,
        $template_name,
        $dynamicData
    );

    $whatsapp_status  = 'not_sent';
    $whatsapp_message = 'WhatsApp sending failed';

    if (!empty($whatsappResponse['flag']) && $whatsappResponse['flag'] == true) {
        $whatsapp_status  = 'sent';
        $whatsapp_message = 'WhatsApp message sent successfully';
    }

    $booking_admin_id = 76;

    $email_content_details = $this->getEmailContentData($booking_admin_id,'Hotel');

    $mail_body = sendHotelBookingEmail(
        $hotel_details,
        $hotel_name,
        $email_content_details
    );

    $to_emails = "ashok.kadam@cotrav.co";

       
        $mail_valid = 1;

        if (!filter_var($to_emails, FILTER_VALIDATE_EMAIL)) {
            $mail_valid = 0; 
        }

        if ($mail_valid == 1) {
            $subject = $hotel_name . " | Hotel Booking Request";

            $mail_sent = $this->sendAsyncEmail(
                "sendCotravCustomizeEmail",
                $to_emails,
                $subject,
                $mail_body,
                $email_content_details['short_name'],
                $email_content_details['from_email_id'],
                "",
                "",
                ""
            );

            mysqli_query($this->db, "
                UPDATE booking_wise_contractual_hotel
                SET mail_sent = 1,
                    mail_sent_date = NOW()
                WHERE booking_id = '$booking_id'
                AND hotel_id = '$hotel_id'
            ");
        } else {
           
            mysqli_query($this->db, "
                UPDATE booking_wise_contractual_hotel
                SET mail_sent = 0,
                    mail_sent_date = NOW()
                WHERE booking_id = '$booking_id'
                AND hotel_id = '$hotel_id'
            ");
        }

        
        if ($mail_valid == 0) {
            $success = array(
                "success" => "1",
                "error"   => "",
                "response" => "Mail Not sent",
                "whatsapp_status" => $whatsapp_status
            );
        } else {
            $success = array(
                "success" => "1",
                "error"   => "",
                "response" => "Mail sent successfully",
                "whatsapp_status" => $whatsapp_status
            );
        }

        $this->response($this->json($success), 200);

}



   public function checkPeopleAccess($token_id) {
        // Cross validation if the request method is POST else it will return "Not Acceptable" status
        if ($this->get_request_method() != "POST") {
            $response = array('success' => "0", 'error' => "Method Not Acceptable");
            $this->response($this->json($response), 406);
        }

        if (empty($token_id)) {
            $response = array('success' => "0", 'error' => "Access Token Empty");
            $this->response($this->json($response), 200);
        } else {
            $sql = mysqli_query($this->db, "SELECT people_id from people_access_tokens where access_token = '$token_id'");
            if (mysqli_num_rows($sql) > 0) {
                $employee = mysqli_fetch_array($sql, MYSQLI_ASSOC);
                $employee_id = $employee['people_id'];
                return $employee_id;
            } else {
                $response = array('success' => "0", 'error' => "Access Token Invalid");
                $this->response($this->json($response), 200);
            }
        }
    }
    
private function getHotelPaymentTransactions()
{
    $hotel_id = $this->_request['hotel_id'] ?? '';

    if (empty($hotel_id)) {
        echo json_encode(["data" => []]);
        exit;
    }

   
    $from_date = "2025-10-01";
    $to_date = date("Y-m-d");

 $query = "
    SELECT  
        hpr.id,
        hb.reference_no,
        hpr.requested_amount,
        hpr.requested_account_no,
        hpr.requested_bank_name,
        hpr.requested_ifsc_code,
        hpr.upi_qr_code,
        hpr.amount_paid,
        hpr.payment_date,
        hpr.requested_date_of_payment,
        hpr.payment_status,
        hpr.payment_link,

       
        hb.arrival_datetime,
        hb.dep_datetime,
        hb.early_checkout_datetime,
        hb.days,

      
        hi.paid_by_taxivaxi,

      
        (
            GREATEST(
                DATEDIFF(hb.dep_datetime, hb.early_checkout_datetime),
                0
            )
            *
            (
                CASE 
                    WHEN hb.days > 0 
                    THEN hi.paid_by_taxivaxi / hb.days
                    ELSE 0
                END
            )
        ) AS outstanding_amount

    FROM hotel_payment_requests as hpr
    LEFT JOIN hotel_bookings as hb ON hpr.booking_id = hb.id
    LEFT JOIN hotel_invoice as hi ON hi.booking_id = hb.id

    WHERE hpr.hotel_id = '$hotel_id'
    AND hpr.is_deleted = 0
    AND DATE(hpr.requested_date_of_payment) BETWEEN '$from_date' AND '$to_date'

    ORDER BY hpr.id DESC
";

    $sql = mysqli_query($this->db, $query);

    $data = [];

    while ($row = mysqli_fetch_assoc($sql)) {

       
        switch ($row['payment_status']) {
            case 1:
            case 2:
                $row['status_text'] = 'Pending Approval';
                break;

            case 3:
            case 4:
                $row['status_text'] = 'Approved Pending Payment';
                break;

            case 5:
                $row['status_text'] = 'Completed';
                break;

            default:
                $row['status_text'] = '-';
        }

      
        if(!empty($row['requested_date_of_payment'])){
            $row['requested_date_of_payment'] = date("d-m-Y", strtotime($row['requested_date_of_payment']));
        }

        $data[] = $row;
    }

    echo json_encode([
        "success" => "1",
        "data" => $data
    ]);
    exit;
}
    
private function getLastHotelTransactions()
{
    $hotel_id = isset($this->_request['hotel_id']) ? $this->_request['hotel_id'] : '';

    if (empty($hotel_id)) {
        echo json_encode(["data" => []]);
        exit;
    }

                $query = "
                    SELECT  
                hpr.id,
                hb.reference_no,
                hpr.requested_amount,
                hpr.requested_account_no,
                hpr.requested_beneficiary_name,
                hpr.requested_bank_name,
                hpr.requested_ifsc_code,
                hpr.upi_qr_code,
                hpr.amount_paid,
                hpr.payment_date,
                hpr.voucher,
                hpr.payment_status,
                hpr.payment_link,

                hb.arrival_datetime,
                hb.dep_datetime,
                hb.early_checkout_datetime,
                hb.days,
                hi.paid_by_taxivaxi,

                (
                    GREATEST(
                        DATEDIFF(hb.dep_datetime, hb.early_checkout_datetime),
                        0
                    )
                    *
                    (
                        CASE 
                            WHEN hb.days > 0 
                            THEN hi.paid_by_taxivaxi / hb.days
                            ELSE 0
                        END
                    )
                ) AS outstanding_amount

            FROM hotel_payment_requests as hpr
            LEFT JOIN hotel_bookings as hb ON hpr.booking_id = hb.id
            LEFT JOIN hotel_invoice as hi ON hi.booking_id = hb.id

            WHERE hpr.hotel_id = '$hotel_id'
            AND hpr.is_deleted = 0  
         
            AND hb.is_early_checkout = 1

            ORDER BY hpr.id DESC
            LIMIT 10
                ";

    $sql = mysqli_query($this->db, $query);

    $data = [];

    while ($row = mysqli_fetch_assoc($sql)) {

       
        switch ($row['payment_status']) {
            case 1:
            case 2:
                $row['status_text'] = 'Pending Approval';
                break;
            case 3:
            case 4:
                $row['status_text'] = 'Approved Pending Payment';
                break;
            case 5:
                $row['status_text'] = 'Completed';
                break;
            default:
                $row['status_text'] = '-';
        }

        $data[] = $row;
    }

    echo json_encode([
        "data" => $data
    ]);
    exit;
}


}
// Initiiate Library
$api = new HOTELS;
$api->processApi();
