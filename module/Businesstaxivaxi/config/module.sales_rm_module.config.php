<?php
return array(
    'controllers' => array(
        'invokables' => array(
            'Businesstaxivaxi\Controller\SalesRmController' => 'Businesstaxivaxi\Controller\SalesRmController',
        )
    ),
    'router' => array(
        'routes' => array( 
            'rm-clients' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/rm-client',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'rm-clients'
                    )
                )
            ),
            'client-commercials' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-commercials',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-commercials'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:company_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'client-commercials'
                            )
                        )
                    )
                )
            ),
            'view-client-sales-rm' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-sales-rm-client',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'view-client-sales-rm'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:admin_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-client-sales-rm'
                            )
                        )
                    )
                )
            ),
            'client-rm-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-rm-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-rm-analytics'
                    )
                )
            ),    
            'monthly-client-data' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/monthly-client-data[/][:type][/]',
                    'constraints' => array(
                        'type' => '[a-zA-Z]*'  // Assuming type is alphanumeric
                    ),
                    'defaults' => array(
                        'action' => 'monthlyClientData',  
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'type' => 'all'  
                    ),
                ),
            ),
            'client-billing-data' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-billing-data',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-billing-data'
                    )
                )
            ), 
            'download-client-detail' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/client/detail',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'download-client-detail'
                    )
                )
            ),
            'client-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-booking-status'
                    )
                )
            ),   
            'client-wise-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-wise-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-wise-analytics'
                    )
                )
            ), 
            'service-wise-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/service-wise-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'service-wise-analytics'
                    )
                )
            ), 
            'rm-wise-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/rm-wise-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'rm-wise-analytics'
                    )
                )
            ), 
            'client-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/rm-client-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'client-bookings'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:admin_id]',
                            'constraints' => array(
                                'admin_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'client-bookings'
                            )
                        )
                    )
                )
            ),
            'download-client-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array(
                    'route' => '/taxivaxi/download-rm-client-bookings/[:admin_id]',
                    'constraints' => array(
                        'admin_id' => '[0-9]+'
                    ),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\SalesRmController',
                        'action' => 'download-client-bookings'
                    )
                )
            ),
            
            
        )
    ),

    'view_manager' => array(
        'template_path_stack' => array(
            __DIR__ . '/../view'
        ),
        'template_map' => array(
            'layout/genric' => __DIR__ . '/../view/layout/businesstaxivaxilayout.phtml'
        )
    )
);
