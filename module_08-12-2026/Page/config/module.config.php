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
            'Page\Controller\Page' => 'Page\Controller\PageController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'customer-care' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/customer-care',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'customer-care',
                    ),
                ),
            ),
            'escalation-matrix' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/escalation-matrix',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'escalation-matrix',
                    ),
                ),
            ),
            'faqs' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/faqs',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'faqs',
                    ),
                ),
            ),
            'terms-conditions' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/terms-conditions',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'terms-conditions',
                    ),
                ),
            ),
            'disclaimer' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/disclaimer',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'disclaimer',
                    ),
                ),
            ),
            'privacy-policy' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/privacy-policy',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'privacy-policy',
                    ),
                ),
            ),
            'flightapprover-accept-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/accept-flight-booking',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'accept-flight-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id][/][:key]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'accept-flight-booking',
                            ),
                        ),
                    ),
                ),
            ),
            'flightapprover-reject-flight-booking' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/reject-flight-booking',
                    'defaults' => array(
                        'controller' => 'Page\Controller\Page',
                        'action'     => 'reject-flight-booking',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:booking_id][/][:key]',
                            'constraints' => array(
                                'booking_id' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'reject-flight-booking',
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
            'layout/genric' => __DIR__ . '/../view/layout/pagelayout.phtml',
            'header_page'        		  => __DIR__ . '/../view/layout/header.phtml',
    		'footer_page'        		  => __DIR__ . '/../view/layout/footer.phtml'
        ),
    )
);
