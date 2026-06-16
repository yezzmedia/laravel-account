<?php

declare(strict_types=1);

namespace YezzMedia\Account\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class SetUserLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Auth::guard(config('account.panel.guard', 'web'))->user();

        if ($user !== null && method_exists($user, 'getAttribute')) {
            $locale = $user->getAttribute('locale');

            if (is_string($locale) && $locale !== '') {
                app()->setLocale($locale);
            }
        }

        return $next($request);
    }
}
