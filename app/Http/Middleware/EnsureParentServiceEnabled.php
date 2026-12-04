<?php

namespace App\Http\Middleware;

use App\Services\ServiceStatusService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureParentServiceEnabled
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->serviceStatus->isEnabled()) {
            $this->serviceStatus->forceLogoutParentRequest($request);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Layanan PHQrueue sedang tidak tersedia silahkan tunggu lain waktu',
                    'redirect' => route('service.off'),
                ], 503);
            }

            return redirect()->route('service.off');
        }

        // Jika layanan sempat dimatikan lalu dihidupkan kembali, sesi lama sebelum dimatikan tetap dipaksa logout
        if (
            Auth::guard('parent')->check()
            && $request->hasSession()
            && $request->session()->has(ServiceStatusService::SESSION_EPOCH_KEY)
            && (int) $request->session()->get(ServiceStatusService::SESSION_EPOCH_KEY) !== $this->serviceStatus->sessionEpoch()
        ) {
            $this->serviceStatus->forceLogoutParentRequest($request);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Sesi Anda telah berakhir. Silakan login kembali.',
                    'redirect' => route('parent.login'),
                ], 401);
            }

            if ($request->routeIs('parent.login', 'parent.register', 'home')) {
                return $next($request);
            }

            return redirect()->route('parent.login');
        }

        return $next($request);
    }
}
