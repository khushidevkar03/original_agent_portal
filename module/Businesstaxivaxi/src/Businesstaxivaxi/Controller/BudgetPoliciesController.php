<?php

namespace Businesstaxivaxi\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use Zend\Session\Config\SessionConfig;
use Zend\Session\Container;
use Zend\Mail;
use PHPExcel;
use PHPExcel_IOFactory;
use PHPExcel_Writer_Excel2007;
use PharData;
use Phar;
use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;
use Aws\Exception\AwsException;
use Aws\S3\ObjectUploader;

define('AMAZON_BUCKET', 'aws-pdf-bucket');
define('AMAZON_REGION', 'us-east-2');
define('AMAZON_VERSION', '2006-03-01');
define('AMAZON_KEY', 'AKIAUKXYWKYTSIOD3CH4');
define('AMAZON_SECRET', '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');

ini_set('display_errors', 0);
ini_set('memory_limit', '-1');

define('COMPANIES', API_BASE_URL . 'getAllCompanies');
define('ALLCITIES', API_BASE_URL . 'getAllCities');


define('ADDBUDGETPOLICY', API_POLICY_URL . 'addBudgetPolicy');
define('EDITBUDGETPOLICY', API_POLICY_URL . 'editBudgetPolicy');
define('ALLHOTELPOLICIES', API_POLICY_URL . 'getHotelAllBudgetPolicy');
define('ALLBUSPOLICIES', API_POLICY_URL . 'getBusAllBudgetPolicy');
define('ALLTRAINPOLICIES', API_POLICY_URL . 'getTrainAllBudgetPolicy');
define('ALLTAXIPOLICIES', API_POLICY_URL . 'getTaxiAllBudgetPolicy');
define('ALLFLIGHTPOLICIES', API_POLICY_URL . 'getFlightAllBudgetPolicy');
define('HOTELCATEGORIES', API_POLICY_URL . 'getAllHotelCategories');

class BudgetPoliciesController extends AbstractActionController {

    public function getBusinesstaxivaxiLoginAction() {
        // unset($_SESSION['access_token_business_taxivaxi']);
        if (!isset($_SESSION['access_token_business_taxivaxi'])) {
            return new ViewModel();
        } else
            return $this->redirect()->toRoute('businesstaxivaxi-home');
    }

    public function postBusinesstaxivaxiLoginAction() {
        $request = $this->getRequest();

        /*
         * $recaptcha_response = $request->getPost('g-recaptcha-response');
         * if(!$recaptcha_response)
         * {
         * $view = new ViewModel(array('mess'=>'Please Verify You are Human!'));
         * $view->setTemplate('businesstaxivaxi/businesstaxivaxi/get-businesstaxivaxi-login.phtml'); // path to phtml file under view folder
         * return $view;
         * }
         */

        $data['username'] = $request->getPost('username');
        $data['password'] = $request->getPost('password');
        $data['ip'] = $_SERVER['REMOTE_ADDR'];
        $data['http_user_agent'] = $_SERVER['HTTP_USER_AGENT'];

        $response = $this->getData(BUSINESSTAXIVAXILOGIN, $data);
        $r = json_decode($response, true);
        
        /* return new ViewModel(array('response' => $response,)); */

        if ($r['error'] == "") {
            /*
             * $cookie_name = "access_token_business_taxivaxi";
             * $cookie_value = $r['response']['access_token'];
             */
            $_SESSION['access_token_business_taxivaxi'] = $r['response']['access_token'];
            $_SESSION['taxivaxi_username'] = $r['response']['user']['username'];
            $_SESSION['taxivaxi_user_id'] = $r['response']['user']['id'];
            /*
             * setcookie($cookie_name, $cookie_value, 0, "/");
             *
             * $cookie_name2 = "business_taxivaxi";
             * $cookie_value2 = 1;
             * setcookie($cookie_name2, $cookie_value2, 0, "/");
             */

            // echo $_SESSION['access_token_business_taxivaxi']; die;

            $is_super_admin = $r['response']['user']['is_super_admin'];
            $_SESSION['is_super_admin'] = $is_super_admin;
            // echo $is_super_admin; die;
            $has_taxi_booking_access = $r['response']['user']['has_taxi_booking_access'];
            $_SESSION['has_taxi_booking_access'] = $has_taxi_booking_access;
            $has_bus_booking_access = $r['response']['user']['has_bus_booking_access'];
            $_SESSION['has_bus_booking_access'] = $has_bus_booking_access;
            $has_train_booking_access = $r['response']['user']['has_train_booking_access'];
            $_SESSION['has_train_booking_access'] = $has_train_booking_access;
            $has_hotel_booking_access = $r['response']['user']['has_hotel_booking_access'];
            $_SESSION['has_hotel_booking_access'] = $has_hotel_booking_access;
            $has_flight_booking_access = $r['response']['user']['has_flight_booking_access'];
            $_SESSION['has_flight_booking_access'] = $has_flight_booking_access;
            $has_meal_booking_access = $r['response']['user']['has_meal_booking_access'];
            $_SESSION['has_meal_booking_access'] = $has_meal_booking_access;
            $has_billing_access = $r['response']['user']['has_billing_access'];
            $_SESSION['has_billing_access'] = $has_billing_access;

            $has_voucher_payment_access = $r['response']['user']['has_voucher_payment_access'];
            $_SESSION['has_voucher_payment_access'] = $has_voucher_payment_access;
            $has_voucher_approval_access = $r['response']['user']['has_voucher_approval_access'];
            $_SESSION['has_voucher_approval_access'] = $has_voucher_approval_access;

            $is_resp_for_gst = $r['response']['user']['is_resp_for_gst'];
            $_SESSION['is_resp_for_gst'] = $is_resp_for_gst;
            $is_account_admin = $r['response']['user']['is_account_admin'];
            $_SESSION['is_account_admin'] = $is_account_admin;
            $is_responsible_for_payment = $r['response']['user']['is_responsible_for_payment'];
            $_SESSION['is_responsible_for_payment'] = $is_responsible_for_payment;

            $is_sales_executive = $r['response']['user']['is_sales_executive'];
            $_SESSION['is_sales_executive'] = $is_sales_executive;
            $has_client_management_access = $r['response']['user']['has_client_management_access'];
            $_SESSION['has_client_management_access'] = $has_client_management_access;

            return $this->redirect()->toRoute('businesstaxivaxi-home');
        } else {
            $m = $r['error'];

            $view = new ViewModel(array(
                'mess' => $m
            ));
            $view->setTemplate('businesstaxivaxi/businesstaxivaxi/get-businesstaxivaxi-login.phtml'); // path to phtml file under view folder
            return $view;
        }
    }

    private function getData($api_url, $data, $method = 'POST') {
        $getRequest = new Request();
        $getRequest->setUri($api_url);
        $getRequest->setMethod($method);
        $getRequest->setPost(new Parameters($data));

        $client = new Client();
        $client->setOptions(array('maxredirects' => 0, 'timeout' => 1800));
        $response = $client->send($getRequest)->getBody();
        return $response;
    }

    public function addBudgetPolicyAction() {
       
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['user'] = 'Taxivaxi';

            $err = "";
            $mess = "";
            if (!empty($_POST)) {
                $request = $this->getRequest();
                $data['admin_id'] = $request->getPost('admin_id');
                $data['service_id'] = $request->getPost('service_id');
                $data['city_tier'] = $request->getPost('city_tier');
                $data['city_id'] = $request->getPost('city_id');
                $data['band_id'] = $request->getPost('band_id');
                $data['min_budget'] = $request->getPost('min_budget');
                $data['max_budget'] = $request->getPost('max_budget');
                $data['hotel_category'] = $request->getPost('hotel_category');
                
                // var_dump($data);die;
                

                $response = $this->getData(ADDBUDGETPOLICY, $data);
                $r = json_decode($response, true);
                // var_dump($response);die;
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                
            }
            
            $cities = $this->getData(ALLCITIES, $data);
            $companies = $this->getData(COMPANIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);
           
            if ($err) {
                $view = new ViewModel(array(
                    'err' => $err,
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/add-budget-policy.phtml'); 
                return $view;
            } elseif ($mess) {
                
                $view = new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/add-budget-policy.phtml'); 
                return $view;
            } else
                // var_dump(new ViewModel);die;
                $view =  new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/add-budget-policy.phtml'); 
                return $view;
                // var_dump($retun);die;
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        
    }

    public function addBudgetPoliciesAction() {
       
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['user'] = 'Taxivaxi';

            $err = "";
            $mess = "";
            if (!empty($_POST)) {
                $request = $this->getRequest();
                $data['admin_id'] = $request->getPost('policy_admin_id');
                $data['service_id'] = $request->getPost('service_id');
                $data['city_tier'] = $request->getPost('city_tier');
                $data['city_id'] = $request->getPost('city_id');
                $data['band_id'] = $request->getPost('band_id');
                $data['min_budget'] = $request->getPost('min_budget');
                $data['max_budget'] = $request->getPost('max_budget');
                $data['hotel_category'] = $request->getPost('hotel_category');
                
                // var_dump($data);die;
                

                $response = $this->getData(ADDBUDGETPOLICY, $data);
                $r = json_decode($response, true);
                // var_dump($response);die;
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                
            }
            
            $cities = $this->getData(ALLCITIES, $data);
            $companies = $this->getData(COMPANIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);
           
            if ($err) {
                $view = new ViewModel(array(
                    'err' => $err,
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/companies.phtml'); 
                return $view;
            } elseif ($mess) {
                
                $view = new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/companies.phtml'); 
                return $view;
            } else
                // var_dump(new ViewModel);die;
                $view =  new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories
                ));
                
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/companies.phtml'); 
                return $view;
                // var_dump($retun);die;
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        
    }

    public function editBudgetPoliciesAction() {
       
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['user'] = 'Taxivaxi';

            

            $err = "";
            $mess = "";
            if (!empty($_POST)) {
                $request = $this->getRequest();
                $data['company_id'] = $request->getPost('policy_admin_id');
                $data['admin_id'] = $request->getPost('policy_admin_id');
                $data['budget_id'] = $request->getPost('budget_id');
                $data['service_id'] = $request->getPost('service_id');
                $data['city_tier'] = $request->getPost('city_tier');
                $data['city_id'] = $request->getPost('city_id');
                $data['band_id'] = $request->getPost('band_id');
                $data['min_budget'] = $request->getPost('min_budget');
                $data['max_budget'] = $request->getPost('max_budget');
                $data['hotel_category'] = $request->getPost('hotel_category');
                $data['comment'] = $request->getPost('comment');
                
                
                

                $response = $this->getData(EDITBUDGETPOLICY, $data);
                $r = json_decode($response, true);

                // var_dump($r);die;
                if($request->getPost('service_id') === "Hotel"){
                    $policies = $this->getData(ALLHOTELPOLICIES, $data);
                }else if($request->getPost('service_id') === "Bus"){
                    $policies = $this->getData(ALLBUSPOLICIES, $data);
                }else if($request->getPost('service_id') === "Flight"){
                    $policies = $this->getData(ALLFLIGHTPOLICIES, $data);
                }else if($request->getPost('service_id') === "Train"){
                    $policies = $this->getData(ALLTRAINPOLICIES, $data);
                }

                // var_dump($policies);die;
                if ($r['error'] != "")
                    $err = $r['error'];
                else
                    $mess = $r['response']['message'];
                
            }
            
            $cities = $this->getData(ALLCITIES, $data);
            $companies = $this->getData(COMPANIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

           
           
            if ($err) {
                $view = new ViewModel(array(
                    'err' => $err,
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories,
                    'policies' => $policies,
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml'); 
                return $view;
            } elseif ($mess) {
                
                $view = new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories,
                    'policies' => $policies,
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml'); 
                return $view;
            } else
                // var_dump(new ViewModel);die;
                $view =  new ViewModel(array(
                    'cities' => $cities,
                    'companies' => $companies,
                    'hotelcatogories' => $hotelcatogories,
                    'policies' => $policies,
                ));
                
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml'); 
                return $view;
                // var_dump($retun);die;
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        
    }

    public function hotelPoliciesAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $type = $this->getEvent()
                    ->getRouteMatch()
                    ->getParam('type');

            // var_dump($type);die;
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $type;
            $data['user'] = 'Taxivaxi';

            $response = $this->getData(ALLHOTELPOLICIES, $data);
            $r = json_decode($response, true);

            $cities = $this->getData(ALLCITIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

            // print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view =  new ViewModel(array(
                    'policies' => $response,
                    'cities' => $cities,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function busPoliciesAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $type = $this->getEvent()
                    ->getRouteMatch()
                    ->getParam('type');

            // var_dump($type);die;
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $type;
            $data['user'] = 'Taxivaxi';

            $response = $this->getData(ALLBUSPOLICIES, $data);
            $r = json_decode($response, true);

            $cities = $this->getData(ALLCITIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

            // print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view =  new ViewModel(array(
                    'policies' => $response,
                    'cities' => $cities,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }


    public function trainPoliciesAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $type = $this->getEvent()
                    ->getRouteMatch()
                    ->getParam('type');

            // var_dump($type);die;
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $type;
            $data['user'] = 'Taxivaxi';

            $response = $this->getData(ALLTRAINPOLICIES, $data);
            $r = json_decode($response, true);

            $cities = $this->getData(ALLCITIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

            // print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view =  new ViewModel(array(
                    'policies' => $response,
                    'cities' => $cities,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function flightPoliciesAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $type = $this->getEvent()
                    ->getRouteMatch()
                    ->getParam('type');

            // var_dump($type);die;
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $type;
            $data['user'] = 'Taxivaxi';

            $response = $this->getData(ALLFLIGHTPOLICIES, $data);
            $r = json_decode($response, true);

            $cities = $this->getData(ALLCITIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

            // print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view =  new ViewModel(array(
                    'policies' => $response,
                    'cities' => $cities,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function taxiPoliciesAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $type = $this->getEvent()
                    ->getRouteMatch()
                    ->getParam('type');

            // var_dump($type);die;
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $type;
            $data['user'] = 'Taxivaxi';

            $response = $this->getData(ALLTAXIPOLICIES, $data);
            $r = json_decode($response, true);

            $cities = $this->getData(ALLCITIES, $data);
            $hotelcatogories = $this->getData(HOTELCATEGORIES, $data);

            // print_r($r); die;

            if ($r['error'] == "" || $r['error'] == 'No Result Found') {
                $view =  new ViewModel(array(
                    'policies' => $response,
                    'cities' => $cities,
                    'hotelcatogories' => $hotelcatogories
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            } else {
                $m = $r['error'];

                $view = new ViewModel(array(
                    'mess' => $m
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/policies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
    
}
