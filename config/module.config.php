<?php

namespace AutomatioResearch;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;

return [
    'automatio' => [
        // Set the key in config/local.config.php of Omeka to keep it out of the database.
        'api_key' => null,
    ],
    'controllers' => [
        'factories' => [
            'AutomatioResearch\Controller\Admin\Index' => Service\IndexControllerFactory::class,
        ],
    ],
    'service_manager' => [
        'factories' => [
            Access::class => Service\AccessFactory::class,
        ],
    ],
    'view_manager' => [
        'template_path_stack' => [dirname(__DIR__) . '/view'],
    ],
    'router' => [
        'routes' => [
            'admin' => [
                'child_routes' => [
                    'automatio-research' => [
                        'type' => Literal::class,
                        'options' => [
                            'route' => '/automatio-research',
                            'defaults' => [
                                '__NAMESPACE__' => 'AutomatioResearch\Controller\Admin',
                                'controller' => 'index',
                                'action' => 'index',
                            ],
                        ],
                        'may_terminate' => true,
                        'child_routes' => [
                            'desk' => [
                                'type' => Segment::class,
                                'options' => ['route' => '/desk', 'defaults' => ['action' => 'desk']],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'navigation' => [
        'AdminModule' => [
            [
                'label' => 'Automatio research', // @translate
                'route' => 'admin/automatio-research',
                'resource' => 'AutomatioResearch\Controller\Admin\Index',
                'privilege' => 'index',
                'class' => 'fa-search',
            ],
        ],
    ],
    'translator' => [
        'translation_file_patterns' => [
            ['type' => 'phparray', 'base_dir' => dirname(__DIR__) . '/language', 'pattern' => '%s.php', 'text_domain' => null],
        ],
    ],
];
