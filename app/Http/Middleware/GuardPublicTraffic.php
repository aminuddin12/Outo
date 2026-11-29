<?php

namespace App\Http\Middleware;

use App\Services\Security\BotProtectionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuardPublicTraffic
{
    public function __construct(
        private readonly BotProtectionService $botProtectionService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->botProtectionService->inspect($request);

        return $next($request);
    }
}
