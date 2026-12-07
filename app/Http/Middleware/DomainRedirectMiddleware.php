<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DomainRedirectMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        
        // Domain redirect for Railway app
        if (!request()->has('dont_redirec') && $host === 'e7lal-production.up.railway.app') {
            $url = 'https://www.e7lal.com' . $request->getRequestUri();
            return redirect()->to($url, 301);
        }

        // Redirect non-www to www (canonical host)
        // Skip for localhost/IP addresses to avoid breaking local development
        if ($host === 'e7lal.com' && !str_contains($host, 'localhost') && !filter_var($host, FILTER_VALIDATE_IP)) {
            $url = 'https://www.e7lal.com' . $request->getRequestUri();
            return redirect()->to($url, 301);
        }

        return $next($request);
    }
}
