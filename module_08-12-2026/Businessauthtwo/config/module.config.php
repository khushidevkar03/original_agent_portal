<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

return array(
    'controllers' => array(
        'invokables' => array(
            'Businessauthtwo\Controller\Businessauthtwo' => 'Businessauthtwo\Controller\BusinessauthtwoController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'businessauthtwo-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/home',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'home',
                    ),
                ),
            ),
            'get-businessauthtwo-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/profile',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'businessauthtwo-changepassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/changepassword',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'changepassword',
                    ),
                ),
            ),
            'get-businessauthtwo-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/authtwo/login',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'get-businessauthtwo-login',
                    ),
                ),
            ),
            'post-businessauthtwo-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postApprovertwoLogin',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'post-approvertwo-login',
                    ),
                ),
            ),
            'businessauthtwo-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/logout',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'post-businessauthtwo-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessauthtwoForgot',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'post-businessauthtwo-forgot',
                    ),
                ),
            ),
            /*Bookings*/
            'businessauthtwo-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/taxi-bookings',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'taxi-bookings',
                    ),
                ),
            ),
            'businessauthtwo-download-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/download/booking/report',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'download-booking-report',
                    ),
                ),
            ),
            'businessauthtwo-bus-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/bus-bookings',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'bus-bookings',
                    ),
                ),
            ),
            'businessauthtwo-train-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/train-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'train-bookings',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'businessauthtwo-hotel-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/hotel-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'hotel-bookings',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'businessauthtwo-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-bookings',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'businessauthtwo-meal-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/meal-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'meal-bookings',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'view-booking-businessauthtwo' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/view-taxi-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'view-taxi-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-taxi-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-bus-booking-businessauthtwo' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/view-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'view-bus-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-bus-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-train-booking-businessauthtwo' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/view-train-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'view-train-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-train-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-hotel-booking-businessauthtwo' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/view-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'view-hotel-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-hotel-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-flight-booking-businessauthtwo' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/view-flight-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-flight-booking',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'view-meal-booking-businessauthtwo' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthtwo/view-meal-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-meal-booking',
                        'controller'    => 'Businessauthtwo\Controller\Businessauthtwo'
                    ),
                ),
            ),
            'businessauthtwo-reject-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthtwo/reject-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthtwo\Controller\Businessauthtwo',
                        'action'     => 'reject-flight-booking',
                    ),
                ),
            ),
        ),
    ),
    'view_manager' => array(
        'template_path_stack' => array(
            __DIR__ . '/../view',
        ),
        'template_map' => array(
            'layout/layout' => __DIR__ . '/../view/layout/businessauthtwolayout.phtml',
            'header_authtwo'        		  => __DIR__ . '/../view/layout/header.phtml',
    		'footer_authtwo'        		  => __DIR__ . '/../view/layout/footer.phtml'
        ),
    )
);
