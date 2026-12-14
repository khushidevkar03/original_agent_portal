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
use PHPExcel_Cell;
use PHPExcel_IOFactory;
use PHPExcel_Style_Alignment;
use PHPExcel_Style_Border;
use PHPExcel_Style_Fill;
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

define('GET_SALES_RM_DASHBOARD_DATA', API_SALES_RM_URL . 'getSalesRmDashboardData');

define('GETALLCLIENTREPORTDATA', API_SALES_RM_URL . 'getAllClientReportData');

define('GETCLIENTBOOKINGSTATUSDATA', API_SALES_RM_URL . 'getClientBookingStatusData');
define('GETCLIENTBOOKINGSDATA', API_SALES_RM_URL . 'getClientBookingsData');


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

            $request = $this->getRequest();
            $postParams = $request->isPost() ? $request->getPost()->toArray() : array();
            $queryParams = $request->getQuery()->toArray();
            $params = array_merge($queryParams, $postParams);

            // If AJAX request for new clients performance, return JSON directly (super fast, no full data query)
            if (!empty($params['ajax_new_clients']) || ($request->isXmlHttpRequest() && isset($params['nc_year']))) {
                $dashboardPayload = array_merge($data, $params);
                $dashboardResponse = $this->getData(GET_SALES_RM_DASHBOARD_DATA, $dashboardPayload);
                $dashboardResult = json_decode($dashboardResponse, true);
                $dashboardData = isset($dashboardResult['data']) ? $dashboardResult['data'] : array();

                $responseObj = $this->getResponse();
                $responseObj->getHeaders()->addHeaderLine('Content-Type', 'application/json');
                $responseObj->setContent(json_encode(array(
                    'success' => '1',
                    'data' => isset($dashboardData['new_clients_performance']) ? $dashboardData['new_clients_performance'] : array(),
                    'filters' => isset($dashboardData['filters']) ? $dashboardData['filters'] : array()
                )));
                return $responseObj;
            }

            // If AJAX request for red flag bills, return JSON directly (super fast, no full data query)
            if (!empty($params['ajax_red_flag']) || ($request->isXmlHttpRequest() && isset($params['rf_year']))) {
                $dashboardPayload = array_merge($data, $params);
                $dashboardResponse = $this->getData(GET_SALES_RM_DASHBOARD_DATA, $dashboardPayload);
                $dashboardResult = json_decode($dashboardResponse, true);
                $dashboardData = isset($dashboardResult['data']) ? $dashboardResult['data'] : array();

                $responseObj = $this->getResponse();
                $responseObj->getHeaders()->addHeaderLine('Content-Type', 'application/json');
                $responseObj->setContent(json_encode(array(
                    'success' => '1',
                    'data' => isset($dashboardData['red_flag_bills']) ? $dashboardData['red_flag_bills'] : array(),
                    'filters' => isset($dashboardData['filters']) ? $dashboardData['filters'] : array()
                )));
                return $responseObj;
            }

            // If AJAX request for credit table, return JSON directly (super fast)
            if (!empty($params['ajax_credit_table'])) {
                $dashboardPayload = array_merge($data, $params);
                $dashboardResponse = $this->getData(GET_SALES_RM_DASHBOARD_DATA, $dashboardPayload);
                $dashboardResult = json_decode($dashboardResponse, true);
                $dashboardData = isset($dashboardResult['data']) ? $dashboardResult['data'] : array();

                $responseObj = $this->getResponse();
                $responseObj->getHeaders()->addHeaderLine('Content-Type', 'application/json');
                $responseObj->setContent(json_encode(array(
                    'success' => '1',
                    'data' => isset($dashboardData['credit_limit_clients']) ? $dashboardData['credit_limit_clients'] : array()
                )));
                return $responseObj;
            }

            // If AJAX request for main dashboard filter (KPIs + Top Clients), return JSON directly (super fast)
            if (!empty($params['ajax_main_filter']) || ($request->isXmlHttpRequest() && isset($params['filter_type']) && !isset($params['nc_year']) && !isset($params['rf_year']))) {
                $dashboardPayload = array_merge($data, $params);
                $dashboardResponse = $this->getData(GET_SALES_RM_DASHBOARD_DATA, $dashboardPayload);
                $dashboardResult = json_decode($dashboardResponse, true);
                $dashboardData = isset($dashboardResult['data']) ? $dashboardResult['data'] : array();

                $responseObj = $this->getResponse();
                $responseObj->getHeaders()->addHeaderLine('Content-Type', 'application/json');
                $responseObj->setContent(json_encode(array(
                    'success' => '1',
                    'kpis' => isset($dashboardData['kpis']) ? $dashboardData['kpis'] : array(),
                    'top_clients' => isset($dashboardData['top_clients']) ? $dashboardData['top_clients'] : array(),
                    'filters' => isset($dashboardData['filters']) ? $dashboardData['filters'] : array()
                )));
                return $responseObj;
            }

            $data['from_date'] = isset($params['from_date']) ? $params['from_date'] : '';
            $data['to_date'] = isset($params['to_date']) ? $params['to_date'] : '';

            $response = $this->getData(GETCLIENTRMANALYTICSDATA, $data);
            $r = json_decode($response, true);

            // Fetch Sales RM Dashboard Data (KPIs + Top Clients Table)
            $dashboardPayload = array_merge($data, $params);
            $dashboardResponse = $this->getData(GET_SALES_RM_DASHBOARD_DATA, $dashboardPayload);
            $dashboardResult = json_decode($dashboardResponse, true);
            $dashboardData = isset($dashboardResult['data']) ? $dashboardResult['data'] : array();

            $errorMsg = "";
            if (isset($r['error']) && !empty($r['error'])) {
                $errorMsg = $r['error'];
            }

            if ($errorMsg == "") {
                $view = new ViewModel(array(
                    'response' => $response,
                    'dashboardData' => $dashboardData,
                    'filterParams' => $params
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-rm-analytics.phtml');
                return $view;
            } else {
                $view = new ViewModel(array('mess' => $errorMsg));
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
            
            //var_dump($response);die;

            if ($r['error'] == "") {
                $view= new ViewModel(array('billing_data' => $response));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-wise-analytics.phtml');
                return $view;
            } else {
                $m = $r['error'];
                $view = new ViewModel(array( 'mess' => $m ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-wise-analytics.phtml');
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
    
    public function clientBookingsAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $admin_id = $this->getEvent()->getRouteMatch()->getParam('admin_id');
            $request = $this->getRequest();

            if (!$admin_id) {
                return $this->redirect()->toRoute('rm-clients');
            }

            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['admin_id'] = $admin_id;
            $data['from_date'] = $request->getPost('from_date');
            $data['to_date'] = $request->getPost('to_date');
            $data['service'] = $request->getPost('service') ? $request->getPost('service') : 'all';

            $response = $this->getData(GETCLIENTBOOKINGSDATA, $data);
            $r = json_decode($response, true);

            if (isset($r['success']) && $r['success'] == "1") {
                $view = new ViewModel(array(
                    'response' => $response,
                    'admin_id' => $admin_id,
                    'from_date' => $data['from_date'],
                    'to_date' => $data['to_date'],
                    'service' => $data['service']
                ));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/client-bookings.phtml');
                return $view;
            } else {
                $m = isset($r['error']) ? $r['error'] : 'No Data Found';
                $view = new ViewModel(array('mess' => $m));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }
        } else {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }
    }

    public function downloadClientBookingsAction() {
        if (isset($_SESSION['access_token_business_taxivaxi'])) {
            $admin_id = $this->getEvent()->getRouteMatch()->getParam('admin_id');
            $request = $this->getRequest();

            if (!$admin_id) {
                return $this->redirect()->toRoute('rm-clients');
            }

            $data['access_token'] = $_SESSION['access_token_business_taxivaxi'];
            $data['admin_id'] = $admin_id;
            $data['from_date'] = $request->getPost('from_date');
            $data['to_date'] = $request->getPost('to_date');
            $data['service'] = $request->getPost('service') ? $request->getPost('service') : 'all';

            $response = $this->getData(GETCLIENTBOOKINGSDATA, $data);
            $r = json_decode($response, true);

            if (!isset($r['success']) || $r['success'] != "1") {
                $m = isset($r['error']) ? $r['error'] : 'No Data Found';
                $view = new ViewModel(array('mess' => $m));
                $view->setTemplate('businesstaxivaxi/businesstaxivaxi/salesRm/sales-rm-client.phtml');
                return $view;
            }

            $reportData = isset($r['data']) ? $r['data'] : array();
            $company = isset($reportData['company']) ? $reportData['company'] : array();
            $services = isset($reportData['services']) ? $reportData['services'] : array();
            $clientName = isset($company['corporate_name']) ? preg_replace('/[^A-Za-z0-9_-]+/', '_', $company['corporate_name']) : 'client';
            $filename = "client_bookings_" . $clientName . "_" . date('YmdHis') . ".xlsx";

            $objPHPExcel = new PHPExcel();
            $sheetIndex = 0;

            foreach ($services as $serviceData) {
                $label = isset($serviceData['label']) ? $serviceData['label'] : '';
                $columns = isset($serviceData['columns']) ? $serviceData['columns'] : array();
                $rows = isset($serviceData['rows']) ? $serviceData['rows'] : array();

                $sheet = $sheetIndex == 0 ? $objPHPExcel->getActiveSheet() : $objPHPExcel->createSheet();
                $sheet->setTitle($this->clientBookingSheetTitle($label, $sheetIndex));
                $this->writeClientBookingSheet($sheet, $columns, $rows);
                $sheetIndex++;
            }

            if ($sheetIndex == 0) {
                $sheet = $objPHPExcel->getActiveSheet();
                $sheet->setTitle('Bookings');
                $this->writeClientBookingSheet($sheet, array('Message'), array(array('Message' => 'No bookings found.')));
            }

            $objPHPExcel->setActiveSheetIndex(0);

            if (ob_get_length()) {
                ob_end_clean();
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header("Content-Disposition: attachment; filename=\"$filename\"");
            header('Cache-Control: max-age=0');

            $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
            $objWriter->save('php://output');
            exit();
        } else {
            return $this->redirect()->toRoute('get-businesstaxivaxi-login');
        }
    }
    
    private function writeClientBookingSheet($sheet, $columns, $rows) {
        if (empty($columns)) {
            $columns = array('Message');
            $rows = array(array('Message' => 'No bookings found.'));
        }

        $sheet->fromArray($columns, null, 'A1');
        $lastColumn = PHPExcel_Cell::stringFromColumnIndex(count($columns) - 1);

        $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray(array(
            'font' => array('bold' => true),
            'alignment' => array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER),
            'fill' => array(
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'startcolor' => array('rgb' => 'e9cbae')
            ),
            'borders' => array(
                'outline' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => '000000')),
                'inside' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => '000000'))
            )
        ));

        $rowNo = 2;
        foreach ($rows as $row) {
            $rowData = array();
            foreach ($columns as $column) {
                $rowData[] = isset($row[$column]) ? $row[$column] : '';
            }
            $sheet->fromArray($rowData, null, 'A' . $rowNo);
            $rowNo++;
        }

        if ($rowNo > 2) {
            $sheet->getStyle('A2:' . $lastColumn . ($rowNo - 1))->applyFromArray(array(
                'alignment' => array('horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER),
                'borders' => array(
                    'outline' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => '000000')),
                    'inside' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => '000000'))
                )
            ));
        }

        for ($i = 0; $i < count($columns); $i++) {
            $sheet->getColumnDimension(PHPExcel_Cell::stringFromColumnIndex($i))->setAutoSize(true);
        }
    }
    
    private function clientBookingSheetTitle($label, $index) {
        $title = trim($label) != '' ? $label . ' Bookings' : 'Bookings';
        $title = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $title);
        $title = substr($title, 0, 31);
        return $title != '' ? $title : 'Bookings ' . ($index + 1);
    }
    
}
