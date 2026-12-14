<?php

return array(
    'controllers' => array(
        'invokables' => array(
            'Businesstaxivaxi\Controller\InvoiceExceptionAgentController'
                => 'Businesstaxivaxi\Controller\InvoiceExceptionAgentController'
        )
    ),
    'router' => array(
        'routes' => array(
            'businesstaxivaxi-invoice-exception-agent-investigate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/invoice-exception-agent/investigate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\InvoiceExceptionAgentController',
                        'action' => 'investigate'
                    )
                )
            )
        )
    ),
    'view_manager' => array(
        'strategies' => array(
            'ViewJsonStrategy'
        )
    )
);
