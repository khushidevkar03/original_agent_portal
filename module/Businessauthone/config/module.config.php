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
            'Businessauthone\Controller\Businessauthone' => 'Businessauthone\Controller\BusinessauthoneController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'businessauthone-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/home',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'home',
                    ),
                ),
            ),
            'get-businessauthone-profile' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/profile',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'profile',
                    ),
                ),
            ),
            'businessauthone-changepassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/changepassword',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'changepassword',
                    ),
                ),
            ),
            'get-businessauthone-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/authone/login',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'get-businessauthone-login',
                    ),
                ),
            ),
            'post-businessauthone-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessauthoneLogin',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'post-businessauthone-login',
                    ),
                ),
            ),
            'businessauthone-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/logout',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'post-businessauthone-forgot' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postBusinessauthoneForgot',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'post-businessauthone-forgot',
                    ),
                ),
            ),
            /*Bookings*/
            'businessauthone-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/taxi-bookings',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'taxi-bookings',
                    ),
                ),
            ),
            'businessauthone-download-booking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/download/booking/report',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'download-booking-report',
                    ),
                ),
            ),
            'businessauthone-bus-bookings' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/bus-bookings',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'bus-bookings',
                    ),
                ),
            ),
            'businessauthone-train-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/train-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'train-bookings',
                        'controller'    => 'Businessauthone\Controller\Businessauthone'
                    ),
                ),
            ),
            'businessauthone-hotel-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/hotel-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'hotel-bookings',
                        'controller'    => 'Businessauthone\Controller\Businessauthone'
                    ),
                ),
            ),
            'businessauthone-flight-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/flight-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'flight-bookings',
                        'controller'    => 'Businessauthone\Controller\Businessauthone'
                    ),
                ),
            ),
            'view-booking-businessauthone' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/view-taxi-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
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
            'view-bus-booking-businessauthone' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/view-bus-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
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
            'view-train-booking-businessauthone' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/view-train-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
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
            'view-hotel-booking-businessauthone' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/view-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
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
            'view-flight-booking-businessauthone' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/view-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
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
            'businessauthone-frro-bookings' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/frro-bookings[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'frro-bookings',
                        'controller'    => 'Businessauthone\Controller\Businessauthone'
                    ),
                ),
            ),
            'view-frro-booking-businessauthone' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/view-frro-booking[/][:booking_id][/]',
                    'constraints' => array(
                        'booking_id' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action'        => 'view-frro-booking',
                        'controller'    => 'Businessauthone\Controller\Businessauthone'
                    ),
                ),
            ),
            'businessauthone-frro-booking-accept' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/frro-booking-accept',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'frro-booking-accept',
                    ),
                ),
            ),
            'businessauthone-frro-booking-reject' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/frro-booking-reject',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'frro-booking-reject',
                    ),
                ),
            ),
            'businessauthone-change-frro-booking-document' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/change-frro-booking-document',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'change-frro-booking-document',
                    ),
                ),
            ),
            'businessauthone-change-frro-booking-document-letter' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/change-frro-booking-document-letter',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'change-frro-booking-document-letter',
                    ),
                ),
            ),
            'businessauthone-change-frro-booking-office-status' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/change-frro-booking-office-status',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'change-frro-booking-office-status',
                    ),
                ),
            ),
            'view-employee-details-businessauthone' => array(
               'type' => 'segment',
               'options' => array(
                   'route'       => '/businessauthone/view-employee-details[/][:employee_id][/]',
                   'constraints' => array(
                       'employee_id' => '[0-9]*'
                   ),
                   'defaults' => array(
                       'action'        => 'view-employee-details',
                       'controller'    => 'Businessauthone\Controller\Businessauthone'
                   ),
               ),
           ),
            
            'authone-download-frrobooking-report' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/download/frrobooking/report',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'download-frrobooking-report',
                    ),
                ),
            ),
            'businessauthone-spocs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/spocs',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'spocs',
                    ),
                ),
            ),
            'businessauthone-edit-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/edit-spoc',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'edit-spoc',
                    ),
                ),
            ),
            'businessauthone-post-add-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/postAddSpoc',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\businessauthone',
                        'action'     => 'post-add-spoc',
                    ),
                ),
            ),
            'businessauthone-post-edit-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postEditSpoc',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\businessauthone',
                        'action'     => 'post-edit-spoc',
                    ),
                ),
            ),
            'businessauthone-delete-spoc' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/spoc/delete',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\businessauthone',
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
            'businessauthone-download-spocs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/download/spocs',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\businessauthone',
                        'action'     => 'download-spocs',
                    ),
                ),
            ),
            'view-spoc-details-businessauthone' => array(
                'type' => 'segment',
                'options' => array(
                    'route'       => '/businessauthone/view-spoc-details[/][:spoc_id][/]',
                    'constraints' => array(
                        'employee_id' => '[0-9]*'
                    ),
                    'defaults' => array(
                        'action'        => 'view-spoc-details',
                        'controller'    => 'Businessauthone\Controller\businessauthone'
                    ),
                ),
            ),
            'update-spoc-details-frro' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/update-spoc-details-frro',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\businessauthone',
                        'action'     => 'update-spoc-details-frro',
                    ),
                ),
            ),
            'businessauthone-reject-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/reject-flight-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'reject-flight-booking',
                    ),
                ),
            ),
            'businessauthone-reject-hotel-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/businessauthone/reject-hotel-booking',
                    'defaults' => array(
                        'controller' => 'Businessauthone\Controller\Businessauthone',
                        'action'     => 'reject-hotel-booking',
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
            'header_authone'        		  => __DIR__ . '/../view/layout/header.phtml',
    		'footer_authone'        		  => __DIR__ . '/../view/layout/footer.phtml'
        ),
    )
);
