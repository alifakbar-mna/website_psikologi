<?php

namespace App\Http\Middleware;

use App\Support\RoleCatalog;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class LoadRoleCatalog
{
    public function handle(Request $request, Closure $next)
    {
        app(RoleCatalog::class)->refresh();

        if ($request->session()->has('cms_validation_messages')) {
            $bag = new ViewErrorBag;

            $bag->put(
                'default',
                new MessageBag(
                    $request->session()->get('cms_validation_messages')
                )
            );

            view()->share('errors', $bag);
        }

        $response = $next($request);

        if (
            $response instanceof RedirectResponse
            && in_array(
                'errors',
                $request->session()->get('_flash.new', []),
                true
            )
        ) {
            $bag = $request->session()->get('errors');

            if ($bag instanceof ViewErrorBag) {
                $request->session()->flash(
                    'cms_validation_messages',
                    $bag->getMessages()
                );
            }
        }

        return $response;
    }
}