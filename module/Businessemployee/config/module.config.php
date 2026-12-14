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
            'Businessemployee\Controller\Businessemployee' => 'Businessemployee\Controller\BusinessemployeeController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'businessemployee-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/home',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-home',
                    ),
                ),
            ),
            'get-businessemployee-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-businessemployee-login',
                    ),
                ),
            ),
            'post-businessemployee-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessemployeeLogin',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-businessemployee-login',
                    ),
                ),
            ),
            'businessemployee-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployeeLogout',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-logout',
                    ),
                ),
            ),
            /*Bookings*/
            'businessemployee-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/bookings',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-bookings',
                    ),
                ),
            ),
            'get-add-booking-businessemployee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/addBooking',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-add-booking-businessemployee',
                    ),
                ),
            ),
            'post-add-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddBooking',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-booking',
                    ),
                ),
            ),
            'view-booking-businessemployee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/viewBooking',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-booking-businessemployee',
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
                                'action' => 'view-booking-businessemployee',
                            ),
                        ),
                    ),
                ),
            ),
            'businessemployee-invoices' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/invoices',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-invoices',
                    ),
                ),
            ),
            'view-radioinvoice-businessemployee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/viewInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-radioinvoice-businessemployee',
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
                                'action' => 'view-radioinvoice-businessemployee',
                            ),
                        ),
                    ),
                ),
            ),
            'view-outstationinvoice-businessemployee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/viewInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-outstationinvoice-businessemployee',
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
                                'action' => 'view-outstationinvoice-businessemployee',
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
            'layout/genric' => __DIR__ . '/../view/layout/businessemployeelayout.phtml',
        ),
    )
);
