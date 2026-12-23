<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

namespace Businesstaxivaxi;

use Zend\Mvc\ModuleRouteListener;
use Zend\Mvc\MvcEvent;
use Zend\Session\Config\SessionConfig;
use Zend\Session\Container;
use Zend\Session\SessionManager;
use Zend\Mail;

class Module
{
    public function onBootstrap(MvcEvent $e)
    {
        $eventManager        = $e->getApplication()->getEventManager();
        $moduleRouteListener = new ModuleRouteListener();
        $moduleRouteListener->attach($eventManager);
        
        $this->initSession(array(
		    'remember_me_seconds' => 7200,
		    'use_cookies' => true,
		));
		
		 // other config code

	    /*$sm = $e->getApplication()->getServiceManager();
	    $sharedManager = $e->getApplication()->getEventManager()->getSharedManager();

	    $sharedManager->attach('Zend\Mvc\Application', 'dispatch.error',
	        function($e) use ($sm) {
	            if ($e->getParam('exception')) {
	                $sm->get('\Zend\Log\Logger')->crit($e->getParam('exception'));
	                return false;
	            }
	        }
	    );*/
	    $application = $e->getApplication();
	    $em = $application->getEventManager();
	    //handle the dispatch error (exception) 
	    $em->attach(\Zend\Mvc\MvcEvent::EVENT_DISPATCH_ERROR, array($this, 'handleError'));
	    //handle the view render error (exception) 
	    $em->attach(\Zend\Mvc\MvcEvent::EVENT_RENDER_ERROR, array($this, 'handleError'));
    }
    
    public function handleError(MvcEvent $e)
	{
	    //get the exception
	    $exception = $e->getParam('exception');
	    //Send Exception in mail to admin
	    /*$mail = new Mail\Message();
		$mail->setBody('This is the text of the email.');
		$mail->setFrom('corporate@taxivaxi.com', 'TaxiVaxi Corporate');
		$mail->addTo('vinod@taxivaxi.com', 'Vinod Kumar');
		$mail->setSubject('Error in Corporate Portal');

		$transport = new Mail\Transport\Sendmail();
		$transport->send($mail);*/
		
		if($exception != '')
		{
			$to      = 'sonali.magar@taxivaxi.com';
			$subject = 'Error in Corporate Portal';
			$message = "IP: ".$_SERVER['REMOTE_ADDR']."<br><br>";
			$message .= "User Agent: ".$_SERVER['HTTP_USER_AGENT']."<br><br>";
			$message .= $exception;
			$headers  = 'MIME-Version: 1.0' . "\r\n";
			$headers .= 'Content-type: text/html; charset=iso-8859-1' . "\r\n";
			$headers .= 'BCC: vinod@novuslogic.co.in' . "\r\n";
			$headers .= 'From: corporate@taxivaxi.com' . "\r\n" .
		    'Reply-To: corporate@taxivaxi.com' . "\r\n" .
		    'X-Mailer: PHP/' . phpversion();

		    mail($to, $subject, $message, $headers,'-freturn@taxivaxi.com');
		}
		
	}
	
	public function initSession($config)
	{
	    $sessionConfig = new SessionConfig();
	    $sessionConfig->setOptions($config);
	    $sessionManager = new SessionManager($sessionConfig);
	    $sessionManager->start();
	    Container::setDefaultManager($sessionManager);
	}

	public function getConfig()
	{
		$config1 = include __DIR__ . '/config/module.config.php';
		$config2 = include __DIR__ . '/config/module.sales_rm_module.config.php';
		$config3 = include __DIR__ . '/config/module.invoice_exception_agent.config.php';

		$mergedConfig = array_merge_recursive($config1, $config2, $config3);
		$budget = include __DIR__ . '/config/module.budgetpolicies.config.php';
		$mergedConfig['controllers']['invokables'] += $budget['controllers']['invokables'];
		$mergedConfig['router']['routes']['get-businessadmin-addbudgetpolicy'] =
			$budget['router']['routes']['get-businessadmin-addbudgetpolicy'];
		return $mergedConfig;
	}

    public function getAutoloaderConfig()
    {
        return array(
            'Zend\Loader\StandardAutoloader' => array(
                'namespaces' => array(
                    __NAMESPACE__ => __DIR__ . '/src/' . __NAMESPACE__,
                ),
            ),
        );
    }
}
