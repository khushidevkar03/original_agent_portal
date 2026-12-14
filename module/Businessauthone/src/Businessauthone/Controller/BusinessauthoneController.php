<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Businessauthone\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

ini_set('display_errors', 0);
ini_set('memory_limit', '-1');

define ( 'BUSINESSAUTHONEHOME', API_BASE_URL.'authoneHome');

define ( 'BUSINESSAUTHONEPROFILE', API_BASE_URL.'viewAuthoneProfile' );
define ( 'CHANGEPASSWORD', API_BASE_URL.'authoneChangePassword' );
define ( 'BUSINESSAUTHONELOGIN', API_BASE_URL.'authonelogin' );
define ( 'BUSINESSAUTHONELOGOUT', API_BASE_URL.'authonelogout' );
define ( 'BUSINESSAUTHONEFORGOT', API_BASE_URL.'authoneforgot' );

define ( 'ALLAUTHONEBOOKINGS', API_TAXI_URL.'getAllAuthoneTaxiBookings' );
define ( 'ALLAUTHONEBUSBOOKINGS', API_BUS_URL.'getAllAuthoneBusBookings' );
define ( 'BOOKING', API_TAXI_URL.'viewBookingTaxivaxi' );
define ( 'APPROVERBOOKINGREPORT', API_TAXI_URL.'getApproverBookingReport' );
define ( 'BUSBOOKING', API_BUS_URL.'viewBusBookingTaxivaxi' );
define ( 'ACCEPTBOOKING', API_TAXI_URL.'acceptAuthoneBooking' );
define ( 'REJECTBOOKING', API_TAXI_URL.'rejectAuthoneBooking' );
define ( 'ACCEPTBUSBOOKING', API_BUS_URL.'acceptAuthoneBusBooking' );
define ( 'REJECTBUSBOOKING', API_BUS_URL.'rejectAuthoneBusBooking' );

define ( 'ALLAUTHONEINVOICES', API_TAXI_URL.'getAllAuthoneInvoices' );
define ( 'VIEWINVOICE', API_TAXI_URL.'viewInvoice' );

define ( 'ALLAUTHONETRAINBOOKINGS', API_TRN_URL.'getAllAuthoneTrainBookings' );
define ( 'TRAINBOOKING', API_TRN_URL.'viewTrainBookingTaxivaxi' );
define ( 'ACCEPTTRAINBOOKING', API_TRN_URL.'acceptAuthoneTrainBooking' );
define ( 'REJECTTRAINBOOKING', API_TRN_URL.'rejectAuthoneTrainBooking' );
define ( 'ALLTRAININVOICES', API_TRN_URL.'getAllTrainInvoices' );
define ( 'VIEWTRAININVOICE', API_TRN_URL.'viewTrainInvoice' );


define ( 'ALLAUTHONEHOTELBOOKINGS', API_HOTEL_URL.'getAllAuthoneHotelBookings' );
define ( 'HOTELBOOKING', API_HOTEL_URL.'viewHotelBooking' );
define ( 'ALLAUTHONEHOTELINVOICES', API_HOTEL_URL.'getAllAuthoneHotelInvoices' );
define ( 'VIEWHOTELINVOICE', API_HOTEL_URL.'viewHotelInvoice' );
define ( 'ACCEPTHOTELBOOKING', API_HOTEL_URL.'acceptAuthoneHotelBooking' );
define ( 'REJECTHOTELBOOKING', API_HOTEL_URL.'rejectAuthoneHotelBooking' );
define ( 'ALLHOTELINVOICES', API_HOTEL_URL.'getAllHotelInvoices' );

define ( 'ALLAUTHONEFLIGHTBOOKINGS', API_FLIGHT_URL.'getAllAuthoneFlightBookings' );
define ( 'FLIGHTBOOKING', API_FLIGHT_URL.'viewFlightBooking' );
define ( 'ALLAUTHONEFLIGHTINVOICES', API_FLIGHT_URL.'getAllAuthoneFlightInvoices' );
define ( 'VIEWFLIGHTINVOICE', API_FLIGHT_URL.'viewFlightInvoice' );
define ( 'ACCEPTFLIGHTBOOKING', API_FLIGHT_URL.'acceptAuthoneFlightBooking' );
define ( 'REJECTFLIGHTBOOKING', API_FLIGHT_URL.'rejectAuthoneFlightBooking' );
define ( 'ALLFLIGHTINVOICES', API_FLIGHT_URL.'getAllFlightInvoices' );

define ( 'ALLAUTHONEFRROBOOKINGS', API_FRRO_URL.'getAllAuthoneFrroBookings' );
define ( 'ACCEPTFRROBOOKING', API_FRRO_URL.'acceptAuthoneFrroBooking' );
define ( 'REJECTFRROBOOKING', API_FRRO_URL.'rejectAuthoneFrroBooking' );
define ( 'VIEW_FRRO_BOOKING', API_FRRO_URL.'viewFrroBooking' );
define ( 'ALL_FRRO_EMPLOYEE_DOCUMENT', API_FRRO_URL.'getFrroBookingEmployeeDocument' );
define ( 'ALL_FRRO_ACTION_LOGS', API_FRRO_URL.'getFrroBookingActionLogs' );
define ( 'ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS', API_FRRO_URL.'getFrroBookingPendingDocumentActionLogs' );
define ( 'ALL_FRRO_REQUEST_LATTERS', API_FRRO_URL.'getFrroBookingRequestLatters');
define ( 'FRRO_BOOKING_UPDATE_DOCUMENT', API_FRRO_URL.'changeDocumentAuthoneFRROBooking' );
define ( 'FRRO_BOOKING_UPDATE_DOCUMENT_LETTER', API_FRRO_URL.'changeDocumentLetterSpocFRROBooking' );
define ( 'ALL_FRRO_OFFICE_STATUS', API_FRRO_URL.'getFrroBookingOfficeStatus');
define ( 'FRRO_BOOKING_UPDATE_OFFICE_STATUS', API_FRRO_URL.'changeOfficeStatusSpocFRROBooking' );
define ( 'ALL_EMPLOYEE_DOCUMENT', API_FRRO_URL.'getEmployeeDocument' );
define ( 'VIEW_EMPLOYEE_DETAILS', API_COMPANY_URL.'viewEmployeeForFrro' );
define ( 'AUTH_FRRO_BOOKING_REPORT', API_FRRO_URL.'getAuthFRROBookingReport' );
define ( 'ALLFRROREQUESTTYPE', API_FRRO_URL.'getAllFrroRequestType');
define('GET_ALL_FRRO_STATUS', API_FRRO_URL.'getAllFrroRequestStatus' );
define('GET_EMPLOYEE_QUESTIONNAIRE_DETAILS', API_FRRO_URL.'getEmployeeQuestionnaireDetails' );

define('ALLSPOCS', API_BASE_URL . 'getAllSpocs');
define('ADDSPOC', API_BASE_URL . 'addSpoc');
define('DEACTIVATEDSPOCS', API_BASE_URL . 'getAllDeactivatedSpocs');
define('VIEW_SPOC_DETAILS', API_FRRO_URL.'viewSpocForFrro' );
define('UPDATE_SPOC_DETAILS_FRRO', API_FRRO_URL.'updateSpocDetailsFrro' );
define('ALLEMPLOYEES', API_BASE_URL . 'getAllPeople');
define('ALLEMPLOYEES_FOR_FRRO', API_BASE_URL . 'getAllPeopleForFrro');

class BusinessauthoneController extends AbstractActionController
{

    function preDispatch()
    {
       //parent::preDispatch();
       unset($_COOKIE['business_authone']);
    }
    public function getBusinessauthoneLoginAction()
    {
        if(!isset($_COOKIE['business_authone']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('businessauthone-home');
    }

    public function postBusinessauthoneLoginAction()
    {
            $request = $this->getRequest ();
			/*$recaptcha_response = $request->getPost('g-recaptcha-response');
			if(!$recaptcha_response)
			{
				$m = 'Please Verify You are Human!';
				setcookie("loginerror",$m,time()+2,"/");
	            return $this->redirect()->toRoute('landing-login');
			}*/	
            $data['username'] = $request->getPost('username');
            $data['password'] = $request->getPost('password');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHONELOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_business_authone";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                $cookie_name2 = "business_authone";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authone_name";
                $cookie_value2 = $r['response']['user']['name'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authone_email";
                $cookie_value2 = $r['response']['user']['email'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authone_budget";
                $cookie_value2 = $r['response']['user']['budget'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "admin_id_business_authone";
                $cookie_value2 = $r['response']['user']['admin_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "subgroup_id_business_authone";
                $cookie_value2 = $r['response']['user']['subgroup_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_local_business_authone";
                $cookie_value2 = $r['response']['user']['is_local'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_outstation_business_authone";
                $cookie_value2 = $r['response']['user']['is_outstation'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_radio_business_authone";
                $cookie_value2 = $r['response']['user']['is_radio'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_bus_business_authone";
                $cookie_value2 = $r['response']['user']['is_bus'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_train_business_authone";
                $cookie_value2 = $r['response']['user']['is_train'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_frro_business_authone";
                $cookie_value2 = $r['response']['user']['is_frro'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_auth_level_business_authone";
                $cookie_value2 = $r['response']['user']['has_auth_level'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_assessment_codes_business_authone";
                $cookie_value2 = $r['response']['user']['has_assessment_codes'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                return $this->redirect()->toRoute('businessauthone-home');
                
            }
            else{
                setcookie("loginerror",$r['error'],time()+2,"/");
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
        if(isset($_COOKIE['business_authone']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHONEHOME );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            // return new ViewModel();
            return new ViewModel(array('details' => $response));
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function profileAction()
    {
        if(isset($_COOKIE['business_authone']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHONEPROFILE );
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
        if(isset($_COOKIE['business_authone'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['current_password'] = $request->getPost('current_password');
            $data['new_password'] = $request->getPost('new_password');
            $data['confirm_new_password'] = $request->getPost('confirm_new_password');

            $getRequest = new Request ();
            $getRequest->setUri ( CHANGEPASSWORD );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Password Updated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('get-businessauthone-profile');
            }
            else{
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('get-businessauthone-profile');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function logoutAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHONELOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            
            $login_path = 'landing-login';
            if($_COOKIE['is_frro_business_authone'] == '1' || $_COOKIE['is_frro_business_authone'] == 1){
                $login_path = 'landing-frro-login';
            }else{
                $login_path = 'landing-login';
            }

            if ($r['error'] == ""){
                unset($_COOKIE['access_token_business_authone']);
                setcookie('access_token_business_authone', '', time() - 3600);

                unset($_COOKIE['business_authone']);
                setcookie('business_authone', '', time() - 3600);

                unset($_COOKIE['business_authone_name']);
                setcookie('business_authone_name', '', time() - 3600);

                unset($_COOKIE['business_authone_email']);
                setcookie('business_authone_email', '', time() - 3600);

                unset($_COOKIE['business_authone_budget']);
                setcookie('business_authone_budget', '', time() - 3600);

                unset($_COOKIE['admin_id_business_authone']);
                setcookie('admin_id_business_authone', '', time() - 3600);

                unset($_COOKIE['subgroup_id_business_authone']);
                setcookie('subgroup_id_business_authone', '', time() - 3600);

                unset($_COOKIE['is_local_business_authone']);
                setcookie('is_local_business_authone', '', time() - 3600);

                unset($_COOKIE['is_outstation_business_authone']);
                setcookie('is_outstation_business_authone', '', time() - 3600);

                unset($_COOKIE['is_radio_business_authone']);
                setcookie('is_radio_business_authone', '', time() - 3600);

                unset($_COOKIE['is_bus_business_authone']);
                setcookie('is_bus_business_authone', '', time() - 3600);

                unset($_COOKIE['has_auth_level_business_authone']);
                setcookie('has_auth_level_business_authone', '', time() - 3600);

                unset($_COOKIE['has_assessment_codes_business_authone']);
                setcookie('has_assessment_codes_business_authone', '', time() - 3600);
                
                return $this->redirect()->toRoute($login_path);
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postBusinessauthoneForgotAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHONEFORGOT );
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
        if(isset($_COOKIE['business_authone'])){
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONEBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
			
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/taxi-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function busBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['admin_id'] = $_COOKIE['admin_id_business_authone'];
            $data['type'] = '1';
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONEBUSBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response,));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/bus-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewTaxiBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BOOKING );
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
                $view->setTemplate('businessauthone/businessauthone/taxi-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BUSBOOKING );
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
                $view->setTemplate('businessauthone/businessauthone/bus-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function trainBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONETRAINBOOKINGS );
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
                $view->setTemplate('businessauthone/businessauthone/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewTrainBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( TRAINBOOKING );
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
                $view->setTemplate('businessauthone/businessauthone/train-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    

    public function hotelBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONEHOTELBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

			//var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewHotelBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( HOTELBOOKING );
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
                $view->setTemplate('businessauthone/businessauthone/hotel-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function frroBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONEFRROBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            $types = $this->getData(ALLFRROREQUESTTYPE,$data);
            $status = $this->getData(GET_ALL_FRRO_STATUS, $data);

	 //var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type'], 'types'=>$types, 'status'=>$status));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFrroBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['user_type'] = 'Approver';
            $data ['booking_id'] = $booking_id;
            

            $response = $this->getData(VIEW_FRRO_BOOKING,$data);
            $r = json_decode($response, true);
            
            $documents = $this->getData(ALL_FRRO_EMPLOYEE_DOCUMENT,$data);
            $logs = $this->getData(ALL_FRRO_ACTION_LOGS,$data);
            $pending_doc_logs = $this->getData(ALL_FRRO_PENDING_DOCUMENT_ACTION_LOGS,$data);
            $documents_latter = $this->getData(ALL_FRRO_REQUEST_LATTERS,$data);
            $office_status = $this->getData(ALL_FRRO_OFFICE_STATUS,$data);
            
            $emp = json_decode($documents, true);
            $data['employee_id'] = $emp['response']['Documents'][0]['employee_id'];
            $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
            //var_dump($r); die;

            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,'booking_id'=>$data['booking_id'],'documents'=>$documents,
                    'logs'=>$logs,'pending_doc_logs'=>$pending_doc_logs,'documents_latter'=>$documents_latter,
                    'office_status'=>$office_status,'emp_ques'=>$emp_ques));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/frro-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function frroBookingAcceptAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['status_auth_taxivaxi'] = $request->getPost('status_auth_taxivaxi');
            $data ['comment'] = $request->getPost('comment');
            
            $redirect_u = $request->getPost('redirect_u');
            
            

            $response = $this->getData(ACCEPTFRROBOOKING,$data);
            $r = json_decode($response, true);
           
            
            //var_dump($r); die;

            if ($r['error'] == ""){
                $m = $r['response']['message'];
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
    
    public function frroBookingRejectAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['status_auth_taxivaxi'] = $request->getPost('status_auth_taxivaxi');
            $data ['comment'] = $request->getPost('comment');
            
            $redirect_u = $request->getPost('redirect_u');

            $response = $this->getData(REJECTFRROBOOKING,$data);
            $r = json_decode($response, true);
           

            if ($r['error'] == ""){
                $m = "FRRO Request Rejeted Successfully";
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
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['booking_id_main'] = $request->getPost('booking_id_main');
            $data['user_type'] = 2;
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
            $response = $this->getData(FRRO_BOOKING_UPDATE_DOCUMENT,$data);
            $r = json_decode($response, true);
            
            
            
            if ($r['error'] == ""){
                $m = "FRRO Document Updated Successfully";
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
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['booking_id_main'] = $request->getPost('booking_id_main');
            $data['user_type'] = 2;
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
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['booking_id'] = $request->getPost('booking_id');
            $data['booking_id_main'] = $request->getPost('booking_id_main');
            $data['office_status_type'] = $request->getPost('status_type');
            $data['office_status'] = $request->getPost('status');
            $data['spoc_comment'] = $request->getPost('status_comment');
            $data['user_type'] = 2;
            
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
                $m = "FRRO Office Status Updated Successfully";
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
        if(isset($_COOKIE['business_authone'])){
            
                    $type = $this->getEvent()->getRouteMatch()->getParam('employee_id');
                    $data['access_token'] = $_COOKIE['access_token_business_authone'];

                    if(!$type)
                            $data['employee_id'] = '1';
                    else
                            $data['employee_id'] = $type;

                    $_SESSION['employee_id'] = $data['employee_id'];

                    $response   = $this->getData(VIEW_EMPLOYEE_DETAILS,$data);
                    $r          = json_decode($response, true);
                    $documents = $this->getData(ALL_EMPLOYEE_DOCUMENT,$data);
                    $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
                    //var_dump($r);
                    if($r['error'] == "" || $r['error'] == 'No Result Found')
                    {
                            return new ViewModel(array('employees'=> $response,'emp_ques'=>$emp_ques, 'documents'=>$documents,'employee_id'=>$data['employee_id']));
                    }
                    
		}
		else
		return $this->redirect()->toRoute('landing-login'); 
    }
    
    public function downloadFrrobookingReportAction()
    {
        if(isset($_COOKIE['business_authone']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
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
            
            $response = $this->getData(AUTH_FRRO_BOOKING_REPORT,$data);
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
                return $this->redirect()->toRoute('businessauthone-frro-bookings');
			}
              
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function spocsAction()
    {
        if (isset($_COOKIE['business_authone'])) {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['user'] = 'cauthone';
            
            $getRequest = new Request();
            $getRequest->setUri(ALLSPOCS);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));
            $client = new Client();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*$getRequest3 = new Request();
            $getRequest3->setUri(DEACTIVATEDSPOCS);
            $getRequest3->setMethod('POST');
            $getRequest3->setPost(new Parameters($data));
            $client3 = new Client();
            $response3 = $client3->send($getRequest3)->getBody();
            var_dump($response3); die;*/
            
            if ($r['error'] == "" || $r['error'] == 'No Result Found') 
            {
                return new ViewModel(array(
                    'employees' => $response
                ));
            } 
            else 
            {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                return $this->redirect()->toRoute('businessauthone-home');
                //return $view;
            }
        } 
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function editSpocAction()
    {
        if (isset($_COOKIE['access_token_business_authone'])) {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $request = $this->getRequest();
            $data['user_type'] = $request->getPost('user_type');;
            $err = "";
            $mess = "";
            if (! empty($_POST)) {
                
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

                // var_dump($data); die;

                $response = $this->getData(EDITSPOC, $data);
                $r = json_decode($response, true);
                if ($r['error'] != "")
                    $err = $r['error'];

                if ($err) {
                    setcookie("fail", $err, time() + 2, "/");
                    return $this->redirect()->toRoute('businessauthone-spocs');
                } else {
                    setcookie("success", "SPOC Edited Successfully", time() + 2, "/");
                    return $this->redirect()->toRoute('businessauthone-spocs');
                }
                return $this->redirect()->toRoute('businessauthone-spocs');
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postAddSpocAction()
    {
        if (isset($_COOKIE['access_token_business_authone'])) 
        {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['user_type'] = $request->getPost('user_type');
            $is_employee_self_spoc = '1';
            if ($is_employee_self_spoc == '1')
                $data['has_single_employee'] = '1';
            else
                $data['has_single_employee'] = '0';
            $data['user_cid'] = $request->getPost('user_cid');
            $data['user_name'] = $request->getPost('user_name');
            $data['user_contact'] = $request->getPost('user_contact');
            $data['email'] = $request->getPost('email');
            $data['subgroup_id'] = $request->getPost('subgroup_id');
            $data['budget'] = $request->getPost('budget');
            $data['status'] = $request->getPost('status');
            $data['has_auth_level'] = $request->getPost('has_auth_level');
            

            $data['acquired_spoc_id'] = $request->getPost('acquired_spoc_id');

            $tour_types = $request->getPost('tour_types');
            foreach ($tour_types as $tour_type) {
                $data[$tour_type] = '1';
            }

            $response = $this->getData(ADDSPOC, $data);
            $r = json_decode($response, true);

            // var_dump($r); die;
            if ($r['error'] == "") {
                $m = "User Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 20, "/");

                return $this->redirect()->toRoute('businessauthone-spocs');
            } else {
                $m = $r['error'];
                setcookie("fail", $m, time() + 20, "/");
                return $this->redirect()->toRoute('businessauthone-spocs');
            }
        } 
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postEditSpocAction()
    {
        if (isset($_COOKIE['business_authone'])) 
        {
            $request = $this->getRequest();

            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['user_type'] = $request->getPost('user_type');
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

                return $this->redirect()->toRoute('businessauthone-spocs');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                return $this->redirect()->toRoute('businessauthone-spocs');
            }
        } 
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function deleteSpocAction()
    {
        if (isset($_COOKIE['business_authone'])) {
            $spoc_id = $this->getEvent()
                ->getRouteMatch()
                ->getParam('spoc_id');

            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['user_type'] = $request->getPost('user_type');
            $data['employee_id'] = $spoc_id;

            $getRequest = new Request();
            $getRequest->setUri(DELSPOC);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                return $this->redirect()->toRoute('businessauthone-spocs');
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('application/index/businessauthone-home.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('landing-login');
    }

    public function downloadSpocsAction()
    {
        if (isset($_COOKIE['access_token_business_authone'])) {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $data['user_type'] = 'cauthone';
            $data['is_download'] = '1';

            $getRequest = new Request();
            $getRequest->setUri(ALLEMPLOYEES_FOR_FRRO);
            $getRequest->setMethod('POST');
            $getRequest->setPost(new Parameters($data));

            $client = new Client();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            //var_dump($r); die;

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
    
    
    public function viewSpocDetailsAction()
    {
        if(isset($_COOKIE['business_authone']))
        {
            $type = $this->getEvent()->getRouteMatch()->getParam('spoc_id');
            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            if(!$type)
                    $data['spoc_id'] = '1';
            else
                    $data['spoc_id'] = $type;

            $_SESSION['spoc_id'] = $data['spoc_id'];

            $response   = $this->getData(VIEW_SPOC_DETAILS,$data);
            $r          = json_decode($response, true);
            //var_dump($r); die;
            $data['employee_id'] = $r['response']['Spoc']['id'];
            $emp_ques = $this->getData(GET_EMPLOYEE_QUESTIONNAIRE_DETAILS,$data);
            
            if($r['error'] == "" || $r['error'] == 'No Result Found')
            {
                    return new ViewModel(array('employees'=> $response, 'emp_ques'=>$emp_ques));
            }

        }
        else
        return $this->redirect()->toRoute('landing-login'); 
    }
    
    public function updateSpocDetailsFrroAction()
    {
        if(isset($_COOKIE['business_authone']))
        {
            $type = $this->getEvent()->getRouteMatch()->getParam('spoc_id');
            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            $data['spoc_id'] = $_SESSION['spoc_id'];
            
            $request = $this->getRequest ();
            $data['redirect_u'] = $request->getPost('redirect_u');
            $data['employee_id'] = $request->getPost('employee_id');
            $data['core_employee_id'] = $request->getPost('core_employee_id');
            $data['people_cid'] = $request->getPost('people_cid');
            $data['people_name'] = $request->getPost('people_name');
            $data['people_email'] = $request->getPost('people_email');
            $data['people_contact'] = $request->getPost('people_contact');
            $data['designation'] = $request->getPost('designation');
            $data['home_city'] = $request->getPost('home_city');
            $data['home_address'] = $request->getPost('home_address');
            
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
            
            //var_dump($data); die;                
            $response   = $this->getData(UPDATE_SPOC_DETAILS_FRRO,$data);
            $r          = json_decode($response, true);
            
            //print_r($r); die;
            if($r['success'] == '1')
            {
                $m = "Employee Updated Successfully..!";
                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time() + 2);
                return $this->redirect()->toUrl($data['redirect_u']);
            }

        }
        else
        return $this->redirect()->toRoute('landing-login'); 
    }

	public function downloadBookingReportAction()
    {
        if(isset($_COOKIE['business_authone']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authone'];
            $request = $this->getRequest ();
            
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $data['user_type'] = 'approver1';
            
            $response = $this->getData(APPROVERBOOKINGREPORT,$data);
            $r = json_decode($response, true);
            
            //var_dump($r); die;
			if($r['success'] == '0')
			{
				$m = $r['error'];
                setcookie("fail", $m, time() + 20, "/");
                return $this->redirect()->toRoute('businessauthone-bookings');
			}
			else
			{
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
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function flightBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authone'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHONEFLIGHTBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

			//var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthone/businessauthone/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFlightBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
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
                $view->setTemplate('businessauthone/businessauthone/flight-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function rejectFlightBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
           
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['reason_cancel'] = $request->getPost('reason_cancel');
            
            $redirect_u = $request->getPost('redirect_u');

            $response = $this->getData(REJECTFLIGHTBOOKING,$data);
            $r = json_decode($response, true);
           
            $booking_id = $data ['booking_id'];

            if ($r['error'] == ""){
                $m = "Flight Booking ID #$booking_id Rejeted Successfully";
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

    public function rejectHotelBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
           
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authone'];
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['reason_cancel'] = $request->getPost('reason_cancel');
            
            $redirect_u = $request->getPost('redirect_u');

            $response = $this->getData(REJECTHOTELBOOKING,$data);
            $r = json_decode($response, true);
           
            $booking_id = $data ['booking_id'];

            if ($r['error'] == ""){
                $m = "Hotel Booking ID #$booking_id Rejeted Successfully";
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
        $response = $client->send($getRequest)->getBody();
        return $response;
	}
}
