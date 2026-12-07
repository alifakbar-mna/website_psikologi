<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequirePermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ) {
        if (
            $permission === 'upload'
            && ! $request->user()?->permits('upload')
        ) {
            return redirect()->route('home')->with(
                'error',
                'Fitur upload belum diizinkan untuk akun Anda.'
            );
        }

        abort_unless(
            $request->user()?->permits($permission),
            403,
            'Anda tidak memiliki izin untuk fitur ini.'
        );

        return $next($request);
    }
}