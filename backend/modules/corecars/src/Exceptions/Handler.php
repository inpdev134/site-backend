<?php

namespace Advensys\Corecar\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;

class Handler extends ExceptionHandler
{
    /**
     *  @inheritDoc
     */
    protected $dontReport = [
        //
    ];
	
	/**
	 *  @inheritDoc
	 */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
