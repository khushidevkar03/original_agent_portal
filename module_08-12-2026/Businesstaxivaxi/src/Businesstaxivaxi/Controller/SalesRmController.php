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

define('ALL_BILLING_ENTITIES', API_BASE_URL . 'getAllBillingEntities');

define('GET_ALL_COMPANY_DOCUMENTS', API_COMPANY_URL . 'getAllCompanyDocuments');

define('GET_EMPLOYEE_BY_COMPANY_ID', API_COMPANY_URL . 'getEmployeeByCompanyid');

define('GETALLSALESRM', API_SALES_RM_URL . 'getAllClientRmData');

define('GETCLIENTCOMMERCIALS', API_SALES_RM_URL . 'getClientCommercials');

define('VIEWSALESRMCLIENTDETAILS', API_SALES_RM_URL . 'viewClientSalesRmDetails');

define('GETSENIORCLIENTDETAILS', API_SALES_RM_URL . 'getSeniorClientDetails');

define('GETCLIENTWISEANALYTICS', API_SALES_RM_URL . 'getClientWiseAnalytics');

define('GETSERVICEWISEANALYTICS', API_SALES_RM_URL . 'getServiceWiseAnalytics');

define('GETRMWISEANALYTICS', API_SALES_RM_URL . 'getRMWiseAnalytics');

define('GETCLIENTANALYTICS', API_SALES_RM_URL . 'getClientAnalytics');

define('GETCLIENTDATA', API_SALES_RM_URL . 'getClientData');

define('GETCLIENTBILLINGDATA', API_SALES_RM_URL . 'getClientBillingData');

define('GETCLIENTRMANALYTICSDATA', API_SALES_RM_URL . 'getClientAnalyticsData');

define('GETALLCLIENTREPORTDATA', API_SALES_RM_URL . 'getAllClientReportData');

define('GETCLIENTBOOKINGSTATUSDATA', API_SALES_RM_URL . 'getClientBookingStatusData');


class SalesRmController extends AbstractActionController {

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

    public function rmClientsAction(){
  
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $response = $this->getData(GETALLSALESRM, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'companies' => $response));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/rm-clients.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/companies.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function clientCommercialsAction() {
        if ($_SESSION['access_token_business_taxivaxi']) {

            $company_id = $this->getEvent() ->getRouteMatch() ->getParam('company_id');
            if (!$company_id) {
                return $this->redirect()->toRoute('sales-rm-client');
            }

            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['company_id'] = $company_id;
            $err = "";
            $mess = "";

            $response = $this->getData(GETCLIENTCOMMERCIALS, $data);
            $r = json_decode($response, true);

            if ($r['error'] != "")
                $err = $r['error'];

                if ($r['error'] == "") {
                    $view = new ViewModel(array( 'mess' => $mess, 'response' => $response ));
                    $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-commercials.phtml');
                    return $view;
                } else {
                    $m = $r['error'];
                    $view = new ViewModel(array( 'mess' => $m  ));
                    $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml'); 
                    return $view;
                }        
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function viewClientSalesRmAction() {

        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $admin_id = $this->getEvent() ->getRouteMatch() ->getParam('admin_id');
      
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['admin_id'] = $admin_id;

            $response = $this->getData(VIEWSALESRMCLIENTDETAILS, $data);
            $r = json_decode($response, true);

            $billing_entities = $this->getData(ALL_BILLING_ENTITIES, $data);
            $documents = $this->getData(GET_ALL_COMPANY_DOCUMENTS, $data);
            $omaccess = $this->getData(GET_EMPLOYEE_BY_COMPANY_ID, $data);
            $senior_client = $this->getData(GETSENIORCLIENTDETAILS, $data);

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'company' => $response, 'billing_entities' => $billing_entities,'documents' => $documents, 'senior_client'=>$senior_client));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/view-client-sales-rm.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m  ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml'); 
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function monthlyClientDataAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $companies = $this->getData(COMPANIES, $data);

            $type = $this->getEvent() ->getRouteMatch() ->getParam('type');
            $data['type']=$type;
            $request = $this->getRequest();;
            $data['from_date']=$request->getPost('from_date');

            if(!empty($request->getPost('from_date')) && empty($request->getPost('to_date'))){
                $data['to_date']= date('Y-m-d');
            }else{
                $data['to_date']=$request->getPost('to_date');
            }

            $data['company_id']=$request->getPost('company_id');          
  
            $response = $this->getData(GETCLIENTDATA, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $view = new ViewModel(array(
                    'client_data' => $response, 
                    'type' => $type, 
                    'companies' => $companies
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/monthly-client-data.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array('mess' => $m));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
            
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function clientBillingDataAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request = $this->getRequest();

            $response = $this->getData(GETCLIENTBILLINGDATA, $data);
            $r = json_decode($response, true);

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'billing_data' => $response  ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-billing-data.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function clientRmAnalyticsAction() {
       
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request=$this->getRequest();
            $data['from_date']=$request->getPost('from_date');
            $data['to_date']=$request->getPost('to_date');

            $response = $this->getData(GETCLIENTRMANALYTICSDATA, $data);

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'response' => $response));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-rm-analytics.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
   
    public function downloadClientDetailAction() {
        // if(isset($_SESSION['business_taxivaxi']))
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $response = $this->getData(GETALLCLIENTREPORTDATA, $data);
            $r = json_decode($response, true);
            $data = $r['data']['Companies'];

            function cleanData(& $str) {
                $str = preg_replace("/\t/", "\\t", $str);
                $str = preg_replace("/\r?\n/", "\\n", $str);
                if (strstr($str, '"'))
                    $str = '"' . str_replace('"', '""', $str) . '"';
            }

            $filename = "client.csv";
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header("Content-Type: text/csv");
            $out = fopen("php://output", 'w');

            $flag = false;
            foreach ($data as $row) {
                if (!$flag) {
                    // display field / column names as first row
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
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }

    public function clientBookingStatusAction(){
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request=$this->getRequest();

            $response = $this->getData(GETCLIENTBOOKINGSTATUSDATA, $data);
            // var_dump($response);die;
            if ($r['error'] == "") {
                $view= new ViewModel(array( 'response' => $response));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-booking-status.phtml');
                return $view;

            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
    
    public function clientWiseAnalyticsAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request = $this->getRequest();

            $response = $this->getData(GETCLIENTWISEANALYTICS, $data);
            $r = json_decode($response, true);
            
            // var_dump($response);die;

            if ($r['error'] == "") {
                $view= new ViewModel(array('billing_data' => $response));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-wise-analytics.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
    
    public function serviceWiseAnalyticsAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request = $this->getRequest();

            $response = $this->getData(GETSERVICEWISEANALYTICS, $data);
            $r = json_decode($response, true);
            
            // var_dump($response);die;

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'billing_data' => $response  ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/service-wise-analytics.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
    
    public function rmWiseAnalyticsAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];

            $request = $this->getRequest();

            $response = $this->getData(GETRMWISEANALYTICS, $data);
            $r = json_decode($response, true);
            
            // var_dump($response);die;

            if ($r['error'] == "") {
                $view= new ViewModel(array( 'billing_data' => $response  ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/rm-wise-analytics.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
    }
    
}
