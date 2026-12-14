<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Businessspoc\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

ini_set('memory_limit', '-1');
ini_set('display_errors', 0);
//define ('API_BASE_URL', 'http://taxivaxi.in/business/api/'); //Live
//define ('API_BASE_URL', 'http://business.tv/api/'); //localhost
define ( 'BUSINESSAUTHSPOCHOME', API_BASE_URL.'spocDashboard');

//Employees
define ( 'ALLEMPLOYEES', API_BASE_URL.'getAllPeople' );

define ( 'BUSINESSSPOCPROFILE', API_BASE_URL.'viewSpocProfile' );
define ( 'CHANGEPASSWORD', API_BASE_URL.'spocChangePassword' );
define ( 'BUSINESSSPOCLOGIN', API_BASE_URL.'spoclogin' );
define ( 'BUSINESSSPOCLOGOUT', API_BASE_URL.'spoclogout' );
define ( 'BUSINESSSPOCFORGOT', API_BASE_URL.'spocforgot' );

define ( 'ALLSPOCBOOKINGS', API_TAXI_URL.'getAllSPOCTaxiBookings' );
define ( 'ALLSPOCBUSBOOKINGS', API_BUS_URL.'getAllSpocBusBookings' );
define ( 'ALLSPOCTRAINBOOKINGS', API_TRN_URL.'getAllSpocTrainBookings');
define ( 'ADDBOOKING', API_TAXI_URL.'addBooking' );
define ( 'ADDBUSBOOKING', API_BUS_URL.'addBusBooking' );
define ( 'ADDTRAINBOOKING', API_TRN_URL.'addTrainBooking' );
define ( 'BOOKING', API_TAXI_URL.'viewBookingTaxivaxi' );
define ( 'BUSBOOKING', API_BUS_URL.'viewBusBookingTaxivaxi' );
define ( 'TRAINBOOKING', API_TRN_URL.'viewTrainBookingTaxivaxi' );
define ( 'EDITBOOKING', API_TAXI_URL.'editBooking' );
define ( 'REJECTBOOKING', API_TAXI_URL.'rejectSpocBooking' );
define ( 'ADDTAXIFEEDBACKBOOKING', API_TAXI_URL.'addTaxiFeedbackBooking' );
define ( 'REJECTBUSBOOKING', API_BUS_URL.'rejectSpocBusBooking' );
define ( 'REJECTTRAINBOOKING', API_TRN_URL.'rejectSpocTrainBooking' );

define ( 'EMPLOYEEBYSPOC', API_BASE_URL.'employeeBySpoc' );

define ( 'ALLCITIES', API_BASE_URL.'getAllCities' );
define ( 'GET_ALL_ASSESSMENT_CITIES', API_BASE_URL.'getAllAssessmentCities' );
define ( 'ALLTAXITYPES', API_TAXI_URL.'getAllTaxiTypes' );
define ( 'GET_ALL_STATIONS', API_TRN_URL.'getAllStations' );

define ( 'ASSESSMENTCODES', API_BASE_URL.'getAllCodes' );

//Billings
define ( 'CLEARINVOICE', API_TAXI_URL.'spocClearInvoice' );
define ( 'COMMENTINVOICE', API_TAXI_URL.'spocCommentInvoice' );

define ( 'CLEARBUSINVOICE', API_BUS_URL.'spocClearBusInvoice' );
define ( 'COMMENTBUSINVOICE', API_BUS_URL.'spocCommentBusInvoice' );

define ( 'SPOCBOOKINGREPORT', API_TAXI_URL.'getSpocBookingReport' );
define ( 'SPOCBUSBOOKINGREPORT', API_BUS_URL.'getSpocBusBookingReport' );
define ( 'SPOCTRAINBOOKINGREPORT', API_TRN_URL.'getSpocTrainBookingReport' );

define ( 'CLEARTRAININVOICE', API_TRN_URL.'spocClearTrainInvoice' );
define ( 'COMMENTTRAININVOICE', API_TRN_URL.'spocCommentTrainInvoice' );

//Hotel
define ( 'ALLSPOCHOTELBOOKINGS', API_HOTEL_URL.'getAllSpocHotelBookings');
define ( 'ADDHOTELBOOKING', API_HOTEL_URL.'addHotelBooking' );
define ( 'ALLROOMTYPES', API_HOTEL_URL.'getAllRoomTypes' );
define ( 'HOTELBOOKING', API_HOTEL_URL.'viewHotelBooking' );
define ( 'REJECTHOTELBOOKING', API_HOTEL_URL.'rejectSpocHotelBooking' );
define ( 'ALLHOTELCITIES', API_HOTEL_URL.'getAllCities' );
define ( 'COMMENTHOTELINVOICE', API_HOTEL_URL.'spocCommentHotelInvoice' );
define ( 'CLEARHOTELINVOICE', API_HOTEL_URL.'spocClearHotelInvoice' );
define ( 'SPOCHOTELBOOKINGREPORT', API_HOTEL_URL.'getSpocHotelBookingReport' );
define ( 'ADDHOTELBOOKINGEMPLOYEES', API_HOTEL_URL.'addHotelBookingEmployees' );
define ( 'SPOC_EXTEND_HOTEL_BOOKING', API_HOTEL_URL.'spocExtenHotelBooking' );

//Meal
define ( 'ALLSPOCMEALBOOKINGS', API_MEAL_URL.'getAllSpocMealBookings');
define ( 'ADDMEALBOOKING', API_MEAL_URL.'addMealBooking' );
define ( 'MEALBOOKING', API_MEAL_URL.'viewMealBooking' );
define ( 'REJECTMEALBOOKING', API_MEAL_URL.'rejectSpocMealBooking' );
define ( 'ALLMEALCITIES', API_MEAL_URL.'getAllCities' );
define ( 'SPOCALLMEALINVOICES', API_MEAL_URL.'getAllMealInvoices' );
define ( 'COMMENTMEALINVOICE', API_MEAL_URL.'spocCommentMealInvoice' );
define ( 'CLEARMEALINVOICE', API_MEAL_URL.'spocClearMealInvoice' );
define ( 'ALL_DELIVERY_CENTERS', API_MEAL_URL.'getAllDeliveryCenters' );
define ( 'DELIVERY_CENTER_DETAILS', API_MEAL_URL.'getCenterDetails' );
define ( 'MEAL_BOOKING_UPDATE_MEAL_QUANTITY', API_MEAL_URL.'mealbookingupdatequantity' );


//Flight
define ( 'ALLSPOCFLIGHTBOOKINGS', API_FLIGHT_URL.'getAllSpocFlightBookings');
define ( 'ADDFLIGHTBOOKING', API_FLIGHT_URL.'addFlightBooking' );
define ( 'FLIGHTBOOKING', API_FLIGHT_URL.'viewFlightBooking' );
define ( 'REJECTFLIGHTBOOKING', API_FLIGHT_URL.'rejectSpocFlightBooking' );
define ( 'ALLFLIGHTCITIES', API_FLIGHT_URL.'getAllCities' );
define ( 'COMMENTFLIGHTINVOICE', API_FLIGHT_URL.'spocCommentFlightInvoice' );
define ( 'CLEARFLIGHTINVOICE', API_FLIGHT_URL.'spocClearFlightInvoice' );
define ( 'SPOCFLIGHTBOOKINGREPORT', API_FLIGHT_URL.'getSpocFlightBookingReport' );

//FRRO
define ( 'ALLSPOCFRROBOOKINGS', API_FRRO_URL.'getAllSpocFrroBookings');
define ( 'ALLFRROREQUESTTYPE', API_FRRO_URL.'getAllFrroRequestType');
define ( 'ADDFRROBOOKING', API_FRRO_URL.'addFrroBooking');
define ( 'VIEW_FRRO_BOOKING', API_FRRO_URL.'viewFrroBooking' );
define ( 'ALL_FRRO_EMPLOYEE_DOCUMENT', API_FRRO_URL.'getFrroBookingEmployeeDocument' );
define ( 'FRRO_BOOKING_UPDATE_DOCUMENT', API_FRRO_URL.'changeDocumentSpocFRROBooking' );
define ( 'SPOC_FRRO_BOOKING_REPORT', API_FRRO_URL.'getSpocFRROBookingReport' );
define ( 'FRRO_STATUS_BY_REQUEST_TYPE', API_FRRO_URL.'getFrroStatusByRequestType' );
define ( 'CANCELFRROBOOKING', API_FRRO_URL.'cancelSpocFrroBooking' );
define ( 'ALL_FRRO_ACTION_LOGS', API_FRRO_URL.'getFrroBookingActionLogs' );
define ( 'ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS', API_FRRO_URL.'getFrroBookingPendingDocumentActionLogs' );
define ( 'ALL_FRRO_REQUEST_LATTERS', API_FRRO_URL.'getFrroBookingRequestLatters');
define ( 'FRRO_BOOKING_UPDATE_DOCUMENT_LETTER', API_FRRO_URL.'changeDocumentLetterSpocFRROBooking' );
define ( 'ALL_FRRO_OFFICE_STATUS', API_FRRO_URL.'getFrroBookingOfficeStatus');
define ( 'FRRO_BOOKING_UPDATE_OFFICE_STATUS', API_FRRO_URL.'changeOfficeStatusSpocFRROBooking' );
define ( 'ALL_EMPLOYEE_DOCUMENT', API_FRRO_URL.'getEmployeeDocument' );
define ( 'VIEW_EMPLOYEE_DETAILS', API_COMPANY_URL.'viewEmployeeForFrro' );
define('GET_ALL_FRRO_STATUS', API_FRRO_URL.'getAllFrroRequestStatus' );
define('GET_EMPLOYEE_QUESTIONNAIRE_DETAILS', API_FRRO_URL.'getEmployeeQuestionnaireDetails' );

define ( 'TAXI_TCS_EMPLOYEE_BY_SPOC', API_BASE_URL.'taxiTcsEmployeeBySpoc' );
define ( 'ASSESSMENT_CODES_BY_SERVICE_DATE', API_BASE_URL.'getAllCodesByServiceDate' );

class BusinessspocController extends AbstractActionController
{

    public function getBusinessspocLoginAction()
    {
        if(!isset($_COOKIE['business_spoc']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('businessspoc-home');
    }

    public function postBusinessspocLoginAction()
    {
            $request = $this->getRequest ();
			/*$recaptcha_response = $request->getPost('g-recaptcha-response');
			if(!$recaptcha_response)
			{
				$m = 'Please Verify You are Human!';
				setcookie("loginerror",$m,time()+2,"/");
	            return $this->redirect()->toRoute('landing-login');
			}	*/
		
            $data['username'] = $request->getPost('username');
            $data['password'] = $request->getPost('password');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSSPOCLOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_business_spoc";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                $cookie_name2 = "business_spoc";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "user_id_business_spoc";
                $cookie_value2 = $r['response']['user']['id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_user_name";
                $cookie_value2 = $r['response']['user']['user_name'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_user_email";
                $cookie_value2 = $r['response']['user']['email'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_spoc_budget";
                $cookie_value2 = $r['response']['user']['budget'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_local_business_spoc";
                $cookie_value2 = $r['response']['user']['is_local'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_outstation_business_spoc";
                $cookie_value2 = $r['response']['user']['is_outstation'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_radio_business_spoc";
                $cookie_value2 = $r['response']['user']['is_radio'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_bus_business_spoc";
                $cookie_value2 = $r['response']['user']['is_bus'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_train_business_spoc";
                $cookie_value2 = $r['response']['user']['is_train'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_hotel_business_spoc";
                $cookie_value2 = $r['response']['user']['is_hotel'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_meal_business_spoc";
                $cookie_value2 = $r['response']['user']['is_meal'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_flight_business_spoc";
                $cookie_value2 = $r['response']['user']['is_flight'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_frro_business_spoc";
                $cookie_value2 = $r['response']['user']['is_frro'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "admin_id_business_spoc";
                $cookie_value2 = $r['response']['user']['admin_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "group_id_business_spoc";
                $cookie_value2 = $r['response']['user']['group_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "subgroup_id_business_spoc";
                $cookie_value2 = $r['response']['user']['subgroup_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_auth_level_business_spoc";
                $cookie_value2 = $r['response']['user']['has_auth_level'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_assessment_codes_business_spoc";
                $cookie_value2 = $r['response']['user']['has_assessment_codes'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_billing_spoc_auth_level_spoc";
                $cookie_value2 = $r['response']['user']['has_billing_spoc_auth_level'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_billing_admin_auth_level_spoc";
                $cookie_value2 = $r['response']['user']['has_billing_admin_auth_level'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                setcookie("has_single_employee",$r['response']['user']['has_single_employee'],0,"/");
                
                return $this->redirect()->toRoute('businessspoc-home');
                
            }
            else
            {
                $is_login_from_frro = $request->getPost('is_login_from_frro');
                $login_page = 'landing-login';
                if($is_login_from_frro == 1 || $is_login_from_frro == '1'){
                    $login_page = 'landing-frro-login';
                }else{
                    $login_page = 'landing-login';
                }
                $m = $r['error'];
				setcookie("loginerror",$m,time()+2,"/");
                /*$view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('landing/landing/landing-login.phtml'); // path to phtml file under view folder
                return $view;*/
                return $this->redirect()->toRoute($login_page);
            }
    }

    public function homeAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
        	//var_dump($_COOKIE); die;
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            $response = $this->getData(BUSINESSAUTHSPOCHOME,$data);
            $r = json_decode($response, true);
            
            // return new ViewModel();
            return new ViewModel(array('details' => $response));
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function profileAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSSPOCPROFILE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            // return new ViewModel();
            return new ViewModel(array('details' => $response,));
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function changepasswordAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['current_password'] = $request->getPost('current_password');
            $data['new_password'] = $request->getPost('new_password');
            $data['confirm_new_password'] = $request->getPost('confirm_new_password');

			
            $response = $this->getData(CHANGEPASSWORD,$data);
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Password Updated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('get-businessspoc-profile');
            }
            else{
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('get-businessspoc-profile');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function logoutAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSSPOCLOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            
            $login_path = 'landing-login';
            if($_COOKIE['is_frro_business_spoc'] == '1' || $_COOKIE['is_frro_business_spoc'] == 1){
                $login_path = 'landing-frro-emp-login';
            }else{
                $login_path = 'landing-login';
            }

            if ($r['error'] == "")
            {
                unset($_COOKIE['access_token_business_spoc']);
                setcookie('access_token_business_spoc', '', time() - 3600);

                unset($_COOKIE['business_spoc']);
                setcookie('business_spoc', '', time() - 3600);

                unset($_COOKIE['business_user_name']);
                setcookie('business_user_name', '', time() - 3600);

                unset($_COOKIE['business_user_email']);
                setcookie('business_user_email', '', time() - 3600);

                unset($_COOKIE['business_spoc_budget']);
                setcookie('business_spoc_budget', '', time() - 3600);

                unset($_COOKIE['is_local_business_spoc']);
                setcookie('is_local_business_spoc', '', time() - 3600);

                unset($_COOKIE['is_outstation_business_spoc']);
                setcookie('is_outstation_business_spoc', '', time() - 3600);

                unset($_COOKIE['is_radio_business_spoc']);
                setcookie('is_radio_business_spoc', '', time() - 3600);

                unset($_COOKIE['is_bus_business_spoc']);
                setcookie('is_bus_business_spoc', '', time() - 3600);
                
                unset($_COOKIE['is_train_business_spoc']);
                setcookie('is_bus_business_spoc', '', time() - 3600);

                unset($_COOKIE['admin_id_business_spoc']);
                setcookie('admin_id_business_spoc', '', time() - 3600);

                unset($_COOKIE['group_id_business_spoc']);
                setcookie('group_id_business_spoc', '', time() - 3600);

                unset($_COOKIE['subgroup_id_business_spoc']);
                setcookie('subgroup_id_business_spoc', '', time() - 3600);

                unset($_COOKIE['has_auth_level_business_spoc']);
                setcookie('has_auth_level_business_spoc', '', time() - 3600);

                unset($_COOKIE['has_assessment_codes_business_spoc']);
                setcookie('has_assessment_codes_business_spoc', '', time() - 3600);                

                unset($_COOKIE['has_billing_spoc_auth_level_spoc']);
                setcookie('has_billing_spoc_auth_level_spoc', '', time() - 3600);

                unset($_COOKIE['has_billing_admin_auth_level_spoc']);
                setcookie('has_billing_admin_auth_level_spoc', '', time() - 3600);
                
                return $this->redirect()->toRoute($login_path);
            }
            else
            {
                /*$m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;*/
                unset($_COOKIE['access_token_business_spoc']);
                unset($_COOKIE['business_spoc']);
                unset($_COOKIE['business_user_name']);
                return $this->redirect()->toRoute($login_path);
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postBusinessspocForgotAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSSPOCFORGOT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                
                $m = 'New Passorword Sent Successfully on '.$data['username'];
				setcookie('forgotsuccess',$m,time()+2,'/');
                return $this->redirect()->toRoute('landing-login');
                
            }
            else
            {
                $m = $r['error'];
				setcookie('forgoterror',$m,time()+2,'/');
                return $this->redirect()->toRoute('landing-forgotpassword');
            }
    }

    //Bookings
    public function taxiBookingsAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            
            $response = $this->getData(ALLSPOCBOOKINGS,$data);
            $r = json_decode($response, true);
            
            $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
            
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response));   
            }
            else
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/taxi-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function busBookingsAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            
            $response = $this->getData(ALLSPOCBUSBOOKINGS,$data);
            $r = json_decode($response, true);

            $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
            
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response));   
            }
            else
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/bus-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

	public function trainBookingsAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $response = $this->getData(ALLSPOCTRAINBOOKINGS,$data);
            $r = json_decode($response, true);
            
            $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function hotelBookingsAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            
            $response = $this->getData(ALLSPOCHOTELBOOKINGS,$data);
            $r = json_decode($response, true);
            
			if ($r['response']['PendingInvoices'])
            	$_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
            
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $cities = $this->getData(ALLHOTELCITIES,$data); //All Cities
            
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'employees'=> $employees, 'type' => $data['type'],'cities'=>$cities));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function addHotelBookingEmployeesAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
			
			$request = $this->getRequest ();
			
			$data['booking_id'] = $request->getPost('booking_id');
			$data['no_of_seats'] = $request->getPost('room_occupancy');
			$data['from_city'] = $request->getPost('from_city');
	        $employees = array();
	        
            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
            {
                $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
            }
            
            //var_dump($data); die;
            
            $response = $this->getData(ADDHOTELBOOKINGEMPLOYEES,$data);
            $r = json_decode($response, true);
           	
           	//var_dump($r); die;

            if ($r['error'] == "")
            {
            	$mess = "Employees Added Successfully for Booking";
            	setcookie("success", $mess, time()+20,"/");
                return $this->redirect()->toRoute('businessspoc-hotel-bookings');  
            }
            else
            {
                $mess = $r['error'];
                setcookie("fail", $mess, time()+20,"/");
                return $this->redirect()->toRoute('businessspoc-hotel-bookings');  
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function flightBookingsAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLSPOCFLIGHTBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function rejectBusinessspocBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('businessspoc-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function rejectBusinessspocBusBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTBUSBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('businessspoc-bus-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-bus-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function rejectTrainBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

			//var_dump($data); die;
            $getRequest = new Request ();
            $getRequest->setUri ( REJECTTRAINBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "")
            {
            	setcookie('success','Booking Cancelled Successfully',time()+2,'/');
                return $this->redirect()->toRoute('businessspoc-train-bookings',array('type' => '3'));
            }
            else
            {
                $m = $r['error'];

                setcookie('success',$m,time()+2,'/');
                return $this->redirect()->toRoute('businessspoc-train-bookings',array('type' => '1'));
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
	public function addTaxiBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['has_single_employee'] = $_COOKIE['has_single_employee'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user_type'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
            	
            	$data['admin_id'] = $request->getPost('admin_id');
	            $data['group_id'] = $request->getPost('group_id');
	            $data['subgroup_id'] = $request->getPost('subgroup_id');
	            $data['tour_type'] = $request->getPost('tour_type');
	            $data['city_id'] = $request->getPost('city_id');
	            $data['taxi_type_id'] = $request->getPost('taxi_type_id');
	            $data['rate_id'] = $request->getPost('rate_id');
	            $data['days'] = $request->getPost('days');

	            $data['ass_code'] = $request->getPost('ass_code');
				$data['assessment_city'] = $request->getPost('assessment_city');
	            $data['reason_booking'] = $request->getPost('reason_booking');
	            
	            $data['send_sms'] = '1';
	            $data['send_email'] = '1';
	            
	            $pickup_datetime = $request->getPost('pickup_datetime');
	            $pickup_datetime = date('Y-m-d H:i', strtotime($pickup_datetime));
	            
	            $data['pickup_location'] = $request->getPost('pickup_location');
	            $data['drop_location'] = $request->getPost('drop_location');
	            
	            $data['pickup_datetime'] = $pickup_datetime;
	            $data['no_of_seats'] = $request->getPost('no_of_seats');
	            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['employee_contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['assessment_center_id_'.$i] = $request->getPost('assessment_center_'.$i);
                }
                
                $data['suggested_package'] = $request->getPost('suggested_package');
                $data['expected_hrs'] = $request->getPost('expected_hrs');
                $data['expected_kms'] = $request->getPost('expected_kms');
                $data['booking_type'] = $request->getPost('booking_type');
                $data['route'] = $request->getPost('route');
                $data['is_extra_driver_needed'] = $request->getPost('is_extra_driver_needed');
           
                $response = $this->getData(ADDBOOKING,$data);
                $r = json_decode($response, true);
                
                //var_dump($r); die;
                
                if ($r['error'] != "")
					$err = $r['error'];
				else
					$mess = $r['response']['Message'];
					
				if($err) 
				{
					setcookie("fail", $err, time()+20,'/');
				}
				else
				{
					setcookie("success", $mess, time()+20,"/");
				}
				return $this->redirect()->toRoute('businessspoc-bookings');   
            }
			
// 			$cities = $this->getData(ALLHOTELCITIES,$data); //All Cities
            $cities = $this->getData(ALLCITIES,$data); //All Cities
			
            $taxi_types = $this->getData(ALLTAXITYPES,$data);
            $ass_codes = $this->getData(ASSESSMENT_CODES_BY_SERVICE_DATE,$data);
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
         
            if($_COOKIE['admin_id_business_spoc'] == 1 || $_COOKIE['admin_id_business_spoc'] == '1'){
                $employees = $this->getData(TAXI_TCS_EMPLOYEE_BY_SPOC,$data);
                //$ass_codes = $this->getData(ASSESSMENT_CODES_BY_SERVICE_DATE,$data);
            }
            else{
                $employees = $this->getData(EMPLOYEEBYSPOC,$data);
                
                //$ass_codes = $this->getData(ASSESSMENTCODES,$data);
            }
                
                
            
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            
		    return new ViewModel(array('cities' => $cities, 'taxitypes' => $taxi_types, 'employees' => $employees, 'ass_codes' => $ass_codes, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
    
    public function addBusBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user_type'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
            	
            	$data['admin_id'] = $request->getPost('admin_id');
	            $data['group_id'] = $request->getPost('group_id');
	            $data['subgroup_id'] = $request->getPost('subgroup_id');
	            $data['pickup_city'] = $request->getPost('pickup_city');
                $data['drop_city'] = $request->getPost('drop_city');

                $ttt =  date('Y-m-d H:i', strtotime($request->getPost('time_range_to')));
                $ttf = date('Y-m-d H:i', strtotime($request->getPost('time_range_from')));
                $data['time_range'] = $ttt . "::" . $ttf;

                $data['bus_type_priority_1'] = $request->getPost('bus_type_priority_1');
                $data['bus_type_priority_2'] = $request->getPost('bus_type_priority_2');
                $data['bus_type_priority_3'] = $request->getPost('bus_type_priority_3');

				$data['preferred_bus'] = $request->getPost('preferred_bus');
                $data['boarding_point'] = $request->getPost('boarding_point');
                $data['no_of_seats'] = $request->getPost('no_of_seats');
                //$data['people_id'] = $request->getPost('people_id');
                //$data['age'] = $request->getPost('age');
                //$data['gender'] = $request->getPost('gender');
                //$data['id_proof_type'] = $request->getPost('id_proof_type');
                //$data['id_proof_no'] = $request->getPost('id_card_no');
                $data['reason_booking'] = $request->getPost('reason_booking');
                $data['ass_code'] = $request->getPost('ass_code');
				$data['assessment_city'] = $request->getPost('assessment_city');
                $data['has_single_employee'] = $request->getPost('has_single_employee');

	            $data['send_sms'] = '1';
	            $data['send_email'] = '1';
	            
	            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['employee_contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['age_'.$i] = $request->getPost('age_'.$i);
                    $data['gender_'.$i] = $request->getPost('gender_'.$i);
                    $data['id_proof_type_'.$i] = $request->getPost('id_proof_type_'.$i);
                    $data['id_proof_no_'.$i] = $request->getPost('id_proof_no_'.$i);
                    $data['assessment_center_id_'.$i] = $request->getPost('assessment_center_'.$i);
                }
	            
                //var_dump($data); die;
                
                $response = $this->getData(ADDBUSBOOKING,$data);
                $r = json_decode($response, true);
                
                //var_dump($r); die;
                
                if ($r['error'] != "")
					$err = $r['error'];
				else
					$mess = $r['response']['Message'];
					
				if($err) 
				{
					setcookie("fail", $err, time()+2,'/');
				}
				else
				{
					setcookie("success", $mess, time()+2,"/");
				}
				return $this->redirect()->toRoute('businessspoc-bus-bookings');   
            }
			
			$cities = $this->getData(ALLHOTELCITIES,$data); //All Cities
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            
		    return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
    
    public function addTrainBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user_type'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
            	
            	$data['admin_id'] = $request->getPost('admin_id');
	            $data['group_id'] = $request->getPost('group_id');
	            $data['subgroup_id'] = $request->getPost('subgroup_id');
	            
	            $data['ass_code'] = $request->getPost('ass_code');
	            $data['reason_booking'] = $request->getPost('reason_booking');
	            
	            $data['send_sms'] = '1';
	            $data['send_email'] = '1';
	            
	            $data['from_city'] = $request->getPost('pickup_city');
                $data['to_city'] = $request->getPost('drop_city');

                $ttt =  date('Y-m-d H:i', strtotime($request->getPost('time_range_to')));
                $ttf = date('Y-m-d H:i', strtotime($request->getPost('time_range_from')));
                $data['time_range'] = $ttt . "::" . $ttf;

                $data['coach_type_priority_1'] = $request->getPost('coach_type_priority_1');
                $data['coach_type_priority_2'] = $request->getPost('coach_type_priority_2');
                $data['coach_type_priority_3'] = $request->getPost('coach_type_priority_3');
                
                $data['preferred_trains'] = $request->getPost('preferred_trains');

                $data['boarding_point'] = $request->getPost('boarding_point');
    			$data['ass_code'] = $request->getPost('ass_code');
				$data['assessment_city'] = $request->getPost('assessment_city');
    
                $data['reason_booking'] = $request->getPost('reason_booking');
                $data['has_single_employee'] = $request->getPost('has_single_employee');

	            $data['no_of_seats'] = $request->getPost('no_of_seats');
	            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['employee_contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['age_'.$i] = $request->getPost('age_'.$i);
                    $data['gender_'.$i] = $request->getPost('gender_'.$i);
                    $data['id_proof_type_'.$i] = $request->getPost('id_proof_type_'.$i);
                    $data['id_proof_no_'.$i] = $request->getPost('id_proof_no_'.$i);
                    $data['assessment_center_id_'.$i] = $request->getPost('assessment_center_'.$i);
                }
                
                //var_dump($data); die;
                
                $response = $this->getData(ADDTRAINBOOKING,$data);
                $r = json_decode($response, true);
                
                //var_dump($r); die;
                
                if ($r['error'] != "")
					$err = $r['error'];
				else
					$mess = $r['response']['Message'];
					
				if($err) 
				{
					setcookie("fail", $err, time()+20,'/');
				}
				else
				{
					setcookie("success", $mess, time()+20,"/");
				}
				return $this->redirect()->toRoute('businessspoc-train-bookings');   
            }
			
			$cities = $this->getData(ALLHOTELCITIES,$data); //All Cities
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            $stations = $this->getData(GET_ALL_STATIONS,$data);
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            
		    return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'stations' => $stations, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
    
    public function addHotelBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user_type'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
            	
            	$data['admin_id'] = $request->getPost('admin_id');
	            $data['group_id'] = $request->getPost('group_id');
	            $data['subgroup_id'] = $request->getPost('subgroup_id');
	           

	            $data['reason_booking'] = $request->getPost('reason_booking');
				
				$data['city_id'] = $request->getPost('city_id');
	            $data['from_city'] = $request->getPost('from_city');
	            $data['to_city'] = $request->getPost('to_city');
	            $data['from_city_code'] = $request->getPost('from_city_code');
	            $data['to_city_code'] = $request->getPost('to_city_code');
				
	            $data['arrival_datetime'] = date('Y-m-d H:i',strtotime($request->getPost('arrival_datetime')));
	            $data['dep_datetime'] = date('Y-m-d H:i',strtotime($request->getPost('dep_datetime')));
	            $data['arrival_details'] = $request->getPost('arrival_details');
	            
				$data['preferred_hotel'] = $request->getPost('preferred_hotel');
	            $data['days'] = $request->getPost('days');
	            $data['nearby_location'] = $request->getPost('nearby_location');
				$data['room_type'] = $request->getPost('room_type');
				$data['room_type_2'] = $request->getPost('room_type_2');
				$data['ass_code'] = $request->getPost('ass_code');
				$data['no_of_seats'] = $request->getPost('no_of_seats');
				$data['name_mainoe'] = $request->getPost('name_mainoe');
				$data['contact_1'] = $request->getPost('contact_1');
				$data['daily_breakfast'] = $request->getPost('daily_breakfast');
				$data['room_occupancy'] = $request->getPost('room_occupancy');
				$data['extra_bed'] = $request->getPost('extra_bed');
				$data['assessment_city'] = $request->getPost('assessment_city');
                $data['has_single_employee'] = $request->getPost('has_single_employee');

				$data['send_sms'] = 1;
	            $data['send_email'] = 1;
                
	            $data['no_of_seats'] = $request->getPost('no_of_seats');
	       
	            
	            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['age_'.$i] = $request->getPost('age_'.$i);
                    $data['gender_'.$i] = $request->getPost('gender_'.$i);
                    $data['id_proof_type_'.$i] = $request->getPost('id_proof_type_'.$i);
                    $data['id_proof_no_'.$i] = $request->getPost('id_proof_no_'.$i);
                    $data['assessment_center_id_'.$i] = $request->getPost('assessment_center_'.$i);
                }
                
                //var_dump($data); die;
                
                $response = $this->getData(ADDHOTELBOOKING,$data);
                $r = json_decode($response, true);
                
                // var_dump($response); die;
                
                
                if ($r['error'] != "")
					$err = $r['error'];
				else
					$mess = $r['response']['Message'];
					
				if($err) 
				{
					setcookie("fail", $err, time()+20,'/');
				}
				else
				{
					setcookie("success", $mess, time()+20,"/");
				}
				return $this->redirect()->toRoute('businessspoc-hotel-bookings');   
            }
			
			$cities = $this->getData(ALLCITIES,$data);
			$room_types = $this->getData(ALLROOMTYPES,$data);
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            // var_dump($cities);die;
		    return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'roomtypes' => $room_types, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
    
    public function addFlightBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
            	
            	$data['admin_id'] = $request->getPost('admin_id');
	            $data['group_id'] = $request->getPost('group_id');
	            $data['subgroup_id'] = $request->getPost('subgroup_id');
	           

	            $data['reason_booking'] = $request->getPost('reason_booking');
	            $data['trip_type'] = $request->getPost('trip_type');
	            $data['seat_type'] = $request->getPost('seat_type');
				$data['from_city'] = $request->getPost('from_city');
				$data['to_city'] = $request->getPost('to_city');
	            $data['departure_date'] = date('Y-m-d',strtotime($request->getPost('departure_date')));
	            $data['return_date'] = date('Y-m-d',strtotime($request->getPost('return_date')));
	            $data['spoc_comment'] = $request->getPost('spoc_comment');
				
	            $data['preferred_flight'] = $request->getPost('preferred_flight');
				$data['ass_code'] = $request->getPost('ass_code');
				$data['assessment_city'] = $request->getPost('assessment_city');
				$data['no_of_seats'] = $request->getPost('no_of_seats');
                $data['has_single_employee'] = $request->getPost('has_single_employee');
                
				$data['send_sms'] = 1;
				$data['send_email'] = 1;
               
	            for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['employee_contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['age_'.$i] = $request->getPost('age_'.$i);
                    $data['gender_'.$i] = $request->getPost('gender_'.$i);
                    $data['id_proof_type_'.$i] = $request->getPost('id_proof_type_'.$i);
                    $data['id_proof_no_'.$i] = $request->getPost('id_proof_no_'.$i);
                    $data['assessment_center_id_'.$i] = $request->getPost('assessment_center_'.$i);
                }
                
                // var_dump($data); die;
                
                $response = $this->getData(ADDFLIGHTBOOKING,$data);
                $r = json_decode($response, true);
                
                if ($r['error'] != "")
					$err = $r['error'];
				else
					$mess = $r['response']['Message'];
					
				if($err) 
				{
					setcookie("fail", $err, time()+20,'/');
				}
				else
				{
					setcookie("success", $mess, time()+20,"/");
				}
				return $this->redirect()->toRoute('businessspoc-flight-bookings');   
            }
			
			$cities = $this->getData(ALLHOTELCITIES,$data);
			$employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            
		    return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
	
    public function viewTaxiBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            // This page is also reached immediately after approving/rejecting an
            // invoice. Do not let the browser reuse a previously rendered booking,
            // otherwise its duty-slip preview can remain blank until a refresh.
            $this->getResponse()->getHeaders()->addHeaders(array(
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ));

            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $response = $this->getData(BOOKING,$data);
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];


            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;

            if ($r['response']['BookingDetail']['is_invoice'] == '1') {
                if ($r['response']['BookingDetail']['invoice_status'] == '1') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }

            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,
                    'show_ctrl_btns' => $show_ctrl_btns,
                    'next_booking_id' => $next_booking_id,
                    'prev_booking_id' => $prev_booking_id));
            }
            else
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/taxi-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusBookingAction()
    {

        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $response = $this->getData(BUSBOOKING,$data);
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];
           
            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;
         
            if ($r['response']['BookingDetail']['is_invoice'] == '1') {
                if ($r['response']['BookingDetail']['InvoiceDetail'][0]['status'] == '1') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }

   
            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,
                'show_ctrl_btns' => $show_ctrl_btns,
                'next_booking_id' => $next_booking_id,
                'prev_booking_id' => $prev_booking_id
            ));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-bus-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

	public function viewTrainBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( TRAINBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];
            // var_dump($pending_invoices); die;
            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;
            
            //var_dump($r['response']['BookingDetail']['InvoiceDetail'][0]['invoice_status']); die; 
            
            if ($r['response']['BookingDetail']['is_invoice'] == '1') {
                if ($r['response']['BookingDetail']['InvoiceDetail'][0]['invoice_status'] == '1') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }
            
            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,'show_ctrl_btns' => $show_ctrl_btns,
                    'next_booking_id' => $next_booking_id,
                    'prev_booking_id' => $prev_booking_id));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-train-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewHotelBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( HOTELBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];
            // var_dump($pending_invoices); die;
            $show_ctrl_btns = 0;
            $next_booking_id = 0;
            $prev_booking_id = 0;

            if ($r['response']['BookingDetail']['is_invoice'] == '1') {
                if ($r['response']['BookingDetail']['invoice_status'] == '1') {
                    $show_ctrl_btns = 1;
                    $pos = array_search($booking_id, $pending_invoices);
                    if ($pos < (count($pending_invoices) - 1))
                        $next_booking_id = $pending_invoices[$pos + 1];
                    if ($pos > 0)
                        $prev_booking_id = $pending_invoices[$pos - 1];
                }
            }
            
            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,
                    'show_ctrl_btns' => $show_ctrl_btns,
                    'next_booking_id' => $next_booking_id,
                    'prev_booking_id' => $prev_booking_id));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/hotel-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFlightBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( FLIGHTBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/flight-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function clearInvoiceBusinessspocAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $invoice_id = $this->getEvent()->getRouteMatch()->getParam('invoice_id');
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('id');
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Spoc';

			
            $approve_api = CLEARINVOICE;

            $client = new Client ();
            $pending_invoices = $_SESSION['pending_invoices'];

            $pos = array_search($booking_id, $pending_invoices);
            $next_booking_id = 0;

           $response = $this->getData($approve_api, $data);
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                if (count($r['response']['PendingInvoices']) > 0)
                    $next_booking_id = $r['response']['PendingInvoices'][0];
                if ($next_booking_id > 0){
                    return $this->redirect()->toRoute('view-booking-businessspoc', array(
                        'booking_id' => $next_booking_id
                    ), array(
                        'query' => array('invoice_action' => time())
                    ));
                }
                else{
                    return $this->redirect()->toRoute('businessspoc-bookings');
                }
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function commentInvoiceBusinessspocAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( COMMENTINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            $next_booking_id = 0;

            if ($r['error'] == ""){
                     $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                     if (count($r['response']['PendingInvoices']) > 0)
                         $next_booking_id = $r['response']['PendingInvoices'][0];
                     if ($next_booking_id > 0)
                         return $this->redirect()->toRoute('view-booking-businessspoc', array(
                             'booking_id' => $next_booking_id
                         ), array(
                             'query' => array('invoice_action' => time())
                         ));
                     else
                         return $this->redirect()->toRoute('businessspoc-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function clearBusInvoiceBusinessspocAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $invoice_id = $this->getEvent()->getRouteMatch()->getParam('invoice_id');
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( CLEARBUSINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            $pending_invoices = $_SESSION['pending_invoices'];

            $pos = array_search($booking_id, $pending_invoices);
            $next_booking_id = 0;

            if ($r['error'] == ""){
                $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                if (count($r['response']['PendingInvoices']) > 0)
                    $next_booking_id = $r['response']['PendingInvoices'][0];
                if ($next_booking_id > 0)
                    return $this->redirect()->toRoute('view-bus-booking-businessspoc', array(
                        'booking_id' => $next_booking_id
                    ));
                else
                    return $this->redirect()->toRoute('businessspoc-bus-bookings');
                }
        } else
        return $this->redirect()->toRoute('landing-login');
	}

    public function commentBusInvoiceBusinessspocAction()
    {

        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();
          
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('txt_comment');
            $data['rejected_by'] = 'Spoc';
                  
            $getRequest = new Request ();
            $getRequest->setUri ( COMMENTBUSINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
  
            $pending_invoices = $_SESSION['pending_invoices'];

            if ($r['error'] == ""){
                $_SESSION['pending_invoices'] = $r['response']['PendingInvoices'];
                if (count($r['response']['PendingInvoices']) > 0)
                    $next_booking_id = $r['response']['PendingInvoices'][0];
                setcookie('pending_invoices', $pending_invoices);
                if ($next_booking_id > 0)
                    return $this->redirect()->toRoute('view-bus-booking-businessspoc', array(
                        'booking_id' => $next_booking_id
                    ));
                else
                    return $this->redirect()->toRoute('businessspoc-bookings');
       	}
       	else{
           $m = $r['error'];

           $view = new ViewModel(array('mess'=>$m));
           $view->setTemplate('businessspoc/businessspoc/businessspoc-invoices.phtml');
           return $view;
       	}
   	}
   	else
       return $this->redirect()->toRoute('landing-login');
	} 


    public function getCommentAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $invoice_id = $this->getEvent()->getRouteMatch()->getParam('invoice_id');
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            return new ViewModel(array('invoice_id' => $invoice_id, 'type' => $type));
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadBookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest ();
            
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $response = $this->getData(SPOCBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;

              $data = $r['response']['Bookings'];

              $filename = "Bookings_" . time() . ".csv";

             /* header("Content-Disposition: attachment; filename=\"$filename\"");
              header("Content-Type: application/vnd.ms-excel");
              //header("Content-Type: application/octet-stream");

              $flag = false;
              foreach($data as $row) 
              {
                if(!$flag) {
                  echo implode("\t", array_keys($row)) . "\r\n";
                  $flag = true;
                }
                echo implode("\t", array_values($row)) . "\r\n";
              }*/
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
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadBusbookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest ();
           	$from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $response = $this->getData(SPOCBUSBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($data); die;

			if($r['error'] == '')
			{
				  $data = $r['response']['Bookings'];

	              $filename = "BusBookings_" . time() . ".csv";

	             /* header("Content-Disposition: attachment; filename=\"$filename\"");
	              header("Content-Type: application/vnd.ms-excel");
	              //header("Content-Type: application/octet-stream");

	              $flag = false;
	              foreach($data as $row) 
	              {
	                if(!$flag) {
	                  echo implode("\t", array_keys($row)) . "\r\n";
	                  $flag = true;
	                }
	                echo implode("\t", array_values($row)) . "\r\n";
	              }*/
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
                return $this->redirect()->toRoute('businessspoc-bus-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadTrainbookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest ();
           	$from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $response = $this->getData(SPOCTRAINBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;

			if($r['error'] == '')
			{
				  $data = $r['response']['Bookings'];

	              $filename = "TrainBookings_" . time() . ".csv";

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
                return $this->redirect()->toRoute('businessspoc-train-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadHotelbookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest ();
           	$from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $response = $this->getData(SPOCHOTELBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;

			if($r['error'] == '')
			{
				  $data = $r['response']['Bookings'];

	              $filename = "HotelBookings_" . time() . ".csv";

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
                return $this->redirect()->toRoute('businessspoc-train-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadFlightbookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest ();
           	$from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $response = $this->getData(SPOCFLIGHTBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($data); die;

			if($r['error'] == '')
			{
				  $data = $r['response']['Bookings'];

	              $filename = "FlightBookings_" . time() . ".csv";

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
                return $this->redirect()->toRoute('businessspoc-flight-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function clearTrainInvoiceAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $invoice_id = $this->getEvent()->getRouteMatch()->getParam('invoice_id');
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( CLEARTRAININVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Approved Successfully";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('spoc-train-invoices', array('type' => $type));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/train-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

	public function clearHotelInvoiceAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $invoice_id = $this->getEvent()->getRouteMatch()->getParam('invoice_id');
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $invoice_id;
            $data['accepted_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( CLEARHOTELINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Approved Successfully";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('spoc-hotel-invoices', array('type' => $type));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/hotel-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function commentTrainInvoiceAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( COMMENTTRAININVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('spoc-train-invoices', array('type' => '1'));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/train-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }    
    
    public function commentHotelInvoiceAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['invoice_id'] = $request->getPost('invoice_id');
            $data['comment'] = $request->getPost('comment');
            $data['rejected_by'] = 'Spoc';

            $getRequest = new Request ();
            $getRequest->setUri ( COMMENTHOTELINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('spoc-hotel-invoices', array('type' => '1'));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/hotel-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }   
    
    public function rejectHotelBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTHOTELBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('businessspoc-hotel-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/hotel-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function addMealBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];

            $getRequest = new Request ();
            $getRequest->setUri ( ALLMEALCITIES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $cities = $client->send($getRequest)->getBody();
            
            //var_dump( $data['admin_id']); die;

            $getRequest = new Request ();
            $getRequest->setUri ( EMPLOYEEBYSPOC );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $employees = $client->send($getRequest)->getBody();

            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            
            //var_dump($data); die;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALL_DELIVERY_CENTERS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $delivery_centers = $client->send($getRequest)->getBody();
            
            $assessment_cities = $this->getData(GET_ALL_ASSESSMENT_CITIES, $data);
            
            return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'delivery_centers' => $delivery_centers, 'assessment_cities' => $assessment_cities));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
    
    public function postAddMealBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $request = $this->getRequest ();
			$data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $request->getPost('admin_id');
            $data['group_id'] = $request->getPost('group_id');
            $data['subgroup_id'] = $request->getPost('subgroup_id');
           

            $data['reason_booking'] = $request->getPost('reason_booking');

            $data['city_id'] = $request->getPost('city_id');
            $data['delivery_date'] = strtotime($request->getPost('delivery_date'));
            
            $data['ass_code'] = $request->getPost('ass_code');
            $data['location_id'] = $request->getPost('location_id');
			$data['location_name'] = $request->getPost('location_name');
			$data['location_address'] = $request->getPost('location_address');
			
			//var_dump($data); die;
			
			$contacts = array();
			
			for($i=1; $i<=1; $i++)
            {
            	if($request->getPost('contact_no_'.$i))
            	{
      				$contact_details = array();
					$contact_details['contact_name'] = $request->getPost('contact_name_'.$i);
	            	$contact_details['contact_no'] = $request->getPost('contact_no_'.$i);
	            	$contact_details['contact_email'] = $request->getPost('contact_email_'.$i);
	            	
	            	$contacts[] = $contact_details;
				}
            }
            $data['contacts'] = $contacts;
            
            $meals = array();
			
			for($i = 1; $i <= 9; $i++) //All Meal Types
			{
				if($request->getPost('quantity_'.$i) != '0')
				{
					$meal_type    = $this->getMealType($i);
					$meal_details = array();
					if($request->getPost('quantity_'.$i) > 0)
					{
						$meal_details['meal_type'] = $meal_type;
						$meal_details['quantity'] = $request->getPost('quantity_'.$i);
						$meal_details['delivery_time'] = $request->getPost('time_'.$i);

						$meals[] = $meal_details;
					}
				}
			}
            $data['meals'] = $meals;
            //var_dump($data); die;
               
            $getRequest = new Request ();
            $getRequest->setUri ( ADDMEALBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            
            //var_dump($r); die;
            if ($r['error'] == ""){
                $m = "Booking Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);
                return $this->redirect()->toRoute('businessspoc-meal-bookings');
            }
            else
            {
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);
                return $this->redirect()->toRoute('businessspoc-meal-bookings');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function saveMealBookingQuantityAction(){
        if(isset($_COOKIE['business_spoc']))
        {
            $request = $this->getRequest ();
			$data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $request->getPost('booking_id');
            $data['meal_type'] = $request->getPost('meal_type');
            $data['meal_quantity'] = $request->getPost('meal_quantity');

            
            $response = $this->getData(MEAL_BOOKING_UPDATE_MEAL_QUANTITY,$data);
            $r = json_decode($response, true);
            //print_r($r); die;
            if ($r['success'] == "1"){
                $m = "Quantity Updated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);
                return $this->redirect()->toRoute('businessspoc-meal-bookings');
            }
            else
            {
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);
                return $this->redirect()->toRoute('businessspoc-meal-bookings');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    private function getMealType($i)
	{
		$meal_type = '';
		switch($i)
		{
			case 1:
			{
				$meal_type = 'Breakfast';
				break;
			}
			case 2:
			{
				$meal_type = 'Lunch';
				break;
			}
			case 3:
			{
				$meal_type = 'Dinner';
				break;
			}
			case 4:
			{
				$meal_type = 'Snacks';
				break;
			}
			case 5:
			{
				$meal_type = 'Morning Tea';
				break;
			}
			case 6:
			{
				$meal_type = 'Coffee';
				break;
			}
			case 7:
			{
				$meal_type = 'Colddrink';
				break;
			}
			case 8:
			{
				$meal_type = 'Evening Tea';
				break;
			}
			case 9:
			{
				$meal_type = 'Cookies';
				break;
			}
		}
		return $meal_type;
	}
    
    public function mealBookingsAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_spoc'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLSPOCMEALBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

	public function viewMealBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( MEALBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

			//var_dump($r); die;
            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-meal-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
	public function rejectMealBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTMEALBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('businessspoc-meal-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/meal-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
	public function rejectFlightBookingAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTFLIGHTBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('businessspoc-flight-bookings');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/flight-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function employeesAction()
    {
        if(isset($_COOKIE['business_spoc'])){
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['user_type'] = 'spoc';
            
            $response = $this->getData(ALLEMPLOYEES,$data);
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('employees' => $response));   
            }
            else{
                return $this->redirect()->toRoute('businessspoc-home');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadEmployeesAction()
    {
        if(isset($_COOKIE['access_token_business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['user_type'] = 'spoc';
            $data['is_download'] = '1';
            
            $response = $this->getData(ALLEMPLOYEES,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;

              $data = $r['response']['People'];

             function cleanData(&$str)
              {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if(strstr($str, '"')) $str = '"' . str_replace('"', '""', $str) . '"';
              }

              $filename = "Employees.csv";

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
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function addTaxiFeedbackBookingAction()
    {

        if(isset($_COOKIE['business_spoc']))
        {
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            if(!$booking_id)
            {
              return $this->redirect()->toRoute('landing-login');
            }
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data ['booking_id'] = $booking_id;
            $data['user_type'] = 'spoc';


            $err = "";
            $mess = "";

            if(!empty($_POST))
            {
            	$request = $this->getRequest ();
              	$redirect_u=$request->getPost('redirect_u');
            	$data['rating'] = $request->getPost('rating');
	            $data['issue_type'] = $request->getPost('issue_type');
	            $data['comment'] = $request->getPost('feedback_comment');
              	$data['user_id'] = $request->getPost('user_id');


                //var_dump($data); die;

                $response = $this->getData(ADDTAXIFEEDBACKBOOKING,$data);
                $r = json_decode($response, true);

                //var_dump($r); die;

                if ($r['error'] == ""){
                    return $this->redirect()->toUrl($redirect_u);
                }
                else{
                    $m = $r['error'];

                    $view = new ViewModel(array('mess'=>$m));
                    $view->setTemplate('businessspoc/businessspoc/taxi-bookings.phtml'); // path to phtml file under view folder
                    return $view;
                }
                }
            }
            else
                return $this->redirect()->toRoute('landing-login');

 	}
 	
 	public function frroBookingsAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLSPOCFRROBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            $types = $this->getData(ALLFRROREQUESTTYPE,$data);
            $status = $this->getData(GET_ALL_FRRO_STATUS, $data);
            //var_dump($response); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'types'=>$types, 'status'=>$status));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessspoc/businessspoc/businessspoc-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function addFrroBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $data['admin_id'] = $_COOKIE['admin_id_business_spoc'];
            $data['user'] = 'spoc';
            
            $err = "";
            $mess = "";

            if(!empty($_POST)) 
            {
            	$request = $this->getRequest ();
                
            	
            	$data['admin_id'] = $request->getPost('admin_id');
                $data['group_id'] = $request->getPost('group_id');
                $data['subgroup_id'] = $request->getPost('subgroup_id');
                $data['spoc_id'] = $request->getPost('spoc_id');
                
                $data['reason_booking'] = $request->getPost('reason_of_booking');
                $data['city_id'] = $request->getPost('city_id');
                $data['request_type'] = $request->getPost('request_type');
                $data['registered_email'] = $request->getPost('registered_email'); 
                $data['ass_code'] = $request->getPost('ass_code');
                $data['assessment_city'] = $request->getPost('assessment_city');
                $data['registered_username'] = $request->getPost('registered_username');
                $data['registered_password'] = $request->getPost('registered_password');
                
                $data['father_name'] = $request->getPost('father_name');
                $data['mother_name'] = $request->getPost('mother_name');
                $data['spouse_name'] = $request->getPost('spouse_name');
                $data['height'] = $request->getPost('height');
                $data['relegion'] = $request->getPost('relegion');
                $data['outind_address'] = $request->getPost('outind_address');
                $data['outind_city'] = $request->getPost('outind_city');
                $data['outind_country'] = $request->getPost('outind_country');
                $data['ind_address'] = $request->getPost('ind_address');
                $data['ind_city'] = $request->getPost('ind_city');
                $data['ind_country'] = $request->getPost('ind_country');
                $data['embarkation_place'] = $request->getPost('embarkation_place');
                $data['embarkation_city'] = $request->getPost('embarkation_city');
                $data['embarkation_country'] = $request->getPost('embarkation_country');
                $data['date_of_arrival'] = $request->getPost('date_of_arrival');
                $data['disembarkation_place'] = $request->getPost('disembarkation_place');
                $data['mode_of_journey'] = $request->getPost('mode_of_journey');
                $data['trip_number'] = $request->getPost('trip_number');
                $data['purpose_of_visit'] = $request->getPost('purpose_of_visit');
                $data['is_military'] = $request->getPost('is_military');
                
                $data['passport_no'] = $request->getPost('passport_no');
                $data['passport_issue_date'] = $request->getPost('passport_issue_date');
                $data['passport_expiry_date'] = $request->getPost('passport_expiry_date');
                $data['visa_number'] = $request->getPost('visa_number');
                $data['visa_expiry_date'] = $request->getPost('visa_expiry_date');
                $data['current_location'] = $request->getPost('current_location');
                $data['current_stay_address'] = $request->getPost('current_stay_address');
                $data['company_contract_expiry_date'] = $request->getPost('company_contract_expiry_date');
                $data['formc_expiry_date'] = $request->getPost('formc_expiry_date');
                $data['lease_status'] = $request->getPost('lease_status');
                
                
                $data['no_of_seats'] = 1;
                $data['send_sms'] = 1;
                $data['send_email'] = 1;
               
	        for($i=1; $i<=(int)$data['no_of_seats']; $i++)
                {
                    $data['employee_id_'.$i] = $request->getPost('employee_id_'.$i);
                    $data['employee_contact_'.$i] = $request->getPost('employee_contact_'.$i);
                    $data['age_'.$i] = $request->getPost('age_'.$i);
                    $data['gender_'.$i] = $request->getPost('gender_'.$i);
                    $data['id_proof_type_'.$i] = $request->getPost('id_proof_type_'.$i);
                    $data['id_proof_no_'.$i] = $request->getPost('id_proof_no_'.$i);
                }
                
                
                
                $qty_docs = $request->getPost('doc_select');
                //var_dump($qty_docs); die;
                $doc_files = array();
                foreach ($qty_docs as $i => $value) {
                    if ($_FILES['document']['tmp_name'][$i]) {
                        if (!$_FILES['document']['error'][$i]) {

                            $inputFile = $_FILES['document']['name'][$i];
                            $extension = strtoupper(pathinfo($inputFile, PATHINFO_EXTENSION));
                            $extension_str = pathinfo($inputFile, PATHINFO_EXTENSION);

                            $tmp_name = $_FILES['document']['tmp_name'][$i];

                            $filename = time() . '_' . $inputFile;
                            $destination = FRRO_DOCUMENT_BASE_PATH . $filename;

                            if ($extension == 'JPG' || $extension == 'JPEG' || $extension == 'PNG' || $extension == 'PDF' || $extension == 'DOC' || $extension == 'DOCX' || $extension == 'CSV' || $extension == 'XLSX') {
                                move_uploaded_file($tmp_name, $destination);

                                $voucher = FRRO_DOCUMENT_BASE_URL . $filename;
                                $key = $qty_docs[$i];
                                $doc_files[$key] = $voucher;
                            }
                        }
                    }else{
                        //var_dump($qty_docs[$i]);
                        $key = $qty_docs[$i];
                        
                        $doc_files[$key] = "";
                    }
                }

                 $data['documents'] = $doc_files;
                
                //var_dump($data); die;
                
                $response = $this->getData(ADDFRROBOOKING,$data);
                $r = json_decode($response, true);
                
                //var_dump($r); die;
                
                if ($r['error'] != "")
                            $err = $r['error'];
                    else
                            $mess = $r['response']['Message'];

                    if($err) 
                    {
                            setcookie("fail", $err, time()+20,'/');
                    }
                    else
                    {
                            setcookie("success", $mess, time()+20,"/");
                    }
                    return $this->redirect()->toRoute('businessspoc-frro-bookings');   
            }
			
            $cities = $this->getData(ALLHOTELCITIES,$data);
            $employees = $this->getData(EMPLOYEEBYSPOC,$data);
            $ass_codes = $this->getData(ASSESSMENTCODES,$data);
            $types = $this->getData(ALLFRROREQUESTTYPE,$data);
            $emp = json_decode($employees, true);
            //var_dump($emp['response']['People'][0]['id']); die;
            $data['employee_id'] = $emp['response']['People'][0]['id'];
            $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
            //var_dump($emp_ques); die;
            return new ViewModel(array('cities' => $cities, 'employees' => $employees, 'ass_codes' => $ass_codes, 'types'=> $types,'emp_ques'=>$emp_ques));
        }
        else
            return $this->redirect()->toRoute('landing-login');   
    }
	
    public function viewFrroBookingAction()
	{
		//if(isset($_SESSION['business_taxivaxi']))
		if(isset($_COOKIE['business_spoc']))
            {
			$type = $this->getEvent()->getRouteMatch()->getParam('booking_id');

			$data['access_token'] = $_COOKIE['access_token_business_spoc'];
			$data['user_type'] = 'SPOC';

			if(!$type)
				$data['booking_id'] = '1';
			else
				$data['booking_id'] = $type;

			$_SESSION['booking_id'] = $data['booking_id'];
			//var_dump($data);

			$response   = $this->getData(VIEW_FRRO_BOOKING,$data);
			$r          = json_decode($response, true);
                        //var_dump($r); die;
			 
			$documents = $this->getData(ALL_FRRO_EMPLOYEE_DOCUMENT,$data);
                        $logs = $this->getData(ALL_FRRO_ACTION_LOGS,$data);
                        $pending_doc_logs = $this->getData(ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS,$data);
                        $documents_latter = $this->getData(ALL_FRRO_REQUEST_LATTERS,$data);
                        $office_status = $this->getData(ALL_FRRO_OFFICE_STATUS,$data);
                        $employees = $this->getData(EMPLOYEEBYSPOC,$data);
                        $emp = json_decode($employees, true);
                        $data['employee_id'] = $emp['response']['People'][0]['id'];
                        $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
                        //var_dump($documnets);
			
			if($r['error'] == "" || $r['error'] == 'No Result Found')
			{
                                
                                //var_dump($status);
				return new ViewModel(array('bookings'=> $response,'booking_id'=>$data['booking_id'],
                                'documents'=>$documents,'logs'=>$logs,'pending_doc_logs'=>$pending_doc_logs,
                                'documents_latter'=>$documents_latter,'office_status'=>$office_status,'employees'=>$employees,
                                'emp_ques'=>$emp_ques));
			}
			else
			{
				$m    = $r['error'];

				$view = new ViewModel(array('mess'=>$m));
				$view->setTemplate('businesstaxivaxi/businesstaxivaxi/frro-booking.phtml');
				return $view;
			}
		}
		else
		return $this->redirect()->toRoute('landing-login');   
	}
	
	public function downloadFrrobookingReportAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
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
            
            $response = $this->getData(SPOC_FRRO_BOOKING_REPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($data); die;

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
                return $this->redirect()->toRoute('businessspoc-frro-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function frrobookingCancelAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest();
            
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['status_auth_taxivaxi'] = $request->getPost('status_auth_taxivaxi');
            $data ['comment'] = $request->getPost('comment');
            
            $redirect_u = $request->getPost('redirect_u');

            $response = $this->getData(CANCELFRROBOOKING,$data);
            $r = json_decode($response, true);
           

            if ($r['error'] == ""){
                $m = "FRRO Request Cancel Successfully";
		setcookie("success", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
            else{
                $m = $r['error'];
		setcookie("fail", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function changeFrroBookingDocumentAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest();
            
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            
            $redirect_u = $request->getPost('redirect_u');
            
            if($_FILES['booking_email']['tmp_name'])
            {
                if(!$_FILES['booking_email']['error'])
                {
                    $inputFile     = $_FILES['booking_email']['name'];
                    $extension     = strtoupper(pathinfo($inputFile, PATHINFO_EXTENSION));
                    $extension_str = pathinfo($inputFile, PATHINFO_EXTENSION);

                    $tmp_name      = $_FILES['booking_email']['tmp_name'];

                    $filename      = "FRRO_".time().".".$extension_str;
                    $destination   = FRRO_DOCUMENT_BASE_PATH.$filename;

                    if($extension == 'JPG' || $extension == 'JPEG' || $extension == 'PNG' || $extension == 'PDF' || $extension == 'DOC' || $extension == 'DOCX' || $extension == 'CSV' || $extension == 'XLSX')
                    {
                            move_uploaded_file($tmp_name,$destination);

                            $voucher = FRRO_DOCUMENT_BASE_URL.$filename;
                            $data['booking_email'] = $voucher;
                    }
                }
            }
            
            $response = $this->getData(FRRO_BOOKING_UPDATE_DOCUMENT,$data);
            $r = json_decode($response, true);
           

            if ($r['error'] == ""){
                $m = "FRRO Request Cancel Successfully";
		setcookie("success", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
            else{
                $m = $r['error'];
		setcookie("fail", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function changeFrroBookingDocumentLetterAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest();
            
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['booking_id_main'] = $request->getPost('booking_id_main');
            
            $redirect_u = $request->getPost('redirect_u');
            
            if($_FILES['booking_email']['tmp_name'])
            {
                if(!$_FILES['booking_email']['error'])
                {
                    $inputFile     = $_FILES['booking_email']['name'];
                    $extension     = strtoupper(pathinfo($inputFile, PATHINFO_EXTENSION));
                    $extension_str = pathinfo($inputFile, PATHINFO_EXTENSION);

                    $tmp_name      = $_FILES['booking_email']['tmp_name'];

                    $filename      = "FRRO_".time().".".$extension_str;
                    $destination   = FRRO_DOCUMENT_BASE_PATH.$filename;

                    if($extension == 'JPG' || $extension == 'JPEG' || $extension == 'PNG' || $extension == 'PDF' || $extension == 'DOC' || $extension == 'DOCX' || $extension == 'CSV' || $extension == 'XLSX')
                    {
                            move_uploaded_file($tmp_name,$destination);

                            $voucher = FRRO_DOCUMENT_BASE_URL.$filename;
                            $data['booking_email'] = $voucher;
                    }
                }
            }
            
            $response = $this->getData(FRRO_BOOKING_UPDATE_DOCUMENT_LETTER,$data);
            $r = json_decode($response, true);
           

            if ($r['error'] == ""){
                $m = "FRRO Request Cancel Successfully";
		setcookie("success", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
            else{
                $m = $r['error'];
		setcookie("fail", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
    public function changeFrroBookingOfficeStatusAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest();
            
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['booking_id_main'] = $request->getPost('booking_id_main');
            $data['office_status_type'] = $request->getPost('status_type');
            $data['office_status'] = $request->getPost('status');
            $data['spoc_comment'] = $request->getPost('status_comment');
            
            $redirect_u = $request->getPost('redirect_u');
            
            if($_FILES['booking_email']['tmp_name'])
            {
                if(!$_FILES['booking_email']['error'])
                {
                    $inputFile     = $_FILES['booking_email']['name'];
                    $extension     = strtoupper(pathinfo($inputFile, PATHINFO_EXTENSION));
                    $extension_str = pathinfo($inputFile, PATHINFO_EXTENSION);

                    $tmp_name      = $_FILES['booking_email']['tmp_name'];

                    $filename      = "FRRO_".time().".".$extension_str;
                    $destination   = FRRO_DOCUMENT_BASE_PATH.$filename;

                    if($extension == 'JPG' || $extension == 'JPEG' || $extension == 'PNG' || $extension == 'PDF' || $extension == 'DOC' || $extension == 'DOCX' || $extension == 'CSV' || $extension == 'XLSX')
                    {
                            move_uploaded_file($tmp_name,$destination);

                            $voucher = FRRO_DOCUMENT_BASE_URL.$filename;
                            $data['booking_email'] = $voucher;
                    }
                }
            }
            //var_dump($data); die;
            $response = $this->getData(FRRO_BOOKING_UPDATE_OFFICE_STATUS,$data);
            $r = json_decode($response, true);
           

            if ($r['error'] == ""){
                $m = "FRRO Request Cancel Successfully";
		setcookie("success", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
            else{
                $m = $r['error'];
		setcookie("fail", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
    public function viewEmployeeDetailsAction()
    {
        if(isset($_COOKIE['business_spoc']))
            {
                    $type = $this->getEvent()->getRouteMatch()->getParam('employee_id');
                    $data['access_token'] = $_COOKIE['access_token_business_spoc'];

                    if(!$type)
                            $data['employee_id'] = '1';
                    else
                            $data['employee_id'] = $type;

                    $_SESSION['employee_id'] = $data['employee_id'];

                    $response   = $this->getData(VIEW_EMPLOYEE_DETAILS,$data);
                    $r          = json_decode($response, true);
                    $documents = $this->getData(ALL_EMPLOYEE_DOCUMENT,$data);
                    //var_dump($r);
                    
                    $data['employee_id'] = $data['employee_id'];
                    $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
                    if($r['error'] == "" || $r['error'] == 'No Result Found')
                    {
                            return new ViewModel(array('employees'=> $response, 'documents'=>$documents,'employee_id'=>$data['employee_id'],'emp_ques'=>$emp_ques));
                    }
                    
		}
		else
		return $this->redirect()->toRoute('landing-login'); 
    }
    
    public function spocExtendHotelBookingAction()
    {
        if(isset($_COOKIE['business_spoc']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_spoc'];
            $request = $this->getRequest();
            
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['arrival_datetime'] = $request->getPost('arrival_datetime');
            $data['dep_datetime'] = $request->getPost('dep_datetime');
            $data['admin_id'] = $request->getPost('admin_id');
            $redirect_u = $request->getPost('redirect_u');
            
            //var_dump($data); die;
            $response = $this->getData(SPOC_EXTEND_HOTEL_BOOKING,$data);
            $r = json_decode($response, true);
           //var_dump($r); die;

            if ($r['error'] == ""){
                $m = "Hotel Booking Extended Successfully..!";
		setcookie("success", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
            else{
                $m = $r['error'];
		setcookie("fail", $m, time() + 2,"/");
                return $this->redirect()->toUrl($redirect_u);
            }
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    private function getData($api_url, $data)
    {
		$getRequest = new Request ();
        $getRequest->setUri ( $api_url );
        $getRequest->setMethod ( 'POST' );
        $getRequest->setPost ( new Parameters ( $data ) );

        $client = new Client ();
        $client->setOptions(array('maxredirects' => 1,'timeout' => 1800));
        $response = $client->send($getRequest)->getBody();
        return $response;
	}
}
