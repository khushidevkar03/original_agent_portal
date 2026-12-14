<?php
/**
 * This makes our life easier when dealing with paths. Everything is relative
 * to the application root now.
 */
//error_reporting(E_ALL);
//ini_set('display_errors', 0);

/*if($_SERVER['REMOTE_ADDR'] == '123.201.54.100')
{
	error_reporting(E_ALL);
	ini_set('display_errors', 1);
}*/


chdir(dirname(__DIR__));

// Fast-path lightweight endpoints before booting Zend Framework 2
$requestPath = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
if ($requestPath === '/favicon.ico') {
    http_response_code(204);
    exit;
}
if (is_string($requestPath) && preg_match('#/taxivaxi/mmt-browser$#', $requestPath) && is_readable('services/mmt-browser/proxy.php')) {
    require 'services/mmt-browser/proxy.php';
    exit;
}

// Decline static file requests back to the PHP built-in webserver
if (php_sapi_name() === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

// Setup autoloading
require 'init_autoloader.php';
//Setup error handler
 require_once 'e_errorhandler2.php';

// Run the application!
Zend\Mvc\Application::init(require 'config/application.config.php')->run();

