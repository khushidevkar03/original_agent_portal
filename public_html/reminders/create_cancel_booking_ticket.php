<?php
error_reporting( E_ALL );
ini_set('display_errors', '1');

include('../sxlsx/common.php');
include('../sxlsx/db.php');

$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
mysqli_select_db($db,DB);

	$db = mysqli_connect('127.0.0.1',DB_USER,DB_PASSWORD);
	mysqli_select_db($db,DB);

    $sqlb = mysqli_query($db, "SELECT b.*,a.corporate_name, i.taxivaxi_charge, i.taxivaxi_tax_charge, a.flight_mgmt_fee,a.flight_mgmt_fee_international,
                a.flight_mgmt_fee_business, a.flight_mgmt_fee_web_checkin, a.billing_state_id,
                u.user_name, u.email `user_email`, u.user_contact,u.user_cid,
                p.people_name,p.people_contact,p.people_email,p.has_dummy_email, ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent
                from flight_bookings `b`
                left join flight_invoice `i` ON b.invoice_id = i.id
                left join users `u` on b.user_id = u.id
                left join people_flight_bookings `pb` on pb.booking_id = b.id
                left join people `p` on pb.people_id = p.id
                left join admins `a` on b.admin_id = a.id
                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id
                where  b.id = '$booking_id' LIMIT 1");
                $resultb = mysqli_fetch_array($sqlb, MYSQLI_ASSOC);
                $booking_details = $resultb;
                $taxivaxi_charge = $booking_details['taxivaxi_charge'];
                $flight_type = $booking_details['flight_type'];
                $sms_sender_id = $booking_details['sms_sender_id'];
                $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
                $is_sms_sent = $booking_details['is_sms_sent'];
                $taxivaxi_tax_charge = $booking_details['taxivaxi_tax_charge'];
                $sub_total = $cancellation_charges + $taxivaxi_charge + $taxivaxi_tax_charge;
                $sqlf = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return=0");
                $flights = array();
                while ($rltp = mysqli_fetch_array($sqlf, MYSQLI_ASSOC)) {
                    $rltp['pnr_no'] = $rltp['pnr_no'] . " <span style=\"color: red;\">Cancelled </span>";
                    $flights[] = $rltp;
                }
                $sqlfr = mysqli_query($this->db, "SELECT * FROM flight_booking_flights WHERE booking_id = '$booking_id' AND is_return=1");
                $return_flights = array();
                while ($rltpr = mysqli_fetch_array($sqlfr, MYSQLI_ASSOC)) {
                    $return_flights[] = $rltpr;
                }
                $people = array();
                $sqlp = mysqli_query($this->db, "SELECT p.* from people `p` inner join people_flight_bookings `pb` on p.id = pb.people_id where pb.booking_id = '$booking_id'");
                while ($rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC)) {
                    $people[] = $rltp;
                }
                $booking_details['People'] = $people;
                $booking_details['total'] = $cancellation_charges;
                $booking_details['taxivaxi_charge'] = $taxivaxi_charge;
                $booking_details['sub_total'] = $sub_total;


                $flight_name = $return_flights['flight_name'];
                $rlta = mysqli_query($this->db, "SELECT * from airlines where airline_name = '$flight_name' and flightType='$flight_type' LIMIT 1");
                while ($rlta = mysqli_fetch_array($rlta, MYSQLI_ASSOC)) {
                    $airlineDetails[] = $rlta;
                }
                $booking_details['total_cancellation_paid_by_taxivaxi'] = $cancellation_paid_by_taxivaxi;
                if($sms_sender_id == 'TXIVXI'){
                    $voucher_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    $ticket_html = $this->createTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                }else if($sms_sender_id == 'COTRAV'){
                    $voucher_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 1);
                    $ticket_html = $this->createCotravTicketHTML($booking_details, $airlineDetails, $flights, $return_flights, 0);
                }

                $file_path = createPDF($booking_details, $ticket_html, 0, 0);
                $file_name = basename($file_path);
                $ticket = $this->get_image_url() . "flight_tickets/" . $file_name;
                mysqli_query($this->db, "UPDATE flight_invoice set ticket='$ticket' WHERE  id = '$invoice_id'");


    function createPDF($rlt, $html, $is_bill = 0, $is_voucher = 0)
    {
        $reference_no = $rlt['reference_no'];
        if ($is_bill) {
            $reference_no = $rlt['bill_reference_no'];
        }

        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        // set document information
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('TaxiVaxi');
        $pdf->SetTitle($reference_no);
        $pdf->SetSubject($reference_no);
        $pdf->SetKeywords('');

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(true);
        // $pdf->setHtmlHeader(false);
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
        // $pdf->setHeaderCallback(function($pdf) {
        //     if ($pdf->getPage() > 1) {
        //         $image_file = 'https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png';
        //         $pdf->Image($image_file, 10, 10, 30, '', 'JPG', '', 'T', false, 300, '', false, false, 0, false, false, false);
        //     }
        // });
        // if ($pdf->getPage() > 1) {
        // $pdf->SetHeaderData('https://corporate.taxivaxi.com/new_design_assets/images/taxivaxi%20corporate%20logo%202.png', 30, 'Document Title', 'Document Subject', array(0,0,0), array(0,0,0));
        // }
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
        $output_path = $_SERVER['DOCUMENT_ROOT'] . "images/flight_tickets/";
        //$output_path = $_SERVER['DOCUMENT_ROOT'];
        //$output_path = "C:\\xampp\\htdocs\\corp.tv\\public_html\\images\\flight_tickets\\";
        if (!$is_bill) {
            $people = $rlt['People'][0];
            $people_name = str_ireplace(' ', '_', $people['people_name']);
            $from_city = $this->extractCityAndCode($rlt['from_city']);
            $to_city = $this->extractCityAndCode($rlt['to_city']);
            // $from_city = $rlt['from_city'];
            // $to_city = $rlt['to_city'];
            //$pdf->Output($output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf', 'F');
            //$pdf_url = FLIGHT_TICKET_BASE.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            //return $output_path.$reference_no.'-'.$people_name.'_'.$from_city.'-'.$to_city.'.pdf';
            if ($is_voucher == '1') {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '.pdf';
            } else {
                $pdf->Output($output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf', 'F');
                $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
                return $output_path . $reference_no . '-' . $people_name . '_' . $from_city . '-' . $to_city . '_ticket.pdf';
            }
        } else {
            $pdf->Output($output_path . $reference_no . '.pdf', 'F');
            $pdf_url = FLIGHT_TICKET_BASE . $reference_no . '.pdf';
            return $output_path . $reference_no . '.pdf';
        }
        //============================================================+
        // END OF FILE
        //============================================================+
    }

?>