<?php

use App\Application;
use App\Http\Middleware\CheckException;
use App\Http\Middleware\MacrosOverwrite;
use App\Http\Middleware\Profiling;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$app = Application::configure(basePath: SITE_BASE_PATH)
                  ->withRouting(
	                  web: __DIR__ . '/../routes/web.php',
	                  commands: __DIR__ . '/../routes/console.php',
	                  health: '/up',
                  )
                  ->withMiddleware(function (Middleware $middleware) {
	                  $middleware->validateCsrfTokens(except: [
		                  '/backend/take-feed',
		                  '/backend/adv-feed',
		                  '/backend/cc',
		                  '/backend/get-car-id',
	                  ]);
	                  
	                  $middleware->append(MacrosOverwrite::class)
	                             ->append(Profiling::class)
	                             ->append(CheckException::class);
                  })
                  ->withExceptions(function (Exceptions $exceptions) {
					  $exceptions->render(function (Throwable $e, Request $request) {
						  $status = ($e instanceof NotFoundHttpException) ? 404 : 500;

						  if ($status >= 500) {
							  report($e);
						  }

						  $payload = [
							  'message' => ($status === 404 || config('app.debug'))
								  ? $e->getMessage()
								  : 'Server Error',
						  ];

						  if (config('app.debug')) {
							  $payload['file'] = $e->getFile();
							  $payload['line'] = $e->getLine();
						  }

						  return response()->json($payload, $status);
					  });
                  })
                  ->create();

return $app;
