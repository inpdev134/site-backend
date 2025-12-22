<?php

namespace Advensys\Corecar;

use Advensys\Corecar\Listeners\CacheClearSubscriber;
use Advensys\Corecar\Listeners\ConsoleEventSubscriber;
use Advensys\Corecar\Listeners\MonitoringSubscriber;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];
	
	protected $subscribe = [
		ConsoleEventSubscriber::class,
		MonitoringSubscriber::class,
		CacheClearSubscriber::class,
	];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot(): void
    {
		
    }
}
