<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Flightapprover\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ( 'APPROVERHOME', API_FLIGHT_URL.'approverHome');

define ( 'APPROVERPROFILE', API_FLIGHT_URL.'viewApprovarProfile' );
define ( 'CHANGEPASSWORD', API_FLIGHT_URL.'approverChangePassword' );
define ( 'APPROVERLOGIN', API_FLIGHT_URL.'login' );
define ( 'APPROVERLOGOUT', API_FLIGHT_URL.'logout' );
define ( 'APPROVERFORGOT', API_FLIGHT_URL.'approverforgot' );

define ( 'ALLAPPROVERFLIGHTBOOKINGS', API_FLIGHT_URL.'getAllApproverFlightBookings' );
define ( 'FLIGHTBOOKING', API_FLIGHT_URL.'viewFlightBooking' );
define ( 'ALLAPPROVERFLIGHTINVOICES', API_FLIGHT_URL.'getAllApproverFlightInvoices' );
define ( 'VIEWFLIGHTINVOICE', API_FLIGHT_URL.'viewFlightInvoice' );
define ( 'ACCEPTFLIGHTBOOKING', API_FLIGHT_URL.'acceptApproverFlightBooking' );
define ( 'REJECTFLIGHTBOOKING', API_FLIGHT_URL.'rejectApproverFlightBooking' );
define ( 'ALLFLIGHTINVOICES', API_FLIGHT_URL.'getAllFlightInvoices' );

class FlightapproverController extends AbstractActionController
{

    function preDispatch()
    {
       parent::preDispatch();
       unset($_COOKIE['access_token_flightapprover']);
    }
    public function loginAction()
    {
        if(!isset($_COOKIE['access_token_flightapprover']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('flightapprover-home');
    }

    public function postFlightapproverLoginAction()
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
            $getRequest->setUri ( APPROVERLOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_flightapprover";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                /*$cookie_name2 = "business_authone";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");*/

                $cookie_name2 = "flightapprover_name";
                $cookie_value2 = $r['response']['user']['name'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "flightapprover_email";
                $cookie_value2 = $r['response']['user']['email'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "admin_id_flightapprover";
                $cookie_value2 = $r['response']['user']['admin_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                return $this->redirect()->toRoute('flightapprover-home');
                
            }
            else{
                setcookie("loginerror",$m,time()+2,"/");
                
                return $this->redirect()->toRoute('landing-login');
            }
    }

    public function homeAction()
    {
        if(isset($_COOKIE['access_token_flightapprover']))
        {
            $data['access_token'] = $_COOKIE['access_token_flightapprover'];

            $getRequest = new Request ();
            $getRequest->setUri ( APPROVERHOME );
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
        if(isset($_COOKIE['access_token_flightapprover']))
        {
            $data['access_token'] = $_COOKIE['access_token_flightapprover'];

            $getRequest = new Request ();
            $getRequest->setUri ( APPROVERPROFILE );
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
        if(isset($_COOKIE['access_token_flightapprover'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_flightapprover'];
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
                
                return $this->redirect()->toRoute('flightapprover-profile');
            }
            else{
                $m = $r['error'];

                $cookie_name4 = "fail";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);       
                
                return $this->redirect()->toRoute('flightapprover-profile');
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function logoutAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_flightapprover'];

            $getRequest = new Request ();
            $getRequest->setUri ( APPROVERLOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                unset($_COOKIE['access_token_flightapprover']);
                setcookie('access_token_flightapprover', '', time() - 3600);

                unset($_COOKIE['flightapprover_name']);
                setcookie('flightapprover_name', '', time() - 3600);

                unset($_COOKIE['flightapprover_email']);
                setcookie('flightapprover_email', '', time() - 3600);

                return $this->redirect()->toRoute('flightapprover-home');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('flightapprover/flightapprover/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function postForgotAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');

            $getRequest = new Request ();
            $getRequest->setUri ( APPROVERFORGOT );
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
    
    public function flightBookingsAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data['access_token'] = $_COOKIE['access_token_flightapprover'];

            if(!$type)
                $data['type'] = '1';
            else
                $data['type'] = $type;
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLAPPROVERFLIGHTBOOKINGS );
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
                $view->setTemplate('flightapprover/flightapprover/home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFlightBookingAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_flightapprover'];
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
                $view->setTemplate('flightapprover/flightapprover/flight-bookings.phtml',array('type'=>'1')); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function acceptFlightBookingAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
            $booking_status = $this->getEvent()->getRouteMatch()->getParam('booking_status');

            $data ['access_token'] = $_COOKIE['access_token_flightapprover'];
            $data['booking_id'] = $booking_id;
            $data['booking_status'] = $booking_status;
			
            $getRequest = new Request ();
            $getRequest->setUri ( ACCEPTFLIGHTBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

			//var_dump($r); die;
            if ($r['error'] == "")
            {
            	setcookie('success','Booking Accepted Successfully',time()+2,'/');
                return $this->redirect()->toRoute('flightapprover-flight-bookings',array('type' => '2'));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('flightapprover/flightapprover/flight-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }

    public function rejectFlightBookingAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $request = $this->getRequest ();
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_flightapprover'];
            $data['booking_id'] = $booking_id;
            $data['reason_cancel'] = $request->getPost('reason_cancel');

            $getRequest = new Request ();
            $getRequest->setUri ( REJECTFLIGHTBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "")
            {
            	setcookie('success','Booking Cancelled Successfully',time()+2,'/');
                return $this->redirect()->toRoute('flightapprover-flight-bookings',array('type' => '2'));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('flightapprover/flightapprover/flight-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function rejectreasonFlightBookingAction()
    {
        if(isset($_COOKIE['access_token_flightapprover'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            return new ViewModel(array('booking_id' => $booking_id));
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function flightInvoicesAction()
    {
        //if(isset($_SESSION['business_taxivaxi']))
        if(isset($_COOKIE['access_token_flightapprover']))
        {
            $type = $this->getEvent()->getRouteMatch()->getParam('type');

            $data ['access_token'] = $_COOKIE['access_token_flightapprover'];
            $data['user_type'] = 'approver';
            if(!$type)
                $data['type'] = '1';
            else
                $data ['type'] = $type;
            
            $_SESSION['flight_invoice_type'] = $data['type'];
            $getRequest = new Request ();
            $getRequest->setUri ( ALLFLIGHTINVOICES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

			//var_dump($r); die;
            if ($r['error'] == "" || $r['error'] == 'No Result Found')
            {
                return new ViewModel(array('bookings' => $response, 'type' => $data['type']));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('flightapprover/flightapprover/flight-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    public function viewFlightInvoiceAction()
    {
        //if(isset($_SESSION['business_taxivaxi']))
        if(isset($_COOKIE['access_token_flightapprover']))
        {
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_flightapprover'];
            $data ['booking_id'] = $booking_id;
			$data ['user_type'] = 'approver';
			
            $getRequest = new Request ();
            $getRequest->setUri ( VIEWFLIGHTINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);
			
            if ($r['error'] == "")
            {
                return new ViewModel(array('invoice' => $response));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('flightapprover/flightapprover/flight-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('landing-login');
    }
    
    
}
