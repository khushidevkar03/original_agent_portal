    public function addFlightBooking()

    {
        
        $token_id = $this->_request['access_token'];

        //Spoc Id

        $spoc_id = $this->_request['spoc_id'];

        $user_type = $this->_request['user'];

        $sms_nodes = array();

        $auth_id = 0;



        if ($this->_request['user'] == 'Taxivaxi') {

            $auth_id = $this->checkTaxivaxiAdmin($token_id);

        } else {

            $spoc_id = $this->checkEmployee($token_id);

        }

        $is_cotrav_taxivaxi = $this->_request['is_cotrav_taxivaxi'];

        $admin_id = intval($this->_request['admin_id']);

        $group_id = intval($this->_request['group_id']);

        $subgroup_id = intval($this->_request['subgroup_id']);

        $from_city = mysqli_escape_string($this->db, $this->_request['from_city']);

        $to_city = mysqli_escape_string($this->db, $this->_request['to_city']);

        $spoc_comment = mysqli_escape_string($this->db, $this->_request['spoc_comment']);

        $ass_code = mysqli_escape_string($this->db, $this->_request['ass_code']);

        $reason_booking = mysqli_escape_string($this->db, $this->_request['reason_booking']);

        $has_single_employee = $this->_request['has_single_employee'];

        

        if($this->_request['flight_type']){

            $flight_type = $this->_request['flight_type'];

        }else{

            $flight_type = 'Domestic';

        }

        



        $departure_date = $this->_request['departure_date'];

        $return_date = $this->_request['return_date'];

        if ($this->_request['usage_type']) {

            $usage_type = $this->_request['usage_type'];

        } else {

            $usage_type = 'Flight';

        }



        $seat_type = $this->_request['seat_type'];

        $trip_type = $this->_request['trip_type'];

        $no_of_seats = $this->_request['no_of_seats'];

        $preferred_flight = mysqli_escape_string($this->db, $this->_request['preferred_flight']);

        $send_email = $this->_request['send_email'];

        $send_sms = $this->_request['send_sms'];



        $assessment_city = mysqli_escape_string($this->db, $this->_request['assessment_city']);

        $billing_entity = mysqli_escape_string($this->db, $this->_request['billing_entity']);

        $tr_no = mysqli_escape_string($this->db, $this->_request['tr_no']);



        $booking_email = $this->_request['booking_email'];

        $assessment_center_id = $this->_request['assessment_center_id'];

        if ($user_type == 'Taxivaxi') {

            $booking_datetime = $this->_request['booking_datetime'];

        } else {

            $booking_datetime = date('Y-m-d H:i:s', time());

            $send_email = '1';

            $send_sms = '1';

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

                array_push($a_contact, $this->_request['employee_contact_' . $i]);

                array_push($a_name, $this->_request['employee_name_' . $i]);

                array_push($a_age, $this->_request['age_' . $i]);

                array_push($a_gender, $this->_request['gender_' . $i]);

                array_push($a_id_proof_type, $this->_request['id_proof_type_' . $i]);

                array_push($a_id_proof_no, $this->_request['id_proof_no_' . $i]);

                array_push($a_email, $this->_request['employee_email_' . $i]);

                array_push($assessment_center_ids, $this->_request['assessment_center_id_' . $i]);
                
            }

        }


        foreach($a_id as $emp_id){
            $sql_emp = mysqli_query($this->db, "SELECT b.is_invoice,b.id,b.reference_no,u.user_name,b.status_spoc,b.status_employee,b.status_approver,b.status_auth_taxivaxi
            from flight_bookings `b`
            left join users `u` on b.user_id = u.id
            left join people_flight_bookings `pfb` on b.id = pfb.booking_id
            where from_city = '$from_city' and departure_date = '$departure_date' and pfb.people_id = '$emp_id' 
            and b.status_spoc != 2 and b.status_employee != 2 and b.status_approver != 2 and b.status_auth_taxivaxi != 2");
            
            if(mysqli_num_rows($sql_emp) > 0) {
                $rlt_emp = mysqli_fetch_array($sql_emp, MYSQLI_ASSOC);
                $refno = $rlt_emp['reference_no'];
                $spoc = $rlt_emp['user_name'];
                $is_invoice = $rlt_emp['is_invoice'];
                $booking_id = $rlt_emp['id'];
                
                if($is_invoice == 1){
                    $sql_emp1 = mysqli_query($this->db, "SELECT b.is_cancelled
                    from flight_invoice `b`
                    where b.booking_id = '$booking_id' and b.is_cancelled = 0 ");
                    
                    if(mysqli_num_rows($sql_emp1) > 0) {
                        $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                        $this->response($this->json($response), 200);
                    }
                }else{
                    $response = array('success' => "0", 'error' => "As per the given details, Booking ID $refno has already been created by $spoc.");
                    $this->response($this->json($response), 200);
                }
                
               
            }
            
        }


        //Get Zone

        $sql_zone = mysqli_query($this->db, "SELECT id, zone_name from `groups` where id = '$group_id'");

        $rlt_zone = mysqli_fetch_array($sql_zone, MYSQLI_ASSOC);

        $zone_name = $rlt_zone['zone_name'];



        $sql_auth_check = mysqli_query($this->db, "SELECT has_auth_level, corporate_code FROM admins WHERE id='$admin_id'");

        $rlt_auth_check = mysqli_fetch_array($sql_auth_check, MYSQLI_ASSOC);

        $has_auth_level = $rlt_auth_check['has_auth_level'];

        $corporate_code = $rlt_auth_check['corporate_code'];



        $sql_approval_check = mysqli_query($this->db, "SELECT is_self_approver FROM users WHERE id = '$spoc_id'");

        $rlt_approval_check = mysqli_fetch_array($sql_approval_check, MYSQLI_ASSOC);

        $is_self_approver = $rlt_approval_check['is_self_approver'];



        if($is_self_approver == '1') //If Approver for himself, then no approval required

            $has_auth_level = '0';

            

        $auth_accept_time = 'NULL';

        $status = 1; //Pending for Approval

        if ($has_auth_level == '1' && $admin_id != '1') {

            $status_approver = '0'; // Need to be changed

            $auth_accept_time = NULL;

        } 

        else {

            $status_approver = '1';

            $auth_accept_time = date('Y-m-d H:i:s', time());

            $status = 2; //Approved

        }

        if ($user_type == 'Taxivaxi') {

            $status_approver = '1';

            $auth_accept_time = date('Y-m-d H:i:s', time());

            $status = 2; //Approved

        }



        $sql_approver = mysqli_query($this->db, "SELECT * from flight_approvers WHERE admin_id='$admin_id' LIMIT 1");

        $rlt_approver = mysqli_fetch_array($sql_approver, MYSQLI_ASSOC);

        if ($rlt_approver['id']) {

            $approver_id = $rlt_approver['id'];

        } else {

            $approver_id = 0;

        }



        $query = "INSERT into flight_bookings (admin_id, group_id, subgroup_id,approver_id,

				user_id, from_city, to_city, seat_type, departure_date, return_date, preferred_flight, no_of_seats,

				assessment_code, reason_of_booking, spoc_comment, status_approver, auth_accept_time, status, booking_datetime, usage_type,assessment_city, taxivaxi_user_id, billing_entity, booking_email, tr_no, zone_name, trip_type,flight_type)

				VALUES

				('$admin_id', '$group_id', '$subgroup_id','$approver_id','$spoc_id', '$from_city', '$to_city', '$seat_type','$departure_date', '$return_date', '$preferred_flight', $no_of_seats,'$ass_code', '$reason_booking','$spoc_comment','$status_approver', '$auth_accept_time', $status, '$booking_datetime', '$usage_type','$assessment_city','$auth_id', '$billing_entity', '$booking_email', '$tr_no', '$zone_name','$trip_type','$flight_type')";



        if (!mysqli_query($this->db, $query)) {

            $response = array('success' => "0", 'error' => mysqli_error($this->db));

            $this->response($this->json($response), 200);

        }



        $booking_id = mysqli_insert_id($this->db);
        
        if($user_type == 'Taxivaxi'){
            $query = "UPDATE flight_bookings set
	           created_by = '$auth_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }else{
            $query = "UPDATE flight_bookings set
	           created_by = '$spoc_id',created_type ='$user_type',is_app_web ='1',is_cotrav_taxivaxi='$is_cotrav_taxivaxi'
	           where id = '$booking_id'";
        }
        mysqli_query($this->db, $query);
        

        $reference_no = "TV" . "FLY" . str_pad($booking_id, 4, "0", STR_PAD_LEFT);

        try {

            $query = "UPDATE flight_bookings set reference_no = '$reference_no' where id = '$booking_id'";

            mysqli_query($this->db, $query);

        } catch (Exception $e) {

            $response = array('success' => "0", 'error' => $e->getMessage());

            $this->response($this->json($response), 200);

        }



        if ($user_type != 'Taxivaxi') {



            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];
                $assessment_center_id = $assessment_center_ids[$i];
                $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$eid','$assessment_center_id')";

                mysqli_query($this->db, $q);

            }



            //Update contact numbers

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $q = "UPDATE people set people_contact = '$econtact' where id = '$eid'";

                mysqli_query($this->db, $q);

            }

        } else {

            for ($i = 0; $i < $no_of_seats; $i++) {

                $eid = $a_id[$i];

                $econtact = $a_contact[$i];

                $ename = $a_name[$i];

                $eemail = $a_email[$i];

                $assessment_center_id = $assessment_center_ids[$i];

                $has_dummy_email = 0;



                if ($a_id_new[$i] != '') {

                    $ecid = $a_id_new[$i];

                } elseif ($a_id_old[$i] != '') {

                    $ecid = $a_id_old[$i];

                } else {

                    $ecid = time() + $i;

                }



                if (!$eemail) {

                    $eemail = "a" . $ecid . "@taxivaxi.com";

                    $has_dummy_email = 1;

                }



                if ($a_id[$i]) {

                    $q = "UPDATE people set people_contact = '$econtact', people_cid = '$ecid', people_email = '$eemail', people_name = '$ename' where id = '$eid'";

                    mysqli_query($this->db, $q);


                    $emp_id = $a_id[$i];

                    $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                } else {

                    $emp_id = 0;

                    $sqlp = mysqli_query($this->db, "select id from people where people_email = '$eemail' OR (people_cid = '$ecid' AND admin_id = '$admin_id')");

                    if (mysqli_num_rows($sqlp) > 0) {

                        $rltp = mysqli_fetch_array($sqlp, MYSQLI_ASSOC);

                        $emp_id = $rltp['id'];

                    } else {

                        mysqli_query($this->db, "INSERT INTO people (user_id, subgroup_id, group_id, admin_id, people_cid, people_name, people_contact, people_email, has_dummy_email) VALUES ('$spoc_id', '$subgroup_id', '$group_id','$admin_id','$ecid','$ename','$econtact','$eemail',$has_dummy_email)");

                        $emp_id = mysqli_insert_id($this->db);

                    }

                    $q = "INSERT into people_flight_bookings (booking_id, people_id,assessment_center_id) VALUES ('$booking_id', '$emp_id','$assessment_center_id')";

                }

                mysqli_query($this->db, $q);

                $eid = null;

            }

        }



        $sql = mysqli_query($this->db, "select b.*, u.user_cid,u.user_name,u.user_contact,u.email,sga.contact_no `approver1_contact`,sga.name `approver1_name`, sga.email `approver1_email`, sga.cid `approver1_cid`,ga.contact_no `approver2_contact`,ga.name `approver2_name`, ga.email `approver2_email`, ga.cid `approver2_cid`,ssi.sender_id `sms_sender_id`,a.is_sms_sent,a.is_whatsapp_sent from flight_bookings `b`

				left join users `u` on b.user_id = u.id

				left join `groups` `g` on b.group_id = g.id

				left join group_authenticater `ga` on ga.id = g.authenticater_id

				left join subgroups `sg` on b.subgroup_id = sg.id

				left join subgroup_authenticater `sga` on sga.id = sg.authenticater_id

                left join admins `a` on b.admin_id = a.id

                left join sms_sender_ids `ssi` on a.sms_sender_id = ssi.id

				where b.id = '$booking_id'");



        $oes = array();

        $booking_details = array();

        $passenger_name_contact_no = '';

    

        if (mysqli_num_rows($sql) > 0) 

        {

            $booking_details = mysqli_fetch_array($sql, MYSQLI_ASSOC);

            $oes = array();

            $sql2 = mysqli_query($this->db, "select p.* from people `p` inner join people_flight_bookings `pb` on pb.people_id = p.id where pb.booking_id = '$booking_id'");

            while ($rlt2 = mysqli_fetch_array($sql2, MYSQLI_ASSOC)) 

            {

                $passenger_name_contact_no .= $rlt2['people_name'] . " (".$rlt2['people_contact'].")<br>";

                $oes[] = $rlt2;

            }

        } 

        else {

            $response = array('success' => "0", 'error' => "Booking Not Added");

            $this->response($this->json($response), 200);

        }



        $passenger_name_contact_no = rtrim($passenger_name_contact_no,"<br>");



        mysqli_query($this->db, "UPDATE flight_bookings SET passenger_details = '$passenger_name_contact_no' where id = '$booking_id'");



        $booking_details['booking_id'] = $booking_details['reference_no'];

        $ref_no = $booking_details['reference_no'];

        $sms_sender_id = $booking_details['sms_sender_id'];
        
        $is_whatsapp_sent = $booking_details['is_whatsapp_sent'];
        
        $is_sms_sent = $booking_details['is_sms_sent'];

        

        
        $ssms_nodes = array();

        $sms_nodes = array();

        

        if ($has_auth_level == '1') {

                $cc_emails = [];
                foreach ($oes as $oe) {
                    if (!empty($oe['people_email'])) {
                        $cc_emails[] = $oe['people_email'];
                    }
                }
                $cc_emails = implode(',', $cc_emails);
                
            if ($send_email == '1') {

                if ($sms_sender_id == 'TXIVXI'){

                    //Communication to Approver 1 and Approver 2

                    $mail_body = flightBookingCreatedToApprover($booking_details, $oes);

                    sendEmail($booking_details['approver2_email'], "$ref_no | Flight Booking Need Approval ", $mail_body, "flight@taxivaxi.com");



                    if($booking_details['approver2_email'] != $booking_details['approver1_email'])

                    {

                        $mail_body = flightBookingCreatedToApprover($booking_details, $oes);

                        sendEmail($booking_details['approver1_email'], "$ref_no | Flight Booking Need Approval ", $mail_body, "flight@taxivaxi.com");

                    }

                }else if ($sms_sender_id == 'COTRAV'){

                    //Communication to Approver 1 and Approver 2

                    if(!empty($email_content_details['cc_emails']))
                        $cc_emails .= ',' . $email_content_details['cc_emails'];
                    else
                        $cc_emails .= ',' . $booking_details['email'];
                        

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 2', $oes,$email_content_details);

                    sendCotravCustomizeEmail($booking_details['approver2_email'], "$ref_no | Flight Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails);



                    if($booking_details['approver2_email'] != $booking_details['approver1_email'])

                    {

                        $mail_body = ctflightBookingCreatedToApprover($booking_details,'Approver 1', $oes,$email_content_details);

                        sendCotravCustomizeEmail($booking_details['approver1_email'], "$ref_no | Flight Booking Need Approval ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$cc_emails);

                    }

                }

            }
        }else{
            //Communication to Spoc

            if ($send_email == '1') {

                if ($sms_sender_id == 'TXIVXI'){

                    $mail_body = flightBookingCreatedToSPOC($booking_details, $oes);

                    sendEmail($booking_details['email'], "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");

                }else if ($sms_sender_id == 'COTRAV'){

                    $email_content_details = $this->getEmailContentData($admin_id);

                    $mail_body = ctflightBookingCreatedToSPOC($booking_details, $oes,$email_content_details);

                    if(empty($email_content_details['cc_emails']))
                        sendCotravCustomizeEmail($booking_details['email'], "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);

                }

            }

            //Email to Employee

            foreach ($oes as $oe) {

                if ($send_email == '1') {

                    if ($sms_sender_id == 'TXIVXI'){

                        $mail_body = flightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"]);

                        if($oe['people_email'] != $booking_details['email'])

                            sendEmail($oe['people_email'], "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");

                    }else if ($sms_sender_id == 'COTRAV'){

                        $email_content_details = $this->getEmailContentData($admin_id);

                        $mail_body = ctflightBookingCreatedToEmployee($booking_details, $oes, $oe["people_name"],$email_content_details);
                        
                        if(empty($email_content_details['cc_emails'])){
                            if($oe['people_email'] != $booking_details['email'])
                                sendCotravCustomizeEmail($oe['people_email'], "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);
                        }else{
                            
                            sendCotravCustomizeEmail($oe['people_email'], "$ref_no | New Flight Booking ", $mail_body,$email_content_details['short_name'],$email_content_details['from_email_id'],$email_content_details['cc_emails']);
                        }

                        

                    }

                

                }

                if ($sms_sender_id == 'TXIVXI'){

                    //sms to employee

                    if ($has_auth_level == '1') {

                        $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                    } else {

                        $m = "Dear " . $oe['people_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

                    }



                    //sendESMS($oe['people_contact'], $m);

                    //$msg = "Hi Vinod, your number 9881102875 is now turned Active.";

                    $data['msg'] = $m;

                    $data['contact_no'] = $oe['people_contact'];

                    $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

                    

                }

                // else if ($sms_sender_id == 'COTRAV'){

                //     if ($has_auth_level == '1') {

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

                //     }else{

                //         $template_name = "booking_received"; 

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

            }


        }

        if ($sms_sender_id == 'TXIVXI'){

            //sms to spoc

            if ($has_auth_level == '1') {

                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created and pending for approval.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

            } else {

                $m = "Dear " . $booking_details['user_name'] . ",\n\nYour Flight Booking is created.\n\nID: " . $booking_details['reference_no'] . "\nFrom: " . $booking_details['from_city'] . "\nTo: " . $booking_details['to_city'] . "\nJourney Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "\nTrip Type: " . $booking_details['trip_type'] . "\nSeat Type: " . $booking_details['seat_type'] . "\n\nPlease call at " . TAXIVAXI_FLIGHT_NUMBER . " for any query.\n\nRgrds,\nTaxiVaxi";

            }



            $data['contact_no'] = $booking_details['user_contact'];

            $data['msg'] = $m;

            $ssms_nodes[] = sprintf("%s?%s", TV_SMS_API, http_build_query($data));

            //*sendESMS($booking_details['user_contact'], $m);

        }

        // else if ($sms_sender_id == 'COTRAV'){

        //     if ($has_auth_level == '1') {

        //         $template_name = "booking_pending_for_approval"; 

        //         $placeholders = [

        //             'name' => $booking_details['user_name'],

        //             'reference_no' => $booking_details['reference_no'],

        //         ];



        //         $sms_nodes[] = [

        //             'template_name' => $template_name,

        //             'contact_no' => $booking_details['user_contact'],

        //             'placeholders' => $placeholders

        //         ];



                

        //     }else{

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

        if ($has_auth_level == '1') {

            if ($send_sms == '1') {

                if ($sms_sender_id == 'COTRAV'){



                    $template_name = "booking_to_be_approved"; 

                    $placeholders = [

                        'name' => $booking_details['approver2_name'],

                        'reference_no' => $booking_details['reference_no'],

                    ];



                    $sms_nodes[] = [

                        'template_name' => $template_name,

                        'contact_no' => $booking_details['approver2_contact'],

                        'placeholders' => $placeholders

                    ];

                    $template_name = "booking_to_be_approved"; 

                    $placeholders = [

                        'name' => $booking_details['approver1_name'],

                        'reference_no' => $booking_details['reference_no'],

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

                    

                    $refno = $booking_details['reference_no'];

                    $email_content_details = $this->getEmailContentData($admin_id);
                    
                    $regards = $email_content_details['regards'];

                    
                    
                    if($is_whatsapp_sent){
                        
                        // $dynamicData2 = [$approver1,$refno,'Flight'];
                        
                        $dynamicData2 = [$approver1,$refno,'Flight',$regards];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver1contact,'pending_booking_to_approver', $dynamicData2);
    
                            
                        if($approver1contact != $approver2contact){
                            // $dynamicData1 = [$approver2,$refno,'Flight'];
                                                    
                            $dynamicData1 = [$approver2,$refno,'Flight',$regards];
                                
                            sendCheerioWhatsTXIVXIappMessageWithoutHeader($approver2contact,'pending_booking_to_approver', $dynamicData1);
                        }
                        
                        
                    }
                    
                    

                }

            }

        }

        if ($has_auth_level != '1') {

            if ($send_sms == '1') {
    
                if ($sms_sender_id == 'TXIVXI'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>TaxiVaxi";
    
                    sendEmail(TAXIVAXI_FLIGHT_EMAILS, "$ref_no | New Flight Booking ", $mail_body, "flight@taxivaxi.com");
    
                }else if ($sms_sender_id == 'COTRAV'){
    
                    $mail_body = "New Flight Request Generated.<br><br>ID: " . $booking_details['reference_no'] . "<br>From: " . $from_city . "<br>To: " . $to_city . "<br>Journey Date: " . date('d M Y', strtotime($booking_details['departure_date'])) . "<br>Seat Type: " . $booking_details['seat_type'] . "<br><br>Cotrav";
    
                    sendCotravEmail('flight@cotrav.co', "$ref_no | New Flight Booking ", $mail_body,'','');
    
                }
    
                if($sms_sender_id == 'COTRAV'){

                    if($admin_id != '1' && $admin_id != '76')

                    {

                        $dynamicData = ['flight',$ref_no];

                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7979033267','accepted_msg_to_taxivaxi_agents', $dynamicData);
                        sendCheerioWhatsTXIVXIappMessageWithoutHeader('7223003615','accepted_msg_to_taxivaxi_agents', $dynamicData);

                       

                    }

                    

                }
    
            }
        }



        //Send SMS

        if ($send_sms == '1' && $is_sms_sent) {

            sendMultipleRequestCurl($ssms_nodes);

            newsmstemplatefunction($sms_nodes,$sms_sender_id);

        }



        $result = array('access_token' => $token_id, 'Message' => "Booking ID $ref_no Added Successfully");

        $success = array('success' => "1", "error" => "", "response" => $result);

        $this->response($this->json($success), 200);

    }