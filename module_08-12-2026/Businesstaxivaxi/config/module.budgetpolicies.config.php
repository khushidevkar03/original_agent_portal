<?php
return array(
    'controllers' => array(
        'invokables' => array(
            'Businesstaxivaxi\Controller\BudgetPoliciesController' => 'Businesstaxivaxi\Controller\BudgetPoliciesController',
        )
    ),
    'router' => array(
        'routes' => array( 
            'get-businessadmin-addbudgetpolicy' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-budget-policy',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController',
                        'action' => 'add-budget-policy'
                    )
                )
            ),
            'get-businessadmin-addbudgetpolicies' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/add-budget-policies',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController',
                        'action' => 'add-budget-policies'
                    )
                )
            ),
            'get-businessadmin-editbudgetpolicies' => array(
                'type' => 'Zend\Mvc\Router\Http\Literal',
                'options' => array(
                    'route' => '/taxivaxi/edit-budget-policies',
                    'defaults' => array(
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController',
                        'action' => 'edit-budget-policies'
                    )
                )
            ),
            'hotel-policies' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/hotel-policies[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'hotel-policies',
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController'
                    )
                )
            ),
            'bus-policies' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/bus-policies[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'bus-policies',
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController'
                    )
                )
            ),
            'train-policies' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/train-policies[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'train-policies',
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController'
                    )
                )
            ),
            'flight-policies' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/flight-policies[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'flight-policies',
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController'
                    )
                )
            ),
            'businesstaxivaxi-view-all-policies' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/taxivaxi/view-all-policies[/][:type][/]',
                    'constraints' => array(
                        'type' => '[0-9]*'
                    ),

                    'defaults' => array(
                        'action' => 'view-all-policies',
                        'controller' => 'Businesstaxivaxi\Controller\BudgetPoliciesController'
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
