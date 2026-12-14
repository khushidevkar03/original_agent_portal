<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Page\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\Http\Request;
use Zend\Http\Client;
use Zend\Stdlib\Parameters;
use PHPExcel_IOFactory;

define ( 'ACCEPTFLIGHTBOOKING', API_FLIGHT_URL.'acceptApproverFlightBooking' );
define ( 'REJECTFLIGHTBOOKING', API_FLIGHT_URL.'rejectApproverFlightBooking' );

class PageController extends AbstractActionController
{
    public function escalationMatrixAction()
    {
        return new ViewModel();
    }

    public function customerCareAction()
    {
        return new ViewModel();
    }

    public function faqsAction()
    {
        return new ViewModel();
    }
    
    public function disclaimerAction()
    {
        return new ViewModel();
    }
    
    public function privacyPolicyAction()
    {
        return new ViewModel();
    }
    
    public function termsConditionsAction()
    {
        return new ViewModel();
    }
    
    public function acceptFlightBookingAction()
    {
    	$booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
        $key = $this->getEvent()->getRouteMatch()->getParam('key');

        $data['booking_id'] = $booking_id;
        $data['booking_status'] = '4';
        $data['approval_key'] = $key;
		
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
        	setcookie('success',$r['response']['message'],time()+2,'/');
        	return new ViewModel(array('msg' => $r['response']['message']));
            
        }
        else{
            setcookie('fail',$r['error'],time()+2,'/');
            return new ViewModel(array('msg' => $r['error']));
        }
    }

    public function rejectFlightBookingAction()
    {
    	$booking_id = $this->getEvent()->getRouteMatch()->getParam('booking_id');
        $key = $this->getEvent()->getRouteMatch()->getParam('key');

        $data['booking_id'] = $booking_id;
        $data['approval_key'] = $key;
		
        $getRequest = new Request ();
        $getRequest->setUri ( REJECTFLIGHTBOOKING );
        $getRequest->setMethod ( 'POST' );
        $getRequest->setPost ( new Parameters ( $data ) );

        $client = new Client ();

        $response = $client->send($getRequest)->getBody();
        $r = json_decode($response, true);
        
        //var_dump($r); die;
        
        if ($r['error'] == "")
        {
        	setcookie('success',$r['response']['message'],time()+2,'/');
        	return new ViewModel(array('msg' => $r['response']['message']));
            
        }
        else
        {
            setcookie('fail',$r['error'],time()+2,'/');
            return new ViewModel(array('msg' => $r['error']));
        }
    }
}
