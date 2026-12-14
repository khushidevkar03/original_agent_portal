<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */
namespace Application\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use Zend\Session\Config\SessionConfig;
use Zend\Session\Container;
use PHPExcel_IOFactory;

// ini_set('display_errors', 1);
ini_set('memory_limit', '-1');

define('BUSINESSADMINHOME', API_BASE_URL . 'adminHome');
define('BUSINESSADMINDASHBOARD', API_BASE_URL . 'adminDashboard');
define('BUSINESSADMINBOOKINGANALYTICSDETAILS', API_ANALYTICS_URL . 'getBussinessAdminBookingAnalyticsDetails');

define('BUSINESSADMINPROFILE', API_BASE_URL . 'viewAdminProfile');
define('CHANGEPASSWORD', API_BASE_URL . 'adminChangePassword');
define('BUSINESSADMINLOGIN', API_BASE_URL . 'login');
define('BUSINESSADMINLOGOUT', API_BASE_URL . 'logout');
define('BUSINESSADMINFORGOT', API_BASE_URL . 'adminforgot');

define('ALLGROUPS', API_BASE_URL . 'getAllGroups');
define('ADDGROUP', API_BASE_URL . 'addGroup');
define('GROUP', API_BASE_URL . 'viewGroup');
define('EDITGROUP', API_BASE_URL . 'editGroup');
define('DELGROUP', API_BASE_URL . 'deleteGroup');

define('ALLSUBGROUPS', API_BASE_URL . 'getAllSubgroups');
define('ADDSUBGROUP', API_BASE_URL . 'addSubgroup');
define('SUBGROUP', API_BASE_URL . 'viewSubgroup');
define('EDITSUBGROUP', API_BASE_URL . 'editSubgroup');
define('DELSUBGROUP', API_BASE_URL . 'deleteSubgroup');

define('ALLSPOCS', API_BASE_URL . 'getAllSpocs');
define('ADDSPOC', API_BASE_URL . 'addSpoc');
define('ADDUSER', API_BASE_URL . 'addUser');
define('SPOC', API_BASE_URL . 'viewSpoc');
define('EDITSPOC', API_BASE_URL . 'editSpoc');
define('EDITUSER', API_BASE_URL . 'editUser');
define('DELSPOC', API_BASE_URL . 'deleteSpoc');

define('ALLEMPLOYEES', API_BASE_URL . 'getAllPeople');
define('ADDEMPLOYEE', API_BASE_URL . 'addPeople');
define('EMPLOYEE', API_BASE_URL . 'viewPeople');
define('EDITEMPLOYEE', API_BASE_URL . 'editPeople');
define('DELEMPLOYEE', API_BASE_URL . 'deletePeople');

define('BILL_REPORT', API_BASE_URL . 'getBillReport');

define('GET_ADMIN_TRAVEL_REQUEST_CODES', API_BASE_URL . 'getAdminTravelRequestCodes');
define('VIEW_TRAVEL_REQUEST_CODE', API_BASE_URL . 'viewTravelRequestCode');

define('ALLADMINBOOKINGS', API_TAXI_URL . 'getAllAdminBookings');
define('ALLADMINTAXIBOOKINGS', API_TAXI_URL . 'getAllAdminTaxiBookings');
define('ALLADMINBUSBOOKINGS', API_BUS_URL . 'getAllAdminBusBookings');
define('ALLADMINTRAINBOOKINGS', API_TRN_URL . 'getAllAdminTrainBookings');
define('BOOKING', API_TAXI_URL . 'viewBookingTaxivaxi');
define('BUSBOOKING', API_BUS_URL . 'viewBusBookingTaxivaxi');
define('TRAINBOOKING', API_TRN_URL . 'viewTrainBookingTaxivaxi');
define('ALLADMINMEALBOOKINGS', API_MEAL_URL . 'getAllAdminMealBookings');
define('MEALBOOKING', API_MEAL_URL . 'viewMealBooking');

define('ALLADMININVOICES', API_TAXI_URL . 'getAllAdminInvoices');
define('VIEWINVOICE', API_TAXI_URL . 'viewInvoice');
define('VIEWBUSINVOICE', API_BUS_URL . 'viewBusInvoice');

define('DEACTIVATEDSPOCS', API_BASE_URL . 'getAllDeactivatedSpocs');

define('ADMINBOOKINGREPORT', API_TAXI_URL . 'getAdminTaxiBookingReport');
define('ADMINBUSBOOKINGREPORT', API_BUS_URL . 'getAdminBusBookingReport');
define('ADMINTRAINBOOKINGREPORT', API_TRN_URL . 'getAdminTrainBookingReport');

define('ASSESSMENTCODES', API_BASE_URL . 'getAllCodes');
define('VIEWASSESSMENTCODE', API_BASE_URL . 'getCodeDetails');
define('ADDASSESSMENTCODE', API_BASE_URL . 'addAssessmentCode');
define('EDITASSESSMENTCODE', API_BASE_URL . 'editAssessmentCode');

define('ALLADMINBUSINVOICES', API_BUS_URL . 'getAllAdminBusInvoices');

// Billings
define('CLEARINVOICE', API_TAXI_URL . 'adminClearInvoice');
define('COMMENTINVOICE', API_TAXI_URL . 'adminCommentInvoice');

define('CLEARBUSINVOICE', API_BUS_URL . 'adminClearBusInvoice');
define('COMMENTBUSINVOICE', API_BUS_URL . 'adminCommentBusInvoice');

define('ALLBILLS', API_BILLING_URL . 'getAllAdminBills');
define('ALLOFFLINEBILLS', API_BILLING_URL . 'getAllAdminOfflineBills');
define('VERIFIEDBILL', API_BILLING_URL . 'verifiedBill');
define('VIEWBILL', API_BASE_URL . 'viewBill');

define('SAVE_BILL_PDF', API_TAXI_URL . 'saveBillPDF');

// Rates
define('RATES', API_BASE_URL . 'getAllRates');

define('BUSINESSADMINALLTRAININVOICES', API_TRN_URL . 'getAllTrainInvoices');
define('BUSINESSADMINVIEWTRAININVOICE', API_TRN_URL . 'viewTrainInvoice');

define('CLEARTRAININVOICE', API_TRN_URL . 'adminClearTrainInvoice');
define('COMMENTTRAININVOICE', API_TRN_URL . 'adminCommentTrainInvoice');

// Search
define('TAXIBOOKINGSEARCHRESULT', SEARCH_API_URL . 'searchTaxiBookings');
define('BUSBOOKINGSEARCHRESULT', SEARCH_API_URL . 'searchBusBookings');
define('TRAINBOOKINGSEARCHRESULT', SEARCH_API_URL . 'searchTrainBookings');
define('HOTELBOOKINGSEARCHRESULT', SEARCH_API_URL . 'searchHotelBookings');
define('FLIGHTBOOKINGSEARCHRESULT', SEARCH_API_URL . 'searchFlightBookings');
define('ALLCITIES', API_BASE_URL . 'getAllCities');

define('ALLADMINHOTELBOOKINGS', API_HOTEL_URL . 'getAllAdminHotelBookings');
define('HOTELBOOKING', API_HOTEL_URL . 'viewHotelBooking');
define('ALLHOTELINVOICES', API_HOTEL_URL . 'getAllHotelInvoices');
define('ADMINHOTELBOOKINGREPORT', API_HOTEL_URL . 'getAdminHotelBookingReport');
define('CLEARHOTELINVOICE', API_HOTEL_URL . 'adminClearHotelInvoice');
define('COMMENTHOTELINVOICE', API_HOTEL_URL . 'adminCommentHotelInvoice');
define('BOOKINGPAYMENTREQUESTS', API_HOTEL_URL . 'bookingPaymentRequests');

define('ALLADMINFLIGHTBOOKINGS', API_FLIGHT_URL . 'getAllAdminFlightBookings');
define('FLIGHTBOOKING', API_FLIGHT_URL . 'viewFlightBooking');
define('ALLFLIGHTINVOICES', API_FLIGHT_URL . 'getAllFlightInvoices');
define('ADMINFLIGHTBOOKINGREPORT', API_FLIGHT_URL . 'getAdminFlightBookingReport');
define('CLEARFLIGHTINVOICE', API_FLIGHT_URL . 'adminClearFlightInvoice');
define('COMMENTFLIGHTINVOICE', API_FLIGHT_URL . 'adminCommentFlightInvoice');

// Water Bottles
define('ALL_WATER_BOTTLE_BOOKINGS', API_WATER_BOTTLE_URL . 'getAllAdminBookings');
define('WATER_BOTTLE_BOOKING', API_WATER_BOTTLE_URL . 'viewBooking');
define('WATER_BOTTLE_BOOKING_REPORT', API_WATER_BOTTLE_URL . 'getBookingReport');

// FRRO Bookings
define('ALLADMINFRROBOOKINGS', API_FRRO_URL . 'getAllAdminFrroBookings');
define('VIEW_FRRO_BOOKING', API_FRRO_URL . 'viewFrroBooking');
define('ALL_FRRO_EMPLOYEE_DOCUMENT', API_FRRO_URL . 'getFrroBookingEmployeeDocument');
define('ALL_FRRO_ACTION_LOGS', API_FRRO_URL . 'getFrroBookingActionLogs');
define ( 'ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS', API_FRRO_URL.'getFrroBookingPendingDocumentActionLogs' );
define ( 'ALL_FRRO_REQUEST_LATTERS', API_FRRO_URL.'getFrroBookingRequestLatters');
define ( 'ALL_FRRO_OFFICE_STATUS', API_FRRO_URL.'getFrroBookingOfficeStatus');
define ( 'ALL_EMPLOYEE_DOCUMENT', API_FRRO_URL.'getEmployeeDocument' );
define ( 'VIEW_EMPLOYEE_DETAILS', API_COMPANY_URL.'viewEmployeeForFrro' );
define ( 'ADMIN_FRRO_BOOKING_REPORT', API_FRRO_URL.'getAdminFRROBookingReport' );
define ( 'ALLFRROREQUESTTYPE', API_FRRO_URL.'getAllFrroRequestType');
define('GET_ALL_FRRO_STATUS', API_FRRO_URL.'getAllFrroRequestStatus' );
define('GET_EMPLOYEE_QUESTIONNAIRE_DETAILS', API_FRRO_URL.'getEmployeeQuestionnaireDetails' );

define('GET_ALL_TCS_TAXI_EMPLOYEES', API_BASE_URL . 'getAllTcsTaxiEmployees');
define('ADD_TCS_TAXI_EMPLOYEE', API_BASE_URL . 'addTcsTaxiPeople');

class IndexController extends AbstractActionController
{

    public function getBusinessadminLoginAction()
    {
        if (! isset($_COOKIE['business_admin'])) {
            return new ViewModel();
        } else
            return $this->redirect()->toRoute('businessadmin-home');
    }

    public function escalationAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            return new ViewModel();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postBusinessadminLoginAction()
    {


     
        $request = $this->getRequest();
        /*
         * $recaptcha_response = $request->getPost('g-recaptcha-response');
         * if(!$recaptcha_response)
         * {
         * $m = 'Please Verify You are Human!';
         * setcookie("loginerror",$m,time()+2,"/");
         * return $this->redirect()->toRoute('landing-login');
         * }
         */

        $data['username'] = $request->getPost('username');
        $data['password'] = $request->getPost('password');

        $getRequest = new Request();
        $getRequest->setUri(BUSINESSADMINLOGIN);
        $getRequest->setMethod('POST');
        $getRequest->setPost(new Parameters($data));

        $client = new Client();

        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);
        // var_dump($r); die;
        /* return new ViewModel(array('response' => $response,)); */

        if ($r['error'] == "") {
            $cookie_name = "access_token_business_admin";
            $cookie_value = $r['response']['access_token'];
            setcookie($cookie_name, $cookie_value, 0, "/");

            $cookie_name2 = "business_admin";
            $cookie_value2 = $r['response']['admin_id'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "business_name";
            $cookie_value2 = $r['response']['admin']['name'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "business_budget";
            $cookie_value2 = $r['response']['admin']['budget'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "business_email";
            $cookie_value2 = $r['response']['admin']['admin_email'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "has_auth_level";
            $cookie_value2 = $r['response']['admin']['has_auth_level'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_radio";
            $cookie_value2 = $r['response']['admin']['is_radio'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_local";
            $cookie_value2 = $r['response']['admin']['is_local'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_outstation";
            $cookie_value2 = $r['response']['admin']['is_outstation'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_bus";
            $cookie_value2 = $r['response']['admin']['is_bus'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_train";
            $cookie_value2 = $r['response']['admin']['is_train'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_hotel";
            $cookie_value2 = $r['response']['admin']['is_hotel'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_flight";
            $cookie_value2 = $r['response']['admin']['is_flight'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "is_meal";
            $cookie_value2 = $r['response']['admin']['is_meal'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");
            
            $cookie_name2 = "is_frro";
            $cookie_value2 = $r['response']['admin']['is_frro'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "has_assessment_codes";
            $cookie_value2 = $r['response']['admin']['has_assessment_codes'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "has_billing_spoc_auth_level";
            $cookie_value2 = $r['response']['admin']['has_billing_spoc_auth_level'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            $cookie_name2 = "has_billing_admin_auth_level";
            $cookie_value2 = $r['response']['admin']['has_billing_admin_auth_level'];
            setcookie($cookie_name2, $cookie_value2, 0, "/");

            setcookie("is_employee_self_spoc", $r['response']['admin']['is_employee_self_spoc'], 0, "/");

            return $this->redirect()->toRoute('businessadmin-home');
        } else {
            $m = $r['error'];
            setcookie("loginerror", $m, time() + 2, "/");
            /*
             * $view = new ViewModel(array('mess'=>$m));
             * $view->setTemplate('landing/landing/landing-login.phtml'); // path to phtml file under view folder
             * return $view;
             */
            $is_login_from_frro = $request->getPost('is_login_from_frro');
                $login_page = 'landing-login';
                if($is_login_from_frro == 1 || $is_login_from_frro == '1'){
                    $login_page = 'landing-frro-login';
                }else{
                    $login_page = 'landing-login';
                }
            return $this->redirect()->toRoute($login_page);
        }
    }

   public function homeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';
            $currentYear = (int) date('Y');
            $data['year'] =$currentYear;
            $data['month']=0;
            $response = $this->getData(BUSINESSADMINDASHBOARD, $data);

            $spocs = $this->getData(ALLSPOCS, $data);
            $response1 = $this->getData(BUSINESSADMINBOOKINGANALYTICSDETAILS, $data);
            
            //var_dump($response1); die;

            return new ViewModel(array(
                'details' => $response,
                'spocs' => $spocs,
                'bookingDetails' => $response1,
            ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function profileAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $getRequest = new Request();
            $getRequest->setUri(BUSINESSADMINPROFILE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();

            // return new ViewModel();
            return new ViewModel(array(
                'details' => $response
            ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function ratesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(RATES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'rates' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadTaxiRatesAction()
    {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'Admin';
            $data['is_download'] = '1';

            $getRequest = new Request();
            $getRequest->setUri(RATES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            $data = $r['response']['Rates'];

            function cleanData(&$str)
            {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if (strstr($str, '"'))
                    $str = '"' . str_replace('"', '""', $str) . '"';
            }

            $filename = "Company_Rates.csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function businessadminChangepasswordAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['current_password'] = $request->getPost('current_password');
            $data['new_password'] = $request->getPost('new_password');
            $data['confirm_new_password'] = $request->getPost('confirm_new_password');

            $getRequest = new Request();
            $getRequest->setUri(CHANGEPASSWORD);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Password Updated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('get-businessadmin-profile');
            } else {
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('get-businessadmin-profile');
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function businessadminLogoutAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $getRequest = new Request();
            $getRequest->setUri(BUSINESSADMINLOGOUT);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            
            $login_path = 'landing-login';
            if($_COOKIE['is_frro'] == '1' || $_COOKIE['is_frro'] == 1){
                $login_path = 'landing-frro-login';
            }else{
                $login_path = 'landing-login';
            }
            
            
            if ($r['error'] == "") {
                unset($_COOKIE['access_token_business_admin']);
                setcookie('access_token_business_admin', '', time() - 3600);

                unset($_COOKIE['business_admin']);
                setcookie('business_admin', '', time() - 3600);

                unset($_COOKIE['business_name']);
                setcookie('business_name', '', time() - 3600);

                unset($_COOKIE['business_budget']);
                setcookie('business_budget', '', time() - 3600);

                unset($_COOKIE['business_email']);
                setcookie('business_email', '', time() - 3600);

                unset($_COOKIE['has_auth_level']);
                setcookie('has_auth_level', '', time() - 3600);

                unset($_COOKIE['is_radio']);
                setcookie('is_radio', '', time() - 3600);

                unset($_COOKIE['is_local']);
                setcookie('is_local', '', time() - 3600);

                unset($_COOKIE['is_outstation']);
                setcookie('is_outstation', '', time() - 3600);

                unset($_COOKIE['is_bus']);
                setcookie('is_bus', '', time() - 3600);

                unset($_COOKIE['has_assessment_codes']);
                setcookie('has_assessment_codes', '', time() - 3600);

                unset($_COOKIE['has_billing_spoc_auth_level']);
                setcookie('has_billing_spoc_auth_level', '', time() - 3600);

                unset($_COOKIE['has_billing_admin_auth_level']);
                setcookie('has_billing_admin_auth_level', '', time() - 3600);

                //var_dump($r); die;
                return $this->redirect()->toRoute($login_path);
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function getBusinessadminSignupAction()
    {
        if (! isset($_COOKIE['business_admin'])) {
            return new ViewModel();
        } else
            return $this->redirect()->toRoute('businessadmin-home');
    }

    public function postBusinessadminSignupAction()
    {
        $request = $this->getRequest();

        $data['corporate_name'] = $request->getPost('corporate_name');
        $data['corporate_code'] = $request->getPost('corporate_code');
        $data['contact_name'] = $request->getPost('contact_name');
        $data['contact_no'] = $request->getPost('contact_no');

        $data['email'] = $request->getPost('email');
        $data['password'] = $request->getPost('password');
        $data['billing_name'] = $request->getPost('billing_name');
        $data['billing_address_line1'] = $request->getPost('billing_address_line1');

        $data['billing_address_line2'] = $request->getPost('billing_address_line2');
        $data['billing_address_line3'] = $request->getPost('billing_address_line3');
        $data['has_auth_level'] = $request->getPost('has_auth_level');
        $data['has_billing_spoc_auth_level'] = $request->getPost('has_billing_spoc_auth_level');

        $data['has_billing_admin_auth_level'] = $request->getPost('has_billing_admin_auth_level');
        $data['has_assessment_codes'] = $request->getPost('has_assessment_codes');
        $data['is_radio'] = $request->getPost('is_radio');
        $data['is_local'] = $request->getPost('is_local');

        $data['is_outstation'] = $request->getPost('is_outstation');
        $data['is_bus'] = $request->getPost('is_bus');

        $getRequest = new Request();
        $getRequest->setUri(BUSINESSADMINSIGNUP);
        $getRequest->setMethod('POST');
        $getRequest->setPost(new Parameters($data));
        $client = new Client();
        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);

        if ($r['error'] == "") {
            $m = "Registered Successfully";

            $cookie_name4 = "success";
            $cookie_value4 = $m;
            setcookie($cookie_name4, $cookie_value4, time() + 2);

            return $this->redirect()->toRoute('landing-login');
        } else {
            $m = $r['error'];

            $cookie_name4 = "fail";
            $cookie_value4 = $m;
            setcookie($cookie_name4, $cookie_value4, time() + 2);

            return $this->redirect()->toRoute('get-businessadmin-signup');
        }
    }

    public function postBusinessadminForgotAction()
    {
        $request = $this->getRequest();

        $data['username'] = $request->getPost('username');

        $getRequest = new Request();
        $getRequest->setUri(BUSINESSADMINFORGOT);
        $getRequest->setMethod('POST');
        $getRequest->setPost(new Parameters($data));

        $client = new Client();

        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);

        if ($r['error'] == "") {

            $m = 'New Passorword Sent Successfully on ' . $data['username'];
            setcookie('forgotsuccess', $m, time() + 2, '/');
            return $this->redirect()->toRoute('landing-login');
        } else {
            $m = $r['error'];
            setcookie('forgoterror', $m, time() + 2, '/');
            return $this->redirect()->toRoute('landing-forgotpassword');
        }
    }

    // Taxi Bookings
    public function taxiBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'cadmin';
            $data['show_all_assessment_codes'] = '1';
            
            $response = $this->getData(ALLADMINTAXIBOOKINGS, $data);
            $employees = $this->getData(ALLEMPLOYEES, $data);
            $ass_codes = $this->getData(ASSESSMENTCODES, $data);


           

            $r = json_decode($response, true);

            $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array('bookings' => $response, 'employees' => $employees, 'ass_codes' => $ass_codes));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function busBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            
            $data['user_type'] = 'cadmin';
            $data['show_all_assessment_codes'] = '1';
            
			$ass_codes = $this->getData(ASSESSMENTCODES, $data);
			
            $response = $this->getData(ALLADMINBUSBOOKINGS, $data);

            $r = json_decode($response, true);

            // unset($_COOKIE['pending_invoices']);
            // setcookie('pending_invoices',json_encode($r['response']['PendingInvoices']));
            $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];

            // var_dump($_SESSION['pending_invoice']); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') 
            {
                return new ViewModel(array('bookings' => $response, 'ass_codes' => $ass_codes));
            } 
            else 
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess' => $m));
                $view->setTemplate('application/index/home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function trainBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            
            $data['user_type'] = 'cadmin';
            $data['show_all_assessment_codes'] = '1';
            
			$ass_codes = $this->getData(ASSESSMENTCODES, $data);
			
            $response = $this->getData(ALLADMINTRAINBOOKINGS, $data);

            $r = json_decode($response, true);

            // var_dump($response); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array('bookings' => $response, 'ass_codes' => $ass_codes));
            } 
            else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewTaxiBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $response = $this->getData(BOOKING, $data, 'POST');
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];
            // var_dump($pending_invoices); die;
            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;
            if ($r['response']['BookingDetail']['is_invoice'] == '1') {
                if ($r['response']['BookingDetail']['invoice_status'] == '2') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response,
                    'show_ctrl_btns' => $show_ctrl_btns,
                    'next_booking_id' => $next_booking_id,
                    'prev_booking_id' => $prev_booking_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/taxi-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $response = $this->getData(BUSBOOKING, $data, 'POST');
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];
            // var_dump($pending_invoices); die;
            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;
            if (count($r['response']['BookingDetail']['InvoiceDetail']) > 0) {
                if ($r['response']['BookingDetail']['InvoiceDetail'][0]['status'] == '2') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response,
                    'show_ctrl_btns' => $show_ctrl_btns,
                    'next_booking_id' => $next_booking_id,
                    'prev_booking_id' => $prev_booking_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/bus-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewTrainBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request();
            $getRequest->setUri(TRAINBOOKING);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-train-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    // Groups
    public function groupsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $getRequest = new Request();
            $getRequest->setUri(ALLGROUPS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'groups' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddGroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['group_name'] = $request->getPost('group_name');
            $data['budget'] = $request->getPost('budget');
            $data['auth_cid'] = $request->getPost('auth_cid');
            $data['auth_name'] = $request->getPost('auth_name');
            $data['auth_contact'] = $request->getPost('auth_contact');
            $data['auth_email'] = $request->getPost('auth_email');
            $data['auth_password'] = $request->getPost('auth_password');

            $tour_types = $request->getPost('tour_types');
            foreach ($tour_types as $tour_type) {
                $data[$tour_type] = '1';
            }
            // var_dump($data); die;

            $response = $this->getData(ADDGROUP, $data, 'POST');
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Group Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-groups');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/groups.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postEditGroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['group_id'] = $request->getPost('edit_group_id');
            $data['group_name'] = $request->getPost('edit_group_name');
            $data['budget'] = $request->getPost('edit_budget');
            $data['auth_name'] = $request->getPost('edit_auth_name');

            $is_radio = $request->getPost('edit_radio_extra');
            if ($is_radio == 'Yes') {
                $data['is_radio'] = '1';
            } else {
                $data['is_radio'] = '0';
            }

            $is_local = $request->getPost('edit_local_extra');
            if ($is_local == 'Yes') {
                $data['is_local'] = '1';
            } else {
                $data['is_local'] = '0';
            }

            $is_outstation = $request->getPost('edit_outstation_extra');
            if ($is_outstation == 'Yes') {
                $data['is_outstation'] = '1';
            } else {
                $data['is_outstation'] = '0';
            }

            $is_bus = $request->getPost('edit_bus_extra');
            if ($is_bus == 'Yes') {
                $data['is_bus'] = '1';
            } else {
                $data['is_bus'] = '0';
            }

            $is_train = $request->getPost('edit_train_extra');
            if ($is_train == 'Yes') {
                $data['is_train'] = '1';
            } else {
                $data['is_train'] = '0';
            }

            $is_hotel = $request->getPost('edit_hotel_extra');
            if ($is_hotel == 'Yes') {
                $data['is_hotel'] = '1';
            } else {
                $data['is_hotel'] = '0';
            }

            $is_flight = $request->getPost('edit_flight_extra');
            if ($is_flight == 'Yes') {
                $data['is_flight'] = '1';
            } else {
                $data['is_flight'] = '0';
            }

            $is_meal = $request->getPost('edit_meal_extra');
            if ($is_meal == 'Yes') {
                $data['is_meal'] = '1';
            } else {
                $data['is_meal'] = '0';
            }

            // var_dump($data); die;
            $getRequest = new Request();
            $getRequest->setUri(EDITGROUP);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Group Edited Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-groups');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-groups.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function deleteGroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $group_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('group_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['group_id'] = $group_id;

            $getRequest = new Request();
            $getRequest->setUri(DELGROUP);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-groups');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    // --------------------------------------Sub-Groups---------------------------------------//
    public function subgroupsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $getRequest = new Request();
            $getRequest->setUri(ALLSUBGROUPS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $getRequest = new Request();
            $getRequest->setUri(ALLGROUPS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response2 = $client->send($getRequest)->getBody();
            $r2 = json_decode($response2, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'subgroups' => $response,
                    'groups' => $response2
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddSubgroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['subgroup_name'] = $request->getPost('subgroup_name');
            $data['group_id'] = $request->getPost('group_id');
            $data['budget'] = $request->getPost('budget');

            $data['auth_cid'] = $request->getPost('auth_cid');
            $data['auth_name'] = $request->getPost('auth_name');
            $data['auth_contact'] = $request->getPost('auth_contact');
            $data['auth_email'] = $request->getPost('auth_email');
            $data['auth_password'] = $request->getPost('auth_password');

            $tour_types = $request->getPost('tour_types');
            foreach ($tour_types as $tour_type) {
                $data[$tour_type] = '1';
            }

            // var_dump($data); die;
            $response = $this->getData(ADDSUBGROUP, $data);

            $r = json_decode($response, true);

			//var_dump($r); die;
			
            if ($r['error'] == "") 
            {
                $m = "Sub-group Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-subgroups');
            } 
            else 
            {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/subgroups.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postEditSubgroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['subgroup_id'] = $request->getPost('edit_subgroup_id');
            $data['group_id'] = $request->getPost('edit_group_id');
            $data['subgroup_name'] = $request->getPost('edit_subgroup_name');
            $data['budget'] = $request->getPost('edit_budget');
            $data['auth_name'] = $request->getPost('edit_auth_name');

            $is_radio = $request->getPost('edit_radio_extra');
            if ($is_radio == 'Yes') {
                $data['is_radio'] = '1';
            } else {
                $data['is_radio'] = '0';
            }

            $is_local = $request->getPost('edit_local_extra');
            if ($is_local == 'Yes') {
                $data['is_local'] = '1';
            } else {
                $data['is_local'] = '0';
            }

            $is_outstation = $request->getPost('edit_outstation_extra');
            if ($is_outstation == 'Yes') {
                $data['is_outstation'] = '1';
            } else {
                $data['is_outstation'] = '0';
            }

            $is_bus = $request->getPost('edit_bus_extra');
            if ($is_bus == 'Yes') {
                $data['is_bus'] = '1';
            } else {
                $data['is_bus'] = '0';
            }
            $is_train = $request->getPost('edit_train_extra');
            if ($is_train == 'Yes') {
                $data['is_train'] = '1';
            } else {
                $data['is_train'] = '0';
            }

            $is_hotel = $request->getPost('edit_hotel_extra');
            if ($is_hotel == 'Yes') {
                $data['is_hotel'] = '1';
            } else {
                $data['is_hotel'] = '0';
            }

            $is_flight = $request->getPost('edit_flight_extra');
            if ($is_flight == 'Yes') {
                $data['is_flight'] = '1';
            } else {
                $data['is_flight'] = '0';
            }

            $is_meal = $request->getPost('edit_meal_extra');
            if ($is_meal == 'Yes') {
                $data['is_meal'] = '1';
            } else {
                $data['is_meal'] = '0';
            }

            $getRequest = new Request();
            $getRequest->setUri(EDITSUBGROUP);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Sub-group Edited Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-subgroups');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-subgroups.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function deleteSubgroupAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $subgroup_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('subgroup_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['subgroup_id'] = $subgroup_id;

            $getRequest = new Request();
            $getRequest->setUri(DELSUBGROUP);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-subgroups');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    // --------------------------------------Spocs---------------------------------------//
    public function spocsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $getRequest = new Request();
            $getRequest->setUri(ALLSUBGROUPS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response2 = $client->send($getRequest)->getBody();

            $getRequest3 = new Request();
            $getRequest3->setUri(DEACTIVATEDSPOCS);
            $getRequest3->setMethod('POST');
            $getRequest3->setPost(new Parameters($data));
            $client3 = new Client();
            $response3 = $client3->send($getRequest3)->getBody();

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'employees' => $response,
                    'subgroups' => $response2,
                    'acquirespoc' => $response3
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function editSpocAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $is_employee_self_spoc = $_COOKIE['is_employee_self_spoc'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['user_id'] = $request->getPost('user_id');
                $data['user_cid'] = $request->getPost('user_cid');
                $data['user_name'] = $request->getPost('user_name');
                $data['user_contact'] = $request->getPost('user_contact');
                $data['email'] = $request->getPost('user_email');
                $data['status'] = $request->getPost('status');

                $tour_types = $request->getPost('tour_types');
                foreach ($tour_types as $tour_type) {
                    $data[$tour_type] = '1';
                }

                $data['date_of_birth'] = $request->getPost('date_of_birth');
                $data['home_city'] = $request->getPost('home_city');
                $data['department'] = $request->getPost('department');
                $data['designation'] = $request->getPost('designation');
                $data['band'] = $request->getPost('band');
                $data['cost_centre_code'] = $request->getPost('cost_centre_code');

                // var_dump($data); die;
                if($is_employee_self_spoc == '1')
                {
                    $response = $this->getData(EDITUSER, $data);
                }
                else
                {
                    $response = $this->getData(EDITSPOC, $data);
                }
                
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];

                if ($err) {
                    setcookie("fail", $err, time() + 2, "/");
                    return $this->redirect()->toRoute('businessadmin-spocs');
                } else {
                    setcookie("success", "SPOC Edited Successfully", time() + 2, "/");
                    return $this->redirect()->toRoute('businessadmin-spocs');
                }
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddSpocAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $is_employee_self_spoc = $_COOKIE['is_employee_self_spoc'];
            if ($is_employee_self_spoc == '1')
                $data['has_single_employee'] = '1';
            else
                $data['has_single_employee'] = '0';
            $data['user_cid'] = $request->getPost('user_cid');
            $data['user_name'] = $request->getPost('user_name');
            $data['user_contact'] = $request->getPost('user_contact');
            $data['email'] = $request->getPost('email');
            $data['username'] = $request->getPost('username');
            $data['subgroup_id'] = $request->getPost('subgroup_id');
            $data['gender'] = $request->getPost('gender');
            $data['status'] = $request->getPost('status');

            $data['acquired_spoc_id'] = $request->getPost('acquired_spoc_id');

            $tour_types = $request->getPost('tour_types');
            foreach ($tour_types as $tour_type) {
                $data[$tour_type] = '1';
            }
            
            //var_dump($data); die;
            $data['date_of_birth'] = $request->getPost('date_of_birth');
            $data['home_city'] = $request->getPost('home_city');
            $data['department'] = $request->getPost('department');
            $data['designation'] = $request->getPost('designation');
            $data['band'] = $request->getPost('band');
            $data['cost_centre_code'] = $request->getPost('cost_centre_code');

            // var_dump($data); die;
            if($is_employee_self_spoc == '1')
            {
                $response = $this->getData(ADDUSER, $data);
            }
            else
            {
                $response = $this->getData(ADDSPOC, $data);
            }
            $r = json_decode($response, true);

            //var_dump($r); die;
            if ($r['error'] == "") {
                $m = "User Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 20, "/");

                return $this->redirect()->toRoute('businessadmin-spocs');
            } else {
                $m = $r['error'];
                setcookie("fail", $m, time() + 20, "/");
                return $this->redirect()->toRoute('businessadmin-spocs');
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postEditSpocAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_id'] = $request->getPost('edit_spoc_id');
            $data['user_cid'] = $request->getPost('edit_user_cid');
            $data['subgroup_id'] = $request->getPost('edit_subgroup_id');
            $data['user_name'] = $request->getPost('edit_user_name');
            $data['user_contact'] = $request->getPost('edit_user_contact');
            $data['email'] = $request->getPost('edit_email');
            $data['budget'] = '0';
            $data['status'] = $request->getPost('edit_status');

            $is_radio = $request->getPost('edit_radio_extra');
            if ($is_radio == 'Yes') {
                $data['is_radio'] = '1';
            } else {
                $data['is_radio'] = '0';
            }

            $is_local = $request->getPost('edit_local_extra');
            if ($is_local == 'Yes') {
                $data['is_local'] = '1';
            } else {
                $data['is_local'] = '0';
            }

            $is_outstation = $request->getPost('edit_outstation_extra');
            if ($is_outstation == 'Yes') {
                $data['is_outstation'] = '1';
            } else {
                $data['is_outstation'] = '0';
            }

            $is_bus = $request->getPost('edit_bus_extra');
            if ($is_bus == 'Yes') {
                $data['is_bus'] = '1';
            } else {
                $data['is_bus'] = '0';
            }

            $is_train = $request->getPost('edit_train_extra');
            if ($is_train == 'Yes') {
                $data['is_train'] = '1';
            } else {
                $data['is_train'] = '0';
            }

            $is_hotel = $request->getPost('edit_hotel_extra');
            if ($is_hotel == 'Yes') {
                $data['is_hotel'] = '1';
            } else {
                $data['is_hotel'] = '0';
            }

            $is_flight = $request->getPost('edit_flight_extra');
            if ($is_flight == 'Yes') {
                $data['is_flight'] = '1';
            } else {
                $data['is_flight'] = '0';
            }

            $is_meal = $request->getPost('edit_meal_extra');
            if ($is_meal == 'Yes') {
                $data['is_meal'] = '1';
            } else {
                $data['is_meal'] = '0';
            }

            $getRequest = new Request();
            $getRequest->setUri(EDITSPOC);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Spoc Edited Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-spocs');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-spocs.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function deleteSpocAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $spoc_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('spoc_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['employee_id'] = $spoc_id;

            $getRequest = new Request();
            $getRequest->setUri(DELSPOC);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-spocs');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    // Invoices
    public function businessadminInvoicesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            /*
             * echo $data['type'];
             * die();
             */

            $getRequest = new Request();
            $getRequest->setUri(ALLADMININVOICES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function businessadminBusInvoicesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;

            $getRequest = new Request();
            $getRequest->setUri(ALLADMINBUSINVOICES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    // --------------------------------------Employees(People)---------------------------------------//
    public function employeesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';
            
            $getRequest = new Request();
            $getRequest->setUri(ALLEMPLOYEES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response2 = $client->send($getRequest)->getBody();
            $r2 = json_decode($response2, true);
            
            $cities = $this->getData(ALLCITIES,$data);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'employees' => $response,
                    'spocs' => $response2,
                    'cities'=>$cities
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddEmployeeAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['people_cid'] = $request->getPost('people_cid');
            $data['people_name'] = $request->getPost('people_name');
            $data['people_contact'] = $request->getPost('people_contact');
            $data['people_email'] = $request->getPost('people_email');
            $data['user_id'] = $request->getPost('user_id');
            
            $data['date_of_birth'] = $request->getPost('date_of_birth');
            $data['gender'] = $request->getPost('gender');
            $data['home_city'] = $request->getPost('home_city');
            $data['aadhar_card_number'] = $request->getPost('aadhar_card_number');

            $getRequest = new Request();
            $getRequest->setUri(ADDEMPLOYEE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Employee Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-employees');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-employees.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function addEmployeeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['people_cid'] = $request->getPost('people_cid');
                $data['people_name'] = $request->getPost('people_name');
                $data['people_contact'] = $request->getPost('people_contact');
                $data['people_email'] = $request->getPost('people_email');
                $data['user_id'] = $request->getPost('user_id');
                
                $data['date_of_birth'] = $request->getPost('date_of_birth');
                $data['gender'] = $request->getPost('gender');
                $data['home_city'] = $request->getPost('home_city');
                $data['aadhar_card_number'] = $request->getPost('aadhar_card_number');

                $getRequest = new Request();
                $getRequest->setUri(ADDEMPLOYEE);
                $getRequest->setMethod('POST');
                $getRequest->setPost(new Parameters($data));

                $client = new Client();
                $response = $client->send($getRequest)->getBody();
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                // var_dump($r); die;
            }

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            if ($err) {
                /*
                 * $view = new ViewModel(array('err'=>$err, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("fail", $err, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-employees');
            } elseif ($mess) {
                /*
                 * $view = new ViewModel(array('mess'=>$mess, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("success", $mess, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-employees');
            } else
                return new ViewModel(array(
                    'spocs' => $spocs
                ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function editEmployeeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['people_id'] = $request->getPost('people_id');
                $data['people_cid'] = $request->getPost('people_cid');
                $data['people_name'] = $request->getPost('people_name');
                $data['people_contact'] = $request->getPost('people_contact');
                $data['people_email'] = $request->getPost('people_email');
                $data['spoc_id'] = $request->getPost('spoc_id');
                $data['is_active'] = $request->getPost('is_active');
                
                $data['date_of_birth'] = $request->getPost('date_of_birth');
                $data['gender'] = $request->getPost('gender');
                $data['home_city'] = $request->getPost('home_city');
                $data['aadhar_card_number'] = $request->getPost('aadhar_card_number');

                // var_dump($data); die;

                $getRequest = new Request();
                $getRequest->setUri(EDITEMPLOYEE);
                $getRequest->setMethod('POST');
                $getRequest->setPost(new Parameters($data));
                $client = new Client();
                $response = $client->send($getRequest)->getBody();
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                // var_dump($r); die;
            }

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            $getRequest = new Request();
            $getRequest->setUri(EMPLOYEE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $people = $client->send($getRequest)->getBody();
            $r = json_decode($people, true);

            if ($r['error'] != "")
                $err = $r['error'];

            if ($err) {
                /*
                 * $view = new ViewModel(array('err'=>$err,'people'=>$people, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("fail", $err, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-employees');
            } elseif ($mess) {
                /*
                 * $view = new ViewModel(array('mess'=>$mess,'people'=>$people, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("success", $mess, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-employees');
            } else
                return new ViewModel(array(
                    'people' => $people,
                    'spocs' => $spocs
                ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function deleteEmployeeAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $people_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('people_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['people_id'] = $people_id;

            $getRequest = new Request();
            $getRequest->setUri(DELEMPLOYEE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-employees');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    /* ------------------------------------Assessment Codes -------------------------------------------- */
    public function assessmentCodesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['admin_id'] = $_COOKIE['business_admin'];
            $data['user_type'] = 'cadmin';
            $getRequest = new Request();
            $getRequest->setUri(ASSESSMENTCODES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'ass_codes' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddAssessmentCodeAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['assessment_code'] = $request->getPost('assessment_code');
            $data['code_desc'] = $request->getPost('code_desc');
            $data['from_date'] = $request->getPost('from_date');
            $data['to_date'] = $request->getPost('to_date');
            $data['service_from_date'] = $request->getPost('service_from_date');
            $data['service_to_date'] = $request->getPost('service_to_date');
            // var_dump($data); die;
            $response = $this->getData(ADDASSESSMENTCODE, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Assessment Code Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-assessment-codes');
            } else {
                $m = $r['error'];

                setcookie('fail', $m, time() + 2, '/');
                return $this->redirect()->toRoute('businessadmin-assessment-codes');
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function addAssessmentCodeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['assessment_code'] = $request->getPost('assessment_code');
                $data['code_desc'] = $request->getPost('code_desc');
                $data['from_date'] = $request->getPost('from_date');
                $data['to_date'] = $request->getPost('to_date');
                $data['service_from_date'] = $request->getPost('service_from_date');
                $data['service_to_date'] = $request->getPost('service_to_date');

                // var_dump($data); die;

                $getRequest = new Request();
                $getRequest->setUri(ADDASSESSMENTCODE);
                $getRequest->setMethod('POST');
                $getRequest->setPost(new Parameters($data));

                $client = new Client();
                $response = $client->send($getRequest)->getBody();
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                // var_dump($r); die;
            }

            if ($err) {
                $view = new ViewModel(array(
                    'err' => $err
                ));
                return $view;
            } elseif ($mess) {
                $view = new ViewModel(array(
                    'mess' => $mess
                ));
                return $view;
            } else
                return new ViewModel();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function editAssessmentCodeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['assessment_id'] = $request->getPost('assessment_id');
                $data['assessment_code'] = $request->getPost('assessment_code');
                $data['old_assessment_code'] = $request->getPost('old_assessment_code');
                $data['code_desc'] = $request->getPost('code_desc');
                $data['from_date'] = $request->getPost('from_date');
                $data['to_date'] = $request->getPost('to_date');
                $data['service_from_date'] = $request->getPost('service_from_date');
                $data['service_to_date'] = $request->getPost('service_to_date');
                $data['is_active'] = $request->getPost('is_active');

                // var_dump($data); die;
                $response = $this->getData(EDITASSESSMENTCODE, $data);
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                // var_dump($r); die;
            }

            $assessment = $this->getData(VIEWASSESSMENTCODE, $data);
            $r = json_decode($assessment, true);

            if ($r['error'] != "")
                $err = $r['error'];

            if ($r['error'] != "")
                $err = $r['error'];

            if ($err) {
                setcookie("fail", $err, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-assessment-codes');
            } elseif ($mess) {
                setcookie("success", $mess, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-assessment-codes');
            } else
                return new ViewModel(array(
                    'assessment' => $assessment
                ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadBookingReportAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();

            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');

            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;

            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');

            $data['date_type'] = $request->getPost('date_type');
            $data['people_id'] = $request->getPost('people_id');
            $data['ass_code'] = $request->getPost('ass_code');

            //var_dump($data); die;

            $response = $this->getData(ADMINBOOKINGREPORT, $data, 'POST');
            $r = json_decode($response, true);

            //var_dump($r); die;

            $data = $r['response']['Bookings'];

            // var_dump($data); die;

            $filename = "Bookings_" . time() . ".csv";

            
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadBusbookingReportAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');

            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;

            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');

            $data['date_type'] = $request->getPost('date_type');
            $data['ass_code'] = $request->getPost('ass_code');

            $response = $this->getData(ADMINBUSBOOKINGREPORT, $data, 'POST');

            $r = json_decode($response, true);

            // var_dump($r); die;

            $data = $r['response']['Bookings'];

            $filename = "BusBookings_" . time() . ".csv";

            /*
             * header("Content-Disposition: attachment; filename=\"$filename\"");
             * header("Content-Type: application/vnd.ms-excel");
             * //header("Content-Type: application/octet-stream");
             *
             * $flag = false;
             * foreach($data as $row)
             * {
             * if(!$flag) {
             * echo implode("\t", array_keys($row)) . "\r\n";
             * $flag = true;
             * }
             * echo implode("\t", array_values($row)) . "\r\n";
             * }
             */
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadTrainBookingReportAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');

            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;

            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');

            $data['date_type'] = $request->getPost('date_type');
            $data['ass_code'] = $request->getPost('ass_code');

            
        
            $train_bookings = $this->getData(ADMINTRAINBOOKINGREPORT, $data);
            $r = json_decode($train_bookings, true);

            //var_dump($r); die;

            $data = $r['response']['Bookings'];

            $filename = "TrainBookings_" . time() . ".csv";

            /*
             * header("Content-Disposition: attachment; filename=\"$filename\"");
             * header("Content-Type: application/vnd.ms-excel");
             * //header("Content-Type: application/octet-stream");
             *
             * $flag = false;
             * foreach($data as $row)
             * {
             * if(!$flag) {
             * echo implode("\t", array_keys($row)) . "\r\n";
             * $flag = true;
             * }
             * echo implode("\t", array_values($row)) . "\r\n";
             * }
             */
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadHotelBookingReportAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');

            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;

            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');

            $data['date_type'] = $request->getPost('date_type');
            $data['ass_code'] = $request->getPost('ass_code');
            
            //var_dump($data); die;

            $hotel_bookings = $this->getData(ADMINHOTELBOOKINGREPORT, $data);
            $r = json_decode($hotel_bookings, true);

            //var_dump($hotel_bookings); die;

            $data = $r['response']['Bookings'];

            $filename = "HotelBookings_" . time() . ".csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    function cleanData(&$str)
    {
        $str = preg_replace("/\t/", "\\t", $str);
        $str = preg_replace("/\r?\n/", "\\n", $str);
        if (strstr($str, '"'))
            $str = '"' . str_replace('"', '""', $str) . '"';
    }

    // Billings
    public function clearTaxiInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $invoice_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('invoice_id');
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(CLEARINVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Approved Successfully";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);

                return $this->redirect()->toRoute('businessadmin-invoices', array(
                    'type' => $type
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function commentInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('txt_comment');
            $data['rejected_by'] = 'Admin';

            $pending_invoices = json_decode($_COOKIE['pending_invoices']);

            $booking_id = $request->getPost('booking_id');
            $booking_type = $request->getPost('booking_type');

            $reject_api = "";
            $view_booking_route = "";
            $bookings_route = "";

            switch ($booking_type) {
                case 'taxi':
                    {
                        $reject_api = COMMENTINVOICE;
                        $view_booking_route = "view-taxi-booking-businessadmin";
                        $bookings_route = "businessadmin-taxi-bookings";
                        break;
                    }
                case 'bus':
                    {
                        $reject_api = COMMENTBUSINVOICE;
                        $view_booking_route = "view-bus-booking-businessadmin";
                        $bookings_route = "businessadmin-bus-bookings";
                        break;
                    }
                case 'train':
                    {
                        $reject_api = COMMENTTRAININVOICE;
                        $view_booking_route = "view-train-booking-businessadmin";
                        $bookings_route = "businessadmin-train-bookings";
                        break;
                    }
                case 'hotel':
                    {
                        $reject_api = COMMENTHOTELINVOICE;
                        $view_booking_route = "view-hotel-booking-businessadmin";
                        $bookings_route = "businessadmin-hotel-bookings";
                        break;
                    }
                case 'flight':
                    {
                        $reject_api = COMMENTFLIGHTINVOICE;
                        $view_booking_route = "view-flight-booking-businessadmin";
                        $bookings_route = "businessadmin-flight-bookings";
                        break;
                    }
                default:
                    {
                        return $this->redirect()->toRoute('businessadmin-home');
                    }
            }

            $pos = array_search($booking_id, $pending_invoices);
            $next_booking_id = 0;
            /*
             * if($pos < (count($pending_invoices) - 1))
             * $next_booking_id = $pending_invoices[$pos + 1];
             */

            $response = $this->getData($reject_api, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                // unset($pending_invoices[$pos]);
                $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                if (count($r['response']['PendingInvoices'] > 0))
                    $next_booking_id = $r['response']['PendingInvoices'][0];
                setcookie('pending_invoices', $pending_invoices);
                if ($next_booking_id > 0)
                    return $this->redirect()->toRoute($view_booking_route, array(
                        'booking_id' => $next_booking_id
                    ));
                else
                    return $this->redirect()->toRoute($bookings_route);
            } else {
                $m = $r['error'];
                $view = new ViewModel(array(
                    'mess' => $m
                ));
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function clearInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $invoice_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('invoice_id');
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');
            $booking_type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Admin';

            $approve_api = "";
            $view_booking_route = "";
            $bookings_route = "";

            switch ($booking_type) {
                case 'taxi':
                    {
                        $approve_api = CLEARINVOICE;
                        $view_booking_route = "view-taxi-booking-businessadmin";
                        $bookings_route = "businessadmin-taxi-bookings";
                        break;
                    }
                case 'bus':
                    {
                        $approve_api = CLEARBUSINVOICE;
                        $view_booking_route = "view-bus-booking-businessadmin";
                        $bookings_route = "businessadmin-bus-bookings";
                        break;
                    }
                case 'train':
                    {
                        $approve_api = CLEARTRAININVOICE;
                        $view_booking_route = "view-train-booking-businessadmin";
                        $bookings_route = "businessadmin-train-bookings";
                        break;
                    }
                case 'hotel':
                    {
                        $approve_api = CLEARHOTELINVOICE;
                        $view_booking_route = "view-hotel-booking-businessadmin";
                        $bookings_route = "businessadmin-hotel-bookings";
                        break;
                    }
                case 'flight':
                    {
                        $approve_api = CLEARBUSINVOICE;
                        $view_booking_route = "view-flight-booking-businessadmin";
                        $bookings_route = "businessadmin-flight-bookings";
                        break;
                    }
                default:
                    {
                        return $this->redirect()->toRoute('businessadmin-home');
                    }
            }

            $pending_invoices = $_SESSION['pending_invoices'];

            $pos = array_search($booking_id, $pending_invoices);
            $next_booking_id = 0;
            /*
             * if($pos < (count($pending_invoices) - 1))
             * $next_booking_id = $pending_invoices[$pos + 1];
             */

            $response = $this->getData($approve_api, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                // var_dump($r['response']['PendingInvoices']); die;
                $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                if (count($r['response']['PendingInvoices'] > 0))
                    $next_booking_id = $r['response']['PendingInvoices'][0];
                if ($next_booking_id > 0)
                    return $this->redirect()->toRoute($view_booking_route, array(
                        'booking_id' => $next_booking_id
                    ));
                else
                    return $this->redirect()->toRoute($bookings_route);
            } else {
                return $this->redirect()->toRoute($bookings_route);
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function clearTrainInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $invoice_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('invoice_id');
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(CLEARTRAININVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Approved Successfully";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2, '/');

                return $this->redirect()->toRoute('businessadmin-train-invoices', array(
                    'type' => $type
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/train-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function clearHotelInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $invoice_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('invoice_id');
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(CLEARHOTELINVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $m = "Approved Successfully";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2, '/');

                return $this->redirect()->toRoute('businessadmin-hotel-invoices', array(
                    'type' => $type
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/hotel-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function commentTaxiInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(COMMENTINVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-invoices', array(
                    'type' => '2'
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function commentTrainInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(COMMENTTRAININVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-train-invoices', array(
                    'type' => '2'
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-train-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function commentHotelInvoiceAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(COMMENTHOTELINVOICE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessadmin-hotel-invoices', array(
                    'type' => '2'
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-hotel-invoices.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function billsAction()
    {
        if (isset($_COOKIE['business_admin'])) 
        {
            
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            // 1-Unpaid, 2-Paid
            $data['type'] = '0';
            

            $data['user'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(ALLBILLS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            //print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bills' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function clientBillsAction()
    {
        if (isset($_COOKIE['business_admin'])) 
        {
            
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            // 1-Unpaid, 2-Paid
            $data['type'] = '0';
            

            $data['user'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(ALLOFFLINEBILLS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            
           

            $client = new Client();
            // var_dump($client);die;

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bills' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function verifiedBillAction()
    {
        if (isset($_COOKIE['business_admin'])) 
        {
            $request = $this->getRequest();
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            
            $data['verify_bill_id'] = $request->getPost('bill_id');
            $data['comment'] = $request->getPost('comment');
            $data['approve_email'] = $request->getPost('approve_email');
            
            $data['user'] = 'Admin';

            $getRequest = new Request();
            $getRequest->setUri(VERIFIEDBILL);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            
           

            $client = new Client();
            // var_dump($client);die;

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;
            
            $getRequest1 = new Request();
            $getRequest1->setUri(ALLOFFLINEBILLS);
            $getRequest1->setMethod('POST');
            $getRequest1->setPost(new Parameters($data));
            
           

            $client1 = new Client();
            // var_dump($client);die;

            $response1 = $client1->send($getRequest1)->getBody();
            $r = json_decode($response1, true);
            

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view = new ViewModel(array(
                    'bills' => $response1,
                    'type' => $data['type']
                ));
                $view->setTemplate('application/index/client-bills.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusinessadminBillAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['bill_id'] = $bill_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEWBILL);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'details' => $response,
                    'bill_id' => $bill_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusinessadminBusBillAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['bill_id'] = $bill_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEWBILL);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'details' => $response,
                    'bill_id' => $bill_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewTrainBillAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['bill_id'] = $bill_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEWBILL);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'details' => $response,
                    'bill_id' => $bill_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function getCommentAdminAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $invoice_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('invoice_id');
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            return new ViewModel(array(
                'invoice_id' => $invoice_id,
                'type' => $type
            ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function trainInvoicesAction()
    {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_COOKIE['access_token_business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'cadmin';
            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;

            $_COOKIE['train_invoice_type'] = $data['type'];
            $getRequest = new Request();
            $getRequest->setUri(BUSINESSADMINALLTRAININVOICES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function taxiBookingSearchResultAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';

            $getRequest = new Request();
            $getRequest->setUri(ALLCITIES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $cities = $client->send($getRequest)->getBody();

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            $request = $this->getRequest();

            if (! empty($_POST)) {
                $data['booking_id'] = $request->getPost('booking_id');
                $data['pickup_date'] = $request->getPost('pickup_date');
                $data['city_id'] = $request->getPost('city_id');
                $data['pickup_location'] = $request->getPost('pickup_location');
                $data['spoc_id'] = $request->getPost('spoc_id');

                // Store in SESSION for back event
                $_SESSION['booking_id'] = $request->getPost('booking_id');
                $_SESSION['pickup_date'] = $request->getPost('pickup_date');
                $_SESSION['city_id'] = $request->getPost('city_id');
                $_SESSION['pickup_location'] = $request->getPost('pickup_location');
                $_SESSION['spoc_id'] = $request->getPost('spoc_id');
            } else {
                $data['booking_id'] = $_SESSION['booking_id'];
                $data['pickup_date'] = $_SESSION['pickup_date'];
                $data['city_id'] = $_SESSION['city_id'];
                $data['pickup_location'] = $_SESSION['pickup_location'];
                $data['spoc_id'] = $_SESSION['spoc_id'];
            }

            // var_dump($data);

            $getRequest = new Request();
            $getRequest->setUri(TAXIBOOKINGSEARCHRESULT);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'cities' => $cities,
                    'spocs' => $spocs
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/bookings.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function busBookingSearchResultAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';

            $getRequest = new Request();
            $getRequest->setUri(ALLCITIES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $cities = $client->send($getRequest)->getBody();

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            $request = $this->getRequest();

            if (! empty($_POST)) {
                $data['booking_id'] = $request->getPost('booking_id');
                $data['pickup_date'] = $request->getPost('pickup_date');
                $data['city'] = $request->getPost('city');
                $data['pnr_no'] = $request->getPost('pnr_no');
                $data['spoc_id'] = $request->getPost('spoc_id');

                // Store in SESSION for back event
                $_SESSION['booking_id'] = $request->getPost('booking_id');
                $_SESSION['pickup_date'] = $request->getPost('pickup_date');
                $_SESSION['city'] = $request->getPost('city');
                $_SESSION['pnr_no'] = $request->getPost('pnr_no');
                $_SESSION['spoc_id'] = $request->getPost('spoc_id');
            } else {
                $data['booking_id'] = $_SESSION['booking_id'];
                $data['pickup_date'] = $_SESSION['pickup_date'];
                $data['city'] = $_SESSION['city'];
                $data['pnr_no'] = $_SESSION['pnr_no'];
                $data['spoc_id'] = $_SESSION['spoc_id'];
            }

            // var_dump($_SESSION);

            $getRequest = new Request();
            $getRequest->setUri(BUSBOOKINGSEARCHRESULT);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'cities' => $cities,
                    'spocs' => $spocs
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/businessadmin-bus-bookings.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function trainBookingSearchResultAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';

            $getRequest = new Request();
            $getRequest->setUri(ALLCITIES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $cities = $client->send($getRequest)->getBody();

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            $request = $this->getRequest();

            if (! empty($_POST)) {
                $data['booking_id'] = $request->getPost('booking_id');
                $data['pickup_date'] = $request->getPost('pickup_date');
                $data['city'] = $request->getPost('city');
                $data['pnr_no'] = $request->getPost('pnr_no');
                $data['spoc_id'] = $request->getPost('spoc_id');

                // Store in SESSION for back event
                $_SESSION['booking_id'] = $request->getPost('booking_id');
                $_SESSION['pickup_date'] = $request->getPost('pickup_date');
                $_SESSION['city'] = $request->getPost('city');
                $_SESSION['pnr_no'] = $request->getPost('pnr_no');
                $_SESSION['spoc_id'] = $request->getPost('spoc_id');
            } else {
                $data['booking_id'] = $_SESSION['booking_id'];
                $data['pickup_date'] = $_SESSION['pickup_date'];
                $data['city'] = $_SESSION['city'];
                $data['pnr_no'] = $_SESSION['pnr_no'];
                $data['spoc_id'] = $_SESSION['spoc_id'];
            }

            // var_dump($_SESSION);

            $getRequest = new Request();
            $getRequest->setUri(TRAINBOOKINGSEARCHRESULT);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'cities' => $cities,
                    'spocs' => $spocs
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/train-bookings.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function hotelBookingSearchResultAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';

            $cities = $this->getData(ALLCITIES, $data);
            $spocs = $this->getData(ALLSPOCS, $data);

            $request = $this->getRequest();

            if (! empty($_POST)) {
                $data['booking_id'] = $request->getPost('booking_id');
                $data['checkin_date'] = $request->getPost('checkin_date');
                $data['city'] = $request->getPost('city');
                $data['hotel_name'] = $request->getPost('hotel_name');
                $data['spoc_id'] = $request->getPost('spoc_id');

                // Store in SESSION for back event
                $_SESSION['booking_id'] = $request->getPost('booking_id');
                $_SESSION['checkin_date'] = $request->getPost('checkin_date');
                $_SESSION['city'] = $request->getPost('city');
                $_SESSION['hotel_name'] = $request->getPost('hotel_name');
                $_SESSION['spoc_id'] = $request->getPost('spoc_id');
            } else {
                $data['booking_id'] = $_SESSION['booking_id'];
                $data['checkin_date'] = $_SESSION['checkin_date'];
                $data['city'] = $_SESSION['city'];
                $data['hotel_name'] = $_SESSION['hotel_name'];
                $data['spoc_id'] = $_SESSION['spoc_id'];
            }

            // var_dump($_SESSION);

            $response = $this->getData(HOTELBOOKINGSEARCHRESULT, $data);
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'cities' => $cities,
                    'spocs' => $spocs
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/hotel-bookings.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function flightBookingSearchResultAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';

            $getRequest = new Request();
            $getRequest->setUri(ALLCITIES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $cities = $client->send($getRequest)->getBody();

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $spocs = $client->send($getRequest)->getBody();

            $request = $this->getRequest();

            if (! empty($_POST)) {
                $data['booking_id'] = $request->getPost('booking_id');
                $data['pickup_date'] = $request->getPost('pickup_date');
                $data['city'] = $request->getPost('city');
                $data['pnr_no'] = $request->getPost('pnr_no');
                $data['spoc_id'] = $request->getPost('spoc_id');

                // Store in SESSION for back event
                $_SESSION['booking_id'] = $request->getPost('booking_id');
                $_SESSION['pickup_date'] = $request->getPost('pickup_date');
                $_SESSION['city'] = $request->getPost('city');
                $_SESSION['pnr_no'] = $request->getPost('pnr_no');
                $_SESSION['spoc_id'] = $request->getPost('spoc_id');
            } else {
                $data['booking_id'] = $_SESSION['booking_id'];
                $data['pickup_date'] = $_SESSION['pickup_date'];
                $data['city'] = $_SESSION['city'];
                $data['pnr_no'] = $_SESSION['pnr_no'];
                $data['spoc_id'] = $_SESSION['spoc_id'];
            }

            // var_dump($_SESSION);

            $getRequest = new Request();
            $getRequest->setUri(FLIGHTBOOKINGSEARCHRESULT);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'cities' => $cities,
                    'spocs' => $spocs
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/businessadmin-flight-bookings.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function hotelBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
			$data['user_type'] = 'cadmin';
            $data['show_all_assessment_codes'] = '1';
            
			$ass_codes = $this->getData(ASSESSMENTCODES, $data);
			
			//var_dump($ass_codes); die;
			
            $response = $this->getData(ALLADMINHOTELBOOKINGS, $data, 'POST');
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array('bookings' => $response, 'ass_codes' => $ass_codes));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewHotelBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request();
            $getRequest->setUri(HOTELBOOKING);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $response2 = $this->getData(BOOKINGPAYMENTREQUESTS, $data);
            $r2 = json_decode($response2, true);

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response,
                    'payments' => $response2
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-hotel-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function hotelInvoicesAction()
    {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_COOKIE['access_token_business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'cadmin';
            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;

            $_COOKIE['train_invoice_type'] = $data['type'];
            $getRequest = new Request();
            $getRequest->setUri(ALLHOTELINVOICES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessadmin/businessadmin/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadSpocsAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';
            $data['is_download'] = '1';

            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            $data = $r['response']['Employees'];

            function cleanData(&$str)
            {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if (strstr($str, '"'))
                    $str = '"' . str_replace('"', '""', $str) . '"';
            }

            $filename = "SPOCs.csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadEmployeesAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';
            $data['is_download'] = '1';

            $getRequest = new Request();
            $getRequest->setUri(ALLEMPLOYEES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            $data = $r['response']['People'];

            function cleanData(&$str)
            {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if (strstr($str, '"'))
                    $str = '"' . str_replace('"', '""', $str) . '"';
            }

            $filename = "Employees.csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadAssessmentCodesAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['admin_id'] = $_COOKIE['business_admin'];
            $data['user_type'] = 'cadmin';
            $data['is_download'] = '1';

            $getRequest = new Request();
            $getRequest->setUri(ASSESSMENTCODES);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;

            $data = $r['response']['AssCodes'];

            function cleanData(&$str)
            {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if (strstr($str, '"'))
                    $str = '"' . str_replace('"', '""', $str) . '"';
            }

            $filename = "Assessment-Codes.csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function flightBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $data['user_type'] = 'cadmin';
            $data['show_all_assessment_codes'] = '1';
            
			$ass_codes = $this->getData(ASSESSMENTCODES, $data);

            $response = $this->getData(ALLADMINFLIGHTBOOKINGS, $data);
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array('bookings' => $response, 'ass_codes' => $ass_codes, 'type' => $type));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewFlightBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request();
            $getRequest->setUri(FLIGHTBOOKING);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-flight-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function flightInvoicesAction()
    {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_COOKIE['access_token_business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'cadmin';
            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;

            $response = $this->getData(ALLFLIGHTINVOICES, $data, 'POST');

            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewFlightBillAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['bill_id'] = $bill_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEWBILL);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'details' => $response,
                    'bill_id' => $bill_id
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadFlightBookingReportAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');

            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;

            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');

            $data['date_type'] = $request->getPost('date_type');
            $data['ass_code'] = $request->getPost('ass_code');

            $flight_bookings = $this->getData(ADMINFLIGHTBOOKINGREPORT, $data);
            $r = json_decode($flight_bookings, true);

            // var_dump($r); die;

            $data = $r['response']['Bookings'];

            $filename = "FlightBookings_" . time() . ".csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');

            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            // return false;
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadBillReportAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');
            $bill_type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest();

            $data['user_type'] = 'cadmin';
            $data['bill_id'] = $bill_id;
            $data['bill_type'] = $bill_type;

            $response = $this->getData(BILL_REPORT, $data);
            $r = json_decode($response, true);

            if ($r['error'] != '') {
                setcookie("fail", "Bill Data Not Found", time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-bills');
            }

            $data = $r['response']['BillData'];
            if (count($data) == 0) {
                setcookie("fail", "Bill Data Not Found", time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-bills');
            }

            $bill_ref_no = $r['response']['bill_reference_no'];
            $filename = $bill_ref_no . ".csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');
            $flag = false;

            foreach ($data as $row) {
                if (! $flag) {
                    // display field/column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                // array_walk($row, 'cleanData');
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function waterBottleBookingsAction()
    {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_COOKIE['access_token_business_admin'])) {
            $status = $this->getEvent()
                ->getRouteMatch()
                ->getParam('status');
                
            $assessmentCode = $this->params()->fromQuery('assessment_code');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['assessment_code'] = $assessmentCode;
            $data['status'] = $status;

            $response = $this->getData(ALL_WATER_BOTTLE_BOOKINGS, $data);
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'status' => $status,
                    'assessment_codes'=>$assessmentCode
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadWaterBottleReportAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'admin';

            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['from_date'] = $request->getPost('from_date');
                $data['to_date'] = $request->getPost('to_date');
                $data['company_id'] = $_COOKIE['business_admin'];
                $data['city_id'] = 'all';
                $data['vendor_id'] = 'all';
                $data['status'] = $request->getPost('status');

                // var_dump($data); die;

                $response = $this->getData(WATER_BOTTLE_BOOKING_REPORT, $data);
                $r = json_decode($response, true);
                // var_dump($r); die;

                $booking_data = $r['response']['Bookings'];

                if ($r['error'] != "") {
                    $m = $r['error'];
                    setcookie("fail", $m, time() + 2, "/");
                    return $this->redirect()->toRoute('businessadmin-water-bottle-bookings');
                }
                if (count($booking_data) == 0) {
                    $m = "No Data Found";
                    setcookie("fail", $m, time() + 2, "/");
                    return $this->redirect()->toRoute('businessadmin-water-bottle-bookings');
                }
            }

            $filename = "Water_Bottle_Booking_Report_" . $data['assessment_date'] . "_" . $data['status'] . ".csv";

            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");

            $out = fopen("php://output", 'w');
            $flag = false;

            foreach ($booking_data as $row) {
                if (! $flag) {
                    // display field / column names as first row
                    fputcsv($out, array_keys($row), ',', '"');
                    $flag = true;
                }
                fputcsv($out, array_values($row), ',', '"');
            }

            fclose($out);
            exit();
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadBillPdfAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $bill_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('bill_id');
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $data['bill_id'] = $bill_id;

            // var_dump($data); die;
            $response = $this->getData(SAVE_BILL_PDF, $data);
            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] != '') {
                setcookie("fail", $r['error'], time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-bills');
            } else {
                // $html = $r['response']['bill_html'];
                $ref_no = $r['response']['bill_reference_no'];
                $filename = $r['response']['bill_file'];
                $fname = $ref_no . ".pdf";

                // echo $filename; die;

                if (file_exists($filename)) {
                    header('Content-Description: File Transfer');
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
                    header('Expires: 0');
                    header('Cache-Control: must-revalidate');
                    header('Pragma: public');
                    header('Content-Length: ' . filesize($filename));
                    readfile($filename);
                    exit();
                }
                /*
                 * $out = fopen($filename, 'r');
                 *
                 * header("Content-Type: application/pdf");
                 * header("Cache-Control: max-age=0");
                 * header("Accept-Ranges: none");
                 * header("Content-Disposition: attachment; filename=\"$fname\"");
                 * fclose($out);
                 * exit;
                 */
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function travelRequestCodesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['admin_id'] = $_COOKIE['business_admin'];
            $response = $this->getData(GET_ADMIN_TRAVEL_REQUEST_CODES, $data, 'POST');
            $r = json_decode($response, true);

            // var_dump($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'codes' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewTravelRequestCodeAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $tr_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('tr_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['tr_id'] = $tr_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEW_TRAVEL_REQUEST_CODE);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return new ViewModel(array(
                    'tr_code' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-travel-request-codes.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function mealBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $type = $this->getEvent()
                ->getRouteMatch()
                ->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            if (! $type)
                $data['type'] = '1';
            else
                $data['type'] = $type;

            $getRequest = new Request();
            $getRequest->setUri(ALLADMINMEALBOOKINGS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,
                    'type' => $data['type']
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewMealBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request();
            $getRequest->setUri(MEALBOOKING);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businesssadmin-meal-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function FRROBookingsAction()
    {
        if (isset($_COOKIE['business_admin'])) {

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $response = $this->getData(ALLADMINFRROBOOKINGS, $data);
            // var_dump($response); die;
            $r = json_decode($response, true);
            
            $types = $this->getData(ALLFRROREQUESTTYPE,$data);
            $status = $this->getData(GET_ALL_FRRO_STATUS, $data);

            // unset($_COOKIE['pending_invoices']);
            // setcookie('pending_invoices',json_encode($r['response']['PendingInvoices']));
            // $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];

            // var_dump($_SESSION['pending_invoice']); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'bookings' => $response,'types'=>$types,'status'=>$status
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewFrroBookingAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $booking_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('booking_id');

            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user_type'] = 'Admin';
            $data['booking_id'] = $booking_id;

            $getRequest = new Request();
            $getRequest->setUri(VIEW_FRRO_BOOKING);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $documents = $this->getData(ALL_FRRO_EMPLOYEE_DOCUMENT, $data);
            $logs = $this->getData(ALL_FRRO_ACTION_LOGS, $data);
            $pending_doc_logs = $this->getData(ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS,$data);
            $documents_latter = $this->getData(ALL_FRRO_REQUEST_LATTERS,$data);
            $office_status = $this->getData(ALL_FRRO_OFFICE_STATUS,$data);
            
            $emp = json_decode($documents, true);
            $data['employee_id'] = $emp['response']['Documents'][0]['employee_id'];
            $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
            // var_dump($r); die;
            if ($r['error'] == "") {
                return new ViewModel(array(
                    'booking' => $response,
                    'booking_id' => $data['booking_id'],
                    'documents' => $documents,
                    'logs' => $logs,'pending_doc_logs'=>$pending_doc_logs,'documents_latter'=>$documents_latter,
                    'office_status'=>$office_status,'emp_ques'=>$emp_ques
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/view-frro-booking.phtml'); // path to phtml file under view folder
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewEmployeeDetailsAction()
    {
        if(isset($_COOKIE['business_admin']))
        {
            $type = $this->getEvent()->getRouteMatch()->getParam('employee_id');
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            if(!$type)
                    $data['employee_id'] = '1';
            else
                    $data['employee_id'] = $type;

            $_SESSION['employee_id'] = $data['employee_id'];

            $response   = $this->getData(VIEW_EMPLOYEE_DETAILS,$data);
            $r          = json_decode($response, true);
            $documents = $this->getData(ALL_EMPLOYEE_DOCUMENT,$data);
            //var_dump($r);
            $emp = json_decode($documents, true);
            $data['employee_id'] = $emp['response']['Documents'][0]['employee_id'];
            $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
            if($r['error'] == "" || $r['error'] == 'No Result Found')
            {
                    return new ViewModel(array('employees'=> $response, 'emp_ques'=>$emp_ques, 'documents'=>$documents,'employee_id'=>$data['employee_id']));
            }

        }
        else
        return $this->redirect()->toRoute('landing-login'); 
    }
    
    
    public function downloadFrrobookingReportAction()
    {
        if(isset($_COOKIE['business_admin']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $request = $this->getRequest ();
            
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            $data['request_type'] = $request->getPost('request_type');
            $data['request_status'] = $request->getPost('request_status');
            
            $response = $this->getData(ADMIN_FRRO_BOOKING_REPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;

			if($r['error'] == '')
			{
				  $data = $r['response']['Bookings'];

	              $filename = "FRRO_Requests_" . time() . ".csv";

	              header("Content-Disposition: attachment; filename=\"$filename\"");
				  header("Content-Type: text/csv");

				  $out = fopen("php://output", 'w');

				  $flag = false;
				 
				  foreach($data as $row) {
				    if(!$flag) {
				      // display field/column names as first row
				      fputcsv($out, array_keys($row), ',', '"');
				      $flag = true;
				    }
				    //array_walk($row, 'cleanData');
				    fputcsv($out, array_values($row), ',', '"');
				  }

				  fclose($out);
				  //return false;
				  exit;
			}
			else
			{
				setcookie('fail','No Result Found',time()+2,'/');
                return $this->redirect()->toRoute('businessadmin-frro-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
    public function tcsTaxiEmployeesAction()
    {
        if (isset($_COOKIE['business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];
            $data['user'] = 'cadmin';
            
            $response2 = $this->getData(ALLSPOCS,$data);
            $r2 = json_decode($response2, true);
            $response = $this->getData(GET_ALL_TCS_TAXI_EMPLOYEES,$data);
            $r = json_decode($response, true);
            
            $cities = $this->getData(ALLCITIES,$data);
            //var_dump($cities); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                return new ViewModel(array(
                    'employees' => $response,
                    'spocs' => $response2,
                    'cities'=> $cities
                ));
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessadmin-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
    public function addTcsTaxiEmployeeAction()
    {
        if (isset($_COOKIE['access_token_business_admin'])) {
            $data['access_token'] = $_COOKIE['access_token_business_admin'];

            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                $request = $this->getRequest();
                $data['people_cid'] = $request->getPost('people_cid');
                $data['people_name'] = $request->getPost('people_name');
                $data['people_contact'] = $request->getPost('people_contact');
                $data['people_email'] = $request->getPost('people_email');
                $data['user_id'] = $request->getPost('user_id');
                
                $data['date_of_birth'] = $request->getPost('date_of_birth');
                $data['gender'] = $request->getPost('gender');
                $data['home_city'] = $request->getPost('home_city');
                $data['aadhar_card_number'] = $request->getPost('aadhar_card_number');
                $data['tagging_start_date'] = $request->getPost('tagging_start_date');
                $data['tagging_end_date'] = $request->getPost('tagging_end_date');
                                
                $response = $this->getData(ADD_TCS_TAXI_EMPLOYEE,$data);
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                // var_dump($r); die;
            }
            
            $spocs = $this->getData(ALLSPOCS,$data);

            if ($err) {
                /*
                 * $view = new ViewModel(array('err'=>$err, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("fail", $err, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-tcs-taxi-employees');
            } elseif ($mess) {
                /*
                 * $view = new ViewModel(array('mess'=>$mess, 'spocs' => $spocs));
                 * return $view;
                 */
                setcookie("success", $mess, time() + 2, "/");
                return $this->redirect()->toRoute('businessadmin-tcs-taxi-employees');
            } else
                return new ViewModel(array(
                    'spocs' => $spocs
                ));
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    private function getData($api_url, $data)
    {
        $getRequest = new Request();
        $getRequest->setUri($api_url);
        $getRequest->setMethod('POST');
        $getRequest->setPost(new Parameters($data));

        $client = new Client();
        $client->setOptions(array('maxredirects' => 0,'timeout' => 1800));
        $response = $client->send($getRequest)->getBody();
        return $response;
    }
}
