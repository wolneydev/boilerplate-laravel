<?php

namespace App\Audit\Middleware;

use App\Audit\Context\AuditContext;
use App\Audit\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureAuditContext
{
    public function __construct(
        private readonly AuditContext $auditContext,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->auditContext->start();
        $this->auditContext->setRequest($request);

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->auditContext->setRequest($request);
        $this->auditContext->setResponse($response);
        $this->auditContext->pushToLaravelContext();
        $this->auditLogger->flushDeferred();
    }
}
