<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Stancl\Tenancy\Tenancy;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedById;

class InitializeTenancyBySession
{
    protected Tenancy $tenancy;

    public function __construct(Tenancy $tenancy)
    {
        $this->tenancy = $tenancy;
    }

    /**
     * Handle an incoming request.
     *
     * Initialize tenancy based on the tenant_id stored in the session.
     * This allows users to switch between workspaces without subdomains.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if there's a tenant_id in the session
        $tenantId = $request->session()->get('tenant_id');

        if ($tenantId) {
            try {
                // Initialize tenancy for this tenant
                $this->tenancy->initialize($tenantId);
            } catch (TenantCouldNotBeIdentifiedById $e) {
                // Tenant not found - clear the session and continue in central context
                $request->session()->forget('tenant_id');
            }
        }

        // If no tenant_id in session, we stay in central context
        return $next($request);
    }
}
