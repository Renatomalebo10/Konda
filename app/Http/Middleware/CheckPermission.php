<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permissao): Response
    {
        if (! Auth::check() || ! Auth::user()->temPermissao($permissao)) {
            abort(403, 'Você não tem permissão para aceder a este recurso.');
        }

        return $next($request);
    }
}
