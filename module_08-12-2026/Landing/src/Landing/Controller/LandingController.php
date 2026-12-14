<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Landing\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ( 'COMPANYSIGNUPREQUEST', API_BASE_URL. 'companySignupRequest');
define ( 'COMPANYCONTACTUSREQUEST', API_BASE_URL. 'companyContactusRequest');
define ('RECAPTCHA_URL','https://www.google.com/recaptcha/api/siteverify');

class LandingController extends AbstractActionController
{
    public function landingHomeAction()
    {
        return new ViewModel();
    }

    public function landingAboutusAction()
    {
        return new ViewModel();
    }

    public function landingLoginAction()
    {
        return new ViewModel();
    }
    
    public function landingFrroLoginAction()
    {
        return new ViewModel();
    }
    public function landingFrroEmpLoginAction()
    {
        return new ViewModel();
    }

    public function landingForgotpasswordAction()
    {
        return new ViewModel();
    }

    public function landingSignupAction()
    {
        $type = $this->getEvent()->getRouteMatch()->getParam('type');
        if(!$type)
            $type="0";
        return new ViewModel(array('type' => $type,));
    }

    public function landingPostSignupAction()
    {
        $request = $this->getRequest ();
        
        $recaptcha_response = $request->getPost('g-recaptcha-response');
		if(!$recaptcha_response)
		{
			$view = new ViewModel(array('mess'=>'Please Verify You are Human!'));
			$view->setTemplate('landing/landing/landing-signup.phtml'); // path to phtml file under view folder
			return $view;
		}
		
		$country = $this->getCountryByIP($_SERVER['REMOTE_ADDR']);
       	if($country != "India")
       	{
       		return $this->redirect()->toUrl('/signup/2');
       	}	

        $data['base_url'] = $_SERVER['HTTP_HOST'];
        $data['company_name'] = $request->getPost('company_name');
        $data['location'] = $request->getPost('location');
        $data['name'] = $request->getPost('name');
        $data['contact'] = $request->getPost('contact');
        $data['email'] = $request->getPost('email');
        $data['remark'] = $request->getPost('remark');
        $data['client_type'] = $request->getPost('client_type');
        $data['lead_source'] = $request->getPost('lead_source');

        $getRequest = new Request ();
        $getRequest->setUri ( COMPANYSIGNUPREQUEST );
        $getRequest->setMethod ( 'POST' );
        $getRequest->setPost ( new Parameters ( $data ) );
        $client = new Client ();
        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);

        if ($r['error'] == ""){      
            return $this->redirect()->toUrl('/signup/1');
        }
        else{     
            return $this->redirect()->toUrl('/signup');
        }
    }

    public function landingContactusAction()
    {
        $type = $this->getEvent()->getRouteMatch()->getParam('type');
        if(!$type)
            $type="0";
        return new ViewModel(array('type' => $type));
    }

    public function landingPostContactusAction()
    {
        $request = $this->getRequest ();
        
        $recaptcha_response = $request->getPost('g-recaptcha-response');
		if(!$recaptcha_response)
		{
			$view = new ViewModel(array('mess'=>'Please Verify You are Human!'));
			$view->setTemplate('landing/landing/landing-contactus.phtml'); // path to phtml file under view folder
			return $view;
		}	

        $data['company_name'] = $request->getPost('company_name');
        $data['name'] = $request->getPost('name');
        $data['contact'] = $request->getPost('contact');
        $data['email'] = $request->getPost('email');
        $data['remark'] = $request->getPost('remark');
        $data['client_type'] = $request->getPost('client_type');
        $data['lead_source'] = $request->getPost('lead_source');
        
        $country = $this->getCountryByIP($_SERVER['REMOTE_ADDR']);
       	if($country != "India")
       	{
       		return $this->redirect()->toUrl('/contactus/2');
       	}

        $getRequest = new Request ();
        $getRequest->setUri ( COMPANYCONTACTUSREQUEST );
        $getRequest->setMethod ( 'POST' );
        $getRequest->setPost ( new Parameters ( $data ) );
        $client = new Client ();
        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);

        if ($r['error'] == ""){        
            return $this->redirect()->toUrl('/contactus/1');
        }
        else{     
            return $this->redirect()->toUrl('/contactus');
        }
    }

    public function landingSupportAction()
    {
        return new ViewModel();
    }

    public function landingHowdoesitworkAction()
    {
        return new ViewModel();
    }

    public function landingGettingstartedAction()
    {
        return new ViewModel();
    }

    public function landingFaqAction()
    {
        return new ViewModel();
    }

    public function landingUsermanualAction()
    {
        return new ViewModel();
    }
    
    public function getCountryByIP($ipaddr)
    {
    	if(isset($ipaddr)) 
    	{
        	$details = file_get_contents('http://www.geoplugin.net/json.gp?ip=' . $ipaddr);
        	$json = json_decode($details);
	        if($json->geoplugin_status == '200')
	            return $json->geoplugin_countryName;
	        else
	            return 'Error getting country name.';
    	} 
    	else 
    	{
        	return 'IP is empty.';
    	}
    }
}
