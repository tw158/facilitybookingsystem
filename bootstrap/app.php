<?php

use App\Support\InterfaceResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Keep the IFA envelope for errors within the exposed service.
        $exceptions->render(function (\Throwable $exception, Request $request) {
            if ($request->is('api/*')) {
                if ($exception instanceof \Illuminate\Validation\ValidationException) {
                    return InterfaceResponse::make($request, 'F', 422, $exception->getMessage(), ['errors'=>$exception->errors()]);
                }
                if ($exception instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    return InterfaceResponse::make($request, 'F', 404, 'Record not found.');
                }
                $code = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 500;
                return InterfaceResponse::make($request, $code >= 500 ? 'E' : 'F', $code, $code >= 500
                    ? 'The user service is temporarily unavailable.' : 'The user service could not process the request.');
            }
        });
    })->create();
