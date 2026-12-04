<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ParentUser;
use App\Models\Queue;
use App\Models\SchoolClass;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PHQrueueFlowTest extends TestCase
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

    public function test_seeder_creates_exact_14_classes_with_empty_admins_and_queues(): void
    {
        $expectedClasses = [
            '1A', '1B', '1C',
            '2A', '2B',
            '3A', '3B', '3C',
            '4A', '4B',
            '5A', '5B',
            '6A', '6B',
        ];

        $classes = SchoolClass::orderBy('class_name')->get();
        $this->assertCount(14, $classes);
        $this->assertSame($expectedClasses, $classes->pluck('class_name')->all());
        $this->assertCount(14, $classes->pluck('class_code')->unique());

        // Pastikan seeder tidak menanam akun admin hardcoded
        $this->assertDatabaseCount('admins', 0);

        // Pastikan login form menerima akun admin yang dibuat manual di database
        $admin = $this->createTestAdmin();
        $this->assertTrue(Hash::check('test-admin-secret', $admin->password));

        $this->post(route('admin.login.attempt'), [
            'email' => 'admin.test@example.com',
            'password' => 'test-admin-secret',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseCount('queues', 0);
    }

    public function test_parent_registration_stores_only_in_parents_and_keeps_queues_empty(): void
    {
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $response = $this->post(route('parent.register.store'), [
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'class_id' => $class2A->id,
            'phone_num' => '081234567890',
            'email' => 'agus@example.com',
            'password' => '123456',
        ]);

        $response->assertRedirect(route('parent.register'));
        $response->assertSessionHas('registration_success', true);

        $page = $this->get(route('parent.register'));
        $page->assertOk();
        $page->assertSee('Data tersimpan');

        $parent = ParentUser::where('email', 'agus@example.com')->first();
        $this->assertNotNull($parent);
        $this->assertSame('Roy Suryo', $parent->parent_name);
        $this->assertSame('Rey Suryo', $parent->child_name);
        $this->assertSame($class2A->id, $parent->class_id);
        $this->assertNotSame('123456', $parent->password);
        $this->assertTrue(Hash::check('123456', $parent->password));

        // Aturan bisnis kritis: tabel queues wajib tetap kosong saat pendaftaran
        $this->assertDatabaseCount('queues', 0);
    }

    public function test_parent_scan_rejects_wrong_class_qr_code_with_exact_message(): void
    {
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $class1A = SchoolClass::where('class_name', '1A')->firstOrFail();

        $parent = ParentUser::create([
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'phone_num' => '081234567890',
            'email' => 'agus@example.com',
            'password' => '1234',
            'class_id' => $class2A->id,
        ]);

        // Scan via form POST dengan class_code kelas lain (1A)
        $response = $this->actingAs($parent, 'parent')
            ->post(route('parent.queue.scan'), [
                'class_code' => $class1A->class_code,
            ]);

        $response->assertSessionHasErrors([
            'class_code' => 'Salah kelas — silakan scan QR code kelas yang sesuai',
        ]);

        // Scan via AJAX JSON (seperti html5-qrcode) dengan kode tidak dikenal
        $jsonResponse = $this->actingAs($parent, 'parent')
            ->postJson(route('parent.queue.scan'), [
                'class_code' => 'INVALID-CODE-999',
            ]);

        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonValidationErrors([
            'class_code' => 'Salah kelas — silakan scan QR code kelas yang sesuai',
        ]);

        $this->assertDatabaseCount('queues', 0);
    }

    public function test_parent_scan_valid_class_issues_2_digit_queue_png_and_is_idempotent(): void
    {
        Storage::fake('public');

        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $class3B = SchoolClass::where('class_name', '3B')->firstOrFail();

        $parent1 = ParentUser::create([
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'phone_num' => '081234567890',
            'email' => 'agus@example.com',
            'password' => '1234',
            'class_id' => $class2A->id,
        ]);

        $parent2 = ParentUser::create([
            'parent_name' => 'Siti Rahma',
            'child_name' => 'Budi Santoso',
            'phone_num' => '081298765432',
            'email' => 'siti@example.com',
            'password' => '1234',
            'class_id' => $class2A->id,
        ]);

        $parent3 = ParentUser::create([
            'parent_name' => 'Dedi Kurniawan',
            'child_name' => 'Citra Dewi',
            'phone_num' => '081355556666',
            'email' => 'dedi@example.com',
            'password' => '1234',
            'class_id' => $class3B->id,
        ]);

        // Parent 1 scan kelas 2A -> mendapat 01
        $this->actingAs($parent1, 'parent')
            ->post(route('parent.queue.scan'), ['class_code' => $class2A->class_code])
            ->assertRedirect(route('parent.dashboard'));

        $queue1 = Queue::where('parent_id', $parent1->id)->firstOrFail();
        $this->assertSame(1, $queue1->queue_number);
        $this->assertSame('01', $queue1->formatted_number);
        $this->assertNotNull($queue1->ticket_image_path);
        Storage::disk('public')->assertExists($queue1->ticket_image_path);

        $pngBytes = Storage::disk('public')->get($queue1->ticket_image_path);
        $imgInfo = getimagesizefromstring($pngBytes);
        $this->assertNotFalse($imgInfo);
        $this->assertSame('image/png', $imgInfo['mime']);

        // Scan ulang oleh Parent 1 -> mengembalikan nomor 01 yang sama (anti-duplikat)
        $this->actingAs($parent1, 'parent')
            ->postJson(route('parent.queue.scan'), ['class_code' => $class2A->class_code])
            ->assertOk()
            ->assertJsonPath('queue.formatted_number', '01');

        $this->assertDatabaseCount('queues', 1);

        // Download PNG Queue Card
        $download = $this->actingAs($parent1, 'parent')->get(route('parent.queue.download'));
        $download->assertOk();
        $download->assertHeader('content-type', 'image/png');

        // Parent 2 di kelas 2A -> mendapat 02
        $this->actingAs($parent2, 'parent')
            ->post(route('parent.queue.scan'), ['class_code' => $class2A->class_code])
            ->assertRedirect(route('parent.dashboard'));

        $queue2 = Queue::where('parent_id', $parent2->id)->firstOrFail();
        $this->assertSame(2, $queue2->queue_number);
        $this->assertSame('02', $queue2->formatted_number);

        // Parent 3 di kelas 3B -> mulai dari 01 secara terpisah per kelas
        $this->actingAs($parent3, 'parent')
            ->post(route('parent.queue.scan'), ['class_code' => $class3B->class_code])
            ->assertRedirect(route('parent.dashboard'));

        $queue3 = Queue::where('parent_id', $parent3->id)->firstOrFail();
        $this->assertSame(1, $queue3->queue_number);
        $this->assertSame('01', $queue3->formatted_number);
    }

    public function test_admin_can_search_parent_and_reset_password_directly_without_email(): void
    {
        Mail::fake();

        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $parent = ParentUser::create([
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'phone_num' => '081234567890',
            'email' => 'agus.lupa@example.com',
            'password' => 'lama123',
            'class_id' => $class2A->id,
        ]);

        // Admin mencari wali murid dan melihat email login
        $searchPage = $this->actingAs($admin, 'admin')
            ->get(route('admin.parents.index', ['q' => 'agus.lupa']));
        $searchPage->assertOk();
        $searchPage->assertSee('Roy Suryo');
        $searchPage->assertSee('agus.lupa@example.com');

        // Admin reset password langsung tanpa kirim email verifikasi
        $resetResponse = $this->actingAs($admin, 'admin')
            ->patch(route('admin.parents.reset-password', $parent), [
                'new_password' => 'baru2026',
            ]);

        $resetResponse->assertRedirect();
        Mail::assertNothingSent();

        // Wali murid langsung bisa login dengan password baru
        $this->post(route('parent.login.attempt'), [
            'email' => 'agus.lupa@example.com',
            'password' => 'baru2026',
        ])->assertRedirect(route('parent.dashboard'));
    }

    public function test_admin_can_view_classes_and_download_qr_png(): void
    {
        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Kelas 1A')
            ->assertSee('Kelas 6B')
            ->assertSee($class2A->class_code);

        $qrResponse = $this->actingAs($admin, 'admin')
            ->get(route('admin.classes.qr-download', $class2A));

        $qrResponse->assertOk();
        $qrResponse->assertHeader('content-type', 'image/png');

        $imgInfo = getimagesizefromstring($qrResponse->getContent());
        $this->assertNotFalse($imgInfo);
        $this->assertSame('image/png', $imgInfo['mime']);
    }

    public function test_admin_queue_modification_checks_duplicate_resyncs_png_and_can_delete(): void
    {
        Storage::fake('public');

        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        $parent1 = ParentUser::create([
            'parent_name' => 'Roy Suryo',
            'child_name' => 'Rey Suryo',
            'phone_num' => '081234567890',
            'email' => 'agus@example.com',
            'password' => '1234',
            'class_id' => $class2A->id,
        ]);

        $parent2 = ParentUser::create([
            'parent_name' => 'Siti Rahma',
            'child_name' => 'Budi Santoso',
            'phone_num' => '081298765432',
            'email' => 'siti@example.com',
            'password' => '1234',
            'class_id' => $class2A->id,
        ]);

        $this->actingAs($parent1, 'parent')->post(route('parent.queue.scan'), ['class_code' => $class2A->class_code]);
        $this->actingAs($parent2, 'parent')->post(route('parent.queue.scan'), ['class_code' => $class2A->class_code]);

        $queue1 = Queue::where('parent_id', $parent1->id)->firstOrFail();
        $queue2 = Queue::where('parent_id', $parent2->id)->firstOrFail();
        $oldImagePath = $queue1->ticket_image_path;

        // Coba ubah antrean Parent 1 menjadi nomor 2 (duplikat di kelas 2A) -> harus ditolak
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.queues.update', $queue1), ['queue_number' => 2])
            ->assertSessionHasErrors('queue_number');

        $this->assertSame(1, $queue1->fresh()->queue_number);

        // Ubah antrean Parent 1 menjadi nomor 15 -> berhasil & sinkronisasi ulang PNG Queue Card
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.queues.update', $queue1), ['queue_number' => 15])
            ->assertSessionHasNoErrors();

        $queue1->refresh();
        $this->assertSame(15, $queue1->queue_number);
        $this->assertSame('15', $queue1->formatted_number);
        $this->assertNotSame($oldImagePath, $queue1->ticket_image_path);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($queue1->ticket_image_path);

        // Hapus entri antrean error (Parent 2)
        $queue2Path = $queue2->ticket_image_path;
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.queues.destroy', $queue2))
            ->assertRedirect();

        $this->assertDatabaseMissing('queues', ['id' => $queue2->id]);
        Storage::disk('public')->assertMissing($queue2Path);
    }

    public function test_admin_can_create_edit_bulk_delete_parents_and_manually_add_queues(): void
    {
        Storage::fake('public');

        $admin = $this->createTestAdmin();
        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();

        // 1. Admin tambah akun wali murid (queues tetap kosong)
        $this->actingAs($admin, 'admin')
            ->post(route('admin.parents.store'), [
                'parent_name' => 'Budi Hartono',
                'child_name' => 'Raka Hartono',
                'class_id' => $class2A->id,
                'phone_num' => '081111111111',
                'email' => 'budi@example.com',
                'password' => '654321',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.parents.store'), [
                'parent_name' => 'Rina Sari',
                'child_name' => 'Dina Sari',
                'class_id' => $class2A->id,
                'phone_num' => '082222222222',
                'email' => 'rina@example.com',
                'password' => '654321',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('parents', 2);
        $this->assertDatabaseCount('queues', 0);

        $parent1 = ParentUser::where('email', 'budi@example.com')->firstOrFail();
        $parent2 = ParentUser::where('email', 'rina@example.com')->firstOrFail();

        // 2. Admin tambah antrean manual otomatis (nomor 01) + nomor kustom (05) + cek anti-duplikat
        $this->actingAs($admin, 'admin')
            ->post(route('admin.queues.store'), [
                'parent_id' => $parent1->id,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $queue1 = Queue::where('parent_id', $parent1->id)->firstOrFail();
        $this->assertSame('01', $queue1->formatted_number);
        Storage::disk('public')->assertExists($queue1->ticket_image_path);

        // Coba tambah Parent 2 dengan nomor 1 (duplikat di kelas 2A) -> ditolak
        $this->actingAs($admin, 'admin')
            ->post(route('admin.queues.store'), [
                'parent_id' => $parent2->id,
                'queue_number' => 1,
            ])
            ->assertSessionHasErrors('queue_number');

        // Tambah Parent 2 dengan nomor kustom 5 -> jadi 05 + PNG dibuat
        $this->actingAs($admin, 'admin')
            ->post(route('admin.queues.store'), [
                'parent_id' => $parent2->id,
                'queue_number' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $queue2 = Queue::where('parent_id', $parent2->id)->firstOrFail();
        $this->assertSame('05', $queue2->formatted_number);
        Storage::disk('public')->assertExists($queue2->ticket_image_path);

        // 3. Bulk hapus semua wali murid -> menghapus semua parents, queues, dan PNG
        $img1 = $queue1->ticket_image_path;
        $img2 = $queue2->ticket_image_path;

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.parents.destroy-all'))
            ->assertRedirect();

        $this->assertDatabaseCount('parents', 0);
        $this->assertDatabaseCount('queues', 0);
        Storage::disk('public')->assertMissing($img1);
        Storage::disk('public')->assertMissing($img2);
    }
}
