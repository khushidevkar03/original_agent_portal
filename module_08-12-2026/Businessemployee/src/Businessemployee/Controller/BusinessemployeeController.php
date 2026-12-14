<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Businessemployee\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ( 'BUSINESSEMPLOYEELOGIN', 'http://business.tv/api/employeelogin' );
define ( 'BUSINESSEMPLOYEELOGOUT', 'http://business.tv/api/employeelogout' );

define ( 'ALLEMPLOYEEBOOKINGS', 'http://business.tv/api/getAllEmployeeBookings' );
define ( 'ADDBOOKING', 'http://business.tv/api/addBooking' );
define ( 'BOOKING', 'http://business.tv/api/viewBookingTaxivaxi' );
define ( 'EDITBOOKING', 'http://business.tv/api/editBooking' );
define ( 'DELBOOKING', 'http://business.tv/api/deleteBooking' );

define ( 'ALLCITIES', 'http://business.tv/api/getAllCities' );
define ( 'ALLTAXITYPES', 'http://business.tv/api/getAllTaxiTypes' );

define ( 'ALLEMPLOYEEINVOICES', 'http://business.tv/api/getAllEmployeeInvoices' );
define ( 'VIEWINVOICE', 'http://business.tv/api/viewInvoice' );

class BusinessemployeeController extends AbstractActionController
{

    public function getBusinessemployeeLoginAction()
    {
        if(!isset($_COOKIE['business_employee']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('businessemployee-home');
    }

    public function postBusinessemployeeLoginAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');
            $data['password'] = $request->getPost('password');

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSEMPLOYEELOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_business_employee";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                $cookie_name2 = "business_employee";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_employee_name";
                $cookie_value2 = $r['response']['user']['employee_name'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "business_employee_budget";
                $cookie_value2 = $r['response']['user']['budget'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_local_business_employee";
                $cookie_value2 = $r['response']['user']['is_local'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_outstation_business_employee";
                $cookie_value2 = $r['response']['user']['is_outstation'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "is_radio_business_employee";
                $cookie_value2 = $r['response']['user']['is_radio'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "admin_id_business_employee";
                $cookie_value2 = $r['response']['user']['admin_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "group_id_business_employee";
                $cookie_value2 = $r['response']['user']['group_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");

                $cookie_name2 = "subgroup_id_business_employee";
                $cookie_value2 = $r['response']['user']['subgroup_id'];
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                return $this->redirect()->toRoute('businessemployee-home');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessemployee/businessemployee/get-businessemployee-login.phtml'); // path to phtml file under view folder
                return $view;
            }
    }

    public function businessemployeeHomeAction()
    {
        if(isset($_COOKIE['business_employee']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }

    public function businessemployeeLogoutAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_employee'];

            $getRequest = new Request ();
            $getRequest->setUri ( BUSINESSEMPLOYEELOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                unset($_COOKIE['access_token_business_employee']);
                setcookie('access_token_business_employee', '', time() - 3600);

                unset($_COOKIE['business_employee']);
                setcookie('business_employee', '', time() - 3600);

                unset($_COOKIE['business_employee_name']);
                setcookie('business_employee', '', time() - 3600);

                unset($_COOKIE['business_employee_budget']);
                setcookie('business_employee', '', time() - 3600);

                unset($_COOKIE['is_local_business_employee']);
                setcookie('is_local_business_employee', '', time() - 3600);

                unset($_COOKIE['is_outstation_business_employee']);
                setcookie('is_outstation_business_employee', '', time() - 3600);

                unset($_COOKIE['is_radio_business_employee']);
                setcookie('is_radio_business_employee', '', time() - 3600);

                unset($_COOKIE['admin_id_business_employee']);
                setcookie('admin_id_business_employee', '', time() - 3600);

                unset($_COOKIE['group_id_business_employee']);
                setcookie('group_id_business_employee', '', time() - 3600);

                unset($_COOKIE['subgroup_id_business_employee']);
                setcookie('subgroup_id_business_employee', '', time() - 3600);
                
                return $this->redirect()->toRoute('businessemployee-home');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessemployee/businessemployee/businessemployee-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }

    //Bookings
    public function BusinessemployeeBookingsAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $data['access_token'] = $_COOKIE['access_token_business_employee'];
            $data['admin_id'] = $_COOKIE['admin_id_business_employee'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLEMPLOYEEBOOKINGS );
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
                $view->setTemplate('businessemployee/businessemployee/businessemployee-bookings.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }
    
    public function getAddBookingBusinessemployeeAction()
    {
        if(isset($_COOKIE['business_employee']))
        {

            $data['access_token'] = $_COOKIE['access_token_business_employee'];
            $data['admin_id'] = $_COOKIE['admin_id_business_employee'];

            $getRequest = new Request ();
            $getRequest->setUri ( ALLCITIES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( ALLTAXITYPES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response4 = $client->send($getRequest)->getBody();

            return new ViewModel(array('cities' => $response, 'taxitypes' => $response4,));
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');   
    }

    public function postAddBookingAction(){
        if(isset($_COOKIE['business_employee'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_business_employee'];
            $data['admin_id'] = $request->getPost('admin_id');
            $data['group_id'] = $request->getPost('group_id');
            $data['subgroup_id'] = $request->getPost('subgroup_id');
            $data['tour_type'] = $request->getPost('tour_type');

            $data['ass_code'] = $request->getPost('ass_code');
            $data['reason_booking'] = $request->getPost('reason_booking');

            if ($data['tour_type'] == '0') 
            {
                $data['pickup_location'] = $request->getPost('pickup_location');
                $data['pickup_datetime'] = $request->getPost('pickup_datetime');
            }
            elseif ($data['tour_type'] == '1') 
            {
                $data['city_id'] = $request->getPost('city_id');
                $data['pickup_location'] = $request->getPost('pickup_location');
                $data['pickup_datetime'] = $request->getPost('pickup_datetime');
                $data['rate_id'] = $request->getPost('rate_id');
                $data['taxi_type_id'] = $request->getPost('taxi_type_id');
            }
            else
            {
                $data['city_id'] = $request->getPost('city_id');
                $data['pickup_location'] = $request->getPost('pickup_location');
                $data['pickup_datetime'] = $request->getPost('pickup_datetime');
                $data['taxi_type_id'] = $request->getPost('taxi_type_id2');
                $data['days'] = $request->getPost('days');
                $data['drop_city_id'] = $request->getPost('drop_city_id');
            }
                
            $getRequest = new Request ();
            $getRequest->setUri ( ADDBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Booking Added Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('businessemployee-bookings');
            }
            else
            {
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessemployee/businessemployee/get-add-booking-businessemployee.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }

    public function viewBookingBusinessemployeeAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_employee'];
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
                $view->setTemplate('businessemployee/businessemployee/businessemployee-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }

    //Invoices
    public function businessemployeeInvoicesAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $data['access_token'] = $_COOKIE['access_token_business_employee'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLEMPLOYEEINVOICES );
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
                $view->setTemplate('businessemployee/businessemployee/businessemployee-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }

    public function viewRadioinvoiceBusinessemployeeAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_employee'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return new ViewModel(array('invoice' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessemployee/businessemployee/businessemployee-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function viewOutstationinvoiceBusinessemployeeAction()
    {
        if(isset($_COOKIE['business_employee'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_business_employee'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return new ViewModel(array('invoice' => $response,));
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('businessemployee/businessemployee/businessemployee-bookings.phtml'); // path to phtml file under view folder
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-businessemployee-login');
    }
}
