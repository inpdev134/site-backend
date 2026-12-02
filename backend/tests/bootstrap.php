<?php

// Laravel-приложение использует нестандартную структуру каталогов:
// константы путей обычно задаются в public/index.php или artisan, но phpunit
// загружает приложение напрямую через Tests\TestCase.

if (! defined('SITE_BASE_PATH')) {
    define('SITE_BASE_PATH', dirname(__DIR__, 2));
}

if (! defined('BACKEND_BASE_PATH')) {
    define('BACKEND_BASE_PATH', SITE_BASE_PATH.'/backend');
}

require_once BACKEND_BASE_PATH.'/vendor/autoload.php';
