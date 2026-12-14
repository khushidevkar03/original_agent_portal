<?php

/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Businessauthtwo\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

ini_set('display_errors', 0);
ini_set('memory_limit', '-1');

define ( 'BUSINESSAUTHTWOHOME', API_APPROVER2_URL.'Home');

define ( 'BUSINESSAUTHTWOPROFILE', API_APPROVER2_URL.'viewProfile' );
define ( 'CHANGEPASSWORD', API_APPROVER2_URL.'ChangePassword' );
define ( 'BUSINESSAUTHTWOLOGIN', API_APPROVER2_URL.'login' );
define ( 'BUSINESSAUTHTWOLOGOUT', API_APPROVER2_URL.'logout' );
define ( 'BUSINESSAUTHTWOFORGOT', API_APPROVER2_URL.'forgot' );

define ( 'ALLAUTHTWOBOOKINGS', API_APPROVER2_URL.'getAllTaxiBookings' );
define ( 'APPROVERBOOKINGREPORT', API_TAXI_URL.'getApproverBookingReport' );
define ( 'ALLAUTHTWOBUSBOOKINGS', API_APPROVER2_URL.'getAllBusBookings' );
define ( 'ALLAUTHTWOTRAINBOOKINGS', API_APPROVER2_URL.'getAllTrainBookings' );
define ( 'BOOKING', API_TAXI_URL.'viewBookingTaxivaxi' );
define ( 'BUSBOOKING', API_BUS_URL.'viewBusBookingTaxivaxi' );
define ( 'TRAINBOOKING', API_TRN_URL.'viewTrainBookingTaxivaxi' );
define ( 'ACCEPTBOOKING', API_APPROVER2_URL.'acceptTaxiBooking' );
define ( 'REJECTBOOKING', API_APPROVER2_URL.'rejectTaxiBooking' );
define ( 'ACCEPTBUSBOOKING', API_APPROVER2_URL.'acceptBusBooking' );
define ( 'REJECTBUSBOOKING', API_APPROVER2_URL.'rejectBusBooking' );
define ( 'ACCEPTTRAINBOOKING', API_APPROVER2_URL.'acceptTrainBooking' );
define ( 'REJECTTRAINBOOKING', API_APPROVER2_URL.'rejectTrainBooking' );

define ( 'ALLAUTHTWOINVOICES', API_BASE_URL.'getAllAuthtwoInvoices' );
define ( 'VIEWINVOICE', API_BASE_URL.'viewInvoice' );
define ( 'ALLAUTHTWOBUSINVOICES', API_BASE_URL.'getAllAuthtwoBusInvoices' );
define ( 'VIEWBUSINVOICE', API_BASE_URL.'viewBusInvoice' );
define ( 'ALLTRAININVOICES', API_BASE_URL.'getAllTrainInvoices' );
define ( 'VIEWTRAININVOICE', API_BASE_URL.'viewTrainInvoice' );

//Hotel Booking APIs
define ( 'ALLAUTHTWOHOTELBOOKINGS', API_APPROVER2_URL.'getAllHotelBookings' );
define ( 'HOTELBOOKING', API_HOTEL_URL.'viewHotelBooking' );
define ( 'ALLAUTHTWOHOTELINVOICES', API_HOTEL_URL.'getAllAuthtwoHotelInvoices' );
define ( 'VIEWHOTELINVOICE', API_HOTEL_URL.'viewHotelInvoice' );
define ( 'ACCEPTHOTELBOOKING', API_APPROVER2_URL.'acceptHotelBooking' );
define ( 'REJECTHOTELBOOKING', API_APPROVER2_URL.'rejectHotelBooking' );
define ( 'ALLHOTELINVOICES', API_HOTEL_URL.'getAllHotelInvoices' );

//Flight Booking APIs

define ( 'ALLAUTHTWOFLIGHTBOOKINGS', API_FLIGHT_URL.'getAllAuthtwoFlightBookings' );
define ( 'FLIGHTBOOKING', API_FLIGHT_URL.'viewFlightBooking' );
define ( 'ACCEPTAUTHTWOFLIGHTBOOKING', API_FLIGHT_URL.'acceptAuthtwoFlightBooking' );
define ( 'REJECTFLIGHTBOOKING', API_FLIGHT_URL.'rejectAuthtwoFlightBooking' );

// Meal Booking APIs
define ( 'ALL_AUTH_TWO_MEAL_BOOKINGS', API_APPROVER2_URL.'getAllAuthtwoMealBookings' );
define ( 'MEALBOOKING', API_MEAL_URL.'viewMealBooking' );

class BusinessauthtwoController extends AbstractActionController
{

    public function getBusinessauthtwoLoginAction()
    {
        if(!isset($_COOKIE['business_authtwo']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('businessauthtwo-home');
    }

    public function postApprovertwoLoginAction()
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

			//var_dump($data); die;
			
            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHTWOLOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
			
			//var_dump($r); die;
            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_business_authtwo";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                $cookie_name2 = "business_authtwo";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authtwo_name";
                $cookie_value2 = $r['response']['user']['name'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authtwo_email";
                $cookie_value2 = $r['response']['user']['email'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_authtwo_budget";
                $cookie_value2 = $r['response']['user']['budget'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "admin_id_business_authtwo";
                $cookie_value2 = $r['response']['user']['admin_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "subgroup_id_business_authtwo";
                $cookie_value2 = $r['response']['user']['group_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_local_business_authtwo";
                $cookie_value2 = $r['response']['user']['is_local'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_outstation_business_authtwo";
                $cookie_value2 = $r['response']['user']['is_outstation'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_radio_business_authtwo";
                $cookie_value2 = $r['response']['user']['is_radio'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_bus_business_authtwo";
                $cookie_value2 = $r['response']['user']['is_bus'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                $cookie_name2 = "is_train_business_authtwo";
                $cookie_value2 = $r['response']['user']['is_train'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

				
                $cookie_name2 = "has_auth_level_business_authtwo";
                $cookie_value2 = $r['response']['user']['has_auth_level'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "has_assessment_codes_business_authtwo";
                $cookie_value2 = $r['response']['user']['has_assessment_codes'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                //var_dump($_COOKIE); die;
                
                /*$layout = Zend_Layout::getMvcInstance();
                $view = $layout->getView();
      			$view->is_train = '1';*/
      			
                return $this->redirect()->toRoute('businessauthtwo-home');
                
            }
            else
            {
                $m = $r['error'];
				setcookie("loginerror",$m,time()+2,"/");
                /*$view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('landing/landing/landing-login.phtml'); // path to phtml file under view folder
                return $view;*/
                return $this->redirect()->toRoute('landing-login');
            }
    }

    public function homeAction()
    {
        if(isset($_COOKIE['business_authtwo']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHTWOHOME );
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

    public function profileAction()
    {
        if(isset($_COOKIE['business_authtwo']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHTWOPROFILE );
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
        if(isset($_COOKIE['business_authtwo'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];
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
                
                return $this->redirect()->toRoute('get-businessauthtwo-profile');
            }
            else{
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('get-businessauthtwo-profile');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function logoutAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHTWOLOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
            
            //var_dump($r); die;
            unset($_COOKIE['access_token_business_authtwo']);
            setcookie('access_token_business_authtwo', '', time() - 3600);

            unset($_COOKIE['business_authtwo']);
            setcookie('business_authtwo', '', time() - 3600);

            unset($_COOKIE['business_authtwo_name']);
            setcookie('business_authtwo_name', '', time() - 3600);

            unset($_COOKIE['business_authtwo_email']);
            setcookie('business_authtwo_email', '', time() - 3600);

            unset($_COOKIE['business_authtwo_budget']);
            setcookie('business_authtwo_budget', '', time() - 3600);

            unset($_COOKIE['admin_id_business_authtwo']);
            setcookie('admin_id_business_authtwo', '', time() - 3600);

            unset($_COOKIE['subgroup_id_business_authtwo']);
            setcookie('subgroup_id_business_authtwo', '', time() - 3600);

            unset($_COOKIE['is_local_business_authtwo']);
            setcookie('is_local_business_authtwo', '', time() - 3600);

            unset($_COOKIE['is_outstation_business_authtwo']);
            setcookie('is_outstation_business_authtwo', '', time() - 3600);

            unset($_COOKIE['is_radio_business_authtwo']);
            setcookie('is_radio_business_authtwo', '', time() - 3600);

            unset($_COOKIE['is_bus_business_authtwo']);
            setcookie('is_bus_business_authtwo', '', time() - 3600);
            
            unset($_COOKIE['is_train_business_authtwo']);
            setcookie('is_train_business_authtwo', '', time() - 3600);

            unset($_COOKIE['has_auth_level_business_authtwo']);
            setcookie('has_auth_level_business_authtwo', '', time() - 3600);

            unset($_COOKIE['has_assessment_codes_business_authtwo']);
            setcookie('has_assessment_codes_business_authtwo', '', time() - 3600);
            
            return $this->redirect()->toRoute('landing-login');
            
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postBusinessauthtwoForgotAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSAUTHTWOFORGOT );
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
        if(isset($_COOKIE['business_authtwo'])){
            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $data['admin_id'] = $_COOKIE['admin_id_business_authtwo'];
            $data['type'] = '1';
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHTWOBOOKINGS );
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
                $view->setTemplate('businessauthtwo/businessauthtwo/taxi-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function busBookingsAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $data['admin_id'] = $_COOKIE['admin_id_business_authtwo'];
            $data['type'] = '1';
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHTWOBUSBOOKINGS );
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
                $view->setTemplate('businessauthtwo/businessauthtwo/bus-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function trainBookingsAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHTWOTRAINBOOKINGS );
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
                $view->setTemplate('businessauthtwo/businessauthtwo/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewTrainBookingAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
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
                $view->setTemplate('businessauthtwo/businessauthtwo/train-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewTaxiBookingAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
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
                $view->setTemplate('businessauthtwo/businessauthtwo/taxi-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewBusBookingAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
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
                $view->setTemplate('businessauthtwo/businessauthtwo/bus-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function hotelBookingsAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAUTHTWOHOTELBOOKINGS );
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
                $view->setTemplate('businessauthtwo/businessauthtwo/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewHotelBookingAction()
    {
        if(isset($_COOKIE['business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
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
                $view->setTemplate('businessauthtwo/businessauthtwo/hotel-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function flightBookingsAction()
    {
        if(isset($_COOKIE['business_authone'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri (ALLAUTHTWOFLIGHTBOOKINGS);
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
                $view->setTemplate('businessauthtwo/businessauthtwo/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function mealBookingsAction()
    {
        if(isset($_COOKIE['access_token_business_authtwo'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $response = $this->getData(ALL_AUTH_TWO_MEAL_BOOKINGS,$data);
            
            $r = json_decode($response, true);
            
            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthtwo/businessauthtwo/flight-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFlightBookingAction()
    {
        if(isset($_COOKIE['access_token_business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $data ['booking_id'] = $booking_id;

            $response = $this->getData(FLIGHTBOOKING,$data);
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthtwo/businessauthtwo/flight-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function viewMealBookingAction()
    {
        if(isset($_COOKIE['access_token_business_authtwo'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $data ['booking_id'] = $booking_id;

            $response = $this->getData(MEALBOOKING,$data);
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return new ViewModel(array('booking' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessauthtwo/businessauthtwo/flight-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function downloadBookingReportAction()
    {
        if(isset($_COOKIE['access_token_business_authtwo']))
        {
            $data['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $request = $this->getRequest ();
            
            $from_date = $request->getPost('from_date');
            $to_date = $request->getPost('to_date');
            
            $data['from_date'] = $from_date;
            $data['to_date'] = $to_date;
            
            $data['is_invoice'] = $request->getPost('is_invoice');
            $data['invoice_status'] = $request->getPost('invoice_status');
            
            $data['date_type'] = $request->getPost('date_type');
            
            $data['user_type'] = 'approver2';
            
            $response = $this->getData(APPROVERBOOKINGREPORT,$data);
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

    public function rejectFlightBookingAction()
    {
        if(isset($_COOKIE['business_authone'])){
           
            $request = $this->getRequest();
            $data ['access_token'] = $_COOKIE['access_token_business_authtwo'];
            $data ['booking_id'] = $request->getPost('booking_id');
            $data ['reason_cancel'] = $request->getPost('reason_cancel');
            
            $redirect_u = $request->getPost('redirect_u');

            $response = $this->getData(REJECTFLIGHTBOOKING,$data);
            $r = json_decode($response, true);
           
            $booking_id = $data ['booking_id'];

            if ($r['error'] == ""){
                $m = "Flight Booking ID #$booking_id Rejected Successfully";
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
    
    private function getData($api_url, $data, $method = 'POST')
	{
		$getRequest = new Request ();
		$getRequest->setUri ( $api_url );
		$getRequest->setMethod ($method);
		$getRequest->setPost ( new Parameters ( $data ) );

		$client = new Client ();
		$response = $client->send($getRequest)->getBody();
		return $response;
	}
}
