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
            'Operator\Controller\Operator' => 'Operator\Controller\OperatorController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/home',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'home',
                    ),
                ),
            ),
            'login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/login',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'login',
                    ),
                ),
            ),
            'post-operator-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/postLogin',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'post-login',
                    ),
                ),
            ),
            'profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/profile',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'change-password' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/changePassword',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'change-password',
                    ),
                ),
            ),
            'logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/logout',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'forgot-password' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/forgotPassword',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'forgot-password',
                    ),
                ),
            ),
            'bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'bookings',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'view-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/view-booking',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'view-booking',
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
                                'action' => 'view-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'accept-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/accept-booking',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'accept-booking',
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
                                'action' => 'accept-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'reject-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/reject-booking',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'reject-booking',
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
                                'action' => 'reject-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'assign-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/assign-booking',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'assign-booking',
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
                                'action' => 'assign-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'taxis' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/taxis',
                    'defaults' => array(
                        'action'        => 'taxis',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'add-taxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/add-taxi',
                    'defaults' => array(
                        'action'        => 'add-taxi',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'edit-taxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/edit-taxi',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'edit-taxi',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:taxi_id]',
                            'defaults' => array(
                                'action' => 'edit-driver',
                            ),
                        ),
                    ),
                ),
            ),
            'taxi-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/taxi-bookings[/][:taxi_id][/]',
                    'defaults' => array(
                        'action'        => 'taxi-bookings',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'drivers' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/drivers',
                    'defaults' => array(
                        'action'        => 'drivers',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'add-driver' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/add-driver',
                    'defaults' => array(
                        'action'        => 'add-driver',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'edit-driver' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/operator/edit-driver',
                    'defaults' => array(
                        'controller' => 'Operator\Controller\Operator',
                        'action'     => 'edit-driver',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:driver_id]',
                            'defaults' => array(
                                'action' => 'edit-driver',
                            ),
                        ),
                    ),
                ),
            ),
            'driver-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/driver-bookings[/][:driver_id][/]',
                    'defaults' => array(
                        'action'        => 'driver-bookings',
                        'controller'    => 'Operator\Controller\Operator'
                    ),
                ),
            ),
            'op-rates' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/operator/rates',
                    'defaults' => array(
                        'action'        => 'operator-rates',
                        'controller'    => 'Operator\Controller\Operator'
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
            'layout/genric' => __DIR__ . '/../view/layout/layout.phtml',
        ),
    )
);
