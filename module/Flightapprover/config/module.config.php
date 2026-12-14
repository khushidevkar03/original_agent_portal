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
            'Flightapprover\Controller\Flightapprover' => 'Flightapprover\Controller\FlightapproverController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'flightapprover-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/home',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'home',
                    ),
                ),
            ),
            'flightapprover-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/profile',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'flightapprover-changepassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/changepassword',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'changepassword',
                    ),
                ),
            ),
            'flightapprover-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/login',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'login',
                    ),
                ),
            ),
            'post-flightapprover-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postFlightapproverLogin',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'post-flightapprover-login',
                    ),
                ),
            ),
            'flightapprover-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/logout',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'post-flightapprover-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/postForgot',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'post-forgot',
                    ),
                ),
            ),
           'flightapprover-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/flightapprover/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-bookings',
                        'controller'    => 'Flightapprover\Controller\Flightapprover'
                    ),
                ),
            ),
            'accept-flightapprover-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightbooking/accept',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'accept-flight-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]/[:booking_status]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'accept-flight-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'reject-flightapprover-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightbooking/reject',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'reject-flight-booking',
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
                                'action' => 'reject-flight-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'rejectreason-flightapprover-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightbooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'rejectreason-flight-booking',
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
                                'action' => 'rejectreason-flight-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-flight-booking-flightapprover' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/view-flight-booking',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'view-flight-booking',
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
                                'action' => 'view-flight-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'flightapprover-flight-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/flightapprover/flight-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-invoices',
                        'controller'    => 'Flightapprover\Controller\Flightapprover'
                    ),
                ),
            ),
             'view-flightinvoice-flightapprover' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/flightapprover/view-flight-invoice',
                    'defaults' => array(
                        'controller' => 'Flightapprover\Controller\Flightapprover',
                        'action'     => 'view-flight-invoice',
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
                                'action' => 'view-flight-invoice',
                            ),
                        ),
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
            'layout/genric' => __DIR__ . '/../view/layout/flightapproverlayout.phtml',
        ),
    )
);
