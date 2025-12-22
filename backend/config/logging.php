<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Level;

return [
	
	/*
	|--------------------------------------------------------------------------
	| Default Log Channel
	|--------------------------------------------------------------------------
	|
	| This option defines the default log channel that gets used when writing
	| messages to the logs. The name specified in this option should match
	| one of the channels defined in the "channels" configuration array.
	|
	*/
	
	'default' => env('LOG_CHANNEL', 'default'),
	
	/*
	|--------------------------------------------------------------------------
	| Log Channels
	|--------------------------------------------------------------------------
	|
	| Here you may configure the log channels for your application. Out of
	| the box, Laravel uses the Monolog PHP logging library. This gives
	| you a variety of powerful log handlers / formatters to utilize.
	|
	| Available Drivers: "single", "daily", "slack", "syslog",
	|                    "errorlog", "monolog",
	|                    "custom", "stack"
	|
	*/
	
	'channels' => [
		'stack' => [
			'driver'            => 'stack',
			'channels'          => ['single'],
			'ignore_exceptions' => false,
		],
		
		'default' => [
			'driver'            => 'stack',
			'channels'          => ['single'],
			'ignore_exceptions' => false,
		],
		
		'single' => [
			'driver' => 'single',
			'path'   => storage_path('logs/laravel.log'),
			'level'  => 'debug',
		],
		
		'critical' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/critical.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Critical->getName()),
		],
		
		'orders' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/orders.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'orders_plex' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/orders.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'import' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/import.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'adv_feed' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/adv_feed.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'events' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/events.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'site' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/site.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'reviews' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/reviews.log'),
			'days'   => 14,
			'level'  => strtolower(Level::Error->getName()),
		],
		
		'daily' => [
			'driver' => 'daily',
			'path'   => storage_path('logs/laravel.log'),
			'level'  => strtolower(Level::Debug->getName()),
			'days'   => 14,
		],
		
		'slack' => [
			'driver'   => 'slack',
			'url'      => env('LOG_SLACK_WEBHOOK_URL'),
			'username' => 'Laravel Log',
			'emoji'    => ':boom:',
			'level'    => 'critical',
		],
		
		'papertrail' => [
			'driver'       => 'monolog',
			'level'        => 'debug',
			'handler'      => SyslogUdpHandler::class,
			'handler_with' => [
				'host' => env('PAPERTRAIL_URL'),
				'port' => env('PAPERTRAIL_PORT'),
			],
		],
		
		'stderr' => [
			'driver'    => 'monolog',
			'handler'   => StreamHandler::class,
			'formatter' => env('LOG_STDERR_FORMATTER'),
			'with'      => [
				'stream' => 'php://stderr',
			],
		],
		
		'syslog' => [
			'driver' => 'syslog',
			'level'  => 'debug',
		],
		
		'errorlog' => [
			'driver' => 'errorlog',
			'level'  => 'debug',
		],
		
		'null' => [
			'driver'  => 'monolog',
			'handler' => NullHandler::class,
		],
		
		'emergency' => [
			'path' => storage_path('logs/laravel.log'),
		],
	],
];
