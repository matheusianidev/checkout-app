<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCheckoutApiClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $clientHeader = (string) $request->header('X-Checkout-Client', '');
        $expectedClient = (string) config('services.checkout.public_client', 'checkout-web');

        if ($clientHeader !== $expectedClient) {
            if ($request->expectsJson()) {
                abort(404);
            }

            return redirect()->route('checkout.demo');
        }

        return $next($request);
    }
}
