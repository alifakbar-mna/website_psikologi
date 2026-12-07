<?php

use App\Http\Middleware\LoadRoleCatalog;
use App\Http\Middleware\LogVisit;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->preventRequestsDuringMaintenance(
            except: [
                'setup',
                'setup/*',
            ]
        );

        $middleware->web(append: [
            LoadRoleCatalog::class,
            LogVisit::class,
        ]);

        $middleware->alias([
            'permission' => RequirePermission::class,
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(
            function (
                ValidationException $exception,
                Request $request
            ) {
                if (
                    ! $request->expectsJson()
                    && $request->hasSession()
                ) {
                    $request->session()->flash(
                        'cms_failed_rules',
                        $exception->validator->failed()
                    );

                    $request->session()->flash(
                        'cms_validation_messages',
                        $exception->errors()
                    );
                }

                return null;
            }
        );

        $exceptions->render(
            function (
                HttpExceptionInterface $exception,
                Request $request
            ) {
                if (
                    in_array(
                        $exception->getStatusCode(),
                        [403, 409, 422],
                        true
                    )
                    && ! $request->expectsJson()
                    && $request->hasSession()
                    && ! $request->routeIs('pdf.stream')
                ) {
                    $message = $exception->getMessage()
                        ?: 'Tindakan tidak dapat diproses. '
                            .'Periksa izin dan isian Anda.';

                    $response = $request->isMethod('GET')
                        ? redirect()->route('home')
                        : back();

                    return $response
                        ->withInput(
                            $request->except([
                                'password',
                                'password_confirmation',
                                '_token',
                            ])
                        )
                        ->with('error', $message);
                }

                return null;
            }
        );

        $exceptions->render(
            function (
                PostTooLargeException $exception,
                Request $request
            ) {
                $message = 'Total data upload melebihi batas server. '
                    .'Kurangi ukuran atau jumlah file, '
                    .'lalu coba kembali.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => $message,
                    ], 413);
                }

                return response()->view(
                    'errors.413',
                    ['message' => $message],
                    413
                );
            }
        );
    })
    ->create();