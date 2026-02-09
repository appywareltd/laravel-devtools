<?php

namespace Appywareltd\Devtools\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DevtoolsCors
{
    public function handle(Request $request, Closure $next): Response
    {
        // Handle preflight OPTIONS requests
        if ($request->isMethod('OPTIONS')) {
            return $this->addCorsHeaders(response('', 200));
        }

        $response = $next($request);

        return $this->addCorsHeaders($response);
    }

    protected function addCorsHeaders(Response $response): Response
    {
        $allowedOrigins = config('devtools.allowed_origins', '*');

        $response->headers->set('Access-Control-Allow-Origin', $allowedOrigins);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, X-Requested-With');
        $response->headers->set('Access-Control-Max-Age', '86400');

        return $response;
    }
}