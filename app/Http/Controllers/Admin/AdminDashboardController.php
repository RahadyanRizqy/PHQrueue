<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentUser;
use App\Models\Queue;
use App\Models\SchoolClass;
use App\Services\ServiceStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}

    public function index(): View
    {
        $classes = SchoolClass::withCount(['parents', 'queues'])
            ->orderBy('class_name')
            ->get();

        $totalClasses = $classes->count();
        $totalParents = ParentUser::count();
        $totalQueues = Queue::count();

        $recentQueues = Queue::with(['parent', 'schoolClass'])
            ->latest('scanned_at')
            ->limit(8)
            ->get();

        $serviceEnabled = $this->serviceStatus->isEnabled();
        $registrationEnabled = $this->serviceStatus->isRegistrationEnabled();

        return view('admin.dashboard', compact(
            'classes',
            'totalClasses',
            'totalParents',
            'totalQueues',
            'recentQueues',
            'serviceEnabled',
            'registrationEnabled'
        ));
    }

    public function toggleRegistration(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];

        $this->serviceStatus->setRegistrationEnabled($enabled);

        return redirect()
            ->route('admin.dashboard')
            ->with('status', $enabled
                ? 'Pendaftaran wali murid berhasil dibuka. Wali murid dapat membuat akun kembali.'
                : 'Pendaftaran wali murid berhasil ditutup. Login dan layanan wali murid yang sudah terdaftar tetap aktif.');
    }

    public function toggleService(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];

        $this->serviceStatus->setEnabled(
            $enabled,
            $request->hasSession() ? $request->session()->getId() : null
        );

        if (! $enabled) {
            // Jika admin juga sempat login sebagai wali murid di browser yang sama, logout guard parent saja
            $this->serviceStatus->forceLogoutParentRequest($request);
        }

        $message = $enabled
            ? 'Layanan PHQrueue berhasil diaktifkan. Login, pendaftaran, dan portal wali murid kini terbuka kembali.'
            : 'Layanan PHQrueue berhasil dimatikan. Seluruh sesi wali murid telah di-logout paksa dan portal dialihkan ke /off.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'enabled' => $enabled,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.dashboard')
            ->with('status', $message);
    }
}
