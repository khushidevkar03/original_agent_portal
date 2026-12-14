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
            'Businessspoc\Controller\Businessspoc' => 'Businessspoc\Controller\BusinessspocController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'businessspoc-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/home',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'home',
                    ),
                ),
            ),
            'get-businessspoc-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/profile',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'businessspoc-changepassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/changepassword',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'changepassword',
                    ),
                ),
            ),
            'get-businessspoc-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spoc/login',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'get-businessspoc-login',
                    ),
                ),
            ),
            'post-businessspoc-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessspocLogin',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'post-businessspoc-login',
                    ),
                ),
            ),
            'businessspoc-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/logout',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'post-businessspoc-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessspocForgot',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'post-businessspoc-forgot',
                    ),
                ),
            ),
            /*Bookings*/
            'businessspoc-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/taxi-bookings',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'taxi-bookings',
                    ),
                ),
            ),
            'businessspoc-bus-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/bus-bookings',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'bus-bookings',
                    ),
                ),
            ),
            'businessspoc-train-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/train-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'train-bookings',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            'businessspoc-hotel-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/hotel-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'hotel-bookings',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            'businessspoc-bookings-old' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/bookingsold',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'businessspoc-bookings-old',
                    ),
                ),
            ),
            'reject-businessspoc-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spocbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'reject-businessspoc-booking',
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
                                'action' => 'reject-businessspoc-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'reject-businessspoc-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spocbusbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'reject-businessspoc-bus-booking',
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
                                'action' => 'reject-businessspoc-bus-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'reject-businessspoc-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spoctrainbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'reject-train-booking',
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
                                'action' => 'reject-train-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'reject-businessspoc-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spochotelbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'reject-hotel-booking',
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
                                'action' => 'reject-hotel-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'add-taxi-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-taxi-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-taxi-booking',
                    ),
                ),
            ),
            'add-bus-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-bus-booking',
                    ),
                ),
            ),
            'add-train-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-train-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-train-booking',
                    ),
                ),
            ),
            'add-hotel-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-hotel-booking',
                    ),
                ),
            ),
            'add-hotel-booking-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-hotel-booking-employees',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-hotel-booking-employees',
                    ),
                ),
            ),
            'add-flight-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-flight-booking',
                    ),
                ),
            ),
            'add-visa-request-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-visa-request',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-visa-request',
                    ),
                ),
            ),
            'view-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/viewBooking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            'view-bus-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            'view-train-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-train-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            'view-hotel-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            //Invoices
            'get-comment-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/getComment',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'get-comment',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'get-comment',
                            ),
                        ),
                    ),
                ),
            ),
            'clear-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-invoice-businessspoc',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-invoice-businessspoc',
                            ),
                        ),
                    ),
                ),
            ),
            'comment-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-invoice-businessspoc',
                    ),
                ),
            ),
            'businessspoc-bus-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/businvoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'businessspoc-bus-invoices',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            'clear-bus-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearBusInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-bus-invoice-businessspoc',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-bus-invoice-businessspoc',
                            ),
                        ),
                    ),
                ),
            ),
            'comment-bus-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentBusInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-bus-invoice-businessspoc',
                    ),
                ),
            ),
            'spoc-download-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/booking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-booking-report',
                    ),
                ),
            ),
            'spoc-download-busbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/busbooking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-busbooking-report',
                    ),
                ),
            ),
            'spoc-download-trainbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/trainbooking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-trainbooking-report',
                    ),
                ),
            ),
            'spoc-download-hotelbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/hotelbooking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-hotelbooking-report',
                    ),
                ),
            ),
            'spoc-download-flightbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/flightbooking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-flightbooking-report',
                    ),
                ),
            ),
            'spoc-comment-train-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-train-invoice',
                    ),
                ),
            ),
            'clear-train-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-train-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-train-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'spoc-comment-hotel-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-hotel-invoice',
                    ),
                ),
            ),
            'clear-hotel-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-hotel-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-hotel-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'add-meal-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/addMealBooking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-meal-booking',
                    ),
                ),
            ),
            'post-add-meal-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddMealBooking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'post-add-meal-booking',
                    ),
                ),
            ),
            'businessspoc-meal-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/meal-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'meal-bookings',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            'save-meal-booking-quantity-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/save-meal-booking-quantity',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'save-meal-booking-quantity',
                    ),
                ),
            ),
            'reject-businessspoc-meal-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spocmealbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'reject-meal-booking',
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
                                'action' => 'reject-meal-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'view-meal-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-meal-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'view-meal-booking',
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
                                'action' => 'view-meal-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'spoc-comment-meal-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentMealInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-meal-invoice',
                    ),
                ),
            ),
            'clear-meal-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearMealInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-meal-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-meal-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'businessspoc-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-bookings',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            'reject-businessspoc-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spocflightbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            'view-flight-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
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
            'spoc-comment-flight-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/commentFlightInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'comment-flight-invoice',
                    ),
                ),
            ),
            'clear-flight-invoice-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/clearFlightInvoice',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'clear-flight-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'clear-flight-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'businessspoc-download-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/employees',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-employees',
                    ),
                ),
            ),
            'businessspoc-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/employees',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'employees',
                    ),
                ),
            ),
            'add-taxi-feedback-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-taxi-feedback-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-taxi-feedback-booking',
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
                                'action' => 'add-taxi-feedback-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'add-frro-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/add-frro-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'add-frro-booking',
                    ),
                ),
            ),
            'businessspoc-frro-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/frro-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'frro-bookings',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
                    ),
                ),
            ),
            
            'view-frro-booking-businessspoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/view-frro-booking',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'view-frro-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-frro-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'spoc-download-frrobooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/download/frrobooking/report',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'download-frrobooking-report',
                    ),
                ),
            ),
            'spoc-frrobooking-cancel' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/frrobooking/cancel',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'frrobooking-cancel',
                    ),
                ),
            ),
            'spoc-change-frro-booking-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/change-frro-booking-document',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'change-frro-booking-document',
                    ),
                ),
            ),
            'spoc-change-frro-booking-document-letter' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/change-frro-booking-document-letter',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'change-frro-booking-document-letter',
                    ),
                ),
            ),
            'spoc-change-frro-booking-office-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessspoc/change-frro-booking-office-status',
                    'defaults' => array(
                        'controller' => 'Businessspoc\Controller\Businessspoc',
                        'action'     => 'change-frro-booking-office-status',
                    ),
                ),
            ),
            'view-employee-details-businessspoc' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessspoc/view-employee-details[/][:employee_id][/]',
                    'constraints' => array(
                        'employee_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action'        => 'view-employee-details',
                        'controller'    => 'Businessspoc\Controller\Businessspoc'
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
            'layout/layout' => __DIR__ . '/../view/layout/businessspoclayout.phtml',
            'header_spoc'        		  => __DIR__ . '/../view/layout/header.phtml',
    		'footer_spoc'        		  => __DIR__ . '/../view/layout/footer.phtml'
        ),
    )
);
