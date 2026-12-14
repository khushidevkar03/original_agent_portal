<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */

return array(
    'router' => array(
        'routes' => array(
            'get-businessadmin-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/login',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'get-businessadmin-login',
                    ),
                ),
            ),
            'escalation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/escalation',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'escalation',
                    ),
                ),
            ),
            'get-businessadmin-rates' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/rates',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'rates',
                    ),
                ),
            ),
            'post-businessadmin-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/taxivaxi/rates',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-businessadmin-login',
                    ),
                ),
            ),
            'post-businessadmin-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessadminLogin',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-businessadmin-login',
                    ),
                ),
            ),
            'businessadmin-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/home',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'home',
                    ),
                ),
            ),
            'get-businessadmin-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/profile',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'businessadmin-changepassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/changepassword',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'businessadmin-changepassword',
                    ),
                ),
            ),
            'businessadmin-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadminLogout',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'businessadmin-logout',
                    ),
                ),
            ),
            'post-businessadmin-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessadminForgot',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-businessadmin-forgot',
                    ),
                ),
            ),
            //Bookings
            'businessadmin-taxi-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/taxi-bookings',
                    'defaults' => array(
                        'action'        => 'taxi-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'businessadmin-bus-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/bus-bookings',
                    'defaults' => array(
                        'action'        => 'bus-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'businessadmin-train-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/train-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'train-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            /*'businessadmin-meal-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/meal-bookings',
                    'defaults' => array(
                        'action'        => 'meal-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),*/
            'businessadmin-meal-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/meal-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'meal-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-meal-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-meal-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-meal-booking',
                        'controller'    => 'Application\Controller\Businessadmin',
                    ),
                ),
            ),
            'view-train-booking-businessadmin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/view-train-booking',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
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
            'businessadmin-hotel-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/hotel-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'hotel-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-hotel-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-hotel-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-hotel-booking',
                        'controller'    => 'Application\Controller\Businessadmin',
                    ),
                ),
            ),
            /*Groups*/
            'businessadmin-groups' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/groups',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'groups',
                    ),
                ),
            ),
            'post-add-group' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddGroup',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-add-group',
                    ),
                ),
            ),
            'post-edit-group' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditGroup',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-edit-group',
                    ),
                ),
            ),
            'delete-group' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/group/delete',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'delete-group',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:group_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-group',
                            ),
                        ),
                    ),
                ),
            ),
            'view-group' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/group/view',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-group',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:group_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-group',
                            ),
                        ),
                    ),
                ),
            ),
            /*Sub-Groups*/
            'businessadmin-subgroups' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/subgroups',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'subgroups',
                    ),
                ),
            ),
            'post-add-subgroup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddSubgroup',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-add-subgroup',
                    ),
                ),
            ),
            'post-edit-subgroup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditSubgroup',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-edit-subgroup',
                    ),
                ),
            ),
            'delete-subgroup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/subgroup/delete',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'delete-subgroup',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:subgroup_id]',
                            'constraints' => array(
                                'subgroup_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-subgroup',
                            ),
                        ),
                    ),
                ),
            ),
            'view-subgroup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/subgroup/view',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-subgroup',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:subgroup_id]',
                            'constraints' => array(
                                'subgroup_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-subgroup',
                            ),
                        ),
                    ),
                ),
            ),
            /*Spocs*/
            'businessadmin-spocs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/spocs',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'spocs',
                    ),
                ),
            ),
            'post-add-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddSpoc',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-add-spoc',
                    ),
                ),
            ),
            'post-edit-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditSpoc',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-edit-spoc',
                    ),
                ),
            ),
            'delete-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spoc/delete',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'delete-spoc',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:spoc_id]',
                            'constraints' => array(
                                'spoc_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-spoc',
                            ),
                        ),
                    ),
                ),
            ),
            'view-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spoc/view',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-spoc',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:spoc_id]',
                            'constraints' => array(
                                'spoc_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-spoc',
                            ),
                        ),
                    ),
                ),
            ),
            /*Employees*/
            'businessadmin-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/employees',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'employees',
                    ),
                ),
            ),
            'admin-add-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/add-employee',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'add-employee',
                    ),
                ),
            ),
            'post-add-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddEmployee',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-add-employee',
                    ),
                ),
            ),
            'delete-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/employee/delete',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'delete-employee',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:people_id]',
                            'constraints' => array(
                                'employee_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-employee',
                            ),
                        ),
                    ),
                ),
            ),
            'view-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/employee/view',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-employee',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:employee_id]',
                            'constraints' => array(
                                'employee_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-employee',
                            ),
                        ),
                    ),
                ),
            ),
            'edit-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/edit-employee',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'edit-employee',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:employee_id]',
                            'constraints' => array(
                                'employee_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'edit-employee',
                            ),
                        ),
                    ),
                ),
            ),
            'edit-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/edit-spoc',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'edit-spoc',
                    ),
                ),
            ),
            'admin-verified-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/verified-bill',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'verified-bill',
                    ),
                ),
            ),
            //Bookings
            'view-taxi-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/viewBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-taxi-booking',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-bus-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/viewBusBooking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-bus-booking',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            //Invoices
            'get-comment-admin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/getComment',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'get-comment-admin',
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
                                'action' => 'get-comment-admin',
                            ),
                        ),
                    ),
                ),
            ),
            'businessadmin-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'businessadmin-invoices',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'clear-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/clearInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'clear-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:booking_id][/][:booking_type]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                                'booking_id' => '[0-9]*',
                            ),
                            'defaults' => array(
                                'action' => 'clear-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'comment-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/commentInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'comment-invoice',
                    ),
                ),
            ),

            
            'businessadmin-bus-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/businvoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'businessadmin-bus-invoices',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'clear-bus-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/clearBusInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'clear-bus-invoice',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:invoice_id][/][:booking_id]',
                            'constraints' => array(
                                'invoice_id' => '[0-9]+',
                                'booking_id' => '[0-9]*',
                            ),
                            'defaults' => array(
                                'action' => 'clear-bus-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'comment-bus-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/commentBusInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'comment-bus-invoice',
                    ),
                ),
            ),
            'view-radioinvoice-businessadmin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/viewInvoiceRadio',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-radioinvoice-businessadmin',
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
                                'action' => 'view-radioinvoice-businessadmin',
                            ),
                        ),
                    ),
                ),
            ),
            'view-outstationinvoice-businessadmin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/viewInvoiceOutstation',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-outstationinvoice-businessadmin',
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
                                'action' => 'view-outstationinvoice-businessadmin',
                            ),
                        ),
                    ),
                ),
            ),
            'view-businvoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/viewBusinvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-businvoice',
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
                                'action' => 'view-businvoice',
                            ),
                        ),
                    ),
                ),
            ),
            'businessadmin-bills' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/bills[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'bills',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'businessadmin-client-bills' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/client-bills[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'client-bills',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-businessadmin-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/adminbooking/viewBill',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-businessadmin-bill',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-businessadmin-bill',
                            ),
                        ),
                    ),
                ),
            ),
            'view-businessadmin-bus-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/adminbooking/viewBusBill',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-businessadmin-bus-bill',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-businessadmin-bus-bill',
                            ),
                        ),
                    ),
                ),
            ),
            'view-businessadmin-train-bill' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/adminbooking/viewTrainBill',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-train-bill',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-train-bill',
                            ),
                        ),
                    ),
                ),
            ),
            /*Assessment Codes*/
            'businessadmin-assessment-codes' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/assessment-codes',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'assessment-codes',
                    ),
                ),
            ),
            'admin-add-assessment-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/add-assessment-code',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'add-assessment-code',
                    ),
                ),
            ),
            'post-add-assessment-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddAssessmentCode',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'post-add-assessment-code',
                    ),
                ),
            ),
            'admin-edit-assessment-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/edit-assessment-code',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'edit-assessment-code',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'edit-assessment-code',
                            ),
                        ),
                    ),
                ),
            ),
            'delete-assessment-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/assessment-code/delete',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'delete-assessment-code',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'employee_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-assessment-code',
                            ),
                        ),
                    ),
                ),
            ),
            'view-assessment-code' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/assessment-code/view',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-assessment-code',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:id]',
                            'constraints' => array(
                                'id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-assessment-code',
                            ),
                        ),
                    ),
                ),
            ),
            'download-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/booking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-booking-report',
                    ),
                ),
            ),
            'download-busbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/busbooking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-busbooking-report',
                    ),
                ),
            ),
            'download-trainbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/trainbooking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-trainbooking-report',
                    ),
                ),
            ),
            'download-hotelbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/hotelbooking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-hotelbooking-report',
                    ),
                ),
            ),
            'download-flightbooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/flightbooking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-flightbooking-report',
                    ),
                ),
            ),
            'businessadmin-download-spocs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download/spocs',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-spocs',
                    ),
                ),
            ),
            'businessadmin-download-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download/employees',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-employees',
                    ),
                ),
            ),
            'businessadmin-download-assessment-codes' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download/assessment-codes',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-assessment-codes',
                    ),
                ),
            ),
            'businessadmin-download-taxi-rates-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/admin/download/taxi-rates',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-taxi-rates',
                    ),
                ),
            ),
            'businessadmin-train-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/train-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'train-invoices',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'businessadmin-hotel-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/hotel-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'hotel-invoices',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'businessadmin-view-traininvoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/viewTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'view-train-invoice',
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
                                'action' => 'view-train-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'admin-clear-train-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/clearTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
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
            'admin-comment-train-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/commentTrainInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'comment-train-invoice',
                    ),
                ),
            ),
            'admin-clear-hotel-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/clearHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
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
            'admin-comment-hotel-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/commentHotelInvoice',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'comment-hotel-invoice',
                    ),
                ),
            ),
            'admin-taxi-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/taxi-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'taxi-booking-search-result',
                    ),
                ),
            ),
            'admin-bus-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/bus-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'bus-booking-search-result',
                    ),
                ),
            ),
            'admin-train-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/train-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'train-booking-search-result',
                    ),
                ),
            ),
            'admin-hotel-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/hotel-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'hotel-booking-search-result',
                    ),
                ),
            ),
            'admin-flight-booking-search-result' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/flight-booking/search/result',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'flight-booking-search-result',
                    ),
                ),
            ),
            'businessadmin-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-flight-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-flight-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-flight-booking',
                        'controller'    => 'Application\Controller\Businessadmin',
                    ),
                ),
            ),
            'businessadmin-flight-invoices' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/flight-invoices[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-invoices',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-flight-bill-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/adminbooking/viewFlightBill[/][:bill_id][/]',
                    'constraints' => array(
                        'bill_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-flight-bill',
                        'controller'    => 'Application\Controller\Businessadmin',
                    ),
                ),
            ),
            'businessadmin-download-bill-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download-bill-report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-bill-report',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]/[:bill_type]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'download-bill-report',
                            ),
                        ),
                    ),
                ),
            ),
            'businessadmin-download-bill-pdf' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download-bill-pdf',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-bill-pdf',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:bill_id]/[:bill_type]',
                            'constraints' => array(
                                'bill_id' => '[0-9]+',
                                'bill_type' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'download-bill-pdf',
                            ),
                        ),
                    ),
                ),
            ),
            'businessadmin-water-bottle-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/water-bottle-bookings[/][:status][/]',
                    'defaults' => array(
                        'action'        => 'water-bottle-bookings',
                        'controller'    => 'Application\Controller\Businessadmin',
                        'status' => 'all'
                    ),
                ),
            ),
            'businessadmin-water-bottle-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/download/water-bottle/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-water-bottle-report',
                    ),
                ),
            ),
            'businessadmin-travel-request-codes' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/travel-request-codes',
                    'defaults' => array(
                        'action'        => 'travel-request-codes',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-travel-request-code-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-travel-request-code[/][:tr_id][/]',
                    'constraints' => array(
                        'tr_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-travel-request-code',
                        'controller'    => 'Application\Controller\Businessadmin',
                    ),
                ),
            ),
            'businessadmin-frro-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/frro-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),
                    
                    'defaults' => array(
                        'action'        => 'frro-bookings',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            'view-frro-booking-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-frro-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),
                    
                    'defaults' => array(
                        'action'        => 'view-frro-booking',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            
            'view-employee-details-businessadmin' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessadmin/view-employee-details[/][:employee_id][/]',
                    'constraints' => array(
                        'employee_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action'        => 'view-employee-details',
                        'controller'    => 'Application\Controller\Businessadmin'
                    ),
                ),
            ),
            
            'admin-download-frrobooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/download/frrobooking/report',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'download-frrobooking-report',
                    ),
                ),
            ),
            'businessadmin-tcs-taxi-employees' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/tcs-taxi-employees',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'tcs-taxi-employees',
                    ),
                ),
            ),
            'admin-add-tcs-taxi-employee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessadmin/add-tcs-taxi-employee',
                    'defaults' => array(
                        'controller' => 'Application\Controller\Businessadmin',
                        'action'     => 'add-tcs-taxi-employee',
                    ),
                ),
            ),

            
            
        ),
    ),
    'service_manager' => array(
        'abstract_factories' => array(
            'Zend\Cache\Service\StorageCacheAbstractServiceFactory',
            'Zend\Log\LoggerAbstractServiceFactory',
        ),
        'aliases' => array(
            'translator' => 'MvcTranslator',
        ),
    ),
    'translator' => array(
        'locale' => 'en_US',
        'translation_file_patterns' => array(
            array(
                'type'     => 'gettext',
                'base_dir' => __DIR__ . '/../language',
                'pattern'  => '%s.mo',
            ),
        ),
    ),
    'controllers' => array(
        'invokables' => array(
            'Application\Controller\Businessadmin' => 'Application\Controller\IndexController'
        ),
    ),
    'view_manager' => array(
        'display_not_found_reason' => false,
        'display_exceptions'       => false,
        'doctype'                  => 'HTML5',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'template_map' => array(
            
            'application/index/index' => __DIR__ . '/../view/application/index/get-businessadmin-login.phtml',
            'error/404'               => __DIR__ . '/../view/error/404.phtml',
            'error/index'             => __DIR__ . '/../view/error/index.phtml',
            'header'        		  => __DIR__ . '/../view/layout/header.phtml',
    		'footer'        		  => __DIR__ . '/../view/layout/footer.phtml'
        ),
        'template_path_stack' => array(
            __DIR__ . '/../view',
        ),
    ),
    // Placeholder for console routes
    'console' => array(
        'router' => array(
            'routes' => array(
            ),
        ),
    ),
);
