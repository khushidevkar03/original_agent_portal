<?php



/*autoloaderNamespaces[] = "PHPExcel_";

autoloaderNamespaces[] = "PHPExcel";*/



$env = 'Test';  //Values -> Live, Test, Vinod, Chetan, Sumit





if($env=='Live')     define('BASE_URL_API','https://corporate.taxivaxi.com/api/'); //Live

if($env=='Test')     define('BASE_URL_API','http://business.tv/api/'); //Test

if($env=='Vinod')    define('BASE_URL_API','http://business.tv/api/'); //Local

if($env=='Chetan')   define('BASE_URL_API','http://zf.localhost/api/'); // Chetan's Local

if($env=='Test')    define('API_SBT_URL','http://business.tv/api/sbt/'); //Local



if($env=='Live')     define('BASE_URL_FILE','https://corporate.taxivaxi.com/images/'); //Live

if($env=='Test')     define('BASE_URL_FILE','http://business.tv/images/'); //Test

if($env=='Vinod')    define('BASE_URL_FILE','http://business.tv/images/'); //Local

if($env=='Chetan')   define('BASE_URL_FILE','http://zf.localhost/images/'); // Chetan's Local



if($env=='Live')     define('BASE_PATH','/home3/taxivaxi/public_html/corporate/public_html/images/'); //Live

if($env=='Test')     define('BASE_PATH','/home3/taxivaxi/public_html/demo/public_html/images/'); //Test

if($env=='Vinod')    define('BASE_PATH','/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/'); //Local

if($env=='Chetan')   define('BASE_PATH','C:\\wamp64\\www\\corp.tv\\public_html\\images\\'); // Chetan's Local


define('BOOKING_EMAIL_BASE_URL', BASE_URL_FILE.'booking_emails/');

define('BOOKING_EMAIL_BASE_PATH', BASE_PATH.'booking_emails/');

define('CANCELLATION_EMAIL_BASE_URL', BASE_URL_FILE.'cancel_emails/');

define('CANCELLATION_EMAIL_BASE_PATH', BASE_PATH.'cancel_emails/');

define('ACKNOWLEDGE_MAIL_BASE_URL', BASE_URL_FILE.'acknowledge_mails/');

define('ACKNOWLEDGE_MAIL_BASE_PATH', BASE_PATH.'acknowledge_mails/');

define('BILL_BASE_URL', BASE_URL_FILE.'bills/');

define('BILL_BASE_PATH', BASE_PATH.'bills/');

define('TICKET_TEMP_PATH', BASE_PATH.'tempTicket/');

define('FRRO_DOCUMENT_BASE_URL', BASE_URL_FILE.'frro_doc/');

define('FRRO_DOCUMENT_BASE_PATH', BASE_PATH.'frro_doc/');


define('QR_CODE_BASE_PATH', BASE_PATH.'qr_codes/');

define('QR_CODE_BASE_URL', BASE_URL_FILE.'qr_codes/');



define('VOUCHER_PERMISSION_FILES',BASE_URL_FILE.'voucher_permission_files/');

define('VOUCHER_PERMISSION_FILES_BASE_PATH',BASE_PATH.'voucher_permission_files/');

define('PAYMENT_VOUCHERS',BASE_URL_FILE.'payment_vouchers/');

define('VOUCHER_PAYMENT_RECEIPTS',BASE_URL_FILE.'voucher_payment_receipts/');

define('VOUCHER_PAYMENT_RECEIPTS_BASE_PATH',BASE_PATH.'voucher_payment_receipts/');

define('PAID_PAYMENT_VOUCHERS',BASE_URL_FILE.'paid_payment_vouchers/');

define('OPERATOR_DOCUMENTS_BASE_URL', BASE_URL_FILE.'operator_documents/');

define('OPERATOR_DOCUMENTS_BASE_PATH', BASE_PATH.'operator_documents/');

define('COMPANY_DOCUMENTS_BASE_URL', BASE_URL_FILE.'company_documents/');

define('COMPANY_DOCUMENTS_BASE_PATH', BASE_PATH.'company_documents/');

define('PAN_COPY_BASE_PATH', BASE_PATH.'pans/');

define('PAN_COPY_BASE_URL', BASE_URL_FILE.'pans/');

define('GST_CERTIFICATE_BASE_PATH', BASE_PATH.'gst_certificates/');

define('GST_CERTIFICATE_BASE_URL', BASE_URL_FILE.'gst_certificates/');

define('CANCELLED_CHEQUE_BASE_PATH', BASE_PATH.'cancelled_cheques/');

define('CANCELLED_CHEQUE_BASE_URL', BASE_URL_FILE.'cancelled_cheques/');



//Base APIs

if($env=='Live')     define('API_BASE_URL','https://corporate.taxivaxi.com/api/'); //Live

if($env=='Test')     define('API_BASE_URL','http://business.tv/api/'); //Test

if($env=='Vinod')    define('API_BASE_URL','http://business.tv/api/'); //Local

if($env=='Chetan')   define('API_BASE_URL','http://zf.localhost/api/'); // Chetan's Local

//Utilities APIs

if($env=='Live')     define('API_UTILITY_URL','https://corporate.taxivaxi.com/api/utilities/'); //Live

if($env=='Test')     define('API_UTILITY_URL','http://business.tv/api/utilities/'); //Test
    
if($env=='Vinod')    define('API_UTILITY_URL','http://business.tv/api/utilities/'); //Local
    
if($env=='Chetan')   define('API_UTILITY_URL','http://zf.localhost/api/utilities/'); // Chetan's Local

//Taxi APIs

if($env=='Live')     define('API_TAXI_URL','https://corporate.taxivaxi.com/api/taxis/'); //Live

if($env=='Test')     define('API_TAXI_URL','http://business.tv/api/taxis/'); //Test

if($env=='Vinod')    define('API_TAXI_URL','http://business.tv/api/taxis/'); //Local

if($env=='Chetan')   define('API_TAXI_URL','http://zf.localhost/api/taxis/'); // Chetan's Local

//Report APIs

if($env=='Live')     define('API_REPORT_URL','https://corporate.taxivaxi.com/api/reports/'); //Live

if($env=='Test')     define('API_REPORT_URL','http://business.tv/api/reports/'); //Test
    
if($env=='Vinod')    define('API_REPORT_URL','http://business.tv/api/reports/'); //Local
    
if($env=='Chetan')   define('API_REPORT_URL','http://zf.localhost/api/reports/'); // Chetan's Local



//Bus APIs

if($env=='Live')     define('API_BUS_URL','https://corporate.taxivaxi.com/api/bus/'); //Live

if($env=='Test')     define('API_BUS_URL','http://business.tv/api/bus/'); //Test

if($env=='Vinod')    define('API_BUS_URL','http://business.tv/api/bus/'); //Local

if($env=='Chetan')   define('API_BUS_URL','http://zf.localhost/api/bus/'); // Chetan's Local



//Train APIs

if($env=='Live')     define('API_TRN_URL','https://corporate.taxivaxi.com/api/trains/'); //Live

if($env=='Test')     define('API_TRN_URL','http://business.tv/api/trains/'); //Test

if($env=='Vinod')    define('API_TRN_URL','http://business.tv/api/trains/'); //Local

if($env=='Chetan')   define('API_TRN_URL','http://zf.localhost/api/trains/'); // Chetan's Local



//Hotel APIs

if($env=='Live')     define('API_HOTEL_URL','https://corporate.taxivaxi.com/api/hotels/'); //Live

if($env=='Test')     define('API_HOTEL_URL','http://business.tv/api/hotels/'); //Test

if($env=='Vinod')    define('API_HOTEL_URL','http://business.tv/api/hotels/'); //Local

if($env=='Chetan')   define('API_HOTEL_URL','http://zf.localhost/api/hotels/'); // Chetan's Local



//Meal APIs

if($env=='Live')     define('API_MEAL_URL','https://corporate.taxivaxi.com/api/meals/'); //Live

if($env=='Test')     define('API_MEAL_URL','http://business.tv/api/meals/'); //Test

if($env=='Vinod')    define('API_MEAL_URL','http://business.tv/api/meals/'); //Local

if($env=='Chetan')   define('API_MEAL_URL','http://zf.localhost/api/meals/'); // Chetan's Local





//Flight APIs

if($env=='Live')     define('API_FLIGHT_URL','https://corporate.taxivaxi.com/api/flights/'); //Live

if($env=='Test')     define('API_FLIGHT_URL','http://business.tv/api/flights/'); //Test

if($env=='Vinod')    define('API_FLIGHT_URL','http://business.tv/api/flights/'); //Local

if($env=='Chetan')   define('API_FLIGHT_URL','http://zf.localhost/api/flights/'); // Chetan's Local



//FRRO APIs

if($env=='Live')     define('API_FRRO_URL','https://corporate.taxivaxi.com/api/frros/'); //Live

if($env=='Test')     define('API_FRRO_URL','http://business.tv/api/frros/'); //Test

if($env=='Vinod')    define('API_FRRO_URL','http://business.tv/api/frros/'); //Local

if($env=='Chetan')   define('API_FRRO_URL','http://zf.localhost/api/frros/'); // Chetan's Local





//Operator API

if($env=='Live')     define ('API_OP_URL', 'https://corporate.taxivaxi.com/api/operator/'); // Live

if($env=='Test')     define ('API_OP_URL', 'http://business.tv/api/operator/'); // Test

if($env=='Vinod')    define ('API_OP_URL', 'http://business.tv/api/operator/'); // Local

if($env=='Chetan')   define ('API_OP_URL', 'http://zf.localhost/api/operator/'); // Chetan's Local





//Accounts API

if($env=='Live')     define ('API_ACCOUNTS_URL', 'https://corporate.taxivaxi.com/api/accounts/'); // Live

if($env=='Test')     define ('API_ACCOUNTS_URL', 'http://business.tv/api/accounts/'); // Test

if($env=='Vinod')    define ('API_ACCOUNTS_URL', 'http://business.tv/api/accounts/'); // Local

if($env=='Chetan')   define ('API_ACCOUNTS_URL', 'http://zf.localhost/api/accounts/'); // Chetan's Local



//Billing API

if($env=='Live')     define ('API_BILLING_URL', 'https://corporate.taxivaxi.com/api/billing/'); // Live

if($env=='Test')     define ('API_BILLING_URL', 'http://business.tv/api/billing/'); // Test

if($env=='Vinod')    define ('API_BILLING_URL', 'http://business.tv/api/billing/'); // Local

if($env=='Chetan')   define ('API_BILLING_URL', 'http://zf.localhost/api/billing/'); // Chetan's Local



//VOUCHER API

define ('API_VOUCHER_URL', BASE_URL_API.'paymentvoucher/'); 

define ('API_COMPANY_URL', BASE_URL_API.'company/'); 

define ('API_ANALYTICS_URL', BASE_URL_API.'analytics/');

define ('API_VISA_MISC_URL', BASE_URL_API.'visa/');

define ('API_SALES_RM_URL', BASE_URL_API.'sales_rm/');

define ('API_NOTIFICATION_URL', BASE_URL_API.'notification/');

define ('API_POLICY_URL', BASE_URL_API.'policies/');



//Approver 2 APIs

if($env=='Live')     define('API_APPROVER2_URL','https://corporate.taxivaxi.com/api/approver2/'); //Live

if($env=='Test')     define('API_APPROVER2_URL','http://business.tv/api/approver2/'); //Test

if($env=='Vinod')    define('API_APPROVER2_URL','http://business.tv/api/approver2/'); //Local

if($env=='Chetan')   define('API_APPROVER2_URL','http://zf.localhost/api/approver2/'); // Chetan's Local





//Water Bottle APIs

if($env=='Live')     define('API_WATER_BOTTLE_URL','https://corporate.taxivaxi.com/api/water_bottles/'); //Live

if($env=='Test')     define('API_WATER_BOTTLE_URL','http://business.tv/api/water_bottles/'); //Test

if($env=='Vinod')    define('API_WATER_BOTTLE_URL','http://business.tv/api/water_bottles/'); //Local

if($env=='Chetan')   define('API_WATER_BOTTLE_URL','http://zf.localhost/api/water_bottles/'); // Chetan's Local


//Client MIS API

if($env=='Live')     define('API_CLIENT_MIS_URL','https://corporate.taxivaxi.com/api/client-mis/'); //Live

if($env=='Test')     define('API_CLIENT_MIS_URL','http://business.tv/api/client-mis/'); //Test

if($env=='Vinod')    define('API_CLIENT_MIS_URL','http://business.tv/api/client-mis/'); //Local



                                        //**********//


 if($env=='Live')     define('API_PORTAL_MANAGEMENT_URL','https://corporate.taxivaxi.com/api/portal_management/'); //Live

if($env=='Test')     define('API_PORTAL_MANAGEMENT_URL','http://business.tv/api/portal_management/'); //Test

if($env=='Vinod')    define('API_PORTAL_MANAGEMENT_URL','http://business.tv/api/portal_management/'); //Local

if($env=='Chetan')   define('API_PORTAL_MANAGEMENT_URL','http://zf.localhost/api/portal_management/'); // Chetan's Local                                





if($env=='Live')      define ('TAXI_ADVANCE_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/voucher_permission_files/'); // Live

if($env=='Test')      define ('TAXI_ADVANCE_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/voucher_permission_files/'); // Test

if($env=='Vinod')     define ('TAXI_ADVANCE_PAYMENT_VOUCHER_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/voucher_permission_files/'); // Local

if($env=='Chetan')    define ('TAXI_ADVANCE_PAYMENT_VOUCHER_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\voucher_permission_files/'); // Chetan's Local



if($env=='Live')      define ('TAXI_ADVANCE_PAYMENT_VOUCHER_PAY_DONE_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/voucher_payment_receipts/'); // Live

if($env=='Test')      define ('TAXI_ADVANCE_PAYMENT_VOUCHER_PAY_DONE_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/voucher_payment_receipts/'); // Test

if($env=='Vinod')     define ('TAXI_ADVANCE_PAYMENT_VOUCHER_PAY_DONE_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/voucher_payment_receipts/'); // Local

if($env=='Chetan')    define ('TAXI_ADVANCE_PAYMENT_VOUCHER_PAY_DONE_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\voucher_payment_receipts/'); // Chetan's Local







if($env=='Live')      define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE', 'https://corporate.taxivaxi.com/images/taxi_partial_payment_vouchers/'); // Live

if($env=='Test')      define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE', 'http://business.tv/images/taxi_partial_payment_vouchers/'); // Test

if($env=='Vinod')     define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE', 'http://localhost/taxi_partial_payment_vouchers/'); // Local

if($env=='Chetan')    define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE', 'http://localhost/taxi_partial_payment_vouchers/'); // Chetan's Local





if($env=='Live')      define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/taxi_partial_payment_vouchers/'); // Live

if($env=='Test')      define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/taxi_partial_payment_vouchers/'); // Test

if($env=='Vinod')     define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/taxi_partial_payment_vouchers/'); // Local

if($env=='Chetan')    define ('TAXI_PARTIAL_PAYMENT_VOUCHER_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\taxi_partial_payment_vouchers/'); // Chetan's Local





// Bus Ticket Base Url

if($env=='Live')      define ('BUS_TICKET_BASE', 'https://corporate.taxivaxi.com/images/bus_tickets/'); // Live

if($env=='Test')      define ('BUS_TICKET_BASE', 'http://business.tv/images/bus_tickets/'); // Test

if($env=='Vinod')     define ('BUS_TICKET_BASE', 'http://business.tv/bus_tickets/'); // Local

if($env=='Chetan')    define ('BUS_TICKET_BASE', 'http://localhost/bus_tickets/'); // Chetan's Local





if($env=='Live')      define ('BUS_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/bus_tickets/'); // Live

if($env=='Test')      define ('BUS_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/bus_tickets/'); // Test

if($env=='Vinod')     define ('BUS_TICKET_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/bus_tickets/'); // Local

if($env=='Chetan')    define ('BUS_TICKET_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\bus_tickets/'); // Chetan's Local





// Train Ticket Base Url

if($env=='Live')      define ('TRAIN_TICKET_BASE', 'https://corporate.taxivaxi.com/images/train_tickets/'); // Live

if($env=='Test')      define ('TRAIN_TICKET_BASE', 'http://business.tv/images/train_tickets/'); // Test

if($env=='Vinod')     define ('TRAIN_TICKET_BASE', 'http://localhost/train_tickets/'); // Local

if($env=='Chetan')    define ('TRAIN_TICKET_BASE', 'http://localhost/train_tickets/'); // Chetan's Local





if($env=='Live')      define ('TRAIN_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/train_tickets/'); // Live

if($env=='Test')      define ('TRAIN_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/train_tickets/'); // Test

if($env=='Vinod')     define ('TRAIN_TICKET_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/train_tickets/'); // Local

if($env=='Chetan')    define ('TRAIN_TICKET_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\train_tickets/'); // Chetan's Local





// Duty Slips Base Url

if($env=='Live')      define ('DUTY_SLIP_BASE', 'https://corporate.taxivaxi.com/images/duty_slips/'); // Live

if($env=='Test')      define ('DUTY_SLIP_BASE', 'http://business.tv/images/duty_slips/'); // Test

if($env=='Vinod')     define ('DUTY_SLIP_BASE', 'http://localhost/duty_slips/'); // Local

if($env=='Chetan')    define ('DUTY_SLIP_BASE', 'http://localhost/duty_slips/'); // Chetan's Local



if($env=='Live')      define ('DUTY_SLIP_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/duty_slips/'); // Live

if($env=='Test')      define ('DUTY_SLIP_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/duty_slips/'); // Test

if($env=='Vinod')     define ('DUTY_SLIP_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/duty_slips/'); // Local

if($env=='Chetan')    define ('DUTY_SLIP_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\duty_slips/'); // Chetan's Local





// Hotel Vouchers Base Url

if($env=='Live')      define ('HOTEL_VOUCHER_BASE', 'https://corporate.taxivaxi.com/images/hotel_vouchers/'); // Live

if($env=='Test')      define ('HOTEL_VOUCHER_BASE', 'http://business.tv/images/hotel_vouchers/'); // Test

if($env=='Vinod')     define ('HOTEL_VOUCHER_BASE', 'http://business.tv/sxlsx/vouchers/'); // Local

if($env=='Chetan')    define ('HOTEL_VOUCHER_BASE', 'http://localhost/hotel_vouchers/'); // Chetan's Local





if($env=='Live')      define ('HOTEL_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/hotel_vouchers/'); // Live

if($env=='Test')      define ('HOTEL_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/hotel_vouchers/'); // Test

if($env=='Vinod')     define ('HOTEL_VOUCHER_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/hotel_vouchers/'); // Local

if($env=='Chetan')    define ('HOTEL_VOUCHER_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\hotel_vouchers/'); // Chetan's Local





// Hotel Payment Vouchers Base Url

if($env=='Live')      define ('HOTEL_PAYMENT_VOUCHER_BASE', 'https://corporate.taxivaxi.com/images/hotel_payment_vouchers/'); // Live

if($env=='Test')      define ('HOTEL_PAYMENT_VOUCHER_BASE', 'http://business.tv/images/hotel_payment_vouchers/'); // Test

if($env=='Vinod')     define ('HOTEL_PAYMENT_VOUCHER_BASE', 'http://business.tv/sxlsx/hotel_payment_vouchers/'); // Local

if($env=='Chetan')    define ('HOTEL_PAYMENT_VOUCHER_BASE', 'http://localhost/hotel_payment_vouchers/'); // Chetan's Local





if($env=='Live')      define ('HOTEL_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/hotel_payment_vouchers/'); // Live

if($env=='Test')      define ('HOTEL_PAYMENT_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/hotel_payment_vouchers/'); // Test

if($env=='Vinod')     define ('HOTEL_PAYMENT_VOUCHER_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/hotel_payment_vouchers/'); // Local

if($env=='Chetan')    define ('HOTEL_PAYMENT_VOUCHER_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\hotel_payment_vouchers/'); // Chetan's Local



// Meal Vouchers Base Url

if($env=='Live')      define ('MEAL_VOUCHER_BASE', 'https://corporate.taxivaxi.com/images/meal_vouchers/'); // Live

if($env=='Test')      define ('MEAL_VOUCHER_BASE', 'http://business.tv/images/meal_vouchers/'); // Test

if($env=='Vinod')     define ('MEAL_VOUCHER_BASE', 'http://localhost/meal_vouchers/'); // Local

if($env=='Chetan')    define ('MEAL_VOUCHER_BASE', 'http://localhost/meal_vouchers/'); // Chetan's Local



if($env=='Live')      define ('MEAL_VOUCHER_BASE_PATHMEAL_PAYMENT_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/meal_vouchers/'); // Live

if($env=='Test')      define ('MEAL_VOUCHER_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/meal_vouchers/'); // Test

if($env=='Vinod')     define ('MEAL_VOUCHER_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/meal_vouchers/'); // Local

if($env=='Chetan')    define ('MEAL_VOUCHER_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\meal_vouchers/'); // Chetan's Local



if($env=='Live')      define ('MEAL_PAYMENT_BASE_URL', 'https://corporate.taxivaxi.com/images/meal_payments/'); // Live

if($env=='Test')      define ('MEAL_PAYMENT_BASE_URL', 'http://business.tv/images/meal_payments/'); // Test

if($env=='Vinod')     define ('MEAL_PAYMENT_BASE_URL', 'http://business.tv/images/meal_payments/'); // Local

if($env=='Chetan')    define ('MEAL_PAYMENT_BASE_URL', 'http://localhost/meal_payments/'); // Chetan's Local



if($env=='Live')      define ('MEAL_PAYMENT_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/meal_payments/'); // Live

if($env=='Test')      define ('MEAL_PAYMENT_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/meal_payments/'); // Test

if($env=='Vinod')     define ('MEAL_PAYMENT_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/meal_payments/'); // Local

if($env=='Chetan')    define ('MEAL_PAYMENT_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\meal_payments/'); // Chetan's Local



// Flight Ticket Base Url

if($env=='Live')      define ('FLIGHT_TICKET_BASE', 'https://corporate.taxivaxi.com/images/flight_tickets/'); // Live

if($env=='Test')      define ('FLIGHT_TICKET_BASE', 'http://business.tv/images/flight_tickets/'); // Test

if($env=='Vinod')     define ('FLIGHT_TICKET_BASE', 'http://localhost/flight_tickets/'); // Local

if($env=='Chetan')    define ('FLIGHT_TICKET_BASE', 'http://localhost/flight_tickets/'); // Chetan's Local



if($env=='Live')      define ('FLIGHT_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/flight_tickets/'); // Live

if($env=='Test')      define ('FLIGHT_TICKET_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/flight_tickets/'); // Test

if($env=='Vinod')     define ('FLIGHT_TICKET_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/flight_tickets/'); // Local

if($env=='Chetan')    define ('FLIGHT_TICKET_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\flight_tickets/'); // Chetan's Local



// Operator Bills Base Url

if($env=='Live')      define ('OPERATOR_BILL_BASE', 'https://corporate.taxivaxi.com/images/operator_bills/'); // Live

if($env=='Test')      define ('OPERATOR_BILL_BASE', 'http://business.tv/images/operator_bills/'); // Test

if($env=='Vinod')     define ('OPERATOR_BILL_BASE', 'http://localhost/operator_bills/'); // Local

if($env=='Chetan')    define ('OPERATOR_BILL_BASE', 'http://localhost/operator_bills/'); // Chetan's Local



if($env=='Live')      define ('OPERATOR_BILL_BASE_PATH', '/home3/taxivaxi/public_html/corporate/public_html/images/operator_bills/'); // Live

if($env=='Test')      define ('OPERATOR_BILL_BASE_PATH', '/home3/taxivaxi/public_html/demo/public_html/images/operator_bills/'); // Test

if($env=='Vinod')     define ('OPERATOR_BILL_BASE_PATH', '/Users/vinodkumarsah/Sites/localhost/corp.tv/public_html/images/operator_bills/'); // Local

if($env=='Chetan')    define ('OPERATOR_BILL_BASE_PATH', 'C:\\wamp64\\www\\corp.tv\\public_html\\images\\operator_bills/'); // Chetan's Local



//Tour Packages API
define ('API_TOUR_PACKAGE_URL', BASE_URL_API.'tour_packages/');

//Search API
define ('SEARCH_API_URL', BASE_URL_API.'search/');  

return array(

    // This should be an array of module namespaces used in the application.

    'modules' => array(

        'Application',

        'Businessspoc',

        'Businessauthone',

        'Businessauthtwo',

        'Businesstaxivaxi',

        'Landing',

        'Coreintegra',

        'Flightapprover',

        'Page',

    ),



    // These are various options for the listeners attached to the ModuleManager

    'module_listener_options' => array(

        // This should be an array of paths in which modules reside.

        // If a string key is provided, the listener will consider that a module

        // namespace, the value of that key the specific path to that module's

        // Module class.

        'module_paths' => array(

            './module',

            './vendor',

        ),



        // An array of paths from which to glob configuration files after

        // modules are loaded. These effectively override configuration

        // provided by modules themselves. Paths may use GLOB_BRACE notation.

        'config_glob_paths' => array(

            'config/autoload/{,*.}{global,local}.php',

        ),



        // Whether or not to enable a configuration cache.

        // If enabled, the merged configuration will be cached and used in

        // subsequent requests.

        //'config_cache_enabled' => $booleanValue,



        // The key used to create the configuration cache file name.

        //'config_cache_key' => $stringKey,



        // Whether or not to enable a module class map cache.

        // If enabled, creates a module class map cache which will be used

        // by in future requests, to reduce the autoloading process.

        //'module_map_cache_enabled' => $booleanValue,



        // The key used to create the class map cache file name.

        //'module_map_cache_key' => $stringKey,



        // The path in which to cache merged configuration.

        //'cache_dir' => $stringPath,



        // Whether or not to enable modules dependency checking.

        // Enabled by default, prevents usage of modules that depend on other modules

        // that weren't loaded.

        // 'check_dependencies' => true,

    ),



    // Used to create an own service manager. May contain one or more child arrays.

    //'service_listener_options' => array(

    //     array(

    //         'service_manager' => $stringServiceManagerName,

    //         'config_key'      => $stringConfigKey,

    //         'interface'       => $stringOptionalInterface,

    //         'method'          => $stringRequiredMethodName,

    //     ),

    // )



   // Initial configuration with which to seed the ServiceManager.

   // Should be compatible with Zend\\ServiceManager\\Config.

   // 'service_manager' => array(),

);

