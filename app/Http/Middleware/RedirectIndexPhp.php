<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The web server also answers on /index.php/{path}, where every link and the
 * canonical keep the prefix: a second, indexable copy of the site.
 */
final class RedirectIndexPhp
{
    private const PREFIX = '#^(?:/+index(?:\.|%2e)php(?=$|[/?]))+#i';

    public function handle(Request $request, Closure $next): Response
    {
        $uri = (string) $request->server('REQUEST_URI');

        if (! preg_match(self::PREFIX, $uri)) {
            return $next($request);
        }

        // One leading slash only: "//host" would send the visitor to another site.
        // A relative Location, because url() would put /index.php back.
        return new RedirectResponse('/'.ltrim((string) preg_replace(self::PREFIX, '', $uri), '/\\'), 301);
    }
}
