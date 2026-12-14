<?php if (isset($_COOKIE['success'])) { ?>
    <div class="alert alert-success alert-dismissable">
        <i class="fa fa-check"></i>
        <button type="button" class="close" data-dismiss="alert">×</button>
        <?php echo $_COOKIE['success']; ?>
    </div>
<?php } ?>
<?php if (isset($_COOKIE['fail'])) { ?>
    <div class="alert alert-danger alert-dismissable">
        <i class="fa fa-check"></i>
        <button type="button" class="close" data-dismiss="alert">×</button>
        <?php echo $_COOKIE['fail']; ?>
    </div>
<?php } ?>


<?php
//echo $this->headStyle()->appendStyle('/css/RegistrationForm.css');
//echo $this->inlineScript()->appendFile('/js/jquery.validate.min.js')->appendFile('/js/additional-methods.min.js');
//ini_set('display_errors', 1);

    $entitiesData = json_decode($this->entities, true);
    $entities = array();
    if(isset($entitiesData['response'])){
        $entities = $entitiesData['response']['BillingEntities'];
    }
    
    $companiesData = json_decode($this->companies, true);
    $companies = array();
    if(isset($companiesData['response'])){
        $companies = $companiesData['response']['Companies'];
    }
    
    $usersData = json_decode($this->users, true);
    $users = array();
    if(isset($usersData['response'])){
        $users = $usersData['response']['Employees'];
    }
$citiesData = json_decode($this->cities, true);
$cities = $citiesData['response']['Cities'];

$bookingData = json_decode($this->booking, true);
$booking = $bookingData['response']['BookingDetail'];

//print_r($booking);
//var_dump($booking); die;

$people = $booking['People'];

$paymentData = json_decode($this->payments, true);
$payments = $paymentData['response']['Payments'];
$paymentsCount = count($payments);

$total_amount_paid = floatval(0);
$balance_remaining = floatval(0);

$last_payment_date ;
for ($i = 0; $i < $paymentsCount; $i++) {
    $total_amount_paid = $total_amount_paid + floatval($payments[$i]['amount_paid']);
    $last_payment_date = $payments[$i]['payment_date'];
}

$balance_remaining = round(floatval($booking['paid_by_taxivaxi']) - $total_amount_paid, 2);
$assignsCount = 0;
if ($this->assign_details) {
    $assignData = json_decode($this->assign_details, true);
    $assigns = $assignData['response']['AssignDetails'];
    $assignsCount = count($assigns);
}


$hotel_id_names = array();
$hotel_id_names[] = $booking['hotel_id'] . '-' . $booking['assigned_hotel'];

$agentsData = json_decode($this->agents, true);
if (isset($agentsData['response'])) {
    $agentsCount = count($agentsData['response']['Agents']);
} else {
    $agentsCount = 0;
}

$vendor_per_night_base_price=0;
if ($booking['is_assign'] == '1') { //If previously assigned, show vendor room nights
    $vendor_per_night_price = $booking['paid_by_taxivaxi'] / $booking['vendor_room_nights'];
    if($booking['is_vendor_gst_applicable']){
                if($booking['dep_datetime'] >= '2025-09-22'){
         
                    if($vendor_per_night_price > 7875){
                        $vendor_per_night_base_price = round($vendor_per_night_price/1.18,2);
                    }else{
                        $vendor_per_night_base_price = round($vendor_per_night_price/1.05,2);
                    }
                 }else{
                       
                    if($vendor_per_night_price > 8400){
                        $vendor_per_night_base_price = round($vendor_per_night_price/1.18,2);
                    }else{
                        $vendor_per_night_base_price = round($vendor_per_night_price/1.12,2);
                    }
                 }
    }else{
        $vendor_per_night_base_price=$vendor_per_night_price;
    }
                 
    
}
?>
<style>
.table-responsive {
    overflow-x: auto;
}
/* Form responsiveness */
@media (max-width: 767px) {
    #payment_request_form_for_required {
        display: flex !important;
        flex-wrap: wrap !important;
    }
    #payment_request_form_for_required .form-group {
        flex: 1 1 100% !important; /* full width on mobile */
        margin: 5px 0 !important;
    }
    #payment_request_form_for_required .w-100 {
        text-align: center;
    }
    #payment_request_form_for_required input,
    #payment_request_form_for_required select,
    #payment_request_form_for_required textarea {
        width: 100% !important;
        margin-bottom: 10px !important;
    }
    
    #payment_request_form_for_required input[type="file"],
    #payment_request_form_for_required button {
        margin-bottom: 10px;
    }
    
    #payment_request_form_for_required .select2-container {
        width: 100% !important;      /* make it full width */
        margin-bottom: 10px !important; /* add spacing below */
    }

    /* Optional: ensure the selection box inside also fills width */
    #payment_request_form_for_required .select2-container .select2-selection {
        width: 100% !important;
    }
    
    .table-responsive {
        overflow-x: auto;
    }
    .table-responsive table {
        font-size: 12px;
        min-width: 800px; /* allows horizontal scroll */
    }
    .table-responsive th,
    .table-responsive td {
        white-space: nowrap;
        padding: 4px 6px;
    }
    /* Optional: smaller balance text */
    p {
        margin-left: 5% !important;
        font-size: 16px !important;
    }
    
     #requests_table {
        font-size: 12px;
    }
    #requests_table th,
    #requests_table td {
        white-space: nowrap; /* prevent wrapping */
        padding: 4px 6px;
    }
}

</style>


<!-- The Modal -->
<div class="modal fade" role="dialog" id="companyUpdate">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title-status">Update Company Details</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form action="/businesstaxivaxi/update-hotel-company-details" method="post"
                enctype="multipart/form-data">

                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <input class="form-control" type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                <input type="hidden" name="booking_type" value="1">

                <!-- Modal body -->
                <div class="modal-body">
                    <table class="table table-striped table-bordered">

                        <tr>
                                    <th>Company</th>
                                    <td>
                                        <?php if ($_SESSION['is_super_admin'] == '0'){?>
                                            <select name="company_id" id="company_id" data-rel="chosen" disabled 
                                                class="form-control js-basic-single" style="width:100% !important" >
                                                <option value="">Select Company</option>
                                                <?php foreach($companies as $company){ ?>
                                                <option value="<?php echo $company['id']; ?> " 
                                                    <?php if($booking['admin_id'] == $company['id']) echo 'selected'; ?>>
                                                    <?php echo $company['corporate_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                            <input type="hidden" name="company_id" value ="<?php echo $booking['admin_id']; ?>">
                                        <?php } else{?>
                                            <select name="company_id" id="company_id" data-rel="chosen"
                                                class="form-control js-basic-single" style="width:100% !important" required>
                                                <option value="">Select Company</option>
                                                <?php foreach($companies as $company){ ?>
                                                <option value="<?php echo $company['id']; ?> " 
                                                    <?php if($booking['admin_id'] == $company['id']) echo 'selected'; ?>>
                                                    <?php echo $company['corporate_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Billing Entity</th>
                                    <td>
                                        <?php if ($_SESSION['is_super_admin'] == '0'){?>
                                            <select name="billing_entity" id="billing_entity" data-rel="chosen"  disabled
                                                class="form-control js-basic-single" style="width:100% !important">
                                                <option value="">Select Billing Entity</option>
                                                <?php foreach($entities as $entity){ ?>
                                                <option value="<?php echo $entity['entity_name']; ?>"
                                                    <?php if($booking['billing_entity'] == $entity['entity_name']) echo 'selected'; ?>>
                                                    <?php echo $entity['entity_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                            <input type="hidden" name="billing_entity" value ="<?php echo $booking['billing_entity']; ?>">
                                        <?php } else{?>
                                            <select name="billing_entity" id="billing_entity" data-rel="chosen"
                                                class="form-control js-basic-single" style="width:100% !important" required>
                                                <option value="">Select Billing Entity</option>
                                                <?php foreach($entities as $entity){ ?>
                                                <option value="<?php echo $entity['entity_name']; ?>"
                                                    <?php if($booking['billing_entity'] == $entity['entity_name']) echo 'selected'; ?>>
                                                    <?php echo $entity['entity_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Select SPOC</th>
                                    <td>
                                        <?php if ($_SESSION['is_super_admin'] == '0'){?>
                                            <select name="user_id" id="user_id" data-rel="chosen" disabled 
                                                class="form-control js-basic-single" style="width:100% !important" >
                                                <option value="">Select SPOC</option>
                                                <?php foreach($users as $user){ ?>
                                                <option value="<?php echo $user['id']; ?>"
                                                    <?php if($booking['user_id'] == $user['id']) echo 'selected'; ?>>
                                                    <?php echo $user['user_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                            
                                            <input type="hidden" name="user_id" value ="<?php echo $booking['user_id']; ?>">
                                        <?php } else{?>
                                        
                                            <select name="user_id" id="user_id" data-rel="chosen"  
                                                class="form-control js-basic-single" style="width:100% !important" required>
                                                <option value="">Select SPOC</option>
                                                <?php foreach($users as $user){ ?>
                                                <option value="<?php echo $user['id']; ?>"
                                                    <?php if($booking['user_id'] == $user['id']) echo 'selected'; ?>>
                                                    <?php echo $user['user_name']; ?></option>
                                                <?php } ?>
                                            </select>
                                        <?php } ?>
                                    </td>
                                </tr>

                    </table>


                </div>
                <!-- Modal footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>


        </div>
    </div>
</div>

<div class="modal fade" role="dialog" id="voucherUpdate">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title-status">Update Voucher Number</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
           <form id="voucherUpdateForm">

                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <input class="form-control" type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                <input type="hidden" name="booking_type" value="1">
                <input type="hidden" name="access_token" value="<?php echo $_SESSION["access_token_business_taxivaxi"]?>">

                <!-- Modal body -->
                <div class="modal-body">
                    <table class="table table-striped table-bordered">
                            <!--<tr><?php echo !empty($booking['voucher_number']) ? $booking['voucher_number'] : 'NA'; ?></tr>-->
                            <tr>
                                <th>Voucher Number</th>
                                <td>
                                    <input class="form-control" type="text" id="voucher_number" name="voucher_number" required>
                                </td>
                            </tr>

                    </table>


                </div>
                <!-- Modal footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save</button>
                </div>
            </form>


        </div>
    </div>
</div>

<div class="modal fade" role="dialog" id="update_voucher">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title-status">Payment Voucher Action</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="payment_request_form" action="/taxivaxi/update-hotel-payment-voucher-slip" method="post" enctype="multipart/form-data">
                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <input class="form-control" type="hidden" name="payment_voucher_id" id="payment_voucher_id">

                <!-- Modal body -->
                <div class="modal-body">
                    <table class="table table-striped table-bordered">
                        <tr>
                            <th> Upload Document </th>
                            <td> 
                                <input type="file" name="document" class="form-control">
                            </td>
                        </tr>

                    </table>
                </div>
                <!-- Modal footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" >Save</button>
                </div>
            </form>


        </div>
    </div>
</div>

<!-- The Modal -->
<div class="modal fade" role="dialog" id="showPaymentRequestLogs">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title-status">Vendor Payment Request Logs</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <!-- Modal body -->
            <div class="modal-body">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Sr.No</th>
                            <th>Action</th>
                            <th>Date | Time</th>
                            <th>Comment</th>
                            <th>Action By User</th>
                        </tr>
                    </thead>
                    <tbody id="service_date_row">

                    </tbody>

                </table>
            </div>
            <!-- Modal footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
            </div>


        </div>
    </div>
</div>

<div class="modal fade" role="dialog" id="uploadBookingEmail">
  <div class="modal-dialog" style="width:700px">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title-status">Upload Booking Email</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
     
        <form action="/taxivaxi/upload-hotel-booking-email"  method="post" enctype="multipart/form-data" >
            <div class="modal-body">
                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <table class="table table-striped table-bordered">
                        <tr>
                          <th>
                            Booking Email
                          </th>
                          <td>
                            <input type="hidden" name="booking_email_old" value="<?php echo $booking['booking_email'] ?>"/>
                            <?php if($booking['booking_email']) { ?><a href="<?php echo $booking['booking_email'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Email Not Attached</strong>"; ?><br>
                                <input class="btn btn-default btn-sm" type="file" name="booking_email" id="booking_email" accept="image/*,.pdf,.doc,.docx" required>
                          </td>
                        </tr>
                      
        
                      
                </table>
            </div>
        
            <!-- Modal footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" >Save</button>
            </div>
        </form>
       
    </div>
  </div>
 </div>
 
 <div class="modal fade" role="dialog" id="uploadGstVoucher">
  <div class="modal-dialog" style="width:700px">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title-status">Upload GST/Non-GST Bill Voucher</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
        <form action="/taxivaxi/upload-hotel-gst-bill-voucher"  method="post" enctype="multipart/form-data" >
            <div class="modal-body">
                <input type="hidden" name="booking_id" value="<?php echo $booking['invoice_id']; ?>">
                <input type="hidden" name="booking_reference_no" value="<?php echo $booking['reference_no']; ?>">
                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <table class="table table-striped table-bordered">
                        <tr>
                          <th>
                            GST/Non-GST Bill Voucher
                          </th>
                          <td>
                            <input type="hidden" name="gst_voucher_old" value="<?php echo $booking['vendor_gst_bill_voucher'] ?>"/>
                            <?php if($booking['vendor_gst_bill_voucher']) { ?><a href="<?php echo $booking['vendor_gst_bill_voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?><br>
                                <input class="btn btn-default btn-sm" type="file" name="gst_voucher" id="gst_voucher" accept="image/*,.pdf,.doc,.docx" required>
                          </td>
                        </tr>
                      
        
                      
                </table>
            </div>
        
            <!-- Modal footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" >Save</button>
            </div>
        </form>
       
    </div>
  </div>
 </div>
 
 <div class="modal fade" role="dialog" id="uploadOtaVoucher">
  <div class="modal-dialog" style="width:700px">
    <div class="modal-content">

      <!-- Modal Header -->
      <div class="modal-header">
        <h4 class="modal-title-status">Upload OTA Voucher</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
     
        <form action="/taxivaxi/upload-hotel-ota-voucher"  method="post" enctype="multipart/form-data" >
            <div class="modal-body">
                <input type="hidden" name="booking_id" value="<?php echo $booking['invoice_id']; ?>">
                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <table class="table table-striped table-bordered">
                        <tr>
                          <th>
                            OTA Voucher
                          </th>
                          <td>
                            <input type="hidden" name="ota_voucher_old" value="<?php echo $booking['seller_voucher'] ?>"/>
                            <?php if($booking['seller_voucher']) { ?><a href="<?php echo $booking['seller_voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?><br>
                                <input class="btn btn-default btn-sm" type="file" name="ota_voucher" id="ota_voucher" accept="image/*,.pdf,.doc,.docx" required>
                          </td>
                        </tr>
                      
        
                      
                </table>
            </div>
        
            <!-- Modal footer -->
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary" >Save</button>
            </div>
        </form>
       
    </div>
  </div>
 </div>
 
 
<div class="modal fade" role="dialog" id="check_eligibility">
    <div class="modal-dialog">
        <div class="modal-content">

            <!-- Modal Header -->
            <div class="modal-header">
                <h4 class="modal-title-status">Hotel Travel Policies</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="payment_request_form" action="" method="post" enctype="multipart/form-data">
                <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                <input class="form-control" type="hidden" name="payment_voucher_id" id="payment_voucher_id">

                <!-- Modal body -->
                <div class="modal-body">
                    <table class="table table-striped table-bordered" id="eligibility_table">
                        <thead>
                            <tr>
                                <th>Tier </th>
                                <th>Cities</th>
                                <th>Categories</th>
                                <th>Included Meal</th>
                                <th>Maximum Budget</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                            <!-- Content will be dynamically added here -->
                        </tbody>

                    </table>
                </div>
                <!-- Modal footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                </div>
            </form>


        </div>
    </div>
</div>

<section class="content" style="font-size: 12px">
    <div class="row">
        <div class="col-md-6" style="text-align: left">
            <a href="#" class="copy_hotel_booking" data-toggle="modal" data-target="#copy_hotel_booking" id="<?php echo $booking['id']; ?>"><button type="button" class="btn btn-xs btn-success">Copy Hotel Booking</button></a>
        </div>
<?php if ($booking['is_invoice'] == '1' && strtotime($booking['arrival_datetime']) <= time() && $booking['checkout_acknowledge_mail'] == '' && $booking['send_checkout_mail'] == '1') { ?>
            <div class="col-md-6" style="text-align: right">
                <form method="post" enctype="multipart/form-data" action="/taxivaxi/send-hotel-checkout-mail">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                    <button type="submit" class="btn btn-xs btn-danger">Send Checkout Mail</button>
    <?php if (sizeof($booking['checkout_mail_log']) > 0) { ?>
                        <br><br>
                        <a href="#" class="show_checkout_mail_log" data-toggle="modal" data-target="#show_checkout_mail_log" id="<?php echo $booking['id']; ?>">Checkout Mail Logs</a>
                    <?php } ?>
                </form>
            </div>
            <!-- Hotel Checkout Email Logs -->
            <div class="modal fade" id="show_checkout_mail_log" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel" style="font-weight: bold">Hotel Checkout Email Logs</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <table class="table table-striped table-bordered">
                                    <tr>
                                        <th>Sent Date</th>
                                        <th>Sent By</th>
                                        <th>Sent To</th>
                                    </tr>
    <?php foreach ($booking['checkout_mail_log'] as $log) { ?>
                                        <tr>
                                            <td><?php echo date('d M Y | H:i', strtotime($log['sent_datetime'])); ?></td>
                                            <td><?php echo $log['sent_by']; ?></td>
                                            <td><?php echo $log['email_sent_to']; ?></td>
                                        </tr>
    <?php } ?>
                                </table>
                            </div>

                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                    </form>
                </div>
            </div>
<?php } ?>
    </div>
<?php if ($booking['is_invoice'] == '1') { ?>
        <div class="row">
            <div class="col-md-8">&nbsp;</div>
            
            <div class="col-md-2" style="text-align: right">
                <form method="post" enctype="multipart/form-data" id="paymentConfirmationForm" action="/taxivaxi/send-hotel-payment-confirmation-mail">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                    <button type="button" onclick="confirmPayment()" class="btn btn-xs btn-primary" style="margin-left:40%;">Send Payment Confirmation To User</button>
                    <?php if (sizeof($booking['payment_confirmation_log']) > 0) { ?>
                        <br><br>
                        <a href="#" class="show_payment_confirmation_log" data-toggle="modal" data-target="#show_payment_confirmation_log" id="<?php echo $booking['id']; ?>">Payment Confirmation Logs </a>
                    <?php } ?>
                </form>
            </div>
            
            <div class="col-md-2" style="text-align: right">
                
                    <input type="hidden" name="total_amount_paid" value="<?php echo $total_amount_paid; ?>" />
                    <input type="hidden" name="last_payment_date" value="<?php echo $last_payment_date; ?>" />
                    <button type="button" class="btn btn-xs btn-primary share_payment_details">Share Payment Details To Hotel</button>
                    
               
            </div>
            <!-- Hotel Payment Confirmation Logs -->
            <div class="modal fade" id="show_payment_confirmation_log" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel" style="font-weight: bold">Hotel Payment Confirmation Logs</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="row">
                                <table class="table table-striped table-bordered">
                                    <tr>
                                        <th>Sent Date</th>
                                        <th>Sent By</th>
                                        <th>Sent To</th>
                                    </tr>
    <?php foreach ($booking['payment_confirmation_log'] as $log) { ?>
                                        <tr>
                                            <td><?php echo date('d M Y | H:i', strtotime($log['sent_datetime'])); ?></td>
                                            <td><?php echo $log['sent_by']; ?></td>
                                            <td><?php echo $log['sms_sent_to']; ?></td>
                                        </tr>
    <?php } ?>
                                </table>
                            </div>

                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                    </form>
                </div>
            </div>

        </div>
<?php } ?>
    <div>&nbsp;</div>

    <!-- Copy Hotel Booking Modal -->
    <div class="modal fade" id="copy_hotel_booking" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form method="post" action="/taxivaxi/copy-hotel-booking/<?php echo $booking['id']; ?>" enctype="multipart/form-data">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel" style="font-weight: bold">Copy Hotel Booking</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Check-IN Date</th>
                                    <td><input class="form-control" type="text" required class="form-control" name="arrival_datetime" id="arr_datetime" value="<?php echo date("Y-m-d H:i", strtotime($booking['dep_datetime'])); ?>"></td>
                                </tr>
                                <tr>
                                    <th>Check-OUT Date</th>
                                    <td><input class="form-control" type="text" required class="form-control" name="dep_datetime" id="dep_datetime" value="<?php echo date("Y-m-d H:i", strtotime($booking['dep_datetime'])); ?>"></td>
                                </tr>
                            </table>
                        </div>

                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary">Submit</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="row">
        <div class="col-md-3">


            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">	Booking Details <?php echo $booking['reference_no']; ?></h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>

                <form method="post" action="/taxivaxi/edit-hotel-booking/<?php echo $booking['id']; ?>" enctype="multipart/form-data">
                    <input type="hidden" name="is_assign" value="<?php echo $booking['is_assign']; ?>"/>
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                    <!-- <div class="box-header" data-original-title="">
                        <h2 class="box-title">Booking Details: <?php echo $booking['reference_no']; ?>
                        </h2>
                    </div> -->
                    <div class="box-body">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <td colspan="2" style="text-align: center">
                                    <button type="submit" class="btn-primary">Edit Booking Details</button>
                                </td>
                            </tr>
                            <tr>
                                <th>Booking Reference No</th>
                                <td><?php echo $booking['reference_no']; ?></td>
                            </tr>

                            <tr>
                              <th>
                                Booking Email
                              </th>
                              <td>
                                  
                                <a  href="#" class="btn btn-primary" data-toggle="modal"  data-target="#uploadBookingEmail" style="padding:2px 4px">Upload </a> <?php if($booking['booking_email']) { ?><a href="<?php echo $booking['booking_email'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Email Not Attached</strong>"; ?>
                              </td>
                            </tr>
                            <tr>
                                <th>
                                Cancellation Email
                                </th>
                                <td>
                                    <input type="hidden" name="cancelled_email_old" value="<?php echo $booking['cancelled_email'] ?>"/>
<?php if ($booking['cancelled_email']) { ?><a href="<?php echo $booking['cancelled_email'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Email Not Attached</strong>"; ?><br>
                                    <input class="btn btn-default btn-sm" type="file" name="cancelled_email" id="cancelled_email" accept="image/*,.pdf,.doc,.docx">
                                </td>
                            </tr>
                            
                            <tr>
                                <th>
                                    Checkout Acknowledge Email
                                </th>
                                <td>
                                    <input type="hidden" name="acknowledge_mail_old" value="<?php echo $booking['checkout_acknowledge_mail'] ?>"/>
<?php if ($booking['checkout_acknowledge_mail']) { ?><a href="<?php echo $booking['checkout_acknowledge_mail'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Email Not Attached</strong>"; ?><br>
                                    <input class="btn btn-default btn-sm" type="file" name="acknowledge_mail" id="acknowledge_mail" accept="image/*,.pdf,.doc,.docx">
                                </td>
                            </tr>
                            <tr style="border: solid 2px #32960c">
                                <th>Created By</th>
                                <td><?php if ($booking['created_by'] != '') echo $booking['created_by'];
else echo "NA"; ?></td>
                            </tr>
                            <tr>
                                <th>Travel Request No./BTA Code</th>
                                <td><input class="form-control" type="text" id="tr_no" name="tr_no" value="<?php echo $booking['tr_no']; ?>" required></td>
                            </tr>
                            <!--<tr>-->
                            <!--    <th>Billing Entity</th>-->
                            <!--    <td><?php echo $booking['billing_entity']; ?></td>-->
                            <!--</tr>-->
                            
                                
                            <tr>
                                <th>From City</th>
                                <td><?php echo $booking['from_city']; ?></td>
                            </tr>
                            <tr id="tr_city">
                                <th>City</th>
                                <td>
                                    <input type="hidden" id="city" name="city" value="<?php echo $booking['city']; ?>" />
                                    <select name="city_id" id="city_id" data-rel="chosen" class="form-control js-basic-single" style="width: 100%" required>
                                        <option value="">Select City</option>
<?php foreach ($cities as $city) { ?>
                                            <option value="<?php echo $city['id'] ?>" <?php if ($booking['city_id'] == $city['id']) echo 'selected'; ?>><?php echo $city['name'] ?></option>
                                        <?php } ?>
                                    </select>
                                </td>
                            </tr>
                            <!--<tr>
                                <th>City/Area</th>
                                <td><?php echo $booking['city']; ?></td>
                            </tr>-->
                            <tr>
                                <th>Booking Date</th>
                                <td><?php echo date("d M Y - H:i", strtotime($booking['auth_accept_time']))." (Approved By: <strong style='color: green'>".$booking['approved_by_name']."</strong>)";; ?></td>
                            </tr>
                            <tr>
                                <th>Check-In Date</th>
                                <td>
<?php //echo date("d M Y - H:i", strtotime($booking['arrival_datetime']));  ?>
                                    <input class="form-control" type="text" required class="form-control" name="arrival_datetime" id="arr_datetime" value="<?php echo date("Y-m-d H:i", strtotime($booking['arrival_datetime'])); ?>">
                                </td>
                            </tr>
                            <tr>
                                <th>Check-Out Date</th>
                                <td><?php //echo date("d M Y - H:i", strtotime($booking['dep_datetime']));  ?>
                                    <input class="form-control" type="text" required class="form-control" name="dep_datetime" id="dep_datetime" value="<?php echo date("Y-m-d H:i", strtotime($booking['dep_datetime'])); ?>">
                                </td>
                            </tr>
                            <tr>
                                <th>No. of Nights</th>
                                <td><?php echo $booking['days']; ?></td>
                            </tr>
                            <tr style="border: solid 2px #32960c">
                                <th>Total Amount Paid</th>
                                <td><?php echo $total_amount_paid; ?></td>
                            </tr>
                            <tr style="border: solid 2px red">
                                <th>Balance Remaining</th>
                                <td><?php echo $balance_remaining; ?></td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td><?php echo $booking['status']; ?></td>
                            </tr>
                            <tr>
                                <th>Assigned By</th>
                                <td><?php echo $booking['assigned_by'] . " (". date('d-m-Y H:i:a', strtotime($booking['assign_date'])); ")"; ?></td>
                            </tr>
                            
                            <tr style="border: solid 2px #32960c">
                                <th>Cancelled By</th>
                                        <td><?php if ($booking['cancelled_name_taxivaxi'] != '') {
                                        echo $booking['cancelled_name_taxivaxi'];
                                    } else {
                                        echo "NA";
                                    }
                                    ?>
                                        </td>
                            </tr>

                            <tr>
                                <th>Assessment Code / Project Code</th>
                                <td><?php //echo $booking['ass_code'];  ?>
                                    <input class="form-control" type="text" id="ass_code" name="ass_code" value="<?php echo $booking['ass_code']; ?>" required>
                                </td>
                            </tr>
                             <tr>
                                <th>Event Name</th>
                                <td>
                                 <?php echo !empty($booking['event_name']) ? $booking['event_name'] . " (" . $booking['event_code'] . ")" : 'NA'; ?>
        
        
                                </td>
                            </tr>
                            <tr>
                                <th>Reason for Booking</th>
                                <td><?php echo $booking['reason_booking']; ?></td>
                            </tr>
                            <tr>
                                <th>Booking Category</th>
                                <td><?php echo $booking['booking_category']; ?></td>
                            </tr>
                            <tr>
                                <th>Nearby Location</th>
                                <td><?php echo $booking['nearby_location']; ?></td>
                            </tr>
                        </table>
                    </div>
                </form>
            </div>
            
            
             <?php if (($_SESSION['taxivaxi_user_id'] == '156' ||  $_SESSION['taxivaxi_user_id'] == '8') 
          && (!isset($booking['is_cancelled']) || $booking['is_cancelled'] != '1')): ?>

    <a href="javascript:void(0)"
       id="reject_group_button"
       data-toggle="modal"
       data-target="#cancelReasonModal"
       data-booking_id="<?php echo $booking['id']; ?>"
       data-ref_no="<?php echo $booking['reference_no']; ?>">

        <button type="button" class="btn btn-danger btn-sm">
            Cancel Booking
        </button>
    </a>

<?php endif; ?>

        </div>
        <div class="col-md-3">
            <!-- <div class="box">
                <div class="box-header" data-original-title="">
                    <h2 class="box-title">Hotel Details</h2>
                </div> -->
                
                <div class="box">
                    <div class="box-header" data-original-title="">
                        <h2 class="box-title">Company Details</h2> &nbsp; <a href="#" data-target="#companyUpdate"  class="btn btn-primary" data-toggle="modal"
                            style = "margin-top: 10px;color: #fff;float: right;margin-right: 10px;">Update Details </a>
                    </div>
                    <div class="box-body">
                        <table class="table table-striped table-bordered">

                            <tr>
                                <th>Company Name</th>
                                <td><?php echo $booking['corporate_name']; ?></td>
                            </tr>

                            <tr>
                                <th>Billing Entity</th>
                                <td><?php echo $booking['billing_entity']; ?></td>
                            </tr>

                            <tr>
                                <th>SPOC Name</th>
                                <td><?php echo $booking['user_name']; ?></td>
                            </tr>
                        </table>
                    </div>
                </div>

            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">	Hotel Details</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>

                <div class="box-body">
                    <table class="table table-striped table-bordered bootstrap-datatable datatable responsive">
                        <!--<tr>
                            <th>Package Name</th>
                            <td>Hotel</td>
                        </tr>
                                                <tr>
                            <th>Arrival Details</th>
                            <td><?php echo $booking['arrival_details']; ?></td>
                        </tr>-->
                        <tr>
                            <th>Room Type Requested</th>
                            <td>
<?php echo $booking['room_type_name']; ?>(Priority 1)<br>
<?php echo $booking['room_type_2_name']; ?>(Priority 2)
                            </td>
                        </tr>
                        <tr>
                            <th>Room Occupancy</th>
                            <td><?php echo $booking['room_occupancy']; ?></td>
                        </tr>
                        <tr>
                            <th>Room Type Assigned</th>
                            <td><?php echo $booking['assigned_room_type']; ?></td>
                        </tr>
                        <tr>
                            <th>Preferred Hotel</th>
                            <td><?php echo $booking['preferred_hotel']; ?></td>
                        </tr>
                        <tr>
                            <th>Higher Bucket Requested</th>
                            <td><?php echo $booking['new_bucket_requested']; ?></td>
                        </tr>
                        <tr>
                            <th>Reason for Bucket Approval</th>
                            <td><?php echo $booking['reason_bucket_approval']; ?></td>
                        </tr>
                        <tr>
                            <th>Assigned Hotel</th>
                            <td><a href="https://corporate.taxivaxi.com/taxivaxi/edit-hotel/<?php echo $booking['hotel_id']; ?>" target="_blank"><?php echo $booking['assigned_hotel']; ?></a></td>
                        </tr>
                        <tr>
                            <th>Assigned Room Type</th>
                            <td><?php echo $booking['assigned_room_type']; ?></td>
                        </tr>
                        <tr>
                            <th>Hotel Address</th>
                            <td><?php echo $booking['assigned_hotel_address']; ?></td>
                        </tr>
                        <tr>
                            <th>Hotel Contact</th>
                            <td><?php echo $booking['hotel_contact']; ?></td>
                        </tr>
                        <tr>
                            <th>Is Room AC</th>
                            <td><?php if ($booking['is_ac_room'] == '0') echo "No";
else echo "Yes"; ?></td>
                        </tr>
                        <tr>
                            <th>Daily Breakfast</th>
                            <td><?php echo $booking['daily_breakfast']; ?></td>
                        </tr>
                        <tr>
                            <th>Meal Plan</th>
                            <td><?php echo $booking['meal_plan']; ?></td>
                        </tr>
                        <tr>
                            <th>Is Prepaid Booking</th>
                            <td><?php if ($booking['is_prepaid_booking'] == '0') echo "No";
else echo "Yes"; ?></td>
                        </tr>
                        <tr>
                            <th>Agent Booking ID</th>
                            <td><?php echo $booking['agent_id']; ?></td>
                        </tr>
                        <tr>
                            <th>Voucher Number</th>
                            <td><?php echo !empty($booking['voucher_number']) ? $booking['voucher_number'] : 'NA'; ?><br>
                             <a href="#" data-target="#voucherUpdate"  class="btn btn-primary" data-toggle="modal"
                                    style = "margin-top: 10px;color: #fff;float: right;margin-right: 10px;">Update Voucher Number </a>
                            </td>
                        </tr>
                        <tr>
                            <th>Portal Used</th>
                            <td><?php echo $booking['portal_used']; ?></td>
                        </tr>
                        <tr>
                            <th>Commission Earned</th>
                            <td><?php echo $booking['commission_earned']; ?></td>
                        </tr>
                        <tr>
                            <th>Comment</th>
                            <td><?php echo $booking['taxivaxi_comment']; ?></td>
                        </tr>
                    </table>
                </div>
            </div>

        </div>
        <div class="col-md-3">
            <!-- <div class="box">
            <div class="box-header" data-original-title="">
                <h2 class="box-title">Spoc Details</h2>
            </div> -->

            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">	Spoc Details</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>

                <div class="box-body">
                    <table class="table table-striped table-bordered">

                        <tr>
                            <th>Spoc Name</th>
                            <td><?php echo $booking['user_name'] ?></td>
                        </tr>
                        <tr>
                            <th>Spoc Contact Email</th>
                            <td><?php echo $booking['user_email'] ?></td>
                        </tr>

                        <tr>
                            <th>Spoc Contact No</th>
                            <td><?php echo $booking['user_contact'] ?></td>
                        </tr>

                    </table>
                </div>
            </div>
            <?php if ($booking['is_invoice'] == '1') { ?>
                <!-- <div class="box">
            <div class="box-header" data-original-title="">
                <h2 class="box-title"> Billing Details</h2>
            </div> -->
                <div class="box box-warning collapsed-box">
                    <div class="box-header with-border">
                        <h3 class="box-title" style="font-size: 14px; font-weight: bold">	Billing Details</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                        </div>
                    </div>

                    <div class="box-body">
                        <table class="table table-striped">

                            <tr>
                                <th>No Of Days</th>
                                <td><?php echo $booking['days'] ?></td>
                            </tr>
                            <tr>
                                <th>Per Night Price</th>
                                <td><?php echo $booking['bucket_price'] ?></td>
                            </tr>
                            <tr>
                                <th>Room Price</th>
                                <td><?php echo $booking['total_ex_tax'] ?></td>
                            </tr>
                            <tr>
                                <th>Service Tax (@<?php if (strtotime($booking['invoice_created']) < strtotime('2017-07-01')) echo ($booking['service_tax_rate'] + $booking['sbc_rate'] + $booking['kkc_rate']);
                else echo ($booking['room_igst_rate'] + $booking['room_cgst_rate'] + $booking['room_sgst_rate']) ?>%)</th>
                                <td><?php echo $booking['tax_on_room'] ?></td>
                            </tr>
                            <tr <?php if($booking['is_cancelled'] == '1') echo "style='color: red;'" ?>>
                                <th>Cancellation Charge</th>
                                <td><?php echo $booking['cancellation_charge'] ?></td>
                            </tr>
                            <tr <?php if($booking['is_cancelled'] == '1') echo "style='color: red;'" ?>>
                                <th>Tax On Cancellation</th>
                                <td><?php echo $booking['cancellation_fee_igst'] ?></td>
                            </tr>
                            <tr>
                                <th>Management Fee</th>
                                <td><?php echo $booking['taxivaxi_charge'] ?></td>
                            </tr>
                            <tr>
                                <th>Service Tax (On Mgmt. Fee)</th>
                                <td><?php echo $booking['taxivaxi_tax_charge'] ?></td>
                            </tr>
                            <tr>
                                <th>Sub Total</th>
                                <td><?php echo $booking['sub_total'] ?></td>
                            </tr>
                            <tr>
                                <th>Paid By TaxiVaxi</th>
                                <td><?php echo $booking['paid_by_taxivaxi'] ?></td>
                            </tr>
                            <tr>
                                <th>Voucher</th>
                                <td><?php if ($booking['voucher']) { ?><a href="<?php echo $booking['voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?></td>
                            </tr>
                            <tr>
                                <th>Invoice Status</th>
                                <td>
                                    <a href="/businesstaxivaxi/hotel-invoices/<?php echo $booking['invoice_status'] ?>" target="_blank"><?php echo $booking['invoice_status_str']; ?></a>
                                </td>
                            </tr>
                            <?php if ($booking['is_billed'] == '1') { ?>
                                <tr>
                                    <th>Bill ID</th>
                                    <td>
                                        <a href="/taxivaxibooking/viewHotelBill/<?php echo $booking['bill_id']; ?>" target="_blank"><?php echo $booking['bill_reference_no']; ?></a>
                                    </td>
                                </tr>
                            <?php } ?>
                        </table>

                    </div>
                </div>

                <!-- <div class="box-header" data-original-title="">
                        <h2 class="box-title">
                                Vendor Billing Details
                        </h2>
                </div> -->
                <div class="box box-warning collapsed-box">
                    <div class="box-header with-border">
                        <h3 class="box-title" style="font-size: 14px; font-weight: bold">	Vendor Billing Details</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                        </div>
                    </div>

                    <form action="/businesstaxivaxi/hotel/edit-vendor-biilling" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>" />
                        <input type="hidden" name="invoice_id" value="<?php echo $booking['invoice_id']; ?>" />
                        <div class="box-body">
                            <table class="table table-striped table-bordered">
                                <tr style="display: none">
                                    <th>
                                        HSN/SAC Code
                                    </th>
                                    <td>
                                        <input type="hidden" class="form-control" name="sac_code" id="sac_code" placeholder="SAC Code" value="<?php if ($booking['is_assign'] == '1') echo $booking['sac_code']; ?>" required>

                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Vendor Bill No.
                                    </th>
                                    <td>
                                        <input type="text" class="form-control" name="vendor_bill_no" id="vendor_bill_no" placeholder="Vendor Bill No." value="<?php if ($booking['is_assign'] == '1') echo $booking['vendor_bill_no']; ?>">
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Vendor Bill Date
                                    </th>
                                    <td>
                                        <div class="form-group">
                                            <input type="text" class="form-control" name="vendor_bill_date" id="vendor_bill_date" placeholder="Vendor Bill Date" value="<?php
                                            if ($booking['is_assign'] == '1')
                                                echo $booking['vendor_bill_date'];
                                            else
                                                echo date('Y-m-d', strtotime($booking['dep_datetime']));
                                            ?>">
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Vendor's Room Nights
                                    </th>
                                    <td>
                                        <input type="number" step="1" class="form-control" name="vendor_room_nights" id="vendor_room_nights"  value="<?php if ($booking['is_assign'] == '1') echo $booking['vendor_room_nights']; ?>" required>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Vendor's Per Night Price
                                    </th>
                                    <td>
                                        <input type="number" step="0.01" class="form-control" name="vendor_per_night_total_price" id="vendor_per_night_total_price" placeholder="Vendor per night price" value="<?php echo floatval($booking['paid_by_taxivaxi']/$booking['vendor_room_nights']); ?>" required>
                                        
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Paid By TaxiVaxi
                                    </th>
                                    <td>
                                        <input readonly type="number" step="0.01" class="form-control" name="paid_by_taxivaxi" id="paid_by_taxivaxi" placeholder="Non Taxable Amount" value="<?php if ($booking['is_assign'] == '1') echo $booking['paid_by_taxivaxi']; ?>" required>
                                        <input type="hidden" step="0.01" class="form-control" name="vendor_non_taxable_amount" id="vendor_non_taxable_amount" placeholder="Non Taxable Amount" value="<?php if ($booking['is_assign'] == '1') echo $booking['vendor_non_taxable_amount']; ?>" required>
                                    </td>
                                </tr>
                                
                                <tr style="border:solid green">
                                    <th>
                                        Vendor's Per Night Base Price
                                    </th>
                                    <td>
                                       <span id="vendor_per_night_base_price" > <?php echo floatval($vendor_per_night_base_price); ?></span> 
                                    </td>
                                </tr>
                                <tr>
                                    <th>Is Vendor GST Applicable</th>
                                    <td>
                                        <?php echo $booking['is_vendor_gst_applicable'] ? 'Yes' : 'No'; ?>
                                        <?php if ($_SESSION['taxivaxi_user_id'] == '8' || $_SESSION['taxivaxi_user_id'] == '103' || $_SESSION['taxivaxi_user_id'] == '156') { ?>
    					                    
                                            <select id="is_vendor_gst_applicable" name="is_vendor_gst_applicable" class="form-control">
                                                    <option value="1" <?php if($booking['is_vendor_gst_applicable'] == '1') echo 'selected'; ?>>Yes</option>
                                                    <option value="0" <?php if($booking['is_vendor_gst_applicable'] == '0') echo 'selected'; ?>>No</option>
                                            </select>
                                        <?php } else{?>
                                             <input type="hidden" name="is_vendor_gst_applicable" id="is_vendor_gst_applicable" value="<?php echo $booking['is_vendor_gst_applicable']; ?>">
                                        <?php }?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        OTA Voucher
                                    </th>
                                    <td>
                                        <a  href="#" class="btn btn-primary" data-toggle="modal"  data-target="#uploadOtaVoucher" style="padding:2px 4px">Upload </a> <?php if($booking['seller_voucher']) { ?><a href="<?php echo $booking['seller_voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?>
                                    </td>
                                </tr>
                                
                                    <tr>
                                        <th>
                                            GST/Non-GST Bill Voucher
                                        </th>
                                        <td>
                                            <a  href="#" class="btn btn-primary" data-toggle="modal"  data-target="#uploadGstVoucher" style="padding:2px 4px">Upload </a> <?php if($booking['vendor_gst_bill_voucher']) { ?><a href="<?php echo $booking['vendor_gst_bill_voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?>
                                        </td>
                                    </tr>
                                
                                <tr>
                                    <th>
                                        Hotel Voucher
                                    </th>
                                    <td>
                                        <?php if ($booking['hotel_voucher']) { ?><a href="<?php echo $booking['hotel_voucher'] ?>" target="_blank">Click to Open</a><?php } else echo "<strong style='color: red'>Voucher Not Available</strong>"; ?><br><br>
                                        <input class="btn btn-default btn-sm" type="file" name="hotel_voucher" id="hotel_voucher" accept="image/*,.pdf,.doc,.docx">
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        Commission Earned
                                    </th>
                                    <td>
                                        <input class="form-control" id="commission_earned" name="commission_earned" value="<?php echo $booking['commission_earned']; ?>" required>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" style="text-align: center">
                                        <?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['taxivaxi_user_id'] == '156'){?>
                                            <button type="submit" class="btn btn-md btn-primary">
                                                Edit Vendor Billing
                                            </button>
                                        <?php }?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </form>
                </div>
            <?php } ?>
        </div>
        <div class="col-md-3">

            <!-- <div class="box-header" data-original-title="">
                <h2 class="box-title">Passenger Details </h2>
            </div> -->
            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">Passenger Details</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>
                <div style='float: right;margin-right:50px;margin-bottom:20px;'>

                    <a  href="#" id="updatepassengerbtn"  class="btn btn-primary" data-toggle="modal"  data-target="#passengerUpdate" data-user_id="<?php echo $booking['user_id']; ?>"  data-no_of_seats="<?php echo $booking['no_of_seats']; ?>">Edit Passenger </a>

                </div>

                <div class="box-body">
                    <table class="table table-striped table-bordered">

                        <?php foreach ($people as $pupil) { ?>
                            <tr>
                                <th>Employee Id</th>
                                <td><?php echo $pupil['people_cid'] ?></td>
                            </tr>
                            <tr>
                                <th>Name</th>
                                <td><?php echo $pupil['people_name'] ?></td>
                            </tr>
                            <tr>
                                <th>Contact Email</th>
                                <td><?php echo $pupil['people_email'] ?></td>
                            </tr>
                            <tr>
                                <th>Contact No</th>
                                <td><?php echo $pupil['people_contact'] ?></td>
                            </tr>
                            <tr>
                                <th>Age</th>
                                <td><?php echo $pupil['age'] ?></td>
                            </tr>
                            <tr>
                                <th>Gender</th>
                                <td><?php echo $pupil['gender'] ?></td>
                            </tr>
                            <tr>
                                <th>ID Proof Type</th>
                                <td><?php echo $pupil['id_proof_type'] ?></td>
                            </tr>
                            <tr>
                                <th>ID Proof No.</th>
                                <td><?php echo $pupil['id_proof_no'] ?></td>
                            </tr>
                            <tr>
                                    <th> Designation</th>
                                    <td>
                                        <?php echo !empty($pupil['desigantion']) ? $pupil['desigantion'] : 'NA'; ?>
                                    </td>
                            </tr>
                            <tr>
                                <th> Travel Policies</th>
                                <td>
                                    <a href="#" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#check_eligibility" data-people_id="<?php echo $pupil['id']; ?>">Travel Policies </a>
                                </td>
                            </tr>
                            <tr><td colspan="2">&nbsp;</td></tr>
                        <?php } ?>

                    </table>
                </div>
            </div>
        </div>

        <!--/span-->
    </div><!--/row-->

    <div class="row">
        <div class="col-md-6" style="text-align: center">

            <!-- <div class="box-header">
                <h2 class="box-title">TaxiVaxi Comment (Internal)</h2>
            </div> -->
            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">TaxiVaxi Comment (Internal)</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <form method="post" action="/taxivaxi/add-hotel-comment-internal/<?php echo $booking['id']; ?>">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <th>Comment</th>
                                <td style="text-align: left">
                                    <?php echo $booking['taxivaxi_internal_comments']; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Add Comment</th>
                                <td>
                                    <textarea name="taxivaxi_admin_comment" id="taxivaxi_admin_comment" class="form-control"></textarea>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" style="text-align: center">
                                    <button type="submit" class="btn-primary">Add Comment</button>
                                </td>
                            </tr>
                        </table>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-6" style="text-align: center">

            <!-- <div class="box-header">
                <h2 class="box-title" style="color: red">TaxiVaxi Comment (For Corporate Admin)</h2>
            </div> -->
            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">TaxiVaxi Comment (For Corporate Admin)</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>
                <div class="box-body">
                    <form method="post" action="/taxivaxi/add-hotel-comment-external/<?php echo $booking['id']; ?>">
                        <table class="table table-striped table-bordered">
                            <tr>
                                <th>Comment</th>
                                <td style="text-align: left">
                                    <?php echo $booking['taxivaxi_external_comments']; ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Add Comment</th>
                                <td>
                                    <textarea name="taxivaxi_admin_comment" id="taxivaxi_admin_comment" class="form-control"></textarea>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2" style="text-align: center">
                                    <button type="submit" class="btn-primary">Add Comment</button>
                                </td>
                            </tr>
                        </table>
                    </form>
                </div>
            </div>
        </div>


    </div>




    <div class="row">
        <div class="col-12" style="padding-left:15px;padding-right:15px">

            <div class="box">
                <!--       <div class="box-header">
                    <h2 class="box-title">Payment Request</h2>
                  </div> -->
            
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">Payment Request</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>
                <div class="box-body">

                     <form id="payment_request_form_for_required" action="/businesstaxivaxi/hotel/payment/request" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="booking_id" value="<?= $booking['id']; ?>">
                        <input type="hidden" name="booking_refno" value="<?= $booking['reference_no']; ?>">
                        <input type="hidden" name="taxivaxi_user_id" value="<?= $_SESSION['taxivaxi_user_id']; ?>">
                        <input type="hidden" name="taxivaxi_username" value="<?= $_SESSION['taxivaxi_username']; ?>">
                        <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                        <div class="row g-2" style="width:100%">
                        <div class="col-12 col-md-2">
                            <select class="form-control js-basic-single" name="hotel_id" id="hotel_list_ids" style="width:100%">
                                <option value="">Select Hotel</option>
                            </select> 
                        </div>
                        <div class="col-12 col-md-1">
                            <input type="date" class="form-control" name="requested_date_of_payment" placeholder="Date of Payment" required>
                        </div>
                        <div class="col-12 col-md-1">
                            <input type="text" class="form-control" name="requested_amount" placeholder="Amount(Rs)" required>
                        </div>
                        



                        <?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['taxivaxi_user_id'] == '156') { ?>



                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="requested_account_no"
                                    placeholder="Account Number"
                                    value="<?php echo $booking['beneficiary_account_no'] ?>">
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="beneficiary_name"
                                    placeholder="Beneficiary Name"
                                    value="<?php echo $booking['beneficiary_name'] ?>">
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="bank_name"
                                    placeholder="Bank Name"
                                    value="<?php echo $booking['bank_name'] ?>">
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="ifsc_code"
                                    placeholder="IFSC Code"
                                    value="<?php echo $booking['ifsc_code'] ?>">
                            </div>

                        <?php } else { ?>

                                <div class="col-12 col-md-1">
                             <select class="form-control" name="payment_mode" id="payment_mode" required>
            <option value="">-- Select Payment Mode --</option>
            <option value="account">Account No</option>
            <option value="qr">QR</option>
            <option value="both">Both</option>
        </select>
                            </div>

                            

                        

                            <div class="col-12 col-md-1">
                                <select class="form-control"
                                        name="requested_account_no"
                                        id="requested_account_no"
                                        >
                                    <option value="">Account Number</option>
                                </select>
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="beneficiary_name"
                                    placeholder="Beneficiary Name"
                                    value=""
                                    readonly>
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="bank_name"
                                    placeholder="Bank Name"
                                    value=""
                                    readonly>
                            </div>

                            <div class="col-12 col-md-1">
                                <input type="text" class="form-control"
                                    name="ifsc_code"
                                    placeholder="IFSC Code"
                                    value=""
                                    readonly>
                            </div>

                        <?php } ?>

                        
                          <?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['taxivaxi_user_id']=='156') { ?> 
                        
                          <div class="col-12 col-md-1">
                            
                                <input type="url" class="form-control" name="payment_link" id="payment_link"
                                       placeholder="payment link">
                                <small id="payment_link_error" style="color:red; display:none;">
                                    Payment link must start with https://
                                </small>
  

                        </div>
                        <?php } ?>
                        
                              <div class="col-12 col-md-1">
                                <label for="payment_request_proof">Upload Proof</label>
                            
                                <input type="file"
                                       class="btn btn-default btn-sm form-control"
                                       name="payment_request_proof"
                                       id="payment_request_proof"
                                       accept="image/*"
                                       onchange="previewImage(event)">
                            
                                <img id="proof_preview"
                                     src=""
                                     alt="Image Preview"
                                     style="display:none; margin-top:10px; max-width:100%; height:auto; border:1px solid #ccc;">
                            </div>


                              <?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['taxivaxi_user_id'] == '156') { ?>


                      <div class="col-12 col-md-1">
                            <label>UPI Code <?php if($booking['upi_qr_code'] != '') echo "(<a href='".$booking['upi_qr_code']."' target='_blank' download>Download</a>)" ?></label>
                            <?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['taxivaxi_user_id']=='156') { ?> 
                             <input class="btn btn-default btn-sm form-control" type="file" name="upi_qr_code" id="upi_qr_code" accept="image/*">
                                  <?php }else{ ?>
                          
                                                    <?php } ?>

                                                     <input type="hidden" class="form-control" name="upi_qr_code" id="upi_qr_code"
                               value="<?= $booking['upi_qr_code'] ?>" placeholder="UPI QR Code Link">
                        
                                                    <img id="upi_qr_preview"
                             src=""
                             style="display:none; margin-top:10px; max-width:100%; height:auto; border:1px solid #ccc;">
                        </div>


                            <?php } else { ?>

          <div class="col-12 col-md-1" id="tr_upi_qr">
    <label>UPI Code</label>

    <select class="form-control" name="requested_upi_qr" id="requested_upi_qr">
        <option value="">-- Select QR Code --</option>
    </select>

    <img id="upi_qr_code_old"
         style="width:120px; margin-top:10px; display:none; border:1px solid #ccc;">

    <input type="hidden" name="upi_qr_code" id="upi_qr_code">
</div>



                                 <?php } ?>

                      



                        <div class="col-12 col-md-1">
                            <textarea class="form-control" name="request_comment" placeholder="Comments"></textarea>
                        </div>
                      </div>
                      <div class="row" style="text-align:center; margin-top:10px;">
                                <div class="col-12 col-md-1">
                                    <input type="submit" 
                                        class="btn btn-primary" 
                                        value="Submit" 
                                        >
                                </div>
                            
                            </div>

                    </form>
                        </div>
                 

                         
                        <div class="box-body">

                    <div class="col-xs-12 table-responsive no-padding" style="margin:2% 0;">
                        <table class="table table-striped table-bordered datatable" id="requests_table">
                            <thead>
                                <tr style="width:100%; font-size:11px">
                                    <th style="border-color: red;">Hotel Name</th>
                                    <th style="border-color: red;">Req Amt</th>
                                    <th style="border-color: red; width: 100px">Req Acc No</th>
                                    <th style="border-color: red; width: 200px">QR Code</th>
                                       <th style="border-color: red; width: 200px">Payment Link</th>
                                    <th style="border-color: red;">Req DOP</th>
                                    <th style="border-color: red;">Req Person</th>
                                    <th style="border-color: red; width: 100px">Req Comment</th>
                                    <th style="border-color: red;">Requested At</th>
                                    <th style="border-color: red;">Payment Status</th>
                                    <th>Payment Amt</th>
                                    <th>Payment Date</th>
                                    <th>Payment Voucher</th>
                                    <th style="width: 250px">Response Comment</th>
                                    <th>Payment Proof </th>
                                    <th>Responded At</th>

                                    <th>Balance</th>
                                    <th>Update</th>
                                    <th>Reminder/Del</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
<?php $total_paid = floatval(0);
for ($i = 0; $i < $paymentsCount; $i++) {
    $total_paid = $total_paid + floatval($payments[$i]['amount_paid']); ?>
                                    <tr>

                                        <td style="border-color: red;"><?= $payments[$i]['hotel_name'] ?></td>
                                        <td style="border-color: red;"><?= $payments[$i]['requested_amount'] ?></td>
                                        <td style="border-color: red;">
                                            <?= $payments[$i]['requested_account_no'] ?><br>
                                            <?= $payments[$i]['requested_beneficiary_name'] ?><br>
                                            <?= $payments[$i]['requested_bank_name'] ?><br>
                                            <?= $payments[$i]['requested_ifsc_code'] ?>
                                        </td>
                                          </td>
                                                                             <td style="border-color: red;">
    <?php if (!empty($payments[$i]['upi_qr_code'])) { ?>
        <img width="200px" style="cursor:pointer;" 
             src="<?php echo $payments[$i]['upi_qr_code']; ?>" 
             onclick="showQrPopup(this.src)" />
    <?php } else { echo 'NA'; } ?>
</td>
                                     <td style="border:1px solid red; max-width:50px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
    <a href="<?= $payments[$i]['payment_link'] ?>" target="_blank" title="<?= $payments[$i]['payment_link'] ?>">
        <?= $payments[$i]['payment_link'] ?>
    </a>
</td>

                                        <td style="border-color: red;"><?= date('d M Y', strtotime($payments[$i]['requested_date_of_payment'])) ?></td>
                                        <td style="border-color: red;"><?= $payments[$i]['username'] ?></td>
                                        <td style="border-color: red;"><?= $payments[$i]['request_comment'] ?></td>
                                        <td style="border-color: red;"><?= date('d M Y h:i A', strtotime($payments[$i]['requested_at'])) ?></td>
                                        <td style="border-color: red;">
                                            <?php
                                                $rc = $payments[$i]['payment_status'];
                                              
                                                if ($rc == 1 || $rc == 2) {
                                                    echo 'Pending Approval';
                                                } elseif ($rc == 3 || $rc == 4) {
                                                    echo 'Approved Pending Payment';
                                                } elseif ($rc == 5) {
                                                    echo 'Completed';
                                                } else {
                                                    echo '';
                                                }
                                            ?>
                                        </td>
    <?php if ($payments[$i]['responded_at']) { ?>
                                            <td><?= $payments[$i]['amount_paid'] ?></td>
                                            <td><?= date('d M Y', strtotime($payments[$i]['payment_date'])) ?></td>
                                            <td>
                                                <a href="<?= $payments[$i]['voucher']; ?>">Voucher</a>
                                                <a href="#" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#update_voucher" data-payment_voucher_id="<?php echo $payments[$i]['id']; ?>"> Update</a>
                                            </td>
                                            <td>
                                                <ul>
                                                    <?php $comment_count = 0; ?>
                                                    <?php if ($payments[$i]['response_comment']) { ?> <li><?php echo $payments[$i]['response_comment'];
                                            $comment_count = 1; ?></li> <?php } else if ($comment_count == 0) { ?> <textarea class="form-control" id="response_comment_1_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_1_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_2']) { ?> <li><?php echo $payments[$i]['response_comment_2'];
            $comment_count = 2; ?></li> <?php } else if ($comment_count == 1) { ?> <textarea class="form-control" id="response_comment_2_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_2_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_3']) { ?> <li><?php echo $payments[$i]['response_comment_3'];
            $comment_count = 3; ?></li> <?php } else if ($comment_count == 2) { ?> <textarea class="form-control" id="response_comment_3_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_3_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_4']) { ?> <li><?php echo $payments[$i]['response_comment_4'];
            $comment_count = 4; ?></li> <?php } else if ($comment_count == 3) { ?> <textarea class="form-control" id="response_comment_4_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_4_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
                                            <?php if ($payments[$i]['response_comment_5']) { ?> <li><?php echo $payments[$i]['response_comment_5'];
                                    $comment_count = 5; ?></li> <?php } else if ($comment_count == 4) { ?> <textarea class="form-control" id="response_comment_5_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_5_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
                                                </ul>
                                            </td>
                                            <td><?= date('d M Y h:i A', strtotime($payments[$i]['responded_at'])) ?></td>
                                            <td><?php echo number_format(floatval($payments[$i]['requested_amount']) - floatval($payments[$i]['amount_paid']), 2); ?></td>
                                            <td></td>
                                            <td></td>
    <?php } else { ?>
                                    <form method="post" action="/businesstaxivaxi/hotel/payment/process" enctype="multipart/form-data">
                                        <input type="hidden" name="payment_req_id" value="<?= $payments[$i]['id']; ?>">
                                        <input type="hidden" name="booking_id" value="<?= $payments[$i]['booking_id']; ?>">
                                        <input type="hidden" name="paid_by_taxivaxi" value="<?= $booking['paid_by_taxivaxi']; ?>">
                                        <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                                        <td><input style="width: 80px" type="text" name="amount_paid" placeholder="Amount Paid" required/></td>
                                        <td><input style="width: 120px" type="date" name="payment_date" required/></td>
                                        <td><input style="width: 100px" class="btn btn-default btn-sm" type="file" name="voucher" id="imgInp" accept="image/*,.pdf,.doc,.docx"></td>

                                        <td>
                                            <ul>
        <?php $comment_count = 0; ?>
        <?php if ($payments[$i]['response_comment']) { ?> <li><?php echo $payments[$i]['response_comment'];
            $comment_count = 1; ?></li> <?php } else if ($comment_count == 0) { ?> <input type="hidden" name="comment_count" value="1" /> <textarea  name="response_comment" id="response_comment_1_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_1_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_2']) { ?> <li><?php echo $payments[$i]['response_comment_2'];
            $comment_count = 2; ?></li> <?php } else if ($comment_count == 1) { ?> <input type="hidden" name="comment_count" value="2" /> <textarea  name="response_comment" id="response_comment_2_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_2_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_3']) { ?> <li><?php echo $payments[$i]['response_comment_3'];
            $comment_count = 3; ?></li> <?php } else if ($comment_count == 2) { ?> <input type="hidden" name="comment_count" value="3" /> <textarea  name="response_comment" id="response_comment_3_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_3_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_4']) { ?> <li><?php echo $payments[$i]['response_comment_4'];
            $comment_count = 4; ?></li> <?php } else if ($comment_count == 3) { ?> <input type="hidden" name="comment_count" value="4" /> <textarea  name="response_comment" id="response_comment_4_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_4_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
        <?php if ($payments[$i]['response_comment_5']) { ?> <li><?php echo $payments[$i]['response_comment_5'];
            $comment_count = 5; ?></li> <?php } else if ($comment_count == 4) { ?> <input type="hidden" name="comment_count" value="5" /> <textarea  name="response_comment" id="response_comment_5_<?= $payments[$i]['id'] ?>" placeholder="Response Comment"></textarea><button class="comment_btn" id="comment_btn_5_<?= $payments[$i]['id'] ?>">ADD</button> <?php } ?>
                                            </ul>
                                        </td>
                                          <td >
    <?php if (!empty($payments[$i]['payment_request_proof'])) { ?>
        <img width="200px" style="cursor:pointer;"
             src="<?php echo $payments[$i]['payment_request_proof']; ?>"
             onclick="showQrPopup(this.src)" />
    <?php } else { echo 'NA'; } ?>
</td>
                                        <td></td>
                                        <td></td>
                                        <td>
                                          <!-- <input type="submit" class="btn glyphicon glyphicon-ok"> -->
                                            <button type="submit" class="">
                                                <i class="glyphicon glyphicon-ok"></i>
                                            </button>
                                        </td>
                                    </form>
                                    <td>
                                        <div style="float: left">
                                            <div style="display:none" id="reminder_reqid_<?= $payments[$i]['id']; ?>"><?= $payments[$i]['id']; ?></div>
                                            <div style="display:none" id="reminder_reqid_<?= $payments[$i]['id']; ?>_bkid"><?= $payments[$i]['booking_id']; ?></div>
                                            <button id="reminder_btn_<?= $payments[$i]['id']; ?>" class="reminder_btn">
                                                <i class="glyphicon glyphicon-bell"></i>
                                            </button>
                                        </div>

                                        <div style="float:right">
                                            <div style="display:none" id="del_reqid_<?= $payments[$i]['id']; ?>"><?= $payments[$i]['id']; ?></div>
                                            <button id="del_btn_<?= $payments[$i]['id']; ?>" class="del_btn">
                                                <i class="glyphicon glyphicon-trash"></i>
                                            </button>
                                        </div>
                                    </td>
    <?php } ?>
                                <td ><?php if ($_SESSION['is_super_admin'] == '1' || $_SESSION['is_responsible_for_payment'] == '1'){?>
                                
                                <a href="#" class="btn btn-primary btn-xs" data-toggle="modal" data-target="#editPaymentRequestDetails" 
                                        data-id="<?php echo $payments[$i]['id']; ?>" data-agent_id="<?php echo $payments[$i]['request_taxivaxi_user_id']; ?>" data-date_of_payment="<?php echo $payments[$i]['requested_date_of_payment']; ?>"
                                        data-req_amount="<?php echo $payments[$i]['requested_amount']; ?>" data-req_acno="<?php echo $payments[$i]['requested_account_no']; ?>" data-req_comment="<?php echo $payments[$i]['request_comment']; ?>"
                                        data-res_agent="<?php echo $payments[$i]['response_taxivaxi_user_id']; ?>" data-res_comment="<?php echo $payments[$i]['response_comment']; ?>" data-amt_paid="<?php echo $payments[$i]['amount_paid']; ?>" 
                                        data-pay_date="<?php echo $payments[$i]['payment_date']; ?>" data-request_comment="<?php echo $payments[$i]['request_comment']; ?>">
                                        Edit</a>

                                    <a href="#" class="btn btn-xs btn-success" data-toggle="modal" data-target="#showPaymentRequestLogs" data-payment_voucher_id="<?php echo $payments[$i]['id']; ?>"> Show Logs</a>
                                    <?php }?>
                                </td>
                                </tr>
<?php } ?>  
<?php if($booking['is_prepaid_booking'] == 0) { ?>
                            <p style="margin-left:40%; font-size:18px">Balance Remaining: <?php echo "Rs. " . number_format((floatval($booking['paid_by_taxivaxi']) - floatval($total_paid)), 2); ?></p><br>
                            <?php } else { ?>
                                <p style="margin-left:40%; font-size:18px">Balance Remaining: <?php echo "Rs. " . number_format(0, 2); ?></p><br>   
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>


    </div>



    <!-- The Modal -->
    <div class="modal fade" role="dialog" id="passengerUpdate">
        <div class="modal-dialog">
            <div class="modal-content">

                <!-- Modal Header -->
                <div class="modal-header">
                    <h4 class="modal-title-status">Passenger Update</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <form id="passenger_update_form" action="/taxivaxi/edit-hotel-passenger-booking/<?php echo $booking['id']; ?>"  method="post" enctype="multipart/form-data" >

                        <input type="hidden" name="admin_id" id="admin_id" value="<?php echo $booking['admin_id']; ?>" />
                        <input type="hidden" name="spoc_id" id="spoc_id" value="<?php echo $booking['user_id']; ?>" />
                        <input type="hidden" id="emp_id_1" value="<?php if ((int) $booking['no_of_seats'] > 0) echo $booking['People'][0]['id'];
else echo ''; ?>" />
                        <input type="hidden" id="emp_id_2" value="<?php if ((int) $booking['no_of_seats'] > 1) echo $booking['People'][1]['id'];
else echo ''; ?>" />
                        <input type="hidden" id="emp_id_3" value="<?php if ((int) $booking['no_of_seats'] > 2) echo $booking['People'][2]['id'];
else echo ''; ?>" />
                        <table class="table table-striped table-bordered">

                            <tr>
                                <th>No. Of Seats</th>
                                <td>
                                    <select name="no_of_seats" id="no_of_seats" class="form-control js-basic-single">
                                        <option value="<?php echo (int) $booking['no_of_seats']; ?> "><?php echo (int) $booking['no_of_seats']; ?></option>
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                    </select>
                                </td>
                            </tr>
                            <tr id="tr_employee_1">
                                <th>
                                    Employee 1
                                </th>
                                <td>
                                    <table style="width: 100%">
                                        <tr id="tr_old_emp_1">
                                            <td>
                                                <select name="employee_1_id" id="employee_1_id" data-rel="chosen" class="form-control js-basic-single emp" style="width: 98%">
                                                    <option <?php if (((int) $booking['no_of_seats'] > 0) && ($booking['People'][0]['id'])) echo 'value ="' . $booking['People'][0]['id'] . '" selected';
else echo 'value=""'; ?>>
<?php if (((int) $booking['no_of_seats'] > 0) && ($booking['People'][0]['people_cid'])) {
    echo $booking['People'][0]['people_name']; ?> / <?php echo $booking['People'][0]['people_cid'];
} else { ?> --Select Employee-- <?php } ?>
                                                    </option>
                                                </select>
                                            </td>
                                            <td>
                                                <input name="employee_1_id_old" id="employee_1_id_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 0) && $booking['People'][0]['people_cid']) {
    echo $booking['People'][0]['people_cid'];
} ?>"  placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_1_name_old" id="employee_1_name_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 0) && $booking['People'][0]['people_name']) {
    echo $booking['People'][0]['people_name'];
} ?>" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_1_contact_old" id="employee_1_contact_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 0) && $booking['People'][0]['people_contact']) {
    echo $booking['People'][0]['people_contact'];
} ?>" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_1_email_old" id="employee_1_email_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 0) && $booking['People'][0]['people_email']) {
    echo $booking['People'][0]['people_email'];
} ?>" placeholder="Employee Email" />
                                            </td>

                                            <!--<td>
                                                <span id="add_new_1" class="add_new" style="color: blue; cursor: pointer">Add New</a>
                                            </td>-->
                                        </tr>
                                        <tr id="tr_new_emp_1" style="display: none">
                                            <td>
                                                <input name="employee_1_id_new" id="employee_1_id_new" class="form-control" placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_1_name" id="employee_1_name" class="form-control" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_1_contact" id="employee_1_contact" class="form-control" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_1_email" id="employee_1_email" class="form-control" placeholder="Email" />
                                            </td>
                                            <!--<td>
                                                <span id="add_existing_1" class="add_existing" style="color: blue; cursor: pointer">Add Existing</a>
                                            </td>-->
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr id="tr_employee_2" style="display: none">
                                <th>
                                    Employee 2
                                </th>
                                <td>
                                    <table style="width: 100%">
                                        <tr id="tr_old_emp_2">
                                            <td>
                                                <select name="employee_2_id" id="employee_2_id" data-rel="chosen" class="form-control js-basic-single emp" style="width: 98%">
                                                    <option value="<?php if (count($booking['People']) > 1 && $booking['People'][1]['people_cid']) {
    echo $booking['People'][1]['people_cid'];
} ?>">
<?php if (((int) $booking['no_of_seats'] > 1) && ($booking['People'][1]['people_cid'])) {
    echo $booking['People'][1]['people_name']; ?> / <?php echo $booking['People'][1]['people_cid'];
} else { ?> --Select Employee-- <?php } ?>
                                                    </option>
                                                </select>
                                            </td>
                                            <td>
                                                <input name="employee_2_id_old" id="employee_2_id_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 1) && $booking['People'][1]['people_cid']) {
    echo $booking['People'][1]['people_cid'];
} ?>" placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_2_name_old" id="employee_2_name_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 1) && $booking['People'][1]['people_name']) {
    echo $booking['People'][1]['people_name'];
} ?>" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_2_contact_old" id="employee_2_contact_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 1) && $booking['People'][1]['people_contact']) {
    echo $booking['People'][1]['people_contact'];
} ?>" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_2_email_old" id="employee_2_email_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 1) && $booking['People'][1]['people_email']) {
    echo $booking['People'][1]['people_email'];
} ?>" placeholder="Employee Email" />
                                            </td>

                                            <!--<td>
                                                <span id="add_new_2" class="add_new" style="color: blue; cursor: pointer">Add New</a>
                                            </td>-->
                                        </tr>
                                        <tr id="tr_new_emp_2" style="display: none">
                                            <td>
                                                <input name="employee_2_id_new" id="employee_2_id_new" class="form-control" placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_2_name" id="employee_2_name" class="form-control" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_2_contact" id="employee_2_contact" class="form-control" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_2_email" id="employee_2_email" class="form-control" placeholder="Email" />
                                            </td>
                                            <!--<td>
                                                <span id="add_existing_2" class="add_existing" style="color: blue; cursor: pointer">Add Existing</a>
                                            </td>-->
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                            <tr id="tr_employee_3" style="display: none">
                                <th>
                                    Employee 3
                                </th>
                                <td>
                                    <table style="width: 100%">
                                        <tr id="tr_old_emp_3">
                                            <td>
                                                <select name="employee_3_id" id="employee_3_id" data-rel="chosen" class="form-control js-basic-single emp" style="width: 98%">
                                                    <option value="<?php if (count($booking['People']) > 1 && $booking['People'][2]['people_cid']) {
    echo $booking['People'][2]['people_cid'];
} ?>">
<?php if (((int) $booking['no_of_seats'] > 2) && ($booking['People'][2]['people_cid'])) {
    echo $booking['People'][2]['people_name']; ?> / <?php echo $booking['People'][2]['people_cid'];
} else { ?> --Select Employee-- <?php } ?>
                                                    </option>
                                                </select>
                                            </td>
                                            <td>
                                                <input name="employee_3_id_old" id="employee_3_id_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 2) && $booking['People'][2]['people_cid']) {
    echo $booking['People'][2]['people_cid'];
} ?>" placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_3_name_old" id="employee_3_name_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 2) && $booking['People'][2]['people_name']) {
    echo $booking['People'][2]['people_name'];
} ?>" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_3_contact_old" id="employee_3_contact_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 2) && $booking['People'][2]['people_contact']) {
    echo $booking['People'][2]['people_contact'];
} ?>" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_3_email_old" id="employee_3_email_old" class="form-control" value="<?php if (((int) $booking['no_of_seats'] > 2) && $booking['People'][2]['people_email']) {
    echo $booking['People'][2]['people_email'];
} ?>" placeholder="Employee Email" />
                                            </td>

                                            <!--<td>
                                                <span id="add_new_3" class="add_new" style="color: blue; cursor: pointer">Add New</a>
                                            </td>-->
                                        </tr>
                                        <tr id="tr_new_emp_3" style="display: none">
                                            <td>
                                                <input name="employee_3_id_new" id="employee_3_id_new" class="form-control" placeholder="Employee ID" />
                                            </td>
                                            <td>
                                                <input name="employee_3_name" id="employee_3_name" class="form-control" placeholder="Employee Name" />
                                            </td>
                                            <td>
                                                <input name="employee_3_contact" id="employee_3_contact" class="form-control" placeholder="Contact No" />
                                            </td>
                                            <td>
                                                <input name="employee_3_email" id="employee_3_email" class="form-control" placeholder="Email" />
                                            </td>
                                            <!--<td>
                                                <span id="add_existing_3" class="add_existing" style="color: blue; cursor: pointer">Add Existing</a>
                                            </td>-->
                                        </tr>
                                    </table>
                                </td>
                            </tr>

                        </table>
                </div>



                <!-- Modal footer -->
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary" >Save</button>
                </div>
                </form>
            </div>

        </div>
    </div>


    <div class="modal fade" role="dialog" id="editPaymentRequestDetails">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="/taxivaxi/edit-hotel-payment-request"  method="post" enctype="multipart/form-data" >
                    <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                    <input type="hidden" name="paymnet_request_id" id="paymnet_request_id" />

                    <!-- Modal Header -->
                    <div class="modal-header">
                        <h4 class="modal-title-status">Request Payment Details Update</h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">

                        <table class="table table-striped table-bordered">



                            <tr>
                                <th>Request Amount*</th>
                                <td>
                                    <input type="text" name="requested_amount" id="req_amount" class="form-control" placeholder="Request Amount" required> 
                                </td>
                            </tr>

                            <tr>
                                <th>Request Account Number*</th>
                                <td>
              <!--                      <input type="text" name="requested_account_no" id="req_acno" class="form-control" placeholder="Request Account Number">-->
                                    <textarea name="requested_account_no" id="req_acno" class="form-control" rows="5" cols="50" required> </textarea>
                                </td>
                            </tr>

                            <tr>
                                <th>Request Date*</th>
                                <td>
                                    <input type="date" name="requested_date_of_payment" class="form-control" id="date_of_payment" placeholder="Request Date" required> 
                                </td>
                            </tr>

                            <tr>
                                <th>Request By Agent*</th>
                                <td>
                                    <select name="agent_id" id="agent_id" data-rel="chosen" class="form-control js-basic-single" style="width:100%" required>
                                        <option value="">  Select Agent </option>
<?php
$jj = 0;
for ($j = 0; $j < $agentsCount; $j++) {
    $agent = $agentsData['response']['Agents'][$j];
    ?>
                                            <option value="<?php echo $agent['id']; ?>">
    <?php echo $agent['username']; ?>
                                            </option>

<?php } ?>

                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <th>Request Comment*</th>
                                <td>
              <!--                      <input type="text" name="request_comment" class="form-control" id="request_comment" placeholder="Request Comment"> -->
                                    <textarea name="request_comment" id="request_comment" class="form-control" rows="3" cols="50" required> </textarea>
                                </td>
                            </tr>

                            <tr>
                                <th>Payment Amount</th>
                                <td>
                                    <input type="text" name="amount_paid" id="amt_paid" class="form-control" placeholder="Payment Amount"> 
                                </td>
                            </tr>

                            <tr>
                                <th>Payment Date</th>
                                <td>
                                    <input type="date" name="payment_date" id="pay_date" class="form-control" placeholder="Payment Date"> 
                                </td>
                            </tr>

                            <tr>
                                <th>Payment Comment</th>
                                <td>
              <!--                      <input type="text" name="response_comment" id="res_comment" class="form-control" placeholder="Payment Comment"> -->
                                    <textarea name="response_comment" id="res_comment" class="form-control" rows="3" cols="50"> </textarea>
                                </td>
                            </tr>

                            <tr>
                                <th>Balance Amount</th>
                                <td>
                                    <input type="text" name="balance" id="balance" class="form-control" placeholder="Balance Amount"> 
                                </td>
                            </tr>



                        </table>


                    </div>



                    <!-- Modal footer -->
                    <div class="modal-footer">
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" >Save</button>
                    </div>
                </form>
            </div>

        </div>
    </div>
    <!-- TOP ROW  -->





    <div class="row">
        <div class="col-md-12">
            <div class="box box-warning collapsed-box">
                <div class="box-header with-border">
                    <h3 class="box-title" style="font-size: 14px; font-weight: bold">Hotel Booking Assign Details</h3>
                    <div class="box-tools pull-right">
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                        </button>
                        <button type="button" class="btn btn-xs btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                    </div>
                </div>
                <div class="box-body table-responsive no-padding">
                    <table class="table table-striped table-bordered" id="assign-booking-table">
                        <tr>
                            <th>Sr. No.</th>
                            <th>Booking Date</th>
                            <th>Check IN</th>
                            <th>Check OUT</th>
                            <th>Assign Hotel</th>
                            <th>Room Type</th>
                            <th>Ac Room</th>
                            <th>Daily Breakfast</th>
                            <th>PrePaid Booking</th>
                            <th>Portal Used</th>
                            <th>Agent ID</th>
                            <th>TaxiVaxi Commant</th>
                            <th>Vendor A/C No</th>
                            <th>Beneficiary Name</th>
                            <th>Bank Name</th>
                            <th>IFSC Code</th>
                            <th>Nights</th>
                            <th>Taxable Amount</th>
                            <th>Paid To</th>
                            <th>Tax Paid To</th>
                            <th>Commission</th>
                            <th>Total</th>
                        </tr>

                        <tr>
                            <td>1</td>
                            <td><?= $booking['booking_date'] ?></td>
                            <td><?= $booking['arrival_datetime'] ?></td>
                            <td><?= $booking['dep_datetime'] ?></td>
                            <td><?= $booking['assigned_hotel'] ?></td>
                            <td><?= $booking['assigned_room_type'] ?></td>
                            <td><?php
                                if ($booking['is_ac_room'] == 1) {
                                    echo 'Yes';
                                } else {
                                    echo 'No';
                                }
?></td>
                            <td><?php
                                if ($booking['daily_breakfast'] == 1) {
                                    echo "Yes";
                                } else {
                                    echo "No";
                                }
?></td>
                            <td><?php
                                if ($booking['is_prepaid_booking'] == 1) {
                                    echo "Yes";
                                } else {
                                    echo "No";
                                }
?></td>
                            <td><?= $booking['portal_used'] ?></td>
                            <td><?= $booking['agent_id'] ?></td>
                            <td><?= $booking['taxivaxi_comment'] ?></td>
                            <td><?= $booking['beneficiary_account_no'] ?></td>
                            <td><?= $booking['beneficiary_name'] ?></td>
                            <td><?= $booking['bank_name'] ?></td>
                            <td><?= $booking['ifsc_code'] ?></td>
                            <td><?= $booking['vendor_room_nights'] ?></td>
                            <td><?= $booking['vendor_taxable_amount'] ?></td>
                            <td><?= $booking['vendor_amount_paid_to'] ?></td>
                            <td><?= $booking['vendor_tax_paid_to'] ?></td>
                            <td><?= $booking['commission_earned'] ?></td>
                            <td><?= $booking['total'] ?></td>
                        </tr>


<?php
for ($i = 0; $i < $assignsCount; $i++) {
    $hotel_id_names[] = $assigns[$i]['hotel_id'] . '-' . $assigns[$i]['assigned_hotel'];
    ?>
                            <tr>
                                <td><?= $i + 2 ?></td>
                                <td><?= $assigns[$i]['booking_date'] ?></td>
                                <td><?= $assigns[$i]['arrival_datetime'] ?></td>
                                <td><?= $assigns[$i]['dep_datetime'] ?></td>
                                <td><?= $assigns[$i]['assigned_hotel'] ?></td>
                                <td><?= $assigns[$i]['assigned_room_type'] ?></td>
                                <td><?php
    if ($assigns[$i]['is_ac_room'] == 1) {
        echo 'Yes';
    } else {
        echo 'No';
    }
    ?></td>
                                <td><?php
    if ($assigns[$i]['daily_breakfast'] == 1) {
        echo "Yes";
    } else {
        echo "No";
    }
    ?></td>
                                <td><?php
    if ($assigns[$i]['is_prepaid_booking'] == 1) {
        echo "Yes";
    } else {
        echo "No";
    }
    ?></td>
                                <td><?= $assigns[$i]['portal_used'] ?></td>
                                <td><?= $assigns[$i]['agent_id'] ?></td>
                                <td><?= $assigns[$i]['taxivaxi_comment'] ?></td>
                                <td><?= $assigns[$i]['beneficiary_account_no'] ?></td>
                                <td><?= $assigns[$i]['beneficiary_name'] ?></td>
                                <td><?= $assigns[$i]['bank_name'] ?></td>
                                <td><?= $assigns[$i]['ifsc_code'] ?></td>
                                <td><?= $assigns[$i]['vendor_room_nights'] ?></td>
                                <td><?= $assigns[$i]['vendor_taxable_amount'] ?></td>
                                <td><?= $assigns[$i]['vendor_amount_paid_to'] ?></td>
                                <td><?= $assigns[$i]['vendor_tax_paid_to'] ?></td>
                                <td><?= $assigns[$i]['commission_earned'] ?></td>
                                <td><?= $assigns[$i]['total'] ?></td>

                            </tr>
<?php }
?>


                    </table>

                </div>
            </div>
        </div>
    </div>
    
     <div id="cancelReasonModal" class="modal fade" tabindex="-1" role="dialog" aria-labelledby="reasonModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document" style="width:800px">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reasonModalLabel" style="font-size:15px;font-weight:bold"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="cancelReasonForm" action="/taxivaxihotelbooking/reject/" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="booking_id" id="booking_id">    
                    <input type="hidden" name="redirect_u" value="<?php echo $_SERVER['REQUEST_URI'] ?>">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="reason_cancel">Reason for Cancellation</label>
                                <textarea required class="form-control" id="reason_cancel" name="reason_cancel" rows="3" style="width:372px;height:33px"></textarea>
                            </div>
                        </div>
                        <div class="col-md-6 noCancelDiv" style="display:none">
                            <div class="form-group">
                                <label for="reason_cancel">Room Price</label>
                                <input type="number" class="form-control" name="ticket_price" id="ticket_price" placeholder="Ticket Price" value="<?php echo $this->ticket_price ?>" step="0.01" readonly>
                            </div>
                        </div>
                    </div>
                    <div class="noCancelDiv" style="display:none">
                    <div class="row">
                    <div class="col-md-6">
                            <div class="form-group">
                                <label for="reason_cancel">Cancellation Request Proof</label>
                                <input class="btn btn-default" id="cancel_request_proof" name="image" type="file" style="width:100%" >               
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="reason_cancel">Cancellation Charge</label>
                                <input type="number" class="form-control" name="cancellation_charge" id="cancellation_charge" placeholder="Cancellation Charge" value="" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                    <div class="col-md-6">  
                            <div class="form-group">
                                <label for="reason_cancel">Cancellation paid by Taxivaxi</label>
                                <input type="number" class="form-control" name="cancellation_paid_by_taxivaxi" id="cancellation_paid_by_taxivaxi" placeholder="Cancellation paid by Taxivaxi" step="0.01" required value="">
                            </div> 
                        </div>
                    <div class="col-md-6">
                            <div class="form-group">
                                <label for="reason_cancel">Service Tax</label>
                                <input type="hidden" name="tax_rate" id="tax_rate" value="18">          
                                    <input type="number" class="form-control" name="tax" id="tax" placeholder="Service Tax" value="" step="0.01" required readonly>
                            </div>
                        </div>
                                            
                    </div>

                    <div class="row">
                    <div class="col-md-6">  
                            <div class="form-group">
                                <label for="reason_cancel">Service Tax (Mgmt. Fee)</label>
                                <input type="hidden" name="taxivaxi_tax_rate" id="taxivaxi_tax_rate" value="18">                          
                            <input type="number" class="form-control" name="taxivaxi_tax_charge" id="taxivaxi_tax_charge" placeholder="Service Tax (Mgmt. Fee)" step="0.01" required readonly value="">
                            </div>
                        </div>
                    <div class="col-md-6">   
                            <div class="form-group">
                                <label for="reason_cancel">Management Fee</label>
                                <input type="number" class="form-control" name="taxivaxi_charge" id="taxivaxi_charge" placeholder="Management Fee" value="" step="0.01" required readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                    <div class="col-md-6">   
                            <div class="form-group">
                                <label for="reason_cancel">Sub Total</label>
                                <input type="number" class="form-control" name="sub_total" id="sub_total" placeholder="Sub Total" step="0.01" required readonly value="">
                            </div>
                        </div>
                        <div class="col-md-6">  
                            <div class="form-group">
                                <label for="reason_cancel">Is Billable</label>
                                <input type="hidden" name="is_billable" value="1">
                                    <input type="checkbox" style="width:20px;cursor:pointer" class="form-control" name="is_billable" id="is_billable" 
                                        placeholder="Sub Total" step="0.01" required readonly value="1"> 
                            </div>
                        </div>
                    </div>
                    </div>
                    <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Submit</button>
                        </div>
                </form>
            </div>
           
        </div>
    </div>
</div>
    <!-- END TOP ROW -->
 <div id="qrPopup" onclick="closeQrPopup()" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;
    background:rgba(0,0,0,0.7);z-index:9999;justify-content:center;align-items:center;cursor:pointer;">


    <span onclick="closeQrPopup(); event.stopPropagation();" 
          style="position:absolute;top:20px;right:30px;font-size:30px;color:white;cursor:pointer;">
          &times;
    </span>


    <img id="qrPopupImg" src="" 
         style="max-width:90%;max-height:80%;transition: transform 0.3s ease; cursor:default;" 
         onclick="event.stopPropagation();" />
</div>


</section>

<script>
    $(document).ready(function () {
        $(".js-basic-single").select2();

    $('#passengerUpdate').on('shown.bs.modal', function () {
        $('.js-basic-single').select2({
            dropdownParent: $('#passengerUpdate')
        });
    });


        
        var at = '<?php echo $_SESSION["access_token_business_taxivaxi"]?>' ;
    
    $("#company_id").change(function()
	{
		var admin_id = $('#company_id').val();
// 		alert(admin_id);
		if(admin_id)
		{
		    $('#user_id').find('option').remove();
		    $('#billing_entity').find('option').remove();
		    
		    getSpocs(at,admin_id,'Taxivaxi');
			getBillingEntities(at, admin_id);
		}
	});
	
	var getSpocs = (function(at, admin_id,user_type)
				{
					//alert("ajax call");
					jQuery.ajax(
						{
							url:  '<?php echo API_BASE_URL; ?>' +  'getAllSpocs',
							type: 'post',
							data:
							{
								access_token: at,
								admin_id : admin_id,
								user : user_type,
								only_active: 'yes'
							},
							dataType: 'json',
							success: function (data)
							{
								if(data.success == '0')
								{
									$('#user_id')
									.find('option')
									.remove();
									alert('No SPOC found');
								}
								else
								{
									//alert("success");
									$('#user_id')
									.find('option')
									.remove();

									var spocs = data.response.Employees;
									var len = spocs.length;
									//alert(len);

									$('#user_id')
									.append($("<option></option>")
										.attr("value","")
										.text("--Select SPOC--"));

									if(len>0)
									{
										for(var i=0; i<len; i++)
										{
											$('#user_id')
											.append($("<option></option>")
												.attr("value",spocs[i]['id'])
												.text(spocs[i]['user_name']));
										}
									}

									/*$('#spoc_id').selectmenu();
									$('#spoc_id').selectmenu('refresh', false);*/
									/*console.log(data.response.TaxiModels[0]);*/
								}
							},
							error: function(data)
							{
							}
						});
				});
			
			var getBillingEntities = (function(at, admin_id)
				{
					//alert("ajax call");
					jQuery.ajax(
						{
							url: '<?php echo API_BASE_URL; ?>' + 'getAllBillingEntities',
							type: 'post',
							data:
							{
								access_token: at,
								admin_id : admin_id
							},
							dataType: 'json',
							success: function (data)
							{
								if(data.success == '0')
								{
									$('#billing_entity')
									.find('option')
									.remove();

									alert('No Billing Entity found. Please add one.');
								}
								else
								{
									//alert("success");
									$('#billing_entity')
									.find('option')
									.remove();

									var entities = data.response.BillingEntities;
									var len = entities.length;
									//alert(len);

									$('#billing_entity')
									.append($("<option></option>")
										.attr("value","")
										.text("--Select Entity--"));


									if(len>0)
									{
										for(var i=0; i<len; i++)
										{
											$('#billing_entity')
											.append($("<option></option>")
												.attr("value",entities[i]['entity_name'])
												.text(entities[i]['entity_name']));
										}
									}

								}
							},
							error: function(data)
							{
							}
						});
				});

        var myVariable = <?php echo(json_encode($hotel_id_names)); ?>;
        //alert(JSON.stringify(myVariable));
        for (var i = 0; i < myVariable.length; i++) {
            var counter = myVariable[i];
            var str_array = counter.split('-');
            var option = document.createElement("option");
            option.text = str_array[1];
            option.value = str_array[0];
            var select = document.getElementById("hotel_list_ids");
            select.appendChild(option);
        }


        $('#vendor_bill_date').daterangepicker({
            "singleDatePicker": true,
            "timePicker": false,
            "defaultDate": new Date(),
            locale: {
                format: 'YYYY-MM-DD'
            }
        });

        $('#dep_datetime,#arr_datetime').daterangepicker(
                {
                    "singleDatePicker": true,
                    "timePicker": true,
                    "timePicker24Hour": true,
                    "defaultDate": new Date(),
                    locale:
                            {
                                format: 'YYYY-MM-DD HH:mm'
                            },
                    /*"minDate": new Date()*/
                });

        $('#vendor_igst').change(function ()
        {
            $('#vendor_cgst').val(0);
            $('#vendor_sgst').val(0);
        });
        $('#vendor_cgst').change(function ()
        {
            var cgst = $(this).val();
            $('#vendor_igst').val(0);
            $('#vendor_sgst').val(cgst);
        });

        $('#city_id').change(function ()
        {
            var sel = document.getElementById('city_id');
            var opt = sel.options[sel.selectedIndex];
            $('#city').val(opt.text);
        });

        $('#requests_table').on('click', '.comment_btn', function () {
            var comment_count = $(this).attr('id').split("_")[2];
            var payment_req_id = $(this).attr('id').split("_")[3];

            var response_comment_id = "#response_comment_" + comment_count + "_" + payment_req_id;

            if ($(response_comment_id).val()) {
                jQuery.ajax({
                    url: '<?php echo API_HOTEL_URL ?>' + 'addResponseCommentPaymentRequest',
                    type: 'post',
                    data: {
                        access_token: '<?= $_SESSION["access_token_business_taxivaxi"] ?>',
                        payment_req_id: payment_req_id,
                        response_comment: $(response_comment_id).val(),
                        comment_count: comment_count
                    },
                    dataType: 'json',
                    success: function (data) {
                        if (data.success == '0')
                        {
                            alert('Error Adding Comment');
                        } else
                        {
                            alert('Comment Added Successfully!!');
                            location.reload(true);
                        }
                    },
                    error: function (data)
                    {
                    }
                });
            } else {
                alert('Comment cannot be empty!!');
            }

        });

        $('#requests_table').on('click', '.reminder_btn', function () {
            var id = $(this).attr('id').split("_").pop();
            var req_id = "#reminder_reqid_" + id;

            var bkid_id = "#reminder_reqid_" + id + "_bkid";

            jQuery.ajax({
                url: '<?php echo API_HOTEL_URL ?>' + 'reminderPaymentRequest',
                type: 'post',
                data: {
                    access_token: '<?= $_SESSION["access_token_business_taxivaxi"] ?>',
                    payment_req_id: $(req_id).text(),
                    booking_id: $(bkid_id).text()
                },
                dataType: 'json',
                success: function (data) {
                    if (data.success == '0')
                    {
                        alert('Error Sending Reminder');
                    } else
                    {
                        alert('Reminder Sent successfully!!');
                    }
                },
                error: function (data)
                {
                }
            });

        });

        $('#requests_table').on('click', '.del_btn', function () {
            var id = $(this).attr('id').split("_").pop();
            var req_id = "#del_reqid_" + id;

            var conf = confirm("Are you sure you want to delete this request ?");

            if (conf) {
                jQuery.ajax({
                    url: '<?php echo API_HOTEL_URL ?>' + 'deletePaymentRequest',
                    type: 'post',
                    data: {
                        access_token: '<?= $_SESSION["access_token_business_taxivaxi"] ?>',
                        payment_req_id: $(req_id).text()
                    },
                    dataType: 'json',
                    success: function (data) {
                     
                        if (data.success == '0')
                        {
                            alert('Error Deleting Request');
                        } else
                        {
                            alert('Request Deleted Successfully!!');
                            location.reload(true);
                        }
                    },
                    error: function (data)
                    {
                    }
                });
            }

        });

    });

    $(function ()
    {
        $(".js-basic-single").select2();




        //var auto1 = new google.maps.places.Autocomplete(from_city, options);
        //var auto2 = new google.maps.places.Autocomplete(to_city, options);
        var at = '<?php echo $_SESSION["access_token_business_taxivaxi"] ?>';

        $(".emp").change(function () {
            var tid = $(this).attr('id');
            var res = tid.split('_');
            var i = res[1];
            var people_id = parseInt($(this).val());
            //alert(people_id);
            if (people_id)
            {
                jQuery.ajax({
                    url: '/api/viewPeopleProfile',
                    type: 'post',
                    data: {
                        people_id: people_id
                    },
                    dataType: 'json',
                    success: function (data) {
                        var employee_contact_id = "employee_" + i + "_contact_old".toString();
                        $('#' + employee_contact_id).val(data.response.people_contact);
                        var employee_cid_id = "employee_" + i + "_id_old".toString();
                        $('#' + employee_cid_id).val(data.response.people_cid);
                        var employee_email_id = "employee_" + i + "_email_old".toString();
                        $('#' + employee_email_id).val(data.response.people_email);
                        var employee_name_id = "employee_" + i + "_name_old".toString();
                        $('#' + employee_name_id).val(data.response.people_name);

                    },
                    error: function (data)
                    {
                    }
                });
            }
        });




        $('.add_new').click(function ()
        {
            //On click of "Add New", show name and contact form for employee
            var id = this.id;
            var id_arr = id.split('_');
            var i = id_arr[2];

            $('#tr_new_emp_' + i.toString()).css('display', 'table-row');
            $('#tr_old_emp_' + i.toString()).css('display', 'none');

            $('#employee_' + i.toString() + '_id').val("");
            $('#employee_' + i.toString() + '_id').attr('required', false);
            $('#employee_' + i.toString() + '_name').attr('required', true);
            $('#employee_' + i.toString() + '_contact').attr('required', true);
        });

        $('.add_existing').click(function ()
        {
            //On click of "Add Existing", show dropdown
            var id = this.id;
            var id_arr = id.split('_');
            var i = id_arr[2];

            $('#tr_new_emp_' + i.toString()).css('display', 'none');
            $('#tr_old_emp_' + i.toString()).css('display', 'table-row');

            $('#employee_' + i.toString() + '_id').attr('required', true);
            $('#employee_' + i.toString() + '_name').attr('required', false);
            $('#employee_' + i.toString() + '_contact').attr('required', false);
        });

        $("#no_of_seats").change(function ()
        {
            var count = $("#no_of_seats").val();

            for (i = 1; i <= count; i++)
            {
                //alert(i);
                $('#tr_employee_' + i).css("display", "table-row");
                $('#employee_' + i + '_id').attr('required', true);
            }

            var j = parseInt(count) + 1;
            for (j = j; j <= 6; j++)
            {
                $('#tr_employee_' + j).css("display", "none");
                $('#employee_' + j + '_id').attr('required', false);
            }
        });



        $('#passengerUpdate').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var spoc_id = button.data('user_id');
            var count = button.data('no_of_seats');
            var admin_id = button.data('admin_id');
            var group_id = button.data('group_id');
            var subgroup_id = button.data('subgroup_id');

            for (i = 1; i <= count; i++)
            {
                //alert(i);
                $('#tr_employee_' + i).css("display", "table-row");
                $('#employee_' + i + '_id').attr('required', true);
            }
            if (spoc_id)
            {
                getEmployees(at, spoc_id, 'Taxivaxi');
            }
        });
        var getEmployees = (function (at, spoc_id, user_type)
        {
            //alert("ajax call");
            jQuery.ajax(
                    {
                        url: '<?php echo API_BASE_URL; ?>' + 'employeeBySpoc',
                        type: 'post',
                        data:
                                {
                                    access_token: at,
                                    spoc_id: spoc_id,
                                    user: user_type,

                                },
                        dataType: 'json',
                        success: function (data)
                        {
                            if (data.success == '0')
                            {
                                $('#employee_1_id').find('option').remove();
                                $('#employee_2_id').find('option').remove();
                                $('#employee_3_id').find('option').remove();
                                alert('No Employee found');
                            } else
                            {
                                //alert("success");
                                $('#employee_1_id').find('option').remove();
                                $('#employee_2_id').find('option').remove();
                                $('#employee_3_id').find('option').remove();

                                var employees = data.response.People;
                                var spoc = data.response.Spoc;
                                var admin_id = spoc['admin_id'];

                                $('#subgroup_id').val(spoc['subgroup_id']);
                                $('#group_id').val(spoc['group_id']);
                                var len = employees.length;
                                //alert(admin_id);


                                if (len > 0)
                                {
                                    var emp_id_1 = $("#emp_id_1").val();
                                    var emp_id_2 = $("#emp_id_2").val();
                                    var emp_id_3 = $("#emp_id_3").val();

                                    for (var i = 0; i < len; i++)
                                    {
                                        var supporting_info = employees[i]['people_cid'];
                                        var employee_id = employees[i]['id'];

                                        if (employee_id == emp_id_1)
                                        {
                                            $('#employee_1_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .attr("selected", true)
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        } else
                                        {
                                            $('#employee_1_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        }

                                        if (employee_id == emp_id_2)
                                        {
                                            $('#employee_2_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .attr("selected", true)
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        } else
                                        {
                                            $('#employee_2_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        }
                                        if (employee_id == emp_id_3)
                                        {
                                            $('#employee_3_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .attr("selected", true)
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        } else
                                        {
                                            $('#employee_3_id')
                                                    .append($("<option></option>")
                                                            .attr("value", employees[i]['id'])
                                                            .text(employees[i]['people_name'] + " / " + supporting_info));
                                        }
                                    }
                                }
                            }
                        },
                        error: function (data)
                        {

                        }
                    });
        });


        $('#editPaymentRequestDetails').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id');
            var agent_id = button.data('agent_id');
            var date_of_payment = button.data('date_of_payment');
            var req_amount = button.data('req_amount');
            var req_comment = button.data('req_comment');
            var res_agent = button.data('res_agent');
            var res_comment = button.data('res_comment');
            var pay_date = button.data('pay_date');
            var req_acno = button.data('req_acno');
            var amt_paid = button.data('amt_paid');
            var request_comment = button.data('request_comment');
            //alert(id);
            $('#paymnet_request_id').val(id);
            $('#agent_id').val(agent_id).trigger('change');
            $('#date_of_payment').val(date_of_payment);
            $('#req_amount').val(req_amount);
            $('#req_acno').val(req_acno);
            $('#req_comment').val(req_comment);
            $('#res_agent').val(res_agent);
            $('#res_comment').val(res_comment);
            $('#amt_paid').val(amt_paid);
            $('#pay_date').val(pay_date);
            $('#balance').val(req_amount - amt_paid);
            $('#request_comment').val(request_comment);
        });


        $('#update_voucher').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var operator_id = button.data('payment_voucher_id'); // Extract info from data-* attributes
            var modal = $(this);
            modal.find('#payment_voucher_id').val(operator_id);
        });
        
        
        
        
        
        $('#check_eligibility').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var people_id = button.data('people_id'); // Extract info from data-* attributes
            var modal = $(this);
            
            

            jQuery.ajax({
                url: '/api/hotels/getTravelPolicyByPeople',
                type: 'post',
                data: {
                    people_id: people_id
                },
                dataType: 'json',
                success: function (data) {
                    $('#eligibility_table tbody').empty();
                    // console.log(data);
                    if (data.success == '0') {
                        $('#eligibility_table').append("<tr><td colspan='5'>No eligibility details available.</td></tr>");
                    } else {
                        // Populate the table with fetched eligibility data
                        var eligibilities = data.result;
                        var tableContent = '';  // Initialize an empty string to hold all rows
                
                        eligibilities.forEach(function(eligibility) {
                            
                            let hotel_eligibility_tier = (eligibility.hotel_eligibility_tier === null || eligibility.hotel_eligibility_tier === '') ? 'NA' : eligibility.hotel_eligibility_tier;
                            let hotel_city_names = (eligibility.hotel_city_names === null || eligibility.hotel_city_names === '') ? 'NA' : eligibility.hotel_city_names;
                            let hotel_categories = (eligibility.hotel_categories === null || eligibility.hotel_categories === '') ? 'NA' : eligibility.hotel_categories;
                            let hotel_eligibility_meal = (eligibility.hotel_eligibility_meal === null || eligibility.hotel_eligibility_meal === 'No Limit') ? 'NA' : eligibility.hotel_eligibility_meal;
                            let hotel_budget = (eligibility.hotel_budget === null || eligibility.hotel_budget === '') ? 'No Limit' : eligibility.hotel_budget;
                            
                            tableContent += `
                                <tr>
                                    <td>${hotel_eligibility_tier}</td>
                                    <td>${hotel_city_names}</td>
                                    <td>${hotel_categories}</td>
                                    <td>${hotel_eligibility_meal}</td>
                                    <td>${hotel_budget}</td>
                                </tr>
                            `;
                        });
                
                        // Append all the rows to the table at once
                        $('#eligibility_table tbody').append(tableContent);
                    }
                },
                error: function (data)
                {
                    alert("No Logs found!!!");
                }
            });

        });

        $('#showPaymentRequestLogs').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var payment_voucher_id = button.data('payment_voucher_id'); // Extract info from data-* attributes
            var modal = $(this);

            jQuery.ajax({
                url: '/api/hotels/getVendorPaymentRequestActionLogs',
                type: 'post',
                data: {
                    access_token: at,
                    payment_voucher_id: payment_voucher_id
                },
                dataType: 'json',
                success: function (data) {
                    //console.log(data);
                    if (data.success == '0')
                    {
                        //alert('No such Tagging Date found. Please add');
                        $("#service_date_row").empty();
                    } else
                    {
                        //console.log(data.response);
                        var Dates = data.response.Logs;
                        var i;
                        $("#service_date_row").empty();
                        //console.log(Dates);
                        for (i = 0; i < Dates.length; i++) {
                            $("#service_date_row").append("<tr><td>" + (i + 1) + "</td><td>" + Dates[i].action + "</td><td>" + Dates[i].action_date + "</td><td>" + Dates[i].action_comment + "</td><td>" + Dates[i].employee_name + "</td></tr>");
                        }
                    }
                },
                error: function (data)
                {
                    alert("No Logs found!!!");
                }
            });



        });
    });
</script>

<script>
    $(document).ready(function() {
        $('.share_payment_details').click(function() {
            if (confirm("Are you sure you want to share payment details to hotel?")) {
                
                var totalAmount = $('input[name="total_amount_paid"]').val();
                var lastPaymentDate = $('input[name="last_payment_date"]').val();
                var booking_id = $('input[name="booking_id"]').val();
    
                $.ajax({
                    url: '/api/hotels/sharePaymentDetails',  
                    type: 'POST',
                    data: {
                        total_amount_paid: totalAmount,
                        booking_id: booking_id,
                        last_payment_date: lastPaymentDate
                    },
                    success: function(response) {
                        console.log(response);
                        alert(response.response.message);
                        // Optionally handle response
                        // console.log(response.response.message);
                    },
                    error: function(xhr, status, error) {
                        alert("An error occurred while sharing payment details.");
                        console.error(error);
                    }
                });
            }
        });
    });
    
    
    
</script>

<script>
    // Function to handle the confirmation prompt
    function confirmPayment() {
        // Ask the user for confirmation
        var confirmation = confirm("Are you sure you want to send the payment confirmation to the user?");
        
        // If the user clicks "OK", submit the form
        if (confirmation) {
            document.getElementById("paymentConfirmationForm").submit();
        }
        // Otherwise, do nothing
    }
</script>

<script>
    $(document).ready(function () {
        $('#voucherUpdateForm').on('submit', function (e) {
            e.preventDefault(); // prevent default form submission

            $.ajax({
                url: '/api/hotels/updateVoucherNumber', // Change this to your API endpoint
                type: 'POST',
                data: $(this).serialize(),
                success: function (response) {
                     // If the server returns a JSON string, parse it
                    let data = typeof response === "string" ? JSON.parse(response) : response;
                
                    if (data.success === "1") {
                        alert(data.message || 'Voucher number updated successfully!');
                        location.reload(); // Reload the page
                    } else {
                        alert(data.error || 'Failed to update voucher. Please try again.');
                    }
                    location.reload(); // reload the page
                },
                error: function () {
                    alert('Failed to update voucher. Please try again.');
                }
            });
        });
    });
</script>

<script>
document.getElementById('payment_link').addEventListener('change', function () {
    const value = this.value.trim();
    const errorEl = document.getElementById('payment_link_error');

    if (value !== "" && !value.startsWith("https://")) {
        errorEl.style.display = "block";
        this.value = ""; // clear invalid value (optional)
    } else {
        errorEl.style.display = "none";
    }
});
</script>

<script>
$(document).ready(function() {
    $("#payment_request_form_for_required").on("submit", function(e) {

        let paymentLink = $.trim($("#payment_link").val());
        let accountNo = $.trim(
    $("input[name='requested_account_no']").length
        ? $("input[name='requested_account_no']").val()
        : $("select[name='requested_account_no']").val()
);

        let upiQr =
            ($("#upi_qr_code")[0]?.files?.length > 0) ||
            ($("label a[href]").length > 0)
            ? "1" : "";

        console.log("Payment Link:", paymentLink);
        console.log("Account No:", accountNo);
        console.log("UPI QR (value):", upiQr);

        if (paymentLink !== "" && !paymentLink.startsWith("https://")) {
            e.preventDefault();
            $("#payment_link_error").show();
            return false;
        } else {
            $("#payment_link_error").hide();
        }

        if (paymentLink === "" && accountNo === "" && upiQr === "") {
            e.preventDefault();
            alert("Please provide at least one value: Payment Link, UPI QR Code, or Account Number.");
            return false;
        }
    });
});
</script>

<script>
function showQrPopup(src) {
    const popup = document.getElementById("qrPopup");
    const img = document.getElementById("qrPopupImg");

    img.src = src;
    popup.style.display = "flex";

    // trigger zoom effect
    img.style.transform = "scale(0.8)";
    setTimeout(() => {
        img.style.transform = "scale(1)";
    }, 10);
}

// Close popup when clicking anywhere on overlay
function closeQrPopup() {
    document.getElementById("qrPopup").style.display = "none";
}
</script>
<script>
    $('#vendor_per_night_total_price,#vendor_room_nights,#is_vendor_gst_applicable').on('change', function () {
            //$('#submitBtn').attr('disabled', 'disabled');
            var per_day_room_price = $('#vendor_per_night_total_price').val();
            var vendor_room_nights = $('#vendor_room_nights').val();
            var total_room_price = per_day_room_price * vendor_room_nights;
            $('#vendor_non_taxable_amount').val(total_room_price);
            $('#paid_by_taxivaxi').val(total_room_price);
            
            var dep_datetime = "<?php echo $booking['dep_datetime']; ?>"; // e.g. 2025-09-21
            var depDate = new Date(dep_datetime); 
            var compareDate = new Date("2025-09-22"); 
            var vendor_per_night_base_price = 0;
             var is_vendor_gst_applicable = $('#is_vendor_gst_applicable').val();
          
            if(is_vendor_gst_applicable ==1){
                if(depDate >= compareDate){
                    if(per_day_room_price > 7875) {
                        vendor_per_night_base_price = (per_day_room_price / 1.18).toFixed(2);
                    }else{
                        vendor_per_night_base_price = (per_day_room_price / 1.05).toFixed(2);
                    }
                }else{
                    if(per_day_room_price > 8400) {
                        vendor_per_night_base_price = (per_day_room_price / 1.18).toFixed(2);
                    }else{
                        vendor_per_night_base_price = (per_day_room_price / 1.12).toFixed(2);
                    }
                }
            }else{
                vendor_per_night_base_price=per_day_room_price;
            }

            $('#vendor_per_night_base_price').text(vendor_per_night_base_price);
            
            //$('#submitBtn').removeAttr('disabled');
        });
</script>

<script>

    $('#cancelReasonModal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget); 
        var booking_id = button.data('booking_id'); 
        var ref_no= button.data('ref_no'); 
        $('#booking_id').val(booking_id);
        $('#reasonModalLabel').text('Cancel Hotel Booking - ' + ref_no);

        var actionUrl='/taxivaxihotelbooking/reject/'+booking_id;
        $('#cancelReasonForm').attr('action',actionUrl);

        $.ajax({
            type: "POST",
            url: "<?php echo API_HOTEL_URL ?>"+'viewHotelBooking',
            data: {
                access_token:'<?php echo $_SESSION["access_token_business_taxivaxi"] ; ?>',
                booking_id:booking_id
            },
            dataType: "JSON",
            success: function (data) {
                 $('#cancellation_charge').val('');
                 $('#reason_cancel').val('');
                 
                var result=data.response.BookingDetail;
                
                if(data.response.BookingDetail.is_assign != '1') {
                    $('#reason_cancel').css({'height':'100px','width':'500px'});
                    $('.noCancelDiv').hide();
                }else{
                    $('#reason_cancel').css({'height':'33px','width':'372px'});
                    $('.noCancelDiv').show();
                }

                if(data.response.BookingDetail.is_cancelled == '1') {
                $('#reason_cancel').val(data.response.BookingDetail.taxivaxi_reject_reason);
                $('#cancellation_charge').val(parseFloat(result.cancellation_charge).toFixed(2));
                }
                
                var ticket_price = parseFloat(result.total_ex_tax).toFixed(2);
                $('#ticket_price').val(ticket_price);
                $('#tax').val(parseFloat(result.service_tax).toFixed(2));
                $('#taxivaxi_charge').val(parseFloat(result.taxivaxi_charge).toFixed(2));
                $('#taxivaxi_tax_charge').val(parseFloat(result.taxivaxi_tax_charge).toFixed(2));
                $('#cancellation_paid_by_taxivaxi').val(parseFloat(result.cancellation_paid_by_taxivaxi).toFixed(2));
                $('#sub_total').val(parseFloat(result.sub_total).toFixed(2));
                $('#is_billable').val(1);
                $('#is_billable').prop('checked', true);
            },
            error: function (data) { }
        });
    });

        $("#cancellation_charge").change(function()
        {
        
            var ticket_price = parseFloat($('#ticket_price').val()).toFixed(2);
            var tax_rate = parseFloat($('#tax_rate').val()).toFixed(2);
            var cancellation_charge = parseFloat($('#cancellation_charge').val()).toFixed(2);
            var service_tax = parseFloat((parseFloat(cancellation_charge)*parseFloat(tax_rate))/100).toFixed(2);
            var taxivaxi_charge = parseFloat($('#taxivaxi_charge').val()).toFixed(2);
            var taxivaxi_tax_rate = parseFloat($('#taxivaxi_tax_rate').val()).toFixed(2);
            var taxivaxi_tax_charge = parseFloat((parseFloat(taxivaxi_charge)*parseFloat(taxivaxi_tax_rate))/100).toFixed(2);
            
            $('#taxivaxi_tax_charge').val(taxivaxi_tax_charge);
            $('#cancellation_charge').val(cancellation_charge);
            $('#tax').val(service_tax);
            
            var sub_total = parseFloat(parseFloat(cancellation_charge)+parseFloat(service_tax)+parseFloat(taxivaxi_charge)+parseFloat(taxivaxi_tax_charge)).toFixed(2);
            $('#sub_total').val(sub_total);
        });

        document.getElementById('is_billable').addEventListener('change', function() {
            var hiddenInput = document.querySelector('input[name="is_billable"][type="hidden"]');
            
            if (this.checked) {
                hiddenInput.value = "1";

                $.ajax({
                    type: "POST",
                    url: "<?php echo API_HOTEL_URL ?>"+'viewHotelBooking',
                    data: {
                        access_token:'<?php echo $_SESSION["access_token_business_taxivaxi"] ; ?>',
                        booking_id:$('#booking_id').val()
                    },
                    dataType: "JSON",
                    success: function (data) {
                        var result=data.response.BookingDetail;
                        if(data.response.BookingDetail.is_assign != '1') {
                            $('#reason_cancel').css({'height':'100px','width':'500px'});
                            $('.noCancelDiv').hide();
                        }else{
                            $('#reason_cancel').css({'height':'33px','width':'372px'});
                            $('.noCancelDiv').show();
                        }

                        if(data.response.BookingDetail.is_cancelled == '1') {
                            $('#reason_cancel').val(data.response.BookingDetail.taxivaxi_reject_reason);
                            $('#cancellation_charge').val(parseFloat(result.cancellation_charge).toFixed(2));
                        }
                
                        var ticket_price = parseFloat(result.total_ex_tax).toFixed(2);
                        $('#ticket_price').val(ticket_price);
                        $('#cancellation_charge').val('');
                        $('#tax').val(parseFloat(result.service_tax).toFixed(2));
                        $('#taxivaxi_charge').val(parseFloat(result.taxivaxi_charge).toFixed(2));
                        $('#taxivaxi_tax_charge').val(parseFloat(result.taxivaxi_tax_charge).toFixed(2));
                        $('#cancellation_paid_by_taxivaxi').val(parseFloat(result.cancellation_paid_by_taxivaxi).toFixed(2));
                        $('#sub_total').val(parseFloat(result.sub_total).toFixed(2));
                        $('#is_billable').val(1);
                        $('#is_billable').prop('checked', true);
                         $('#cancellation_paid_by_taxivaxi').attr('readonly', false);
                      
                    },
                    error: function (data) { }
                });
            } else {
                $('#is_billable').val(0);
                $('#cancellation_charge').val(0);
                $('#taxivaxi_charge').val(0);
                $('#tax').val(0);
                $('#taxivaxi_tax_charge').val(0);
                $('#sub_total').val(0);
                $('#cancellation_paid_by_taxivaxi').val(0);
                $('#cancellation_paid_by_taxivaxi').attr('readonly', true);
                hiddenInput.value = "0";
            }
        });

</script>



<script>
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('proof_preview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();

        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<script>
document.getElementById('upi_qr_code')?.addEventListener('change', function (event) {
    const preview = document.getElementById('upi_qr_preview');

    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>


<script>
    var IS_SUPER_ADMIN = "<?php echo $_SESSION['is_super_admin']; ?>";
    var TAXIVAXI_USER_ID = "<?php echo $_SESSION['taxivaxi_user_id']; ?>";
</script>


<script>
$(document).ready(function () {

    $("#hotel_list_ids").on("change", function () {

        var hotel_id = $(this).val();

        console.log(hotel_id);
        console.log("click");

     
        var isEditableUser = (IS_SUPER_ADMIN == '1' || TAXIVAXI_USER_ID == '156');

     
        if (!isEditableUser) {
            $("#requested_account_no").html('<option value="">Account Number</option>');
            $("input[name='beneficiary_name']").val('');
            $("input[name='bank_name']").val('');
            $("input[name='ifsc_code']").val('');
        }

        if (hotel_id === '') return;

     
        if (isEditableUser) {
            return;
        }

        $.ajax({
            url: '<?php echo API_HOTEL_URL ?>getaccountallacountdetails',
            type: 'POST',
            data: {
                access_token: '<?php echo $_SESSION["access_token_business_taxivaxi"]?>',
                hotel_id: hotel_id
            },
            success: function (response) {

                if (typeof response === "string") {
                    try { response = JSON.parse(response); } catch (e) {}
                }

                if (response && response.data && response.data.length > 0) {
                    response.data.forEach(function (acc) {

                        $("#requested_account_no").append(
                    '<option value="' + acc.account_no + '" ' +
                    'data-beneficiary_name="' + acc.beneficiary_name + '" ' +
                    'data-bank_name="' + acc.bank_name + '" ' +
                    'data-ifsc_code="' + acc.ifsc_code + '" ' +
                    'data-id="' + acc.account_details_id + '">' +
                    acc.account_no + ' (' + acc.beneficiary_name + ')' +
                    '</option>'
                );

                    });
                }
            }
        });


        $.ajax({
    url: '<?php echo API_HOTEL_URL ?>getallqrforhotel',
    type: 'POST',
    data: { 
        access_token: '<?php echo $_SESSION["access_token_business_taxivaxi"]?>', 
        hotel_id: hotel_id 
    },
    success: function(response) {
        if (typeof response === "string") response = JSON.parse(response);

        if (response && response.data && response.data.length > 0) {
            // Filter out empty QR codes
            let validQrs = response.data.filter(qr => qr.qr_code_url && qr.qr_code_url.trim() !== '');
            
            $("#requested_upi_qr").empty().append('<option value="">-- Select QR Code --</option>');

            validQrs.forEach(function(qr, index) {
                let selected = (qr.qr_code_url == upi_qr_code) ? 'selected' : '';
                $("#requested_upi_qr").append(
                    '<option value="'+ qr.qr_code_url +'" '+selected+'>'+
                    'QR '+ (index+1) + ' (' + qr.beneficiary + ')' +
                    '</option>'
                );
            });


            if (!upi_qr_code && validQrs.length > 0) {
                let lastQr = validQrs[validQrs.length - 1];
                $("#requested_upi_qr").val(lastQr.qr_code_url).trigger('change');
            }
        }
    }
});


$("#requested_upi_qr").on('change', function() {
    var selectedQr = $(this).val(); 

    if (selectedQr && selectedQr.trim() !== '') {
        $("#upi_qr_code_old")
            .attr("src", selectedQr)
            .attr("alt", "UPI QR Code")
            .show();
        $("#upi_qr_code").val(selectedQr);
        console.log("Selected QR changed:", selectedQr);
    } else {
        $("#upi_qr_code_old").attr("src", "").hide();
        $("#upi_qr_code").val('');
    }
});

$("#requested_account_no").on("change keyup", function () {

    let accountNo = $(this).val().trim();
    let matchedQr = "";

    
    $("#requested_account_no option").each(function () {
        if ($(this).val() == accountNo) {
            matchedQr = $(this).data("upi_qr_code");
        }
    });

    console.log("Matched QR:", matchedQr);

    if (matchedQr && matchedQr.trim() !== "") {

     
        $("#upi_qr_code_old")
            .attr("src", matchedQr)
            .show();

        $("#upi_qr_code").val(matchedQr);

        $("#requested_upi_qr").hide();
        $("#tr_upi_qr").show();

    } else {

     
        $("#upi_qr_code_old").hide();
        $("#upi_qr_code").val("");

        $("#requested_upi_qr").show();
        $("#tr_upi_qr").show();
    }
});

    });

});
</script>


<script>
$(document).on("change", "#requested_account_no", function () {

    var selected = $(this).find(":selected");

    $("input[name='beneficiary_name']").val(
        selected.data("beneficiary_name") || ''
    );

    $("input[name='bank_name']").val(
        selected.data("bank_name") || ''
    );

    $("input[name='ifsc_code']").val(
        selected.data("ifsc_code") || ''
    );

});
</script>


<script>

$('#payment_mode').on('change', function () {
    let mode = $(this).val();
    console.log('Payment mode selected:', mode);

    let qr = $('#upi_qr_code').val();
    console.log('Stored QR value:', qr);

    $('#requested_account_no').prop('disabled', false);
    $('#upi_qr_code_old').hide();

    if (mode === 'account') {

        $('#requested_account_no').prop('disabled', false);
        $('#tr_upi_qr').hide();

        

    } 
    else if (mode === 'qr') {

      
        $('#requested_upi_qr').show();  
        $('#upi_qr_code_old').show();    

        $('#requested_account_no').val('').prop('disabled', true);

        $('#beneficiary_name').val('');
        $('#bank_name').val('');
        $('#ifsc_code').val('');

            $('#tr_upi_qr').show();

            if (qr) {
                $('#upi_qr_code_old')
                    .attr('src', qr)
                    .show();
                console.log('QR mode → QR shown');
            } else {
                console.error(' QR value is EMPTY');
            }
    } 
    else if (mode === 'both') {

     
        $('#requested_upi_qr').show();   

        $('#requested_account_no').prop('disabled', false);
        $('#tr_upi_qr').show();

        if (qr) {
            $('#upi_qr_code_old')
                .attr('src', qr)
                .show();
            console.log('Both mode → Account + QR shown');
        }
    }
});

</script>
