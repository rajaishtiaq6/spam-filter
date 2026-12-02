<?php

/**
 * PHPUnit bootstrap for the plugin's own suite.
 *
 * In a normal Botble install the plugin namespace is registered at runtime
 * from plugin.json, which happens after PHPUnit has already loaded the test
 * classes. Register it here so `php vendor/bin/phpunit` can discover them.
 */
$loader = require dirname(__DIR__, 4).'/vendor/autoload.php';

$loader->addPsr4('Shaqi\\SpamFilter\\', dirname(__DIR__).'/src');
$loader->addPsr4('Shaqi\\SpamFilter\\Tests\\', __DIR__);
