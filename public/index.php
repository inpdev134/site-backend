<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));
define('SITE_BASE_PATH', realpath(__DIR__ . DIRECTORY_SEPARATOR . '../'));
define('BACKEND_BASE_PATH', realpath(SITE_BASE_PATH . DIRECTORY_SEPARATOR . 'backend'));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = SITE_BASE_PATH . '/storage/framework/maintenance.php')) {
	require $maintenance;
}

// Register the Composer autoloader...
require BACKEND_BASE_PATH . '/vendor/autoload.php';


// Bootstrap Laravel and handle the request...
(require_once BACKEND_BASE_PATH . '/bootstrap/app.php')
	->handleRequest(Request::capture());