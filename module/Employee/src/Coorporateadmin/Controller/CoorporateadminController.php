<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Coorporateadmin\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ( 'COORPORATEADMINLOGIN', 'http://taxivaxi.in/corporate/api/adminlogin' );
define ( 'COORPORATEADMINLOGOUT', 'http://taxivaxi.in/corporate/api/adminlogout' );

define ( 'ALLCOMPANIES', 'http://taxivaxi.in/corporate/api/getAllCompanies' );
define ( 'ADDCOMPANY', 'http://taxivaxi.in/corporate/api/addCompany' );
define ( 'DELCOMPANY', 'http://taxivaxi.in/corporate/api/deleteCompany' );
define ( 'COMPANY', 'http://taxivaxi.in/corporate/api/viewCompany' );
define ( 'EDITCOMPANY', 'http://taxivaxi.in/corporate/api/editCompany' );
define ( 'COMPANYBOOKINGS', 'http://taxivaxi.in/corporate/api/getAllBookingsByCompanyForAdmin' );

define ( 'ALLBOOKINGS', 'http://taxivaxi.in/corporate/api/getAllBookings' );
define ( 'ASSIGNBOOKING', 'http://taxivaxi.in/corporate/api/assignBooking' );
define ( 'BOOKING', 'http://taxivaxi.in/corporate/api/viewBookingAdmin' );

define ( 'ALLLOCALRATES', 'http://taxivaxi.in/corporate/api/getAllLocalrates' );
define ( 'ADDLOCALRATE', 'http://taxivaxi.in/corporate/api/addLocalrate' );
define ( 'DELLOCALRATE', 'http://taxivaxi.in/corporate/api/deleteLocalrate' );
define ( 'LOCALRATE', 'http://taxivaxi.in/corporate/api/viewLocalrate' );
define ( 'EDITLOCALRATE', 'http://taxivaxi.in/corporate/api/editLocalrate' );

define ( 'ALLOUTSTATIONRATES', 'http://taxivaxi.in/corporate/api/getAllOutstationrates' );
define ( 'ADDOUTSTATIONRATE', 'http://taxivaxi.in/corporate/api/addOutstationrate' );
define ( 'DELOUTSTATIONRATE', 'http://taxivaxi.in/corporate/api/deleteOutstationrate' );
define ( 'OUTSTATIONRATE', 'http://taxivaxi.in/corporate/api/viewOutstationrate' );
define ( 'EDITOUTSTATIONRATE', 'http://taxivaxi.in/corporate/api/editOutstationrate' );


define ( 'ADDINVOICELOCAL', 'http://taxivaxi.in/corporate/api/addInvoiceLocal' );
define ( 'EDITINVOICELOCAL', 'http://taxivaxi.in/corporate/api/editInvoiceLocal' );

define ( 'ADDINVOICEOUTSTATION', 'http://taxivaxi.in/corporate/api/addInvoiceOutstation' );
define ( 'EDITINVOICEOUTSTATION', 'http://taxivaxi.in/corporate/api/editInvoiceOutstation' );

define ( 'VIEWINVOICE', 'http://taxivaxi.in/corporate/api/viewInvoice' );


define ( 'USERDETAILSBYBOOKING', 'http://taxivaxi.in/corporate/api/userDetailsByBooking' );
define ( 'ALLTAXIMODELS', 'http://taxivaxi.in/corporate/api/getAllTaxiModelsAdmin' );


class CoorporateadminController extends AbstractActionController
{
    public function coorporateadminHomeAction()
    {
        if(isset($_COOKIE['coorporate_admin']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function getCoorporateadminLoginAction()
    {
        if(!isset($_COOKIE['coorporate_admin']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('coorporateadmin-home');
    }

    public function postCoorporateadminLoginAction()
    {
            $request = $this->getRequest ();

            $data['username'] = $request->getPost('username');
            $data['password'] = $request->getPost('password');

            $getRequest = new Request ();
            $getRequest->setUri ( COORPORATEADMINLOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            /*return new ViewModel(array('response' => $response,));*/

            if ($r['error'] == ""){
                $cookie_name = "access_token_coorporate_admin";
                $cookie_value = $r['response']['access_token'];
                setcookie($cookie_name, $cookie_value, 0, "/");

                $cookie_name2 = "coorporate_admin";
                $cookie_value2 = 1;
                setcookie($cookie_name2, $cookie_value2, 0, "/");
                
                return $this->redirect()->toRoute('coorporateadmin-home');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/get-coorporateadmin-login.phtml'); // path to phtml file under view folder
                return $view;
            }
    }

    public function coorporateadminLogoutAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            $getRequest = new Request ();
            $getRequest->setUri ( COORPORATEADMINLOGOUT );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                unset($_COOKIE['access_token_coorporate_admin']);
                setcookie('access_token_coorporate_admin', '', time() - 3600);

                unset($_COOKIE['coorporate_admin']);
                setcookie('coorporate_admin', '', time() - 3600);
                
                return $this->redirect()->toRoute('coorporateadmin-home');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    //Companies
    public function coorporateadminCompaniesAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLCOMPANIES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('companies' => $response,));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function getEditCompanyAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $company_id = $this->getEvent()->getRouteMatch()->getParam('company_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['company_id'] = $company_id;

            $getRequest = new Request ();
            $getRequest->setUri ( COMPANY );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('company' => $response, 'company_id' => $company_id,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postEditCompanyAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['name'] = $request->getPost('name');
            $data['address'] = $request->getPost('address');
            $data['contact_name'] = $request->getPost('contact_name');
            $data['contact_no'] = $request->getPost('contact_no');
            $data['company_id'] = $request->getPost('company_id');

            $getRequest = new Request ();
            $getRequest->setUri ( EDITCOMPANY );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Company Edited Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-companies');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function deleteCompanyAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $company_id = $this->getEvent()->getRouteMatch()->getParam('company_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['company_id'] = $company_id;

            $getRequest = new Request ();
            $getRequest->setUri ( DELCOMPANY );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('coorporateadmin-companies');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function getAddCompanyAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            return new ViewModel(array());
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAddCompanyAction(){
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['name'] = $request->getPost('name');
            $data['address'] = $request->getPost('address');
            $data['contact_name'] = $request->getPost('contact_name');
            $data['contact_email'] = $request->getPost('contact_email');
            $data['contact_no'] = $request->getPost('contact_no');

            $getRequest = new Request ();
            $getRequest->setUri ( ADDCOMPANY );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Company Added Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-companies');
            }
            else{
                $m = $r['error'];

                $cookie_name3 = "error";
                $cookie_value3 = $m;
                setcookie($cookie_name3, $cookie_value3, time()+2);

                return $this->redirect()->toRoute('get-add-company');
            }
        }
        else
            return $this->redirect()->toRoute('get-admin-login');
    }

    
    public function viewCompanyAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $company_id = $this->getEvent()->getRouteMatch()->getParam('company_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['company_id'] = $company_id;

            $getRequest = new Request ();
            $getRequest->setUri ( COMPANY );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( COMPANYBOOKINGS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response2 = $client->send($getRequest)->getBody();

            return new ViewModel(array('company' => $response, 'company_id' => $company_id, 'bookings' => $response2,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    //Bookings
    public function coorporateadminBookingsAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLBOOKINGS );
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
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function viewBookingCoorporateadminAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( USERDETAILSBYBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response2 = $client->send($getRequest)->getBody();

            return new ViewModel(array('booking' => $response, 'booking_id' => $booking_id, 'bookingusers'=>$response2,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function getAssignBookingAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response3 = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( ALLTAXIMODELS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('booking' => $response3, 'booking_id' => $booking_id, 'taximodels' => $response));

        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAssignBookingAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['booking_id'] = $request->getPost('booking_id');

            $data['driver_name'] = $request->getPost('driver_name');
            $data['driver_contact'] = $request->getPost('driver_contact');
            $data['taxi_model_id'] = $request->getPost('taxi_model_id');
            $data['taxi_reg_no'] = $request->getPost('taxi_reg_no');

            $getRequest = new Request ();
            $getRequest->setUri ( ASSIGNBOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = $r['response']['message'];

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-bookings');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    //Local-Rates
    public function ratesLocalAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLLOCALRATES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('rates' => $response,));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function getEditLocalrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( LOCALRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('rate' => $response, 'rate_id' => $rate_id,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postEditLocalrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            $data['rate_id'] = $request->getPost('rate_id');
            $data['package_name'] = $request->getPost('package_name');
            $data['kms'] = $request->getPost('kms');
            $data['hours'] = $request->getPost('hours');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['hour_rate'] = $request->getPost('hour_rate');
            $data['base_rate'] = $request->getPost('base_rate');

            $getRequest = new Request ();
            $getRequest->setUri ( EDITLOCALRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Rate Edited Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('rates-local');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function deleteLocalrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( DELLOCALRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('rates-local');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function getAddLocalrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            $getRequest = new Request ();
            $getRequest->setUri ( ALLCOMPANIES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( ALLTAXIMODELS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response2 = $client->send($getRequest)->getBody();

            return new ViewModel(array('companies' => $response, 'taximodels' => $response2,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAddLocalrateAction(){
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['package_name'] = $request->getPost('package_name');
            $data['kms'] = $request->getPost('kms');
            $data['hours'] = $request->getPost('hours');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['hour_rate'] = $request->getPost('hour_rate');
            $data['base_rate'] = $request->getPost('base_rate');
            $data['company_id'] = $request->getPost('company_id');
            $data['taxi_model_id'] = $request->getPost('taxi_model_id');
            $data['tour_type'] = $request->getPost('tour_type');

            $getRequest = new Request ();
            $getRequest->setUri ( ADDLOCALRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Local Rate Added Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('rates-local');
            }
            else{
                $m = $r['error'];

                $cookie_name3 = "error";
                $cookie_value3 = $m;
                setcookie($cookie_name3, $cookie_value3, time()+2);

                return $this->redirect()->toRoute('get-add-localrate');
            }
        }
        else
            return $this->redirect()->toRoute('get-admin-login');
    }

    
    public function viewLocalrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( LOCALRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('rate' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    

    //Rates-Outstation
    public function ratesOutstationAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            
            $getRequest = new Request ();
            $getRequest->setUri ( ALLOUTSTATIONRATES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('rates' => $response,));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function getEditOutstationrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( OUTSTATIONRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('rate' => $response, 'rate_id' => $rate_id,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postEditOutstationrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            $data['rate_id'] = $request->getPost('rate_id');
            $data['package_name'] = $request->getPost('package_name');
            $data['kms'] = $request->getPost('kms');
            $data['hours'] = $request->getPost('hours');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['base_rate'] = $request->getPost('base_rate');

            $getRequest = new Request ();
            $getRequest->setUri ( EDITOUTSTATIONRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Rate Edited Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('rates-outstation');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function deleteOutstationrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( DELOUTSTATIONRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                return $this->redirect()->toRoute('rates-outstation');
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coorporateadmin/coorporateadmin/coorporateadmin-home.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }
    
    public function getAddOutstationrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];

            $getRequest = new Request ();
            $getRequest->setUri ( ALLCOMPANIES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            $getRequest = new Request ();
            $getRequest->setUri ( ALLTAXIMODELS );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response2 = $client->send($getRequest)->getBody();

            return new ViewModel(array('companies' => $response, 'taximodels' => $response2,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAddOutstationrateAction(){
        if(isset($_COOKIE['coorporate_admin'])){
            $request = $this->getRequest ();

            $data['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data['package_name'] = $request->getPost('package_name');
            $data['kms'] = $request->getPost('kms');
            $data['hours'] = $request->getPost('hours');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['base_rate'] = $request->getPost('base_rate');
            $data['company_id'] = $request->getPost('company_id');
            $data['taxi_model_id'] = $request->getPost('taxi_model_id');
            $data['tour_type'] = $request->getPost('tour_type');

            $getRequest = new Request ();
            $getRequest->setUri ( ADDOUTSTATIONRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Outstation Rate Added Succefffully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('rates-outstation');
            }
            else{
                $m = $r['error'];

                $cookie_name3 = "error";
                $cookie_value3 = $m;
                setcookie($cookie_name3, $cookie_value3, time()+2);

                return $this->redirect()->toRoute('get-add-outstationrate');
            }
        }
        else
            return $this->redirect()->toRoute('get-admin-login');
    }

    
    public function viewOutstationrateAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $rate_id = $this->getEvent()->getRouteMatch()->getParam('rate_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['rate_id'] = $rate_id;

            $getRequest = new Request ();
            $getRequest->setUri ( OUTSTATIONRATE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('rate' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    //Invoice Local
    //Add Local Invoice
    public function coorporateadminInvoiceAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('booking' => $response, 'booking_id' => $booking_id,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAddInvoiceAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $request = $this->getRequest ();

            $data['booking_id'] = $request->getPost('booking_id');
            $data['tour_type'] = $request->getPost('tour_type');
            $data['rate_id'] = $request->getPost('rate_id');
            $data['taxi_model_id'] = $request->getPost('taxi_model_id');
            $data['pickup_date'] = $request->getPost('pickup_date');
            $data['pickup_time'] = $request->getPost('pickup_time');
            $data['drop_date'] = $request->getPost('drop_date');

            $data['drop_time'] = $request->getPost('drop_time');
            $data['hours_done'] = $request->getPost('hours_done');
            $data['allowed_hrs'] = $request->getPost('allowed_hrs');
            $data['extra_hours'] = $request->getPost('extra_hours');
            $data['hour_rate'] = $request->getPost('hour_rate');
            $data['extra_hours_charge'] = $request->getPost('extra_hours_charge');
            $data['start_km'] = $request->getPost('start_km');

            $data['end_km'] = $request->getPost('end_km');
            $data['kms_done'] = $request->getPost('kms_done');
            $data['allowed_kms'] = $request->getPost('allowed_kms');
            $data['extra_kms'] = $request->getPost('extra_kms');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['extra_kms_charge'] = $request->getPost('extra_kms_charge');
            $data['parking'] = $request->getPost('parking');

            $data['driver'] = $request->getPost('driver');
            $data['base_rate'] = $request->getPost('base_rate');
            $data['total_ex_tax'] = $request->getPost('total_ex_tax');
            $data['tax_rate'] = $request->getPost('tax_rate');
            $data['tax'] = $request->getPost('tax');
            $data['total'] = $request->getPost('total');

            $getRequest = new Request ();
            $getRequest->setUri ( ADDINVOICELOCAL );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Invoice Generated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-bookings');
            }
            else{
                $m = $r['error'];

                $cookie_name3 = "error";
                $cookie_value3 = $m;
                setcookie($cookie_name3, $cookie_value3, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-invoice');
            }
        }
        else
            return $this->redirect()->toRoute('get-admin-login');
    }

    public function viewInvoiceLocalAdminAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('invoice' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function editInvoiceLocalAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('invoice' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    //-------    

    public function coorporateadminInvoiceoutstationAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( BOOKING );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('booking' => $response, 'booking_id' => $booking_id,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function postAddInvoiceoutstationAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $request = $this->getRequest ();

            $data['booking_id'] = $request->getPost('booking_id');
            $data['tour_type'] = $request->getPost('tour_type');
            $data['rate_id'] = $request->getPost('rate_id');
            $data['taxi_model_id'] = $request->getPost('taxi_model_id');
            $data['pickup_date'] = $request->getPost('pickup_date');
            $data['pickup_time'] = $request->getPost('pickup_time');
            $data['drop_date'] = $request->getPost('drop_date');

            $data['drop_time'] = $request->getPost('drop_time');
            $data['hours_done'] = $request->getPost('hours_done');
            $data['allowed_hrs'] = $request->getPost('allowed_hrs');
            $data['extra_hours'] = $request->getPost('extra_hours');
            $data['hour_rate'] = $request->getPost('hour_rate');
            $data['extra_hours_charge'] = $request->getPost('extra_hours_charge');
            $data['start_km'] = $request->getPost('start_km');

            $data['end_km'] = $request->getPost('end_km');
            $data['kms_done'] = $request->getPost('kms_done');
            $data['allowed_kms'] = $request->getPost('allowed_kms');
            $data['extra_kms'] = $request->getPost('extra_kms');
            $data['km_rate'] = $request->getPost('km_rate');
            $data['extra_kms_charge'] = $request->getPost('extra_kms_charge');
            $data['parking'] = $request->getPost('parking');

            $data['driver'] = $request->getPost('driver');
            $data['base_rate'] = $request->getPost('base_rate');
            $data['total_ex_tax'] = $request->getPost('total_ex_tax');
            $data['tax_rate'] = $request->getPost('tax_rate');
            $data['tax'] = $request->getPost('tax');
            $data['total'] = $request->getPost('total');

            $getRequest = new Request ();
            $getRequest->setUri ( ADDINVOICELOCAL );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == ""){
                $m = "Invoice Generated Successfully";

                $cookie_name4 = "success";
                $cookie_value4 = $m;
                setcookie($cookie_name4, $cookie_value4, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-bookings');
            }
            else{
                $m = $r['error'];

                $cookie_name3 = "error";
                $cookie_value3 = $m;
                setcookie($cookie_name3, $cookie_value3, time()+2);

                return $this->redirect()->toRoute('coorporateadmin-invoiceoutstation');
            }
        }
        else
            return $this->redirect()->toRoute('get-admin-login');
    }

    public function viewInvoiceOutstationAdminAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('invoice' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

    public function editInvoiceOutstationAction()
    {
        if(isset($_COOKIE['coorporate_admin'])){
            $booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');

            $data ['access_token'] = $_COOKIE['access_token_coorporate_admin'];
            $data ['booking_id'] = $booking_id;

            $getRequest = new Request ();
            $getRequest->setUri ( VIEWINVOICE );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );
            $client = new Client ();
            $response = $client->send($getRequest)->getBody();

            return new ViewModel(array('invoice' => $response,));
        }
        else
            return $this->redirect()->toRoute('get-coorporateadmin-login');
    }

}
