<?php

namespace App\Http\Middleware;

use App\Services\ServiceStatusService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParentRegistrationIsEnabled
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}

    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        if (! $this->serviceStatus->isRegistrationEnabled()) {
            return redirect()
                ->route('parent.login')
                ->with('status', 'Masa pendaftaran wali murid sudah berakhir. Silakan login bila sudah memiliki akun.');
        }

        return $next($request);
    }
}
