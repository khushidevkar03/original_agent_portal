<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Coreintegra\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ('CILOGIN', API_BASE_URL.'cilogin' );
define ('CILOGOUT', API_BASE_URL.'cilogout' );
define ('CIBUSINVOICES', API_BASE_URL.'getAllCIBusInvoices' );
define ('CITAXIINVOICES', API_BASE_URL.'getAllCITaxiInvoices' );


class CoreintegraController extends AbstractActionController
{

    public function loginAction()
    {
        if(!isset($_SESSION['access_token_ci']))
        {
            return new ViewModel();
        }
        else
            return $this->redirect()->toRoute('taxi-invoices');
    }

    public function postLoginAction()
    {
            $request = $this->getRequest ();

            $data['password'] = $request->getPost('password');

            $getRequest = new Request ();
            $getRequest->setUri ( CILOGIN );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "")
            {
            	$_SESSION['access_token_ci'] = $data['password'];
            	  
                return $this->redirect()->toRoute('taxi-invoices');
                
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coreintegra/coreintegra/login.phtml'); // path to phtml file under view folder
                return $view;
            }
    }

   
    public function logoutAction()
    { 
        unset($_SESSION['access_token_ci']);                              
        return $this->redirect()->toRoute('ci-login'); 
    }

    public function taxiInvoicesAction()
    {
        if(isset($_SESSION['access_token_ci']))
        {
            
            $data ['access_token'] = $_SESSION['access_token_ci'];

            
            $getRequest = new Request ();
            $getRequest->setUri ( CITAXIINVOICES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response ));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coreintegra/coreintegra/taxi-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('ci-login');
    }

	public function busInvoicesAction()
    {
        if(isset($_SESSION['access_token_ci']))
        {
            
            $data ['access_token'] = $_SESSION['access_token_ci'];

            
            $getRequest = new Request ();
            $getRequest->setUri ( CIBUSINVOICES );
            $getRequest->setMethod ( 'POST' );
            $getRequest->setPost ( new Parameters ( $data ) );

            $client = new Client ();

            $response = $client->send($getRequest)->getBody();
            $r = json_decode($response, true);

            if ($r['error'] == "" || $r['error'] == 'No Result Found'){
                return new ViewModel(array('bookings' => $response ));   
            }
            else{
                $m = $r['error'];

                $view = new ViewModel(array('mess'=>$m));
                $view->setTemplate('coreintegra/coreintegra/bus-invoices.phtml');
                return $view;
            }
        }
        else
            return $this->redirect()->toRoute('ci-login');
    }
    
}
