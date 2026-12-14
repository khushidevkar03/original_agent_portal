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
            'Coreintegra\Controller\Coreintegra' => 'Coreintegra\Controller\CoreintegraController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'ci-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra/login',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'login',
                    ),
                ),
            ),
            'ci-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'login',
                    ),
                ),
            ),
            'post-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra/postLogin',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'post-login',
                    ),
                ),
            ),
            'ci-logout' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra/logout',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'logout',
                    ),
                ),
            ),
            'taxi-invoices' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra/taxi-invoices',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'taxi-invoices',
                    ),
                ),
            ),
            'bus-invoices' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/coreintegra/bus-invoices',
                    'defaults' => array(
                        'controller' => 'Coreintegra\Controller\Coreintegra',
                        'action'     => 'bus-invoices',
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
            'layout/genric' => __DIR__ . '/../view/layout/cilayout.phtml',
        ),
    )
);
