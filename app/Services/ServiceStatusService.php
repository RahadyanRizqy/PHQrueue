<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\ParentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ServiceStatusService
{
    public const KEY_ENABLED = 'parent_service_enabled';

    public const KEY_SESSION_EPOCH = 'parent_session_epoch';

    public const KEY_REGISTRATION_ENABLED = 'parent_registration_enabled';

    public const SESSION_EPOCH_KEY = 'parent_session_epoch';

    public function isEnabled(): bool
    {
        try {
            $value = AppSetting::query()
                ->where('key', self::KEY_ENABLED)
                ->value('value');

            if ($value === null) {
                return true;
            }

            return $value === '1';
        } catch (Throwable) {
            return true;
        }
    }

    public function sessionEpoch(): int
    {
        try {
            $value = AppSetting::query()
                ->where('key', self::KEY_SESSION_EPOCH)
                ->value('value');

            return $value !== null ? (int) $value : 0;
        } catch (Throwable) {
            return 0;
        }
    }

    public function isRegistrationEnabled(): bool
    {
        try {
            $value = AppSetting::query()
                ->where('key', self::KEY_REGISTRATION_ENABLED)
                ->value('value');

            return $value === null || $value === '1';
        } catch (Throwable) {
            return true;
        }
    }

    public function setRegistrationEnabled(bool $enabled): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => self::KEY_REGISTRATION_ENABLED],
            ['value' => $enabled ? '1' : '0']
        );
    }

    public function setEnabled(bool $enabled, ?string $currentSessionId = null): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => self::KEY_ENABLED],
            ['value' => $enabled ? '1' : '0']
        );

        if (! $enabled) {
            $nextEpoch = $this->sessionEpoch() + 1;

            AppSetting::query()->updateOrCreate(
                ['key' => self::KEY_SESSION_EPOCH],
                ['value' => (string) $nextEpoch]
            );

            $this->invalidateAllParentSessions($currentSessionId);
        }
    }

    public function forceLogoutParentRequest(Request $request): void
    {
        if (Auth::guard('parent')->check()) {
            Auth::guard('parent')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->forget([
                Auth::guard('parent')->getName(),
                self::SESSION_EPOCH_KEY,
                'url.intended',
            ]);

            if (! Auth::guard('admin')->check()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
        }
    }

    protected function invalidateAllParentSessions(?string $currentSessionId = null): void
    {
        // Hapus semua remember_token wali murid agar cookie "Ingat saya" tidak bisa auto-login kembali
        ParentUser::query()
            ->whereNotNull('remember_token')
            ->update(['remember_token' => null]);

        if (config('session.driver') !== 'database') {
            return;
        }

        $table = (string) config('session.table', 'sessions');
        $connection = config('session.connection');

        try {
            if (! Schema::connection($connection)->hasTable($table)) {
                return;
            }

            $parentGuardKey = Auth::guard('parent')->getName();
            $adminGuardKey = Auth::guard('admin')->getName();

            $sessions = DB::connection($connection)
                ->table($table)
                ->select(['id', 'payload'])
                ->get();

            $idsToDelete = [];

            foreach ($sessions as $session) {
                $decoded = $this->decodeSessionPayload((string) $session->payload);
                if (! is_array($decoded)) {
                    continue;
                }

                if (! array_key_exists($parentGuardKey, $decoded)) {
                    continue;
                }

                // Jangan hapus session jika milik admin atau session aktif admin saat ini
                if (array_key_exists($adminGuardKey, $decoded) || ($currentSessionId !== null && $session->id === $currentSessionId)) {
                    unset($decoded[$parentGuardKey], $decoded[self::SESSION_EPOCH_KEY]);

                    DB::connection($connection)
                        ->table($table)
                        ->where('id', $session->id)
                        ->update([
                            'payload' => $this->encodeSessionPayload($decoded),
                        ]);

                    continue;
                }

                $idsToDelete[] = $session->id;
            }

            if ($idsToDelete !== []) {
                DB::connection($connection)
                    ->table($table)
                    ->whereIn('id', $idsToDelete)
                    ->delete();
            }
        } catch (Throwable) {
            // Middleware tetap menjamin force-logout pada setiap request wali murid
        }
    }

    protected function decodeSessionPayload(string $payload): ?array
    {
        $raw = base64_decode($payload, true);
        if ($raw === false) {
            return null;
        }

        if (config('session.serialization', 'php') === 'json') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : null;
        }

        $decoded = @unserialize($raw, ['allowed_classes' => false]);

        return is_array($decoded) ? $decoded : null;
    }

    protected function encodeSessionPayload(array $data): string
    {
        if (config('session.serialization', 'php') === 'json') {
            return base64_encode((string) json_encode($data));
        }

        return base64_encode(serialize($data));
    }
}
