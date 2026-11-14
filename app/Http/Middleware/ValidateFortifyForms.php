<?php

namespace App\Http\Middleware;

use App\Http\Requests\RegisterUserRequest;
use App\Http\Requests\ResetPasswordRequest;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateFortifyForms
{
    public function handle(Request $request, Closure $next): Response
    {
        $form = match ($request->route()?->getName()) {
            'register.store' => RegisterUserRequest::class,
            'password.update' => ResetPasswordRequest::class,
            default => null,
        };

        if ($form !== null && $request->user() === null) {
            $request->replace(app($form)->validated());
        }

        if ($request->routeIs('password.confirm.store') && $request->user() !== null) {
            $request->validate(['password' => ['required', 'string']]);
        }

        return $next($request);
    }
}
