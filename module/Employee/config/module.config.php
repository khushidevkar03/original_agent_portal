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
                    'route'    => '/admin/login',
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
            /*Companies*/
            'businessemployee-companies' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/companies',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-companies',
                    ),
                ),
            ),
            'get-edit-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/company/edit',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-edit-company',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:company_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-company',
                            ),
                        ),
                    ),
                ),
            ),
            'post-edit-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditCompany',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-edit-company',
                    ),
                ),
            ),
            'delete-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/company/delete',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'delete-company',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:company_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-company',
                            ),
                        ),
                    ),
                ),
            ),
            'get-add-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/company/add',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-add-company',
                    ),
                ),
            ),
            'post-add-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddCompany',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-company',
                    ),
                ),
            ),
            'view-company' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/company/view',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-company',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:company_id]',
                            'constraints' => array(
                                'location_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-company',
                            ),
                        ),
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
            'view-booking-businessemployee' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/booking/view',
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
            'get-assign-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/booking/assign',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-assign-booking',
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
                                'action' => 'get-assign-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'post-assign-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAssignBooking',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-assign-booking',
                    ),
                ),
            ),
            /*Rates-Local*/
            'rates-local' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/rates/local',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'rates-local',
                    ),
                ),
            ),
            'get-edit-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/localrate/edit',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-edit-localrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-localrate',
                            ),
                        ),
                    ),
                ),
            ),
            'post-edit-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditLocalrate',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-edit-localrate',
                    ),
                ),
            ),
            'delete-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/localrate/delete',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'delete-localrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-localrate',
                            ),
                        ),
                    ),
                ),
            ),
            'get-add-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/localrate/add',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-add-localrate',
                    ),
                ),
            ),
            'post-add-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddLocalrate',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-localrate',
                    ),
                ),
            ),
            'view-localrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/localrate/view',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-localrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-localrate',
                            ),
                        ),
                    ),
                ),
            ),
            /*Rates-Outstation*/
            'rates-outstation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/rates/outstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'rates-outstation',
                    ),
                ),
            ),
            'get-edit-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/outstationrate/edit',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-edit-outstationrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'get-edit-outstationrate',
                            ),
                        ),
                    ),
                ),
            ),
            'post-edit-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditOutstationrate',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-edit-outstationrate',
                    ),
                ),
            ),
            'delete-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/outstationrate/delete',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'delete-outstationrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'delete-outstationrate',
                            ),
                        ),
                    ),
                ),
            ),
            'get-add-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/outstationrate/add',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'get-add-outstationrate',
                    ),
                ),
            ),
            'post-add-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddOutstationrate',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-outstationrate',
                    ),
                ),
            ),
            'view-outstationrate' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/outstationrate/view',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-outstationrate',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:rate_id]',
                            'constraints' => array(
                                'rate_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'view-outstationrate',
                            ),
                        ),
                    ),
                ),
            ),
            //Invoice local
            'businessemployee-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/invoice',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-invoice',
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
                                'action' => 'businessemployee-invoice',
                            ),
                        ),
                    ),
                ),
            ),
            'post-add-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddInvoice',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-invoice',
                    ),
                ),
            ),
            'view-invoice-local-admin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/view/invoice',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-invoice-local-admin',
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
                                'action' => 'view-invoice-local-admin',
                            ),
                        ),
                    ),
                ),
            ),
            'edit-invoice-local' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/edit/invoice',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'edit-invoice-local',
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
                                'action' => 'edit-invoice-local',
                            ),
                        ),
                    ),
                ),
            ),
            'post-edit-invoice' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditInvoice',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-edit-invoice',
                    ),
                ),
            ),
            //Invoice outstation
            'businessemployee-invoiceoutstation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/invoiceoutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'businessemployee-invoiceoutstation',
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
                                'action' => 'businessemployee-invoiceoutstation',
                            ),
                        ),
                    ),
                ),
            ),
            'post-add-invoiceoutstation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postAddInvoiceoutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-add-invoiceoutstation',
                    ),
                ),
            ),
            'view-invoice-outstation-admin' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/view/invoiceoutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'view-invoice-outstation-admin',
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
                                'action' => 'view-invoice-outstation-admin',
                            ),
                        ),
                    ),
                ),
            ),
            'edit-invoice-outstation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessemployee/edit/invoiceoutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'edit-invoice-outstation',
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
                                'action' => 'edit-invoice-outstation',
                            ),
                        ),
                    ),
                ),
            ),
            'post-edit-invoiceoutstation' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditInvoiceoutstation',
                    'defaults' => array(
                        'controller' => 'Businessemployee\Controller\Businessemployee',
                        'action'     => 'post-edit-invoiceoutstation',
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
