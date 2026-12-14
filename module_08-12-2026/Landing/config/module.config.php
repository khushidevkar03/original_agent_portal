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
            'Landing\Controller\Landing' => 'Landing\Controller\LandingController'
        ),
    ),
    'router' => array(
        'routes' => array(
            'landing-home' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-home',
                    ),
                ),
            ),
            'landing-aboutus' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/aboutus',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-aboutus',
                    ),
                ),
            ),
            'landing-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/login',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-login',
                    ),
                ),
            ),
            'landing-frro-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/frro-login',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-frro-login',
                    ),
                ),
            )
            ,
            'landing-frro-emp-login' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/frro-emp-login',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-frro-emp-login',
                    ),
                ),
            ),
            'landing-forgotpassword' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/forgot-password',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-forgotpassword',
                    ),
                ),
            ),
            'landing-signup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/signup',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-signup',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:type]',
                            'constraints' => array(
                                'type' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'landing-signup',
                            ),
                        ),
                    ),
                ),
            ),
            'landing-post-signup' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postSignup',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-post-signup',
                    ),
                ),
            ),
            'landing-contactus' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/contactus',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-contactus',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'post' => array(
                        'type' => 'segment',
                        'options' => array(
                            'route' => '/[:type]',
                            'constraints' => array(
                                'type' => '[0-9]+',
                            ),
                            'defaults' => array(
                                'action' => 'landing-contactus',
                            ),
                        ),
                    ),
                ),
            ),
            'landing-post-contactus' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/postContactus',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-post-contactus',
                    ),
                ),
            ),
            'landing-support' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/support',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-support',
                    ),
                ),
            ),
            'landing-howdoesitwork' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/how-does-it-work',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-howdoesitwork',
                    ),
                ),
            ),
            'landing-gettingstarted' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/getting-started',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-gettingstarted',
                    ),
                ),
            ),
            'landing-faq' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/faq',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-faq',
                    ),
                ),
            ),
            'landing-usermanual' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route'    => '/user-manual',
                    'defaults' => array(
                        'controller' => 'Landing\Controller\Landing',
                        'action'     => 'landing-usermanual',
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
            'layout/genric' => __DIR__ . '/../view/layout/landinglayout.phtml',
        ),
    )
);
