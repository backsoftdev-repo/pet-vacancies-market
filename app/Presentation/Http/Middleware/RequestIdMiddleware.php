<?php

declare(strict_types=1);

namespace App\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** @psalm-suppress UnusedClass */
final class RequestIdMiddleware
{
    public const string HEADER = 'X-Request-Id';

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = $this->requestId($request);

        Log::withContext(['request_id' => $requestId]);

        $response = $next($request);
        $response->headers->set(self::HEADER, $requestId);

        return $response;
    }

    private function requestId(Request $request): string
    {
        $candidate = $request->headers->get(self::HEADER);

        return is_string($candidate) && Str::isUuid($candidate)
            ? $candidate
            : Str::uuid()->toString();
    }
}
