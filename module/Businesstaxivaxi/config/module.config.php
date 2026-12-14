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
            'Businesstaxivaxi\Controller\Businesstaxivaxi' => 'Businesstaxivaxi\Controller\BusinesstaxivaxiController',
            'Businesstaxivaxi\Controller\Mice' => 'Businesstaxivaxi\Controller\MiceController',
            'Businesstaxivaxi\Controller\ClientLedgerController' => 'Businesstaxivaxi\Controller\ClientLedgerController',
            'Businesstaxivaxi\Controller\ClientLedgerReconciliationController' => 'Businesstaxivaxi\Controller\ClientLedgerReconciliationController'
        )
    ),
    'router' => array(
        'routes' => array(
            'businesstaxivaxi-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/home',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-home'
                    )
                )
            ),
            'taxivaxi-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/profile',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'profile'
                    )
                )
            ),
            'taxivaxi-change-password' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/changePassword',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-password'
                    )
                )
            ),
            'company-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'company-rates'
                    )
                )
            ),
            'company-meal-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/meal-rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'meal-rates'
                    )
                )
            ),
            'get-businesstaxivaxi-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/login',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-businesstaxivaxi-login'
                    )
                )
            ),
            'post-businesstaxivaxi-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postBusinesstaxivaxiLogin',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businesstaxivaxi-login'
                    )
                )
            ),
            'businesstaxivaxi-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/logout',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-logout'
                    )
                )
            ),
            'post-businesstaxivaxi-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postBusinesstaxivaxiForgot',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businesstaxivaxi-forgot'
                    )
                )
            ),
            'get-businessadmin-addcompany' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-company'
                    )
                )
            ),
            'companies' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/companies',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'companies'
                    )
                )
            ),
            'post-businessadmin-addcompany' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddCompany',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businessadmin-addcompany'
                    )
                )
            ),
            'taxivaxi-add-taxi-comment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-comment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-taxi-booking-comment'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'add-taxi-booking-comment'
                            )
                        )
                    )
                )
            ),
            /*Bookings*/
            'businesstaxivaxi-operator-issues' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/operatorIssueBookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-operator-issues'
                    )
                )
            ),
            'businesstaxivaxi-bookings-assigned' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/bookingsassigned',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bookings-assigned'
                    )
                )
            ),
            'businesstaxivaxi-taxi-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/taxi-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'taxi-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/bookings[/][:type]',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bookings'
                    )
                )
            ),
            'businesstaxivaxi-taxi-running-trips' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-running-trips',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-running-trips'
                    )
                )
            ),
            'businesstaxivaxi-bus-bookings-assigned' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/busbookingsassigned',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bus-bookings-assigned'
                    )
                )
            ),
            'businesstaxivaxi-bus-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/busbookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bus-bookings'
                    )
                )
            ),
            'businesstaxivaxi-bookings-old' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bookingsold',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bookings-old'
                    )
                )
            ),
            'businesstaxivaxi-bus-bookings-old' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/busbookingsold',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bus-bookings-old'
                    )
                )
            ),
            'businesstaxivaxi-bookings-old-unassigned' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bookingsoldUnassigned',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bookings-old-unassigned'
                    )
                )
            ),
            'businesstaxivaxi-bus-bookings-old-unassigned' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/busbookingsoldUnassigned',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-bus-bookings-old-unassigned'
                    )
                )
            ),
            'businesstaxivaxi-rejected-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/rejectedbookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-rejected-bookings'
                    )
                )
            ),
            'businesstaxivaxi-rejected-bus-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/rejectedbusbookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-rejected-bus-bookings'
                    )
                )
            ),
            'accept-businesstaxivaxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-businesstaxivaxi-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-businesstaxivaxi-booking'
                            )
                        )
                    )
                )
            ),
            'send-taxi-booking-confirmation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/send-taxi-booking-confirmation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-taxi-booking-confirmation'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'send-taxi-booking-confirmation'
                            )
                        )
                    )
                )
            ),
            'accept-businesstaxivaxi-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibusbooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-businesstaxivaxi-bus-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-businesstaxivaxi-bus-booking'
                            )
                        )
                    )
                )
            ),
            'accept-businesstaxivaxi-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxitrainbooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-train-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-train-booking'
                            )
                        )
                    )
                )
            ),
            'reject-businesstaxivaxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/reject',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-businesstaxivaxi-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reject-businesstaxivaxi-booking'
                            )
                        )
                    )
                )
            ),
            'reject-businesstaxivaxi-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibusbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-businesstaxivaxi-bus-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reject-businesstaxivaxi-bus-booking'
                            )
                        )
                    )
                )
            ),
            'reject-businesstaxivaxi-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxitrainbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-train-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reject-train-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-businesstaxivaxi-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-businesstaxivaxi-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibusbooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-businesstaxivaxi-bus-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-businesstaxivaxi-bus-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxitrainbooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-train-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-train-booking'
                            )
                        )
                    )
                )
            ),
            'assign-businesstaxivaxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/assign',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-businesstaxivaxi-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-businesstaxivaxi-booking'
                            )
                        )
                    )
                )
            ),
            'post-businesstaxivaxi-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddAssignBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businesstaxivaxi-assign'
                    )
                )
            ),
            'assign-businessradio-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/assignRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-businessradio-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-businessradio-booking'
                            )
                        )
                    )
                )
            ),
            'post-businessradio-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddAssignRadioBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businessradio-assign'
                    )
                )
            ),

            'assign-businesstaxivaxi-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibusbooking/assign',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-businesstaxivaxi-bus-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-businesstaxivaxi-bus-booking'
                            )
                        )
                    )
                )
            ),
            'assign-businesstaxivaxi-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/assign/train-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-train-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-train-booking'
                            )
                        )
                    )
                )
            ),
            'post-businesstaxivaxi-bus-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddAssignBusBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-businesstaxivaxi-bus-assign'
                    )
                )
            ),
            'post-businesstaxivaxi-train-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAssignTrainBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-train-assign'
                    )
                )
            ),
            'taxivaxi-edit-taxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-taxi-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-taxi-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-taxi-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bus-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-bus-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-train-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-train-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-train-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-copy-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/copy-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'copy-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'copy-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-flight-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-flight-booking'
                            )
                        )
                    )
                )
            ),
            // Invoice
            'get-add-radioinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/addInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-add-radioinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-add-radioinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-add-radioinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-radioinvoice-businesstaxivaxi'
                    )
                )
            ),
            // Invoice Local
            'get-add-localinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/addInvoiceLocal',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-add-localinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-add-localinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-add-localinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddInvoiceLocal',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-localinvoice-businesstaxivaxi'
                    )
                )
            ),
            // Invoice Outstation
            'get-add-outstationinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/addInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-add-outstationinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-add-outstationinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-add-outstationinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-outstationinvoice-businesstaxivaxi'
                    )
                )
            ),
            'book-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/book',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'book-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'book-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'cancelbook-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/cancelbook',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cancelbook-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'cancelbook-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'send-details-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/sendDetails',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-details-businesstaxivaxi-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'send-details-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'resend-details-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/resendDetails',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'resend-details-businesstaxivaxi-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'resend-details-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-send-details-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postSendDetails',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-send-details-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'post-send-details-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'addpost-send-details-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/addpostSendDetails',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'addpost-send-details-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'addpost-send-details-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'view-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-booking-businesstaxivaxi',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-bus-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewBusBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-bus-booking-businesstaxivaxi',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            // Train Bookings
            'businesstaxivaxi-train-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/train-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'train-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-train-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewTrainBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-train-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            // Invoices
            'businesstaxivaxi-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'comment-invoice-taxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/commentInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'comment-invoice-taxivaxi'
                    )
                )
            ),
            'comment-bus-invoice-taxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/commentBusInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'comment-bus-invoice-taxivaxi'
                    )
                )
            ),
            'view-radioinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-radioinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-radioinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'view-outstationinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-outstationinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-outstationinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-bills' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/bills[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'bills',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-all-bill' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/all-bill[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'all-bill',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-businesstaxivaxi-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-businesstaxivaxi-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-businesstaxivaxi-bill'
                            )
                        )
                    )
                )
            ),
            'view-businesstaxivaxi-bus-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewBusBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-businesstaxivaxi-bus-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-businesstaxivaxi-bus-bill'
                            )
                        )
                    )
                )
            ),
            'view-train-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewTrainBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-train-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-train-bill'
                            )
                        )
                    )
                )
            ),
            'view-hotel-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewHotelBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-hotel-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-hotel-bill'
                            )
                        )
                    )
                )
            ),
            'reset-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/reset',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reset-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reset-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'adddutyslip-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/addDutySlip',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'adddutyslip-businesstaxivaxi'
                    )
                )
            ),
            'addbusticket' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/addBusTicket',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'addbusticket'
                    )
                )
            ),
            'addtrainticket' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/addTrainTicket',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-train-ticket'
                    )
                )
            ),
            'add-seller-voucher' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/addSellerVoucher',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-seller-voucher'
                    )
                )
            ),
            'businesstaxivaxi-bus-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/businvoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-bus-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'train-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/train-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'train-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'comment-train-invoice-taxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/commentTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'comment-train-invoice'
                    )
                )
            ),
            'get-add-businvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/addInvoiceBus',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-add-businvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-add-businvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-add-businvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddInvoiceBus',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-businvoice-businesstaxivaxi'
                    )
                )
            ),
            'get-edit-businvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/editInvoiceBus',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-edit-businvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-businvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-edit-businvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postEditInvoiceBus',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-edit-businvoice-businesstaxivaxi'
                    )
                )
            ),
            'view-businvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewBusInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-businvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-businvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'view-traininvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-train-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-train-invoice'
                            )
                        )
                    )
                )
            ),
            'view-hotelinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-hotel-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-hotel-invoice'
                            )
                        )
                    )
                )
            ),
            'download-unassigned-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/unassigned/booking/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-unassigned-booking-report'
                    )
                )
            ),
            'download-assigned-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/assigned/booking/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-assigned-booking-report'
                    )
                )
            ),
            'download-archived-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/archived/booking/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-archived-booking-report'
                    )
                )
            ),
            'download-archived-unassigned-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/archived/unassigned/booking/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-archived-unassigned-booking-report'
                    )
                )
            ),
            'download-cancelled-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/cancelled/booking/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-cancelled-booking-report'
                    )
                )
            ),
            'get-edit-radioinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/editInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-edit-radioinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-radioinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-edit-radioinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postEditInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-edit-radioinvoice-businesstaxivaxi'
                    )
                )
            ),
            'get-edit-outstationinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/editInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-edit-outstationinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-outstationinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-edit-outstationinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postEditInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-edit-outstationinvoice-businesstaxivaxi'
                    )
                )
            ),
            'get-edit-localinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/editInvoiceLocal',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-edit-localinvoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-localinvoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-edit-localinvoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postEditInvoiceLocal',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-edit-localinvoice-businesstaxivaxi'
                    )
                )
            ),
            'get-report-operator-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/reportOperatorIssue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-report-operator-issue'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-report-operator-issue'
                            )
                        )
                    )
                )
            ),
            'post-report-operator-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postReportOperatorIssue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-report-operator-issue'
                    )
                )
            ),
            'operators' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/operators',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'operators'
                    )
                )
            ),
            'meal-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/meal-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'meal-vendors'
                    )
                )
            ),
            'bus-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/bus-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bus-vendors'
                    )
                )
            ),
            'train-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/train-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-vendors'
                    )
                )
            ),
            'flight-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flight-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'flight-vendors'
                    )
                )
            ),
            'hotels' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotels',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotels'
                    )
                )
            ),
            'add-operator' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator'
                    )
                )
            ),
            'add-meal-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-meal-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-vendor'
                    )
                )
            ),
            'add-bus-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-bus-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bus-vendor'
                    )
                )
            ),
            'add-train-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-train-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-train-vendor'
                    )
                )
            ),
            'add-flight-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-flight-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-flight-vendor'
                    )
                )
            ),
            'add-water-bottle-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-water-bottle-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-water-bottle-vendor'
                    )
                )
            ),
            'add-hotel' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-hotel',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel'
                    )
                )
            ),
            'delete-hotel' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/delete-hotel[/][:hotel_id][/]',
                    'constraints' => array(
                        'hotel_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'delete-hotel',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-operator' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:operator_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-operator'
                            )
                        )
                    )
                )
            ),
            'edit-meal-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-meal-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-meal-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-meal-vendor'
                            )
                        )
                    )
                )
            ),
            'edit-bus-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bus-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bus-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-bus-vendor'
                            )
                        )
                    )
                )
            ),
            'edit-water-bottle-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-water-bottle-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-water-bottle-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-water-bottle-vendor'
                            )
                        )
                    )
                )
            ),
            'edit-train-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-train-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-train-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-train-vendor'
                            )
                        )
                    )
                )
            ),
            'edit-flight-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-flight-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-flight-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-flight-vendor'
                            )
                        )
                    )
                )
            ),
            'edit-hotel' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-hotel',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:hotel_id]',
                            'constraints' => array(
                                'hotel_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-hotel'
                            )
                        )
                    )
                )
            ),
            'view-operator' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-operator',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-operator'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:operator_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-operator'
                            )
                        )
                    )
                )
            ),
            'view-hotel' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-hotel',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-hotel'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:hotel_id]',
                            'constraints' => array(
                                'hotel_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-hotel'
                            )
                        )
                    )
                )
            ),
            'add-operator-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-invoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'add-operator-invoice'
                            )
                        )
                    )
                )
            ),
            'post-add-operator-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddOperatorInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-operator-invoice'
                    )
                )
            ),
             'operator-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/operator-rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'operator-rates'
                    )
                    ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:status]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'operator-rates'
                            )
                        )
                    )
                )
            ),
            'meal-vendor-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/meal-vendor-rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'meal-vendor-rates'
                    )
                )
            ),
            'water-bottle-vendor-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/water-bottle-vendor-rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'water-bottle-vendor-rates'
                    )
                )
            ),
            'add-operator-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-rate'
                    )
                )
            ),
            'add-meal-vendor-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-meal-vendor-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-vendor-rate'
                    )
                )
            ),
            'add-water-bottle-vendor-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-water-bottle-vendor-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-water-bottle-vendor-rate'
                    )
                )
            ),
            'edit-operator-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-operator-rate'
                            )
                        )
                    )
                )
            ),
            'edit-meal-vendor-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-meal-vendor-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-meal-vendor-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-meal-vendor-rate'
                            )
                        )
                    )
                )
            ),
            'edit-water-bottle-vendor-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-water-bottle-vendor-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-water-bottle-vendor-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-water-bottle-vendor-rate'
                            )
                        )
                    )
                )
            ),
            'delete-taxivaxi-operator-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/delete-operator-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'delete-operator-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'delete-operator-rate'
                            )
                        )
                    )
                )
            ),
            'delete-meal-vendor-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/delete-meal-vendor-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'delete-meal-vendor-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'delete-meal-vendor-rate'
                            )
                        )
                    )
                )
            ),
            'delete-taxivaxi-meal-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/meal-booking/delete',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'delete-meal-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'delete-meal-booking'
                            )
                        )
                    )
                )
            ),
            'add-company-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-company-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-company-rate'
                    )
                )
            ),
            'add-company-meal-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-meal-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-rate'
                    )
                )
            ),
            'edit-company-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-company-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-company-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-company-rate'
                            )
                        )
                    )
                )
            ),
            'edit-company-meal-rate' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/edit-meal-rate[/][:rate_id][/]',
                    'constraints' => array(
                        'rate_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'edit-meal-rate',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'delete-company-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/delete-company-rate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'delete-company-rate'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'delete-company-rate'
                            )
                        )
                    )
                )
            ),
            'delete-company-meal-rate' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/delete-meal-rate[/][:rate_id][/]',
                    'constraints' => array(
                        'rate_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'delete-meal-rate',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'download-operators-detail' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/operators/detail',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-operators-detail'
                    )
                )
            ),
            'download-operator-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/operator/rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-operator-rates'
                    )
                )
            ),
            'download-company-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/company/rates',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-company-rates'
                    )
                )
            ),
            'view-operator-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-operator-invoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-operator-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-operator-invoice'
                            )
                        )
                    )
                )
            ),
            'edit-operator-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-invoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-operator-invoice'
                            )
                        )
                    )
                )
            ),
            'view-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-company'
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
                                'action' => 'view-company'
                            )
                        )
                    )
                )
            ),
            'edit-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-company'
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
                                'action' => 'edit-company'
                            )
                        )
                    )
                )
            ),
            'taxi-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-booking-search-result'
                    )
                )
            ),
            'bus-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/bus-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bus-booking-search-result'
                    )
                )
            ),
            'train-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/train-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-booking-search-result'
                    )
                )
            ),
            'hotel-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-booking-search-result'
                    )
                )
            ),
            'flight-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flight-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'flight-booking-search-result'
                    )
                )
            ),
            'download-taxi-booking-search' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/taxi-booking/search',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-taxi-booking-search'
                    )
                )
            ),
            'download-bus-booking-search' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/bus-booking/search',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-bus-booking-search'
                    )
                )
            ),
            'taxivaxi-add-taxi-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-taxi-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-taxi-booking'
                    )
                )
            ),
            'taxivaxi-generate-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/generate-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'generate-bill'
                    )
                ),
                'may_terminate' => true
            ),
            'businesstaxivaxi-hotel-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9\-]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-meal-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/meal-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'meal-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-water-bottle-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-bottle-bookings[/:status]',
                    'constraints' => array(
                        'status' => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'water-bottle-bookings',
                        'status'     => 'all',
                    ),
                ),
            ),
            'view-hotel-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewHotelBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-hotel-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-water-bottle-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewWaterBottleBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-water-bottle-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-hotel-vendor-billing' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel/edit-vendor-biilling',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel-vendor-billing'
                    )
                )
            ),
            'initiate-hotel-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'initiate-hotel-payment-request'
                    )
                )
            ),
            'process-hotel-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-hotel-payment-request'
                    )
                )
            ),
            'view-meal-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewMealBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-meal-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accept-businesstaxivaxi-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxihotelbooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'accept-meal-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaximealbooking/accept[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'accept-meal-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'reject-businesstaxivaxi-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxihotelbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reject-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxihotelbooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'assign-businesstaxivaxi-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/assign/hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-hotel-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-hotel-booking'
                            )
                        )
                    )
                )
            ),
            'post-businesstaxivaxi-hotel-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAssignHotelBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-hotel-assign'
                    )
                )
            ),
            'assign-businesstaxivaxi-meal-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/assign/meal-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-meal-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'assign-meal-booking'
                            )
                        )
                    )
                )
            ),
            'post-businesstaxivaxi-meal-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAssignMealBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-meal-assign'
                    )
                )
            ),
            'hotel-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'comment-hotel-invoice-taxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/commentHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'comment-hotel-invoice'
                    )
                )
            ),
            'download-taxivaxi-businvoice-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/bus-invoice/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-bus-invoice-report'
                    )
                )
            ),
            'download-taxivaxi-traininvoice-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/train-invoice/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-train-invoice-report'
                    )
                )
            ),
            'taxivaxi-operator-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/operator-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'operator-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'comment-operator-invoice-taxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/commentOperatorInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'comment-operator-invoice'
                    )
                )
            ),
            'taxivaxi-clear-operator-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/clearOperatorInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'clear-operator-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'clear-operator-invoice'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-operator-bills' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/operator-bills[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'operator-bills',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-create-operator-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/createOperatorBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'create-operator-bill'
                    )
                )
            ),
            'taxivaxi-post-create-operator-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postCreateOperatorBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-create-operator-bill'
                    )
                )
            ),
            'taxivaxi-view-operator-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-operator-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-operator-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-operator-bill'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-operator-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-operator-bill'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-post-edit-operator-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postEditOperatorBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-edit-operator-bill'
                    )
                )
            ),
            'taxivaxi-edit-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bill'
                    )
                )
            ),
            'taxivaxi-download-operator-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-operator-bookings'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:operator_id]',
                            'constraints' => array(
                                'operator_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'download-operator-bookings'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-download-bill-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-bill-report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-bill-report'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]/[:bill_type]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'download-bill-report'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-download-bill-pdf' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-bill-pdf',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-bill-pdf'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id][/][:bill_type][/]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'download-bill-pdf'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-hotel-request-bucket-approval' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/request-bucket-approval',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'request-bucket-approval'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'request-bucket-approval'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-flight-request-higher-price' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/request-higher-price[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'request-higher-price',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-add-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-booking'
                    )
                )
            ),
            'taxivaxi-add-hotel-internal-comment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-hotel-comment-internal',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-comment-internal'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'add-hotel-comment-internal'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-add-hotel-external-comment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-hotel-comment-external',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-comment-external'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'add-hotel-comment-external'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-add-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-flight-booking'
                    )
                )
            ),
            'taxivaxi-add-train-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-train-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-train-booking'
                    )
                )
            ),
            'taxivaxi-add-bus-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bus-booking'
                    )
                )
            ),
            'accept-businesstaxivaxi-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxiflightbooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-flight-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-flight-booking'
                            )
                        )
                    )
                )
            ),
            'reject-businesstaxivaxi-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxiflightbooking/reject',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-flight-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'reject-flight-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxiflightbooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-flight-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-flight-booking'
                            )
                        )
                    )
                )
            ),
            'assign-businesstaxivaxi-flight-booking' => array(
                'type' => 'segment',
                'may_terminate' => true,
                'options' => array(
                    'route' => '/taxivaxi/assign-flight-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'assign-flight-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'post-businesstaxivaxi-flight-assign' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAssignFlightBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-flight-assign'
                    )
                )
            ),
            'businesstaxivaxi-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'flight-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-flight-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewFlightBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-flight-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-flight-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/flight-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'flight-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-flight-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/viewFlightBill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-flight-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-flight-bill'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-send-sms' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/send-sms',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-sms'
                    )
                )
            ),
            'accounts-outflow-taxis-noaction' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/noaction',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-noaction'
                    )
                )
            ),
            'accounts-outflow-taxis-noactionadvance' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/noactionadvance',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-noactionadvance'
                    )
                )
            ),
            'accounts-outflow-taxis-unverified' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/unverified',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-unverified'
                    )
                )
            ),
            'accounts-outflow-taxis-verified' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/verified',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-verified'
                    )
                )
            ),
            'accounts-outflow-taxis-partial' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/partial',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-partial'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:partial_type]',
                            'defaults' => array(
                                'action' => 'accounts-outflow-taxis-partial'
                            )
                        )
                    )
                )
            ),

            'taxivaxi-mice-workspace' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mice-trip-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Mice',
                        'action' => 'workspace'
                    )
                )
            ),
            'taxivaxi-mice-projects' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mice/projects',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Mice',
                        'action' => 'projects'
                    )
                )
            ),
            'taxivaxi-mice-create' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mice/projects/create',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Mice',
                        'action' => 'create'
                    )
                )
            ),
            'taxivaxi-mice-masters' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mice/masters',
                    'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'masters')
                )
            ),
            'taxivaxi-mice-view' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array(
                    'route' => '/taxivaxi/mice/projects/:id',
                    'constraints' => array('id' => '[0-9]+'),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Mice',
                        'action' => 'view'
                    )
                )
            ),
            'taxivaxi-mice-edit' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array('route' => '/taxivaxi/mice/projects/:id/edit', 'constraints' => array('id' => '[0-9]+'), 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'edit'))
            ),
            'taxivaxi-mice-add-service' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array('route' => '/taxivaxi/mice/projects/:id/services/add', 'constraints' => array('id' => '[0-9]+'), 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'add-service'))
            ),
            'taxivaxi-mice-delete' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array('route' => '/taxivaxi/mice/projects/:id/archive', 'constraints' => array('id' => '[0-9]+'), 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'delete'))
            ),
            'taxivaxi-mice-packages' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array('route' => '/taxivaxi/mice/packages', 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'packages'))
            ),
            'taxivaxi-mice-packages-create' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array('route' => '/taxivaxi/mice/packages/create', 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'create-package'))
            ),
            'taxivaxi-mice-packages-edit' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array('route' => '/taxivaxi/mice/packages/:id/edit', 'constraints' => array('id' => '[0-9]+'), 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'edit-package'))
            ),
            'taxivaxi-mice-packages-delete' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array('route' => '/taxivaxi/mice/packages/:id/delete', 'constraints' => array('id' => '[0-9]+'), 'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Mice', 'action' => 'delete-package'))
            ),
            'taxivaxi-bulk-create-assign-taxi-booking' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/bulk-create-assign-taxi-booking',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'bulk-create-assign-taxi-booking'
                        )
                    )
                ),



            'accounts-outflow-taxis-complete' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/complete',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accounts-outflow-taxis-complete'
                    )
                )
            ),
            'initiate-taxi-advance-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxi/advance/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'initiate-taxi-advance-payment-request'
                    )
                )
            ),
            'process-taxi-advance-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxi/advance/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-taxi-advance-payment-request'
                    )
                )
            ),
            'taxis-advance-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/admintaxivaxi/taxis/advance/details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxis-advance-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'taxis-advance-details'
                            )
                        )
                    )
                )
            ),
            'verify-taxi-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/admintaxivaxi/taxis/verify/payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'verify-taxi-payment'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'verify-taxi-payment'
                            )
                        )
                    )
                )
            ),
            'updatebillno-taxi-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/admintaxivaxi/taxis/updateBillNo/payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'updatebillno-taxi-payment'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'updatebillno-taxi-payment'
                            )
                        )
                    )
                )
            ),
            'initiate-taxi-partial-complete-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxi/partialComplete/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'initiate-taxi-partial-complete-payment-request'
                    )
                )
            ),
            'process-taxi-partial-complete-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxi/partialComplete/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-taxi-partial-complete-payment-request'
                    )
                )
            ),
            'taxis-partial-complete-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/admintaxivaxi/taxis/partialComplete/details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxis-partial-complete-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:operator_id]/[:bill_number]',
                            'defaults' => array(
                                'action' => 'taxis-partial-complete-details'
                            )
                        )
                    )
                )
            ),
            'download-taxi-payment-detail' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/download/taxi/payment/detail',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-taxi-payment-detail'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:type]',
                            'defaults' => array(
                                'action' => 'download-taxi-payment-detail'
                            )
                        )
                    )
                )
            ),
            'hotel-payments' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-payments[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-payments',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'hotel-seller-vouchers' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-seller-vouchers[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-seller-vouchers',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'bus-loginids' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bus/loginIds',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bus-loginids'
                    )
                )
            ),
            'train-loginids' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/train/loginIds',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-loginids'
                    )
                )
            ),
            'train-loginids-unavailable' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/train/loginIds/unavailable',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-loginids-unavailable'
                    )
                )
            ),
            'taxivaxi-add-meal-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-meal-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-booking'
                    )
                )
            ),
            'taxivaxi-post-add-meal-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAddMealBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-meal-booking'
                    )
                )
            ),
            'add-billing-entity' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-billing-entity',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-billing-entity'
                    )
                )
            ),
            'edit-billing-entity' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-billing-entity',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-billing-entity'
                    )
                )
            ),
            'add-operator-account' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-account',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-account'
                    )
                )
            ),
            'edit-operator-account' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-account',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-account'
                    )
                )
            ),
            'taxivaxi-download-custom-bill-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-custom-bill-report/',
                    'defaults' => array(
                        'action' => 'download-custom-bill-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-reports' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/reports',
                    'defaults' => array(
                        'action' => 'reports',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-operator-bill-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-operator-bill-report/',
                    'defaults' => array(
                        'action' => 'download-operator-bill-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-hotel-vendor-invoice-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-hotel-vendor-invoice-report/',
                    'defaults' => array(
                        'action' => 'download-hotel-vendor-invoice-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-bus-vendor-invoice-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-bus-vendor-invoice-report/',
                    'defaults' => array(
                        'action' => 'download-bus-vendor-invoice-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-train-vendor-invoice-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-train-vendor-invoice-report/',
                    'defaults' => array(
                        'action' => 'download-train-vendor-invoice-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-flight-invoice-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-flight-invoice-report/',
                    'defaults' => array(
                        'action' => 'download-flight-invoice-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'download-taxivaxi-water-bottle-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download/water-bottle/report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-water-bottle-report'
                    )
                )
            ),
            'download-taxivaxi-meal-booking-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download/meal-booking/report[/][:vendor_id][/]',
                    'constraints' => array(
                        'vendor_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-meal-report'
                    )
                )
            ),
            'water-bottle-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/water-bottle-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'water-bottle-vendors'
                    )
                )
            ),
            'initiate-water-bottle-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-bottle/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'initiate-water-bottle-payment-request'
                    )
                )
            ),
            'process-water-bottle-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-bottle/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-water-bottle-payment-request'
                    )
                )
            ),
            'edit-meal-booking' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/edit-meal-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'edit-meal-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'meal-payment-requests' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/meal/payment-requests[/][:vendor_booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'meal-payment-requests'
                    )
                )
            ),
            'initiate-meal-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/meal/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'initiate-meal-payment-request'
                    )
                )
            ),
            'process-meal-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/meal/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-meal-payment-request'
                    )
                )
            ),
            'taxivaxi-add-meal-vendor-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-meal-vendor-payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-vendor-payment'
                    )
                )
            ),
            'send-hotel-checkout-mail' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/send-hotel-checkout-mail',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-hotel-checkout-mail'
                    )
                )
            ),
            'send-hotel-payment-confirmation-mail' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/send-hotel-payment-confirmation-mail',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-hotel-payment-confirmation-mail'
                    )
                )
            ),
            'add-travel-request-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-travel-request-code',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-travel-request-code'
                    )
                )
            ),
            'businesstaxivaxi-travel-request-codes' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/travel-request-codes[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'travel-request-codes',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-travel-request-code-taxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/viewTravelRequestCode[/][:tr_id][/]',
                    'constraints' => array(
                        'tr_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-travel-request-code',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-travel-request-code' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/edit-travel-request-code[/][:code_id][/]',
                    'constraints' => array(
                        'code_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'edit-travel-request-code',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'process-voucher-advance-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/voucher/advance/payment/process',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-voucher-advance-payment-request'
                    )
                )
            ),
            'accounts-outflow-taxis-showallvouchers' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/show-all-vouchers[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'show-all-vouchers',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accounts-outflow-taxis-show-vouchers-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/show-vouchers-details[/][:id][/]',
                    'constraints' => array(
                        'id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'show-vouchers-details',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accounts-outflow-taxis-makevoucherpayment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/make-voucher-payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'make-voucher-payment'
                    )
                )
            ),

            'voucher-advance-payment-change-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/voucher-advance-payment-change-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'voucher-advance-payment-change-status'
                    )
                )
            ),

            'voucher-advance-payment-download-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/voucher-advance-payment-download-report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'voucher-advance-payment-download-report'
                    )
                )
            ),

            'view-all-groups' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-groups',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-groups'
                    )
                )
            ),
            'view-all-subgroups' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-subgroups',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-subgroups'
                    )
                )
            ),
            'view-all-spocs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-spocs',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-spocs'
                    )
                )
            ),
            'add-new-group-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-group-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-group-details'
                    )
                )
            ),
            'add-new-subgroup-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-subgroup-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-subgroup-details'
                    )
                )
            ),
            'add-new-spoc-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-spoc-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-spoc-details'
                    )
                )
            ),
            'edit-group-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-group-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-group-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:group_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-group-details'
                            )
                        )
                    )
                )
            ),
            'edit-subgroup-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-subgroup-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-subgroup-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:subgroup_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-subgroup-details'
                            )
                        )
                    )
                )
            ),
            'edit-spocs-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-spocs-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-spocs-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:spoc_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-spocs-details'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-bus-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/bus-booking-download-report[/][:bus_booking_type][/]',
                    'constraints' => array(
                        'bus_booking_type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-bus-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-train-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/train-booking-download-report[/][:train_booking_type][/]',
                    'constraints' => array(
                        'train_booking_type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-train-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-edit-train-passenger-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-train-passenger-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-train-passenger-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-train-passenger-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-taxi-passenger-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-taxi-passenger-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-taxi-passenger-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-taxi-passenger-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-hotel-passenger-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-hotel-passenger-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel-passenger-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-hotel-passenger-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-bus-passenger-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bus-passenger-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bus-passenger-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-bus-passenger-booking'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-edit-flight-passenger-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-flight-passenger-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-flight-passenger-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-flight-passenger-booking'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-hotel-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/hotel-booking-download-report[/][:hotel_booking_type][/]',
                    'constraints' => array(
                        'hotel_booking_type' => '[0-9\-]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-hotel-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-flight-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/flight-booking-download-report[/][:flight_booking_type][/]',
                    'constraints' => array(
                        'flight_booking_type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-flight-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-meal-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/meal-booking-download-report[/][:meal_booking_type][/]',
                    'constraints' => array(
                        'meal_booking_type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-meal-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-water-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/water-booking-download-report[/][:water_booking_type][/]',
                    'constraints' => array(
                        'water_booking_type' => '[a-z-A-Z]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-water-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-taxi-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxi-booking-download-report[/][:taxi_booking_type][/]',
                    'constraints' => array(
                        'taxi_booking_type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'businesstaxivaxi-taxi-booking-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-add-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bill'
                    )
                )
            ),
            'add-taxi-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-taxi-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-taxi-booking-status'
                    )
                )
            ),
            'show-client-payment-voucher' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businesstaxivaxi/client-payment-voucher',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'show-client-payment-voucher',
                    ),
                ),
            ),
            'save-multiple-bill-payments' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businesstaxivaxi/save-multiple-bill-payments',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'save-multiple-bill-payments',
                    ),
                ),
            ),
            'show-client-payment-voucher-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businesstaxivaxi/show-client-payment-voucher-details[/][:id][/]',
                    'constraints' => array(
                        'id' => '[0-9]*'
                    ),
                    
                    'defaults' => array(
                        'action'        => 'show-client-payment-voucher-details',
                        'controller'    => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    ),
                ),
            ),
            'taxivaxi-download-taxi-vendor-invoice-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businesstaxivaxi/download-taxi-vendor-invoice-report/',
                    'defaults' => array(
                        'action'        => 'download-taxi-vendor-invoice-report',
                        'controller'    => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    ),
                ),
            ),
            'taxivaxi-ticket-download' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businesstaxivaxi/tickets',
                    'defaults' => array(
                        'action'        => 'download-ticket-by-service-type',
                        'controller'    => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    ),
                ),
            ),
            'view-all-operation-management' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-operation-management',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-operation-management'
                    )
                )
            ),
            'add-edit-new-operation-management' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-edit-new-operation-management',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-edit-new-operation-management'
                    )
                )
            ),
            'view-all-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-employee',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-employee'
                    )
                )
            ),
            'view-all-taxivaxi_agents' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-taxivaxi_agents',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-taxivaxi-agents'
                    )
                )
            ),
            'add-new-employee-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-employee-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-employee-details'
                    )
                )
            ),
            'add-new-taxivaxi-agents-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-taxivaxi-agents-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-taxivaxi-agents-details'
                    )
                )
            ),
			'edit-employee-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-employee-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-employee-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:employee_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-employee-details'
                            )
                        )
                    )
                )
            ),
            'edit-taxivaxi-agents-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-taxivaxi-agents-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-taxivaxi-agents-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:taxivaxi_agents_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-taxivaxi-agents-details'
                            )
                        )
                    )
                )
            ),
            'add-taxi-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-taxi-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-taxi-booking-assign-to'
                    )
                )
            ),
            'add-hotel-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-hotel-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-booking-status'
                    )
                )
            ),
            'add-hotel-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-hotel-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-booking-assign-to'
                    )
                )
            ),
            'add-bus-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-bus-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bus-booking-status'
                    )
                )
            ),
            'add-bus-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-bus-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bus-booking-assign-to'
                    )
                )
            ),
            'add-train-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-train-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-train-booking-status'
                    )
                )
            ),
            'change-train-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-train-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-train-booking-status'
                    )
                )
            ),
            'add-train-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-train-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-train-booking-assign-to'
                    )
                )
            ),
            'add-flight-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-flight-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-flight-booking-status'
                    )
                )
            ),
            'add-flight-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-flight-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-flight-booking-assign-to'
                    )
                )
            ),
            'add-meal-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-meal-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-booking-status'
                    )
                )
            ),
            'add-meal-booking-assign-to' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-meal-booking-assign-to',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-meal-booking-assign-to'
                    )
                )
            ),
            'add-city' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-city',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-city'
                    )
                )
            ),
            'businesstaxivaxi-frro-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/frro-bookings[/][:type][/]',
                    'defaults' => array(
                        'action' => 'frro-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accept-businesstaxivaxi-frro-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxifrrobooking/accept',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-frro-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'accept-frro-booking'
                            )
                        )
                    )
                )
            ),
            'rejectreason-businesstaxivaxi-frro-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxifrrobooking/rejectreason',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rejectreason-frro-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rejectreason-frro-booking'
                            )
                        )
                    )
                )
            ),
            'add-frro-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-frro-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-frro-booking-status'
                    )
                )
            ),
            'view-frro-booking' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewFrroBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-frro-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'change-frro-booking-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-frro-booking-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-frro-booking-document'
                    )
                )
            ),
            'change-frro-booking-document-letter' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-frro-booking-document-letter',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-frro-booking-document-letter'
                    )
                )
            ),
            'add-frro-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-frro-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-frro-booking'
                    )
                )
            ),
            'add-frro-booking-pending-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-frro-booking-pending-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-frro-booking-pending-document'
                    )
                )
            ),
            'change-frro-booking-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-frro-booking-issue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-frro-booking-issue'
                    )
                )
            ),
            
            'add-frro-booking-request-letter' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-frro-booking-request-letter',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-frro-booking-request-letter'
                    )
                )
            ),
            'change-frro-booking-office-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-frro-booking-office-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-frro-booking-office-status'
                    )
                )
            ),
            'view-employee-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/view-employee-details[/][:employee_id][/]',
                    'constraints' => array(
                        'employee_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-employee-details',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-frro-booking' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/edit-frro-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'edit-frro-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'search-regex' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/search-regex',
                    'defaults' => array(
                        'action' => 'search-regex',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'bill-type-for-tds' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bill-type-for-tds',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bill-type-for-tds'
                    )
                )
            ),
            'bill-service-types' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bill-service-types',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bill-service-types'
                    )
                )
            ),
            'client-po-numbers' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/client-po-numbers',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'client-po-numbers'
                    )
                )
            ),
            'taxivaxi-billing-entities' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxivaxi-billing-entities',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-billing-entities'
                    )
                )
            ),
            'taxivaxi-bank-accounts' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxivaxi-bank-accounts',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-bank-accounts'
                    )
                )
            ),
            'add-client-po-numbers' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-client-po-numbers',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-client-po-numbers'
                    )
                )
            ),
            'edit-client-po-numbers' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/edit-client-po-numbers',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-client-po-numbers'
                    )
                )
            ),
            'edit-escalation-matrix' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/edit-escalation-matrix',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-escalation-matrix'
                    )
                )
            ),
            'add-escalation-matrix' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-escalation-matrix',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-escalation-matrix'
                    )
                )
            ),
            'update-operator-pan' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-operator-pan',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-pan'
                    )
                )
            ),
            'update-operator-agreement' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-operator-agreement',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-agreement'
                    )
                )
            ),
            'update-operator-msme' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-operator-msme',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-msme'
                    )
                )
            ),
            'update-operator-tds' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-operator-tds',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-tds'
                    )
                )
            ),
             'update-operator-gst' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-operator-gst',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-gst'
                    )
                )
            ),
            'add-operator-entities' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-entities',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-entities'
                    )
                )
            ),
            'edit-operator-entities' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-entities',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-entities'
                    )
                )
            ),
            'add-operator-garage' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-garage',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-garage'
                    )
                )
            ),
            'edit-operator-garage' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-garage',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-garage'
                    )
                )
            ),
            'add-operator-city' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-city',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-city'
                    )
                )
            ),
            'edit-operator-city' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-city',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-city'
                    )
                )
            ),
            'add-operator-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-issue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-issue'
                    )
                )
            ),
            'edit-operator-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-issue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-issue'
                    )
                )
            ),
            'operator-issue-types' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/operator-issue-types',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'operator-issue-types'
                    )
                )
            ),
            'accept-voucher-op-level1' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/accept-voucher-op-level1',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-voucher-op-level1'
                    )
                )
            ),
            'accept-voucher-op-level2' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/accept-voucher-op-level2',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'accept-voucher-op-level2'
                    )
                )
            ),
            'reject-voucher-op-level2' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/reject-voucher-op-level2',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reject-voucher-op-level2'
                    )
                )
            ),
            'update-voucher-adjestment-amount' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-voucher-adjestment-amount',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-voucher-adjestment-amount'
                    )
                )
            ),
            'operator-leads' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/operator-leads',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'operator-leads'
                    )
                )
            ),
            'view-operator-lead-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-operator-lead-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-operator-lead-details'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:lead_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-operator-lead-details'
                            )
                        )
                    )
                )
            ),
            'add-operator-lead-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-lead-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-lead-document'
                    )
                )
            ),
            'update-lead-doc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-lead-doc',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-lead-doc'
                    )
                )
            ),
            'edit-operator-lead-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-lead-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-lead-details'
                    )
                )
            ),
            'update-vendor-bill-adjustment-amount' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-vendor-bill-adjustment-amount',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-vendor-bill-adjustment-amount'
                    )
                )
            ),
            'taxivaxi-operator-self-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/operator-self-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'operator-self-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'view-operator-self-invoice' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/view-operator-self-invoice[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-operator-self-invoice',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'download-operator-self-invoice-reports' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-self-invoice-reports[/][:bill_type][/]',
                    'constraints' => array(
                        'bill_type' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'download-operator-self-invoice-reports',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'update-operator-self-invoices' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-operator-self-invoices',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-self-invoices'
                    )
                )
            ),
            'taxivaxi-operator-self-invoices-bill' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/operator-self-invoices-bill[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'operator-self-invoices-bill',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-view-operator-self-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-operator-self-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-operator-self-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[a-zA-Z0-9]*'
                            ),
                            'defaults' => array(
                                'action' => 'view-operator-self-bill'
                            )
                        )
                    )
                )
            ),
            'operator-self-invoices-bill-pay' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/operator-self-invoices-bill-pay',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'operator-self-invoices-bill-pay'
                    )
                )
            ),
            'edit-hotel-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-hotel-payment-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel-payment-request'
                    )
                )
            ),
            'update-hotel-payment-voucher-slip' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-hotel-payment-voucher-slip',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-hotel-payment-voucher-slip'
                    )
                )
            ),
            'split-flight-booking-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/split-flight-booking-employee',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'split-flight-booking-employee'
                    )
                )
            ),
            'cancel-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/cancel-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cancel-flight-booking'
                    )
                )
            ),
            'update-flight-booking-vendor-ticket' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-flight-booking-vendor-ticket',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-flight-booking-vendor-ticket'
                    )
                )
            ),
            'add-booking-advance-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-booking-advance-payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-booking-advance-payment'
                    )
                )
            ),
            'check-gst' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/check-gst',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'check-gst'
            		)
            	)
            ),
            'pending-payments' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/pending-payments[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'pending-payments',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'hotel-gst-payments' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-gst-payments[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-gst-payments',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'hotel-gst-payments-current' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/hotel-gst-payments-current[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-gst-payments-current',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'verify-multiple-invoice' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/verify-multiple-invoice',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'verify-multiple-invoice'
            		)
            	)
            ),
            'reject-multiple-payment-requests' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/reject-multiple-payment-requests',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'reject-multiple-payment-requests'
            		)
            	)
            ),
            'add-gst-details-in-invoice' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/taxivaxi/add-gst-details-in-invoice',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'add-gst-details-in-invoice'
            		)
            	)
            ),
            'update-gst-payment-voucher-slip' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-gst-payment-voucher-slip',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-gst-payment-voucher-slip'
                    )
                )
            ),
            'verify-hotel-gst-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/verify-hotel-gst-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'verify-hotel-gst-details'
                    )
                )
            ),
            'hotel-gst-input-received' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-gst-input-received',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-gst-input-received'
                    )
                )
            ),
            'taxivaxi-generate-tentative-bill' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/generate-tentative-bill[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'generate-tentative-bill',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-tentative-bills' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/tentative-bills[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'tentative-bills',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-undo-tentative-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/undo-tentative-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'undo-tentative-bill'
                    )
                )
            ),
            'taxivaxi-download-bill-report-tentative' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-bill-report-tentative',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-bill-report-tentative'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]/[:bill_type]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'download-bill-report-tentative'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-rebilled-bill-report-tentative' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/rebilled-bill-report-tentative',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'rebilled-bill-report-tentative'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]/[:bill_type]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'rebilled-bill-report-tentative'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-create-final-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/create-final-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'create-final-bill'
                    )
                )
            ),
            'tour-vendors' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/tour-vendors',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'tour-vendors'
                    )
                )
            ),
            'add-tour-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-tour-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-tour-vendor'
                    )
                )
            ),
            'delete-tour-vendor' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/delete-tour-vendor[/][:vendor_id][/]',
                    'constraints' => array(
                        'vendor_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'delete-tour-vendor',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-tour-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-tour-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-tour-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'vendor_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-tour-vendor'
                            )
                        )
                    )
                )
            ),
            'view-tour-vendor' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-tour-vendor',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-tour-vendor'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:vendor_id]',
                            'constraints' => array(
                                'vendor_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-tour-vendor'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-add-airline' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-airline',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-airline'
                    )
                )
            ),
            'taxivaxi-airlines' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/airlines',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'airlines'
                    )
                )
            ),
            'taxivaxi-edit-airline' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-airline',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-airline'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:airline_id]',
                            'constraints' => array(
                                'airline_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-airline'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-delete-airline' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/delete-airline',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-airline'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:airline_id]',
                            'constraints' => array(
                                'airline_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'delete-airline'
                            )
                        )
                    )
                )
            ),
            'split-train-booking-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/split-train-booking-employee',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'split-train-booking-employee'
                    )
                )
            ),
            'create-water-bottle-bulk-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/create-water-bottle-bulk-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'create-water-bottle-bulk-booking'
                    )
                )
            ),
            'businesstaxivaxi-total-booking-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/totalBookingDetails',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-total-booking-details'
                    )
                )
            ),
            'taxivaxi-admin-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/adminBookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-admin-bookings'
                    )
                )
            ),
            'taxivaxi-add-visa-misc-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-visa-misc-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-visa-misc-booking'
                    )
                )
            ),
            'businesstaxivaxi-visa-misc-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/visa-misc-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'visa-misc-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-visa-booking-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-visa-misc-report[/][:booking_type][/]',
                    'constraints' => array(
                        'booking_type' => '[0-9\-]*'
                    ),

                    'defaults' => array(
                        'action' => 'download-visa-misc-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'add-operator-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-operator-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-operator-document'
                    )
                )
            ),
            'add-company-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-company-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-company-document'
                    )
                )
            ),
            'taxivaxi-approve-for_billing' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-approve-for-billling',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-approve-for-billling'
                    )
                )
            ),
            'show-unbilled_bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/show-unbilled-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'show-unbilled-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-client-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/client-mis',
                    'defaults' => array(
                        'action' => 'client-mis',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-taxi-booking-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-taxi-client-booking-report/',
                    'defaults' => array(
                        'action' => 'download-taxi-client-booking-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-hotel-booking-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-hotel-client-booking-report/',
                    'defaults' => array(
                        'action' => 'download-hotel-client-booking-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'download-hotel-gst-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-hotel-gst-details',
                    'defaults' => array(
                        'action' => 'download-hotel-gst-details',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'search-hotel-gst-detail' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/search-hotel-gst-detail',
                    'defaults' => array(
                        'action' => 'search-hotel-gst-detail',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-flight-booking-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-flight-client-booking-report/',
                    'defaults' => array(
                        'action' => 'download-flight-client-booking-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-bus-booking-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-bus-client-booking-report/',
                    'defaults' => array(
                        'action' => 'download-bus-client-booking-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-download-train-booking-mis' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-train-client-booking-report/',
                    'defaults' => array(
                        'action' => 'download-train-client-booking-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-proforma-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/proforma-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'proforma-invoices',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-undo-proforma-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/undo-proforma-invoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'undo-proforma-invoice'
                    )
                )
            ),
            'taxivaxi-view-proforma-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-proforma-invoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-proforma-invoice'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:pi_id]',
                            'constraints' => array(
                                'pi_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-proforma-invoice'
                            )
                        )
                    )
                )
            ),
            'download-offline-bills' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-offline-bills',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-offline-bills'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'download-offline-bills'
                            )
                        )
                    )
                )
            ),
            'taxivaxi-view-tentative-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-tentative-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-tentative-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-tentative-bill'
                            )
                        )
                    )
                )
            ),
            'delete-water-bottle-vendor' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/delete-water-bottle-vendor[/][:vendor_id][/]',
                    'constraints' => array(
                        'vendor_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'delete-water-bottle-vendor',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-add-new-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-new-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-new-bill'
                    )
                )
            ),
            'businesstaxivaxi-create-new-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/create-new-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'create-new-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'create-new-bill'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-edit-client-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-client-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-client-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-client-bill'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-view-client-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-client-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-client-bill'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'view-client-bill'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-add-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-payment'
                    )
                )
            ),
            'businesstaxivaxi-add-bill-offline-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-bill-offline-payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-bill-offline-payment'
                    )
                )
            ),
            //Visa
            'businesstaxivaxi-visa-vendor-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/visa-vendor-details[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'visa-vendor-details',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-document-vendor-visa-download' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/document-vendor-visa-download[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'document-vendor-visa-download',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            
            
            'taxivaxi-add-visa-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-visa-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-visa-booking'
                    )
                )
            ),
            'taxivaxi-add-vendor-visa' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-vendor-visa',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-vendor-visa'
                    )
                )
            ),
            'taxivaxi-visa-document-checklist' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/visa-document-checklist',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'visa-document-checklist'
                    )
                )
            ),
            'businesstaxivaxi-add-visa-booking-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-visa-booking-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-visa-booking-status'
                    )
                )
            ),
            'businesstaxivaxi-add-visa-booking-paymentDate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-visa-booking-paymentDate',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-visa-booking-paymentDate'
                    )
                )
            ),
            'businesstaxivaxi-view-visa-booking' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewVisaBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-visa-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-booking-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-booking-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-booking-document'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-booking-sub-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-booking-sub-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-booking-sub-document'
                    )
                )
            ),
            'businesstaxivaxi-add-visa-booking-pending-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/add-visa-booking-pending-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-visa-booking-pending-document'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-booking-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-booking-issue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-booking-issue'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-sub-booking-issue' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-sub-booking-issue',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-sub-booking-issue'
                    )
                )
            ),
            'businesstaxivaxi-download-visa-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-visa-document',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-visa-document'
                    )
                )
            ),
            'businesstaxivaxi-visa-download-document-checklists' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/visa-download-document-checklists',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'visa-download-document-checklists'
                    )
                )
            ),
            'businesstaxivaxi-visa-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/visa-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'visa-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-visa-bookings-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-visa-report[/][:booking_type][/]',
                    'constraints' => array(
                        'booking_type' => '[0-9\-]*'
                    ),

                    'defaults' => array(
                        'action' => 'download-visa-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-vendor-visa-bookings-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-vendor-visa-report[/][:booking_type][/]',
                    'constraints' => array(
                        'booking_type' => '[0-9\-]*'
                    ),

                    'defaults' => array(
                        'action' => 'download-vendor-visa-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-visa-sample-download-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/visa-sample-download-report',
                    'defaults' => array(
                        'action' => 'visa-sample-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-excelreports' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/excelreports',
                    'defaults' => array(
                        'action' => 'excelreports',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-agent' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-agent',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-agent'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-invoice-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-invoice-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-invoice-status'
                    )
                )
            ),
            'businesstaxivaxi-change-visa-payment-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/change-visa-payment-status',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'change-visa-payment-status'
                    )
                )
            ),
            'businesstaxivaxi-visa-document-received' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/visa-document-received',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'visa-document-received'
                    )
                )
            ),
            'businesstaxivaxi-visa-document-released' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/visa-document-released',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'visa-document-released'
                    )
                )
            ),
            'taxivaxi-edit-visa-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-visa-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-visa-booking'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-visa-booking'
                            )
                        )
                    )
                )
            ),
            'hotel-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-analytics'
                    )
                )
            ),
            'hotel-download-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/hotel-download-report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-download-report'
                    )
                )
            ),
            'edit-bills' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bills',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bills'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-bills'
                            )
                        )
                    )
                )
            ),
            
            'get-vendor-bill-details' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/getVendorBillDetails[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'get-vendor-bill-details',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'vendor-bill-validation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/vendor_bill_validation',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'vendor-bill-validation'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'vendor-bill-validation'
                            )
                        )
                    )
                )
            ),
            'send-vendor-invoice-correction-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/send_vendor_invoice_correction_email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'send-vendor-invoice-correction-email'
                    )
                )
            ),
            'download-operator-bill-reports' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-bill-reports[/][:bill_type][/]',
                    'constraints' => array(
                        'bill_type' => '[1-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'download-operator-bill-reports',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-operator-invoices' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-operator-invoices',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-operator-invoices'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'edit-operator-invoices'
                            )
                        )
                    )
                )
            ),
            'businesstaxivaxi-advance-payment-vouchers' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/advance-payment-vouchers[/][:booking_payment_status][/]',
                    'constraints' => array(
                        'booking_payment_status' => '[0-9\-]*'
                    ),
                    'defaults' => array(
                        'action' => 'advance-payment-vouchers',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
           'taxis-all-vouchers' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/taxis/show-all-booking-vouchers[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'show-all-booking-vouchers',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'get-all-booking-advance-payment' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/taxivaxi/getAllBookingAdvancePayment',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'get-all-booking-advance-payment'
            		)
            	)
            ),
            'upload-booking-advance-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/upload_booking_advance_payment',
                    'defaults' => array(
                        'action' => 'upload-booking-advance-payment',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'                        
                    )
                )
            ),
            'process-voucher-advance-payment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/voucher/advance/payment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'process-voucher-advance-payment'
                    )
                )
            ),
            'verified-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/verified-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'verified-bill',
                    ),
                ),
            ),
            'billing-sheet-reminder' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/billing-sheet-reminder',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'billing-sheet-reminder',
                    ),
                ),
            ),
            'payment-generate-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/payment-generate-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'payment-generate-bill',
                    ),
                ),
            ),
            'taxivaxi-flight-bookings-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/flight-bookings-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'taxivaxi-flight-bookings-request',
                    ),
                ),
            ),
            'make-airport-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/makeAirportRequest',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'make-airport-request',
                    ),
                ),
            ),
            'upload-bus-booking-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-bus-booking-email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-bus-booking-email',
                    ),
                ),
            ),
            'upload-train-booking-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-train-booking-email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-train-booking-email',
                    ),
                ),
            ),
            'upload-hotel-booking-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-hotel-booking-email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-hotel-booking-email',
                    ),
                ),
            ),
            'upload-taxi-booking-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-taxi-booking-email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-taxi-booking-email',
                    ),
                ),
            ),
            'upload-flight-booking-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-flight-booking-email',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-flight-booking-email',
                    ),
                ),
            ),
            'businesstaxivaxi-add-month-remark' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-month-remark',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-month-remark'
                    )
                )
            ),
            'businesstaxivaxi-search-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/search-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'search-bill'
                    )
                )
            ),
            'businesstaxivaxi-update-taxi-company-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-taxi-company-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-taxi-company-details'
                    )
                )
            ),
            'businesstaxivaxi-update-bus-company-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-bus-company-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-bus-company-details'
                    )
                )
            ),
            'businesstaxivaxi-update-train-company-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-train-company-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-train-company-details'
                    )
                )
            ),
            'businesstaxivaxi-update-hotel-company-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-hotel-company-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-hotel-company-details'
                    )
                )
            ),
            'businesstaxivaxi-update-flight-company-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-flight-company-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-flight-company-details'
                    )
                )
            ),
            'businesstaxivaxi-download-dashboard-offline-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/download-dashboard-offline-bill',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-dashboard-offline-bill'
                    )
                )
            ),
            'view-all-markups' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/view-all-markups',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'view-all-markups'
                    )
                )
            ),
            'update-gst-entered_in_busy' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-gst-entered_in_busy',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-gst-entered_in_busy'
                    )
                )
            ),
            'update-gst-entries_in_busy' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-gst-entries_in_busy',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-gst-entries_in_busy'
                    )
                )
            ),
            'taxivaxi-flight-search-query' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/flight-search-query',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'taxivaxi-flight-search-query',
                    ),
                ),
            ),
            'taxi-duty-slip' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/duty_slip',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-duty-slip'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:status_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'taxi-duty-slip'
                            )
                        )
                    )
                )
            ),
             'taxivaxi-duty-slip-status-download-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/duty-slip-status-download-report[/][:duty_slip_status][/]',
                    'constraints' => array(
                        'duty_slip_status' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'taxivaxi-duty-slip-status-download-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'duty-slip-status-filter-data' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/duty-slip-status-filter-data[/][:duty_slip_status][/]',
                    'constraints' => array(
                        'duty_slip_status' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'duty-slip-status-filter-data',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'taxivaxi-taxi-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-analytic'
                    )
                )
            ),
            'taxivaxi-bus-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/bus-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bus-analytic'
                    )
                )
            ),
            'taxivaxi-hotel-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-analytic'
                    )
                )
            ),
            'taxivaxi-flight-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flight-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'flight-analytic'
                    )
                )
            ),
            'taxivaxi-train-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/train-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-analytic'
                    )
                )
            ),
            'edit-unapprove-operator-rate' => array(
                'type' => 'Zend\Mvc\Router\Http\Segment',
                'options' => array(
                    'route' => '/taxivaxi/edit-unapprove-operator-rate[/:rate_id][/:is_edited_rate]', 
                    'constraints' => array(
                        'rate_id' => '[0-9]+',
                        'is_edited_rate' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-unapprove-operator-rate'
                    )
                )
            ),
            'get-add-invoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxibooking/addInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'get-add-invoice-businesstaxivaxi'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'get-add-invoice-businesstaxivaxi'
                            )
                        )
                    )
                )
            ),
            'post-add-invoice-businesstaxivaxi' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddInvoice',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-add-invoice-businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-undo-voucher' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/accounts/outflow/taxis/undo-voucher',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'businesstaxivaxi-undo-voucher'
                    )
                )
            ),
            'split-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/split-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'split-flight-booking'
                    )
                )
            ),
            'upload-dsc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/upload-dsc',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'upload-dsc'
                    )
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+'
                            ),
                            'defaults' => array(
                                'action' => 'upload-dsc'
                            )
                        )
                    )
                )
            ),
            'sent-to-client-dsc-copy' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/sent-to-client-dsc-copy',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'sent-to-client-dsc-copy',
                    ),
                ),
            ),
            'bill-offline-full-payment-reminder' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/bill-offline-full-payment-reminder',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'bill-offline-full-payment-reminder',
                    ),
                ),
            ),
            'bill-offline-partial-payment-reminder' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/bill-offline-partial-payment-reminder',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'bill-offline-partial-payment-reminder',
                    ),
                ),
            ),
            'searchbilling' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/searchbilling',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'searchbilling',
                    ),
                ),
            ),
            'taxivaxi-add-boarding-pass' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/add-boarding-pass',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'add-boarding-pass',
                    ),
                ),
            ),
            'add-spoc-rm' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-spoc-rm',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-spoc-rm'
                    )
                )
            ),
            'download-pending-payments' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-pending-payments',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-pending-payments'
                    )
                )
            ),
            'taxivaxi-upcoming-flight-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/incomming-flight-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'taxivaxi-upcoming-flight-bookings',
                    ),
                ),
            ),
            'businesstaxivaxi-billing-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/billing-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'billing-analytics'
                    )
                )
            ),
            'view-upcoming-flight-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/viewUpcomingFlightBooking[/][:booking_id][/][:flight_booking_flight_id]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-upcoming-flight-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accept-pending-multiple-invoice' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/accept-pending-multiple-invoice',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'accept-pending-multiple-invoice'
            		)
            	)
            ),

            'create-flight-reassign-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/create-flight-reassign-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'create-flight-reassign-request'
                    )
                )
            ),
            'download-voucher-pending-payments' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-voucher-pending-payments',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-voucher-pending-payments'
                    )
                )
            ),
            'upload-hotel-ota-voucher' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-hotel-ota-voucher',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-hotel-ota-voucher',
                    ),
                ),
            ),
            'update-operator-details' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/update-taxi-operator-details',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-operator-details'
                    )
                )
            ),
            'update-bounce-entry' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-bounce-entry',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-bounce-entry'
                    )
                )
            ),
            'edit-bounce-entry' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-bounce-entry',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-bounce-entry'
                    )
                )
            ),
            'update-gst-excel-entries' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-gst-excel-entries',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-gst-excel-entries'
                    )
                )
            ),
            'boarding-pass-uploaded-flight-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/boarding-pass-uploaded-flight-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'boarding-pass-uploaded-flight-bookings',
                    ),
                ),
            ),

                     'taxivaxi-mmt-browser' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mmt-browser',
                    'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi', 'action' => 'mmt-browser'),
                ),
            ),
            'taxivaxi-mmt-flight-results' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/mmt-flight-results',
                    'defaults' => array('controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi', 'action' => 'mmt-flight-results'),
                ),
            ),
            'get-voucher-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/getVoucherBookings[/][:voucher_id][/]',
                    'constraints' => array(
                        'voucher_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'get-voucher-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'flight-fare-updates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/flight-fare-update',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'flight-fare-updates'
                    )
                )
            ),
            'hotel-gst-invoice-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-gst-invoice-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-gst-invoice-analytics'
                    )
                )
            ),
            'flight-booking-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/flight-booking-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'flight-booking-analytics'
                    )
                )
            ),
            
            'train-booking-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/train-booking-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'train-booking-analytics'
                    )
                )
            ),
            'bus-booking-analytics' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/bus-booking-analytics',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'bus-booking-analytics'
                    )
                )
            ),
            'add-water-bottle' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-water-bottle',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-water-bottle'
                    )
                )
            ),
            'wb-pending-payments' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/wb-pending-payments[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'wb-pending-payments',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'accept-wb-payment-request' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/accept-wb-payment-request',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'accept-wb-payment-request'
            		)
            	)
            ),
            'bounce-wb-payment-request' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/bounce-wb-payment-request',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'bounce-wb-payment-request'
            		)
            	)
            ),
            'edit-bounce-wb-payment-request' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/edit-bounce-wb-payment-request',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'edit-bounce-wb-payment-request'
            		)
            	)
            ),
            'water-booking-upload-data' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-booking-upload-data',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'water-booking-upload-data'
                    )
                )
            ),
            'edit-water-bottle-booking-businesstaxivaxi' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/editWaterBottleBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'edit-water-bottle-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'edit-water-vendor-billing' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-bottles/edit-water-vendor-biilling',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-water-vendor-billing'
                    )
                )
            ),
            'approved-wb-payment-request' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/approved-wb-payment-request',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'approved-wb-payment-request'
            		)
            	)
            ),
            'reinitiate-water-bottle-payment-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/water-bottle-repeat/payment/request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'reinitiate-water-bottle-payment-request'
                    )
                )
            ),
            'reject-pending-multiple-invoice' => array(
            	'type' => 'Zend\Mvc\Router\Http\Literal',
            	'options' => array(
            		'route' => '/businesstaxivaxi/reject-pending-multiple-invoice',
            		'defaults' => array(
            			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
            			'action' => 'reject-pending-multiple-invoice'
            		)
            	)
            ),
            'edit-reject-entry' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-reject-entry',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-reject-entry'
                    )
                )
            ),
            'split-bus-booking-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/split-bus-booking-employee',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'split-bus-booking-employee'
                    )
                )
            ),
            'upload-hotel-gst-bill-voucher' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/upload-hotel-gst-bill-voucher',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'upload-hotel-gst-bill-voucher',
                    ),
                ),
            ),
            
            'post-businessadmin-addcompany-theme' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postAddCompanyTheme',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-addcompany-theme'
                    )
                )
            ),
            
            
            'post-businessadmin-company-email-settings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postCompanyEmailSettings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-company-email-settings'
                    )
                )
            ),
            
            
            'post-businessadmin-company-font-settings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/postCompanyFontSettings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-company-font-settings'
                    )
                )
            ),
            
            
            'color-settings-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/color-settings-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'color-settings-company'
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
                                'action' => 'color-settings-company'
                            )
                        )
                    )
                )
            ),
            
            
            'email-settings-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/email-settings-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'email-settings-company'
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
                                'action' => 'email-settings-company'
                            )
                        )
                    )
                )
            ),
            
            'font-settings-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/font-settings-company',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'font-settings-company'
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
                                'action' => 'font-settings-company'
                            )
                        )
                    )
                )
            ),
            'update-hotel-gst-comment' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/update-hotel-gst-comment',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'update-hotel-gst-comment'
                    )
                )
            ),
            'add-hotel-account' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-hotel-account',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'add-hotel-account'
                    )
                )
            ),
            
            'edit-hotel-account' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-hotel-account',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'edit-hotel-account'
                    )
                )
            ),
            'download-operator-voucher-reports' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-vouchers[/][:operator_id]',
                    'constraints' => array(
                        'operator_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'download-operator-voucher-reports',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'get-businessadmin-verifyaccount' => array(
            'type' => 'Zend\Mvc\Router\Http\Literal',
            'options' => array(
                'route' => '/taxivaxi/verify-account',
                'defaults' => array(
                    'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                    'action' => 'verify-account'
                )
            )
        ),
        'report-setting' => [
            'type' => 'Zend\Mvc\Router\Http\Literal',
            'options' => [
                'route' => '/taxivaxi/report-setting',
                'defaults' => [
                    'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                    'action'     => 'report-setting'
                ]
            ],
            'may_terminate' => true,
            'child_routes' => [
                'post' => [
                    'type' => 'Segment',
                    'options' => [
                        'route' => '/[:admin_id]',
                        'constraints' => [
                            'admin_id' => '[0-9]+'
                        ],
                        'defaults' => [
                            'action' => 'report-setting'
                        ]
                    ]
                ]
            ]
        ],
        'view-setting' => [
            'type' => 'Zend\Mvc\Router\Http\Literal',
            'options' => [
                'route' => '/taxivaxi/view-setting',
                'defaults' => [
                    'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                    'action'     => 'view-setting'
                ]
            ],
            'may_terminate' => true,
            'child_routes' => [
                'post' => [
                    'type' => 'Segment',
                    'options' => [
                        'route' => '/[:admin_id]',
                        'constraints' => [
                            'admin_id' => '[0-9]+'
                        ],
                        'defaults' => [
                            'action' => 'view-setting'
                        ]
                    ]
                ]
            ]
        ],
         'post-businessadmin-addreport-setting' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/postAddReportSetting',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action'     => 'post-businessadmin-addreport-setting'
                            )
                        )
                    ),
        'get-businessadmin-hotel-procurement' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/hotel-procurement',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'hotel-procurement'
                    )
                ),
            ),
            
            
            'get-businessadmin-client-communication' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-communication',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'client-communication'
                    )
                ),
            ),
            
            'post-businessadmin-sendhotellist' => array(
                'type'    => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postsendhotellist',   
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-sendhotellist'
                    )
                )
            ),
            
            
            
            'post-businessadmin-updatehotellist' => array(
                'type'    => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postupdatehotellist',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-updatehotellist'
                    )
                )
            ),
            
            
            'post-businessadmin-addmargin' => array(
                'type'    => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postaddmargin',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-addmargin'
                    )
                )
            ),
            
            
            'post-businessadmin-sendselectedhotels' => array(
                'type'    => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postsendselectedhoteltoclient',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-sendselectedhotels'
                    )
                )
            ),
            
            
            'post-businessadmin-editmargin' => array(
                'type'    => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/posteditmargin',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'post-businessadmin-editmargin'
                    )
                )
            ),
            
            'post-businesstaxivaxi-hotel-assign-new' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postAssignHotelBookingNew',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-hotel-assign-new'
                    )
                )
            ),
            'taxivaxi-send-boarding-pass' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/send-boarding-pass',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'send-boarding-pass',
                        ),
                    ),
                ),
                
                'add-tds-against-payment-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/businesstaxivaxi/addTDSAgainstPaymentRquest',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'add-tds-against-payment-request',
                        ),
                    ),
                ),
                
                'get-businessadmin-viewevents' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/view-events',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'view-events'
                        )
                    )
                ),
                
                'get-businessadmin-addevents' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/add-events',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'add-events'
                        )
                    )
                ),
                
                'post-businessadmin-addevents' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/postAddEvents',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'post-businessadmin-addevents'
                        )
                    )
                ),
                
                'post-businessadmin-editevents' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/postEditEvents',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'post-businessadmin-editevents'
                        )
                    )
                ),
                
                'event-hotels' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/event_hotels',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'event-hotels'
                        )
                    )
                ),
                'event-bookings' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/event_bookings',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'hotel-event-bookings'
                        )
                    )
                ),
                
                'view-event-hotel-booking-businesstaxivaxi' => array(
                    'type' => 'segment',
                    'options' => array(
                        'route' => '/businesstaxivaxi/viewEventHotelBooking[/][:booking_id][/]',
                        'constraints' => array(
                            'booking_id' => '[0-9]*'
                        ),
    
                        'defaults' => array(
                            'action' => 'view-event-hotel-booking',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
                'view-hotel-guest' => array(
                    'type' => 'segment',
                    'options' => array(
                        'route' => '/businesstaxivaxi/viewHotelGuest[/][:hotel_id][/]',
                        'constraints' => array(
                            'hotel_id' => '[0-9]*'
                        ),
    
                        'defaults' => array(
                            'action' => 'view-hotel-guest',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
                'event-hotel-agent' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/event_hotel_agent',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'event-hotel-agent'
                        )
                    )
                ),
                'get-businessadmin-view-all-portal' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/view-all-portal',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'view-all-portal'
                        )
                    ),
                ),
                
                'add-portal' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/add-portal',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'add-portal'
                        )
                    )
                ),
                
                'get-businessadmin-portal-wallet-balance' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/portal-wallet-balance',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'portal-wallet-balance'
                        )
                    ),
                ),
                
                'add-portal-wallet-balace' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/add-portal-wallet-balace',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'addPortalWalletBalance'
                        )
                    )
                ),
                
                
                'edit-portal' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/edit-portal',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'edit-portal'
                        )
                    )
                ),
                
                'portal-transaction-history' => array(
                    'type' => 'Literal',
                    'options' => array(
                        'route' => '/taxivaxibusbooking/transactions',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'portal-transaction-history'
                        )
                    ),
                    'may_terminate' => true,
                    'child_routes' => array(
                        'post' => array(
                            'type' => 'segment',
                            'options' => array(
                                'route' => '/[:portal_id]',
                                'constraints' => array(
                                    'portal_id' => '[0-9]+'
                                ),
                                'defaults' => array(
                                    'action' => 'portal-transaction-history'
                                )
                            )
                        )
                    )
                ),
                'taxivaxi-create-invoice' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/add_invoice',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'taxivaxi-create-invoice'
                        )
                    )
                ),
                'taxivaxi-extract-duty-slip' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/extract-duty-slip',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'taxivaxi-extract-duty-slip'
                        )
                    )
                ),
                'unapproved-operator-invoices' => array(
                    'type' => 'segment',
                    'options' => array(
                        'route' => '/taxivaxi/unapproved-operator-invoices[/][:type][/]',
                        'constraints' => array(
                            'type' => '[0-9]*'
                        ),
    
                        'defaults' => array(
                            'action' => 'unapproved-operator-invoices',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
                'post-businessadmin-sendhotellist-offline' => array(
                    'type'    => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/postsendhotellistoffline',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'post-businessadmin-sendhotellistoffline'
                        )
                    )
                ),
                
                					'get-businessadmin-app-license-management' => array(
							'type' => 'Zend\Mvc\Router\Http\Literal',
							'options' => array(
								'route' => '/taxivaxi/app-license-management',
								'defaults' => array(
									'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
									'action' => 'app-license-management'
								)
							),
						),


                  'add-app-license' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/add-app-license',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'add-app-license'
                        )
                    )
                ),

           


                   'edit-app-license' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/edit-app-license',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'edit-app-license'
                            )
                        )
                    ),
                    'taxivaxi-bookings-ticket-download' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route'       => '/businesstaxivaxi/bookings_tickets',
                            'defaults' => array(
                                'action'        => 'bookings-tickets',
                                'controller'    => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                            ),
                        ),
                    ),
                    'add-bulk-gst-details-in-invoice' => array(
                    	'type' => 'Zend\Mvc\Router\Http\Literal',
                    	'options' => array(
                    		'route' => '/taxivaxi/add-bulk-gst-details-in-invoice',
                    		'defaults' => array(
                    			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                    			'action' => 'add-bulk-gst-details-in-invoice'
                    		)
                    	)
                    ),
                    'hotel-transaction-history' => array(
                        'type' => 'Literal',
                        'options' => array(
                            'route' => '/taxivaxi/transactions',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'hotel-transaction-history'
                            )
                        ),
                    ),
                    'businesstaxivaxi-cities' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/cities',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'cities'
                            )
                        )
                    ),
                    'taxivaxi-operator-link-share' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/operator-link-share',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'operator-link-share'
                            )
                        ),
                        'may_terminate' => true,
                        'child_routes' => array(
                            'post' => array(
                                'type' => 'segment',
                                'options' => array(
                                    'route' => '/[:operator_id]',
                                    'constraints' => array(
                                        'operator_id' => '[0-9]+'
                                    ),
                                    'defaults' => array(
                                        'action' => 'operator-link-share'
                                    )
                                )
                            )
                        )
                    ),
                    'taxivaxivendor' => [
                        'type' => 'Segment',
                        'options' => [
                            'route' => '/vendor[/:action][/:id]',
                            'defaults' => [
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'vendor-application',
                            ],
                        ],
                    ],
                    'taxivaxivendorsubmit' => [
                        'type' => 'Segment',
                        'options' => [
                            'route' => '/vendor[/:action][/:id]',
                            'defaults' => [
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'vendor-application-submit',
                            ],
                        ],
                    ],
                    'excel-preview' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/excel-preview',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'excel-preview'
                            )
                        )
                    ),
                    'import-rates-from-excel' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/import-rates-from-excel',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'import-rates-from-excel'
                            )
                        )
                    ),
                    'search-offline-bills' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/search-offline-bills',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'search-offline-bills'
                            )
                        ),
                        'may_terminate' => true,
                        'child_routes' => array(
                            'post' => array(
                                'type' => 'segment',
                                'options' => array(
                                    'route' => '/[:bill_id]',
                                    'constraints' => array(
                                        'bill_id' => '[0-9]+'
                                    ),
                                    'defaults' => array(
                                        'action' => 'search-offline-bills'
                                    )
                                )
                            )
                        )
                    ),
                    'businesstaxivaxi-eema-hotel-attendees' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/businesstaxivaxi/eema-hotel-attendees',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'eema-hotel-attendees'
                            )
                        )
                    ),
                    'businesstaxivaxi-generated-all-bill' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/taxivaxi/generated-all-bill[/][:type][/]',
                            'constraints' => array(
                                'type' => '[0-9]*'
                            ),
        
                            'defaults' => array(
                                'action' => 'generated-all-bill',
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                            )
                        )
                    ),
                    'account-verified-bill' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route'    => '/taxivaxi/account-verified-bill',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action'     => 'account-verified-bill',
                            ),
                        ),
                    ),
                    'send-file-email-content' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route'    => '/taxivaxi/send-file-email-content',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action'     => 'send-file-email-content',
                            ),
                        ),
                    ),
                    'businesstaxivaxi-email-pending-bookings' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/businesstaxivaxi/email-pending/:service/:email_type',
                            'constraints' => array(
                                'service' => '(taxi|bus|train|flight|hotel)',
                                'email_type' => '(booking|cancellation)'
                            ),
                            'defaults' => array(
                                'action' => 'email-pending-bookings',
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                            )
                        )
                    ),
                    'businesstaxivaxi-payment-visa-bookings' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/taxivaxi/payment-visa-bookings[/][:type][/]',
                            'constraints' => array(
                                'type' => '[0-9]*'
                            ),
        
                            'defaults' => array(
                                'action' => 'payment-visa-bookings',
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                            )
                        )
                    ),
                    'businesstaxivaxi-visa-bookings-new' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/taxivaxi/visa-bookings-new[/][:type][/]',
                            'constraints' => array(
                                'type' => '[0-9]*'
                            ),
        
                            'defaults' => array(
                                'action' => 'visa-bookings-new',
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                            )
                        )
                    ),
                    'businesstaxivaxi-visa-payment-request' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/businesstaxivaxi/visa-payment-request',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'visa-payment-request'
                            )
                        )
                    ),
                    '/businesstaxivaxi/pay-visa-request' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/businesstaxivaxi/pay-visa-request',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'pay-visa-request'
                            )
                        )
                    ),
                    'businesstaxivaxi-add-visa-file' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/businesstaxivaxi/add-visa-file',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'add-visa-file'
                            )
                        )
                    ),
                    'taxivaxi-visa-details' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/visa-details',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'visa-details'
                            )
                        )
                    ),
                    'businesstaxivaxi-edit-visa-employee-document' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/edit-visa-employee-document',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'edit-visa-employee-document'
                            )
                        ),
                        'may_terminate' => true,
                        'child_routes' => array(
                            'post' => array(
                                'type' => 'segment',
                                'options' => array(
                                    'route' => '/[:id]',
                                    'constraints' => array(
                                        'id' => '[0-9]+'
                                    ),
                                    'defaults' => array(
                                        'action' => 'edit-visa-employee-document'
                                    )
                                )
                            )
                        )
                    ),
                    'taxivaxi-edit-hotel-usage' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/edit-hotel-usage',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'edit-hotel-usage'
                            )
                        )
                    ),
                    'bulk-validate-vendor-bill-details' => array(
                        'type' => 'Zend\Mvc\Router\Http\Literal',
                        'options' => array(
                            'route' => '/taxivaxi/bulk-validate-vendor-bill-details',
                            'defaults' => array(
                                'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                                'action' => 'bulk-validate-vendor-bill-details'
                            )
                        )
                    ),
                    'businesstaxivaxi-razorpay-payment-links' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/razorpay-payment-links',
                        'defaults' => array(
                            'action' => 'razorpay-payment-links',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
            'businesstaxivaxi-booking-review' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/booking-review',
                    'defaults' => array(
                        'action' => 'booking-review',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-booking-review-ok' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/booking-review/ok',
                    'defaults' => array(
                        'action' => 'booking-review-ok',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-booking-review-actions' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/booking-review/actions',
                    'defaults' => array(
                        'action' => 'booking-review-actions',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'businesstaxivaxi-booking-review-validate-email' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/booking-review/validate-email',
                    'defaults' => array(
                        'action' => 'booking-review-validate-email',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'reschedule-date-change-flight-booking' => array(
                'type' => 'segment',
                'may_terminate' => true,
                'options' => array(
                    'route' => '/taxivaxi/reschedule-date-change-flight-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'reschedule-date-change-flight-booking',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            
            
            'post-reschedule-date-change-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/postRescheduleDateChangeFlightBooking',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'post-reschedule-date-change-flight-booking'
                    )
                )
            ),
           'extract-businesstaxivaxi-flight-ticket' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/extractFlightVendorTicket',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'extract-flight-vendor-ticket'
                    )
                )
            ),
            'extract-businesstaxivaxi-train-ticket' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/extractTrainVendorTicket',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'extract-train-vendor-ticket'
                        )
                    )
                ),
                'add-bulk-gst-details-last-follow-status' => array(
                    	'type' => 'Zend\Mvc\Router\Http\Literal',
                    	'options' => array(
                    		'route' => '/taxivaxi/add-bulk-gst-details-last-follow-status',
                    		'defaults' => array(
                    			'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                    			'action' => 'add-bulk-gst-details-last-follow-status'
                    		)
                    	)
                    ),
                'businesstaxivaxi-extra-baggage-charges' => array(
                    'type' => 'segment',
                    'may_terminate' => true,
                    'options' => array(
                        'route' => '/taxivaxi/extra-baggage-charges[/][:booking_id][/]',
                        'constraints' => array(
                            'booking_id' => '[0-9]*'
                        ),
                
                        'defaults' => array(
                            'action' => 'extra-baggage-charges',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
                
                
                
                'post-businesstaxivaxi-extra-baggage-charges' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/postExtraBaggageCharges',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'post-extra-baggage-charges'
                        )
                    )
                ),
                'extract-businesstaxivaxi-bus-ticket' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/extractBusVendorTicket',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'extract-bus-vendor-ticket'
                        )
                    )
                ),
                'validate-taxi-booking-documents' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/validateTaxiBookingDocuments',
                        'defaults' => array(
                            'action' => 'validate-taxi-booking-documents',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
                ),
                'businesstaxivaxi-client-ledger' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/taxivaxi/client-ledger',
                        'defaults' => array(
                            'action' => 'client-ledger',
                            'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                        )
                    )
            ),
            'businesstaxivaxi-client-ledger-bills' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/bills',
                    'defaults' => array(
                        'action' => 'client-ledger-bills',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-data' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/data',
                    'defaults' => array(
                        'action' => 'client-ledger-data',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/bookings',
                    'defaults' => array(
                        'action' => 'client-ledger-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-pending-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/pending-bookings',
                    'defaults' => array(
                        'action' => 'client-ledger-pending-bookings',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-transactions' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/transactions',
                    'defaults' => array(
                        'action' => 'client-ledger-transactions',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-reconciliation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/reconciliation',
                    'defaults' => array(
                        'action' => 'reconciliation',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerReconciliationController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-reconciliation-history' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/reconciliation/history',
                    'defaults' => array(
                        'action' => 'history',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerReconciliationController'
                    )
                )
            ),
            'businesstaxivaxi-client-ledger-reconciliation-run' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/client-ledger/reconciliation/run',
                    'defaults' => array(
                        'action' => 'run',
                        'controller' => 'Businesstaxivaxi\Controller\ClientLedgerReconciliationController'
                    )
                )
            ),
            'extract-businesstaxivaxi-bus-ticket' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/extractBusVendorTicket',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'extract-bus-vendor-ticket'
                    )
                )
            ),
            'businesstaxivaxi-visa-vendor-price-details' => array(
                    'type' => 'segment',
                    'options' => array(
                        'route' => '/taxivaxi/visa-vendor-price-details[/][:type][/]',
                        'constraints' => array(
                            'type' => '[0-9]*'
                        ),
    
                        'defaults' => array(
                            'action' => 'visa-vendor-price-details',
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                        )
                    )
            ),
            'download-operator-booking-payment-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-booking-payments[/][:operator_id]',
                    'constraints' => array(
                        'operator_id' => '[0-9]+'
                    ),
                    'defaults' => array(
                        'action' => 'download-operator-booking-payment-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
                        'download-booking-payment-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-booking-payment-report',
                    'defaults' => array(
                        'action' => 'download-booking-payment-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'boarding-pass-pending' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/boarding-pass-pending',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action'     => 'boarding-pass-pending',
                    ),
                ),
            ),
            'businesstaxivaxi-flight-reconciliation-preview' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flights/reconciliation/preview',
                    'defaults' => array(
                        'action' => 'preview',
                        'controller' => 'Businesstaxivaxi\Controller\FlightReconciliationController'
                    )
                )
            ),
            'businesstaxivaxi-flight-reconciliation-run' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flights/reconciliation/run',
                    'defaults' => array(
                        'action' => 'run',
                        'controller' => 'Businesstaxivaxi\Controller\FlightReconciliationController'
                    )
                )
            ),
            'businesstaxivaxi-flight-reconciliation-correct' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/flights/reconciliation/correct',
                    'defaults' => array(
                        'action' => 'correct',
                        'controller' => 'Businesstaxivaxi\Controller\FlightReconciliationController'
                    )
                )
            ),
            'taxivaxi-taxi-cancellation-requests' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-cancellation-requests',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxivaxi-taxi-cancellation-requests',
                    ),
                ),
            ),
                'taxivaxi-bus-cancellation-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/bus-cancellation-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'taxivaxi-bus-cancellation-requests',
                        ),
                    ),
                ),
                'taxivaxi-train-cancellation-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/train-cancellation-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'taxivaxi-train-cancellation-requests',
                        ),
                    ),
                ),
                'taxivaxi-hotel-cancellation-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/hotel-cancellation-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'taxivaxi-hotel-cancellation-requests',
                        ),
                    ),
                ),
                'taxivaxi-flight-cancellation-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/flight-cancellation-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'taxivaxi-flight-cancellation-requests',
                        ),
                    ),
                ),
                
                'approve-flight-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/approve-flight-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'approve-flight-reassign-request'
                        )
                    )
                ),
                'taxivaxi-flight-reassign-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/flight-reassign-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'taxivaxi-flight-reassign-requests',
                        ),
                    ),
                ),
                'taxivaxi-hotel-reassign-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/hotel-reassign-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'taxivaxi-hotel-reassign-requests',
                        ),
                    ),
                ),
                'create-hotel-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/create-hotel-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'create-hotel-reassign-request'
                        )
                    )
                ),
                'approve-hotel-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/approve-hotel-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'approve-hotel-reassign-request'
                        )
                    )
                ),
                'taxivaxi-train-reassign-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/train-reassign-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'taxivaxi-train-reassign-requests',
                        ),
                    ),
                ),
                'create-train-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/create-train-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'create-train-reassign-request'
                        )
                    )
                ),
                'approve-train-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/approve-train-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'approve-train-reassign-request'
                        )
                    )
                ),
                'create-bus-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/create-bus-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'create-bus-reassign-request'
                        )
                    )
                ),
                'approve-bus-reassign-request' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route' => '/businesstaxivaxi/approve-bus-reassign-request',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action' => 'approve-bus-reassign-request'
                        )
                    )
                ),
                'taxivaxi-bus-reassign-requests' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/taxivaxi/bus-reassign-requests',
                        'defaults' => array(
                            'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                            'action'     => 'taxivaxi-bus-reassign-requests',
                        ),
                    ),
                ),
                
                'businesstaxivaxi-close-cancellation-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/close-cancellation-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'close-cancellation-request',
                    ),
                ),
            ),
            'businesstaxivaxi-raise-cancellation-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/raise-cancellation-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'raise-cancellation-request',
                    ),
                ),
            ),
            'businesstaxivaxi-assign-cancellation-request' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/assign-cancellation-request',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'assign-cancellation-request',
                    ),
                ),
            ),
            'businesstaxivaxi-cancellation-request-assignment-options' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/cancellation-request-assignment-options',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cancellation-request-assignment-options',
                    ),
                ),
            ),
            'businesstaxivaxi-cancellation-request-assignment-history' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/businesstaxivaxi/cancellation-request-assignment-history',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cancellation-request-assignment-history',
                    ),
                ),
            ),
            'download-operator-booking-payment-report' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/download-operator-booking-payments[/][:operator_id]',
                    'constraints' => array(
                        'operator_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action' => 'download-operator-booking-payment-report',
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi'
                    )
                )
            ),
            'download-taxi-vendor-booking-data' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-taxi-vendor-booking-data',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-taxi-vendor-booking-data'
                    )
                )
            ),
            'download-taxi-vendor-booking-data-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/download-taxi-vendor-booking-data-report',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'download-taxi-vendor-booking-data-report'
                    )
                )
            ),
            'taxivaxi-taxi-duty-slip-analytic' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/taxi-duty-slip-analytic',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'taxi-duty-slip-analytic'
                    )
                )
            ),
            'taxivaxi-cotrav-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/cotrav-bookings',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cotrav-bookings'
                    )
                )
            ),
            
            'taxivaxi-cotrav-contact-enquiries' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/cotrav-contact-enquiries',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\Businesstaxivaxi',
                        'action' => 'cotrav-contact-enquiries'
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
