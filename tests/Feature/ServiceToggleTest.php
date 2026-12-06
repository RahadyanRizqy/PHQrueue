<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ParentUser;
use App\Models\SchoolClass;
use App\Services\ServiceStatusService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ServiceToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function createTestAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Test Administrator',
            'email' => 'admin.test@example.com',
            'password' => 'test-admin-secret',
        ]);
    }

    public function test_admin_dashboard_displays_service_switch_and_can_disable_and_enable_service(): void
    {
        $admin = $this->createTestAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Layanan Aktif (ON)')
            ->assertSee('role="switch"', false)
            ->assertSee('aria-checked="true"', false);

        // Matikan layanan
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.service.toggle'), ['enabled' => 0])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $this->assertFalse(app(ServiceStatusService::class)->isEnabled());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Layanan Dimatikan (OFF)')
            ->assertSee('aria-checked="false"', false);

        // Hidupkan layanan kembali
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.service.toggle'), ['enabled' => 1])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $this->assertTrue(app(ServiceStatusService::class)->isEnabled());

        // Uji toggle via AJAX JSON (digunakan saat drag/klik slide switch di browser)
        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.service.toggle'), ['enabled' => 0])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'enabled' => false,
            ]);

        $this->assertFalse(app(ServiceStatusService::class)->isEnabled());
    }

    public function test_when_service_disabled_public_login_and_register_redirect_to_off_with_exact_message(): void
    {
        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.service.toggle'), ['enabled' => 0])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('home'))->assertRedirect(route('service.off'));
        $this->get(route('parent.login'))->assertRedirect(route('service.off'));
        $this->get(route('parent.register'))->assertRedirect(route('service.off'));

        $this->post(route('parent.register.store'), [
            'parent_name' => 'Budi Santoso',
            'child_name' => 'Andi Santoso',
            'class_id' => $class2A->id,
            'phone_num' => '081234567890',
            'email' => 'budi@example.com',
            'password' => '123456',
        ])->assertRedirect(route('service.off'));

        $this->assertDatabaseCount('parents', 0);

        $this->post(route('parent.login.attempt'), [
            'email' => 'budi@example.com',
            'password' => '123456',
        ])->assertRedirect(route('service.off'));

        // Halaman /off menampilkan pesan fallback persis sesuai kebutuhan
        $this->get(route('service.off'))
            ->assertOk()
            ->assertSee('Layanan PHQrueue sedang tidak tersedia silahkan tunggu lain waktu');

        // Portal admin tetap berjalan normal
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_logged_in_parent_is_force_logged_out_and_redirected_to_off_when_service_disabled(): void
    {
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $parent = ParentUser::create([
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'phone_num' => '081234567890',
            'email' => 'roy@example.com',
            'password' => '123456',
            'class_id' => $class2A->id,
        ]);

        // Wali murid login normal dengan remember me
        $this->post(route('parent.login.attempt'), [
            'email' => 'roy@example.com',
            'password' => '123456',
            'remember' => '1',
        ])->assertRedirect(route('parent.dashboard'));

        $this->assertAuthenticatedAs($parent, 'parent');
        $this->assertNotNull($parent->fresh()->remember_token);

        // Admin mematikan layanan dari sesi lain
        app(ServiceStatusService::class)->setEnabled(false);

        // remember_token langsung dihapus
        $this->assertNull($parent->fresh()->remember_token);

        // Request ke dashboard wali murid langsung force-logout dan redirect ke /off
        $this->get(route('parent.dashboard'))
            ->assertRedirect(route('service.off'));

        $this->assertGuest('parent');

        // AJAX scan QR saat layanan dimatikan juga force-logout dan mengembalikan 503 + redirect /off
        $this->actingAs($parent, 'parent')
            ->postJson(route('parent.queue.scan'), [
                'class_code' => $class2A->class_code,
            ])
            ->assertStatus(503)
            ->assertJson([
                'ok' => false,
                'message' => 'Layanan PHQrueue sedang tidak tersedia silahkan tunggu lain waktu',
                'redirect' => route('service.off'),
            ]);

        $this->assertGuest('parent');
    }

    public function test_parent_logged_in_before_service_disable_stays_logged_out_after_service_reenabled(): void
    {
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $parent = ParentUser::create([
            'parent_name' => 'Siti Rahma',
            'child_name' => 'Budi Santoso',
            'phone_num' => '081298765432',
            'email' => 'siti@example.com',
            'password' => '123456',
            'class_id' => $class2A->id,
        ]);

        // Login sebelum layanan dimatikan
        $this->post(route('parent.login.attempt'), [
            'email' => 'siti@example.com',
            'password' => '123456',
        ])->assertRedirect(route('parent.dashboard'));

        $this->assertAuthenticatedAs($parent, 'parent');

        // Admin mematikan layanan lalu menghidupkannya kembali
        $serviceStatus = app(ServiceStatusService::class);
        $serviceStatus->setEnabled(false);
        $serviceStatus->setEnabled(true);

        // Sesi lama wali murid tetap dipaksa logout walau layanan sudah aktif kembali
        $this->get(route('parent.dashboard'))
            ->assertRedirect(route('parent.login'));

        $this->assertGuest('parent');

        // Setelah login ulang, layanan berjalan normal dan /off redirect ke home
        $this->post(route('parent.login.attempt'), [
            'email' => 'siti@example.com',
            'password' => '123456',
        ])->assertRedirect(route('parent.dashboard'));

        $this->get(route('parent.dashboard'))->assertOk();
        $this->get(route('service.off'))->assertRedirect(route('home'));
    }

    public function test_admin_stays_logged_in_when_toggling_service_off_even_if_parent_guard_was_also_logged_in(): void
    {
        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $parent = ParentUser::create([
            'parent_name' => 'Dedi Kurniawan',
            'child_name' => 'Citra Dewi',
            'phone_num' => '081355556666',
            'email' => 'dedi@example.com',
            'password' => '123456',
            'class_id' => $class2A->id,
        ]);

        Auth::guard('parent')->login($parent);
        Auth::guard('admin')->login($admin);

        $this->patch(route('admin.service.toggle'), ['enabled' => 0])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
        $this->assertGuest('parent');
    }

    public function test_admin_can_close_registration_without_affecting_login_or_parent_service(): void
    {
        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $parent = ParentUser::create([
            'parent_name' => 'Siti Rahma',
            'child_name' => 'Budi Santoso',
            'phone_num' => '081298765432',
            'email' => 'siti@example.com',
            'password' => '123456',
            'class_id' => $class2A->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.registration.toggle'), ['enabled' => 0])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('status');

        $this->assertTrue(app(ServiceStatusService::class)->isEnabled());
        $this->assertFalse(app(ServiceStatusService::class)->isRegistrationEnabled());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pendaftaran Ditutup')
            ->assertSee('Buka pendaftaran');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pendaftaran telah ditutup')
            ->assertSee('Pendaftaran tidak tersedia');

        $this->get(route('parent.register'))
            ->assertRedirect(route('parent.login'))
            ->assertSessionHas('status', 'Masa pendaftaran wali murid sudah berakhir. Silakan login bila sudah memiliki akun.');

        $this->post(route('parent.register.store'), [
            'parent_name' => 'Budi Santoso',
            'child_name' => 'Andi Santoso',
            'class_id' => $class2A->id,
            'phone_num' => '081234567890',
            'email' => 'budi@example.com',
            'password' => '123456',
        ])->assertRedirect(route('parent.login'))
            ->assertSessionHas('status', 'Masa pendaftaran wali murid sudah berakhir. Silakan login bila sudah memiliki akun.');

        $this->assertDatabaseCount('parents', 1);

        $this->post(route('parent.login.attempt'), [
            'email' => $parent->email,
            'password' => '123456',
        ])->assertRedirect(route('parent.dashboard'));

        $this->post(route('parent.logout'))->assertRedirect(route('parent.login'));

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.registration.toggle'), ['enabled' => 1])
            ->assertRedirect(route('admin.dashboard'));

        $this->get(route('parent.register'))->assertOk();
    }
}
