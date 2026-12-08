<?php

use JohannSchopplich\Headless\Kql\FieldInterceptor;
use Kirby\Cms\App;
use Kirby\Content\Field;
use Kirby\Filesystem\F;

F::loadClasses([
    'JohannSchopplich\\Headless\\Api\\Api' => 'src/classes/Api/Api.php',
    'JohannSchopplich\\Headless\\Api\\Middlewares' => 'src/classes/Api/Middlewares.php',
    'JohannSchopplich\\Headless\\BlocksResolver\\BlockHelper' => 'src/classes/BlocksResolver/BlockHelper.php',
    'JohannSchopplich\\Headless\\BlocksResolver\\CustomFieldResolver' => 'src/classes/BlocksResolver/CustomFieldResolver.php',
    'JohannSchopplich\\Headless\\BlocksResolver\\FilesFieldResolver' => 'src/classes/BlocksResolver/FilesFieldResolver.php',
    'JohannSchopplich\\Headless\\BlocksResolver\\PagesFieldResolver' => 'src/classes/BlocksResolver/PagesFieldResolver.php',
    'JohannSchopplich\\Headless\\BlocksResolver\\ReferenceFieldResolver' => 'src/classes/BlocksResolver/ReferenceFieldResolver.php',
    'JohannSchopplich\\Headless\\FrontendUrl' => 'src/classes/FrontendUrl.php',
    'JohannSchopplich\\Headless\\Kql\\FieldInterceptor' => 'src/classes/Kql/FieldInterceptor.php',
    'JohannSchopplich\\Headless\\PageLanguages' => 'src/classes/PageLanguages.php',
    'JohannSchopplich\\Headless\\PageRenderer' => 'src/classes/PageRenderer.php',
    'JohannSchopplich\\Headless\\ResponseCache' => 'src/classes/ResponseCache.php'
], __DIR__);

App::plugin('johannschopplich/headless', [
    'hooks' => [
        // Explicitly register catch-all routes only when Kirby and plugins
        // have been loaded to ensure no other routes are overwritten.
        'system.loadPlugins:after' => function () {
            $kirby = App::instance();

            $extensions = [
                'api' => require __DIR__ . '/src/extensions/api.php'
            ];

            if ($kirby->option('headless.globalRoutes', false) === true) {
                $extensions['routes'] = require __DIR__ . '/src/extensions/routes.php';
            }

            $kirby->extend($extensions, $kirby->plugin('johannschopplich/headless'));

            // Plugin options are prefixed with the plugin name, so only an
            // extension without a plugin reaches KQL's option. It merges with the
            // config's interceptors, the config's own field interceptor winning,
            // but only in the config's form: Kirby reads a flat key ahead of a
            // nested one.
            $interceptors = [Field::class => FieldInterceptor::class];
            $kirby->extend([
                'options' => isset($kirby->options()['kql.interceptors'])
                    ? ['kql.interceptors' => $interceptors]
                    : ['kql' => ['interceptors' => $interceptors]]
            ]);
        }
    ],
    'fieldMethods' => require __DIR__ . '/src/extensions/fieldMethods.php',
    'pageMethods' => require __DIR__ . '/src/extensions/pageMethods.php',
    'siteMethods' => require __DIR__ . '/src/extensions/siteMethods.php'
]);
