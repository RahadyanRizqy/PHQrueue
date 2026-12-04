<?php

namespace App\Http\Controllers;

use App\Models\ParentUser;
use App\Models\SchoolClass;
use App\Services\ServiceStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ParentAuthController extends Controller
{
    public function __construct(
        protected ServiceStatusService $serviceStatus,
    ) {}
    public function showRegister(): View
    {
        $classes = SchoolClass::orderBy('class_name')->get();

        return view('parent.register', compact('classes'));
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_name' => ['required', 'string', 'max:255'],
            'child_name' => ['required', 'string', 'max:255'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'phone_num' => ['required', 'string', 'max:30'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:parents,email'],
            'password' => ['required', 'string', 'min:6'],
        ], [
            'parent_name.required' => 'Nama Wali Murid wajib diisi.',
            'child_name.required' => 'Nama Siswa wajib diisi.',
            'class_id.required' => 'Kelas wajib dipilih.',
            'class_id.exists' => 'Kelas yang dipilih tidak valid.',
            'phone_num.required' => 'No. HP wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan halaman Login.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
        ]);

        // Aturan bisnis kritis: pendaftaran H-1 HANYA menyimpan ke tabel parents (tabel queues tetap kosong)
        $parent = ParentUser::create([
            'parent_name' => trim($validated['parent_name']),
            'child_name' => trim($validated['child_name']),
            'class_id' => (int) $validated['class_id'],
            'phone_num' => trim($validated['phone_num']),
            'email' => strtolower(trim($validated['email'])),
            'password' => $validated['password'], // otomatis di-hash oleh cast model
        ]);

        return redirect()
            ->route('parent.register')
            ->with('registration_success', true)
            ->with('registered_email', $parent->email);
    }

    public function showLogin(Request $request): View
    {
        return view('parent.login', [
            'prefillEmail' => $request->query('email', old('email')),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        if (Auth::guard('parent')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $request->session()->put(
                ServiceStatusService::SESSION_EPOCH_KEY,
                $this->serviceStatus->sessionEpoch()
            );

            return redirect()->intended(route('parent.dashboard'));
        }

        return back()
            ->withErrors(['email' => 'Email atau password tidak sesuai. Jika lupa password, silakan hubungi Admin sekolah.'])
            ->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('parent')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('parent.login');
    }
}
