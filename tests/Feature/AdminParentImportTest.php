<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\ParentUser;
use App\Models\SchoolClass;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminParentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_import_parent_accounts_from_csv_and_parents_can_login(): void
    {
        $admin = Admin::create([
            'name' => 'Test Administrator',
            'email' => 'admin.test@example.com',
            'password' => 'test-admin-secret',
        ]);
        $csv = "parent name,child name,class of their child,phone num,email,password\nJane Doe,Alex Doe,1A,081234567890,jane@example.com,secret123\n";

        $this->actingAs($admin, 'admin')
            ->post(route('admin.parents.import'), [
                'csv_file' => UploadedFile::fake()->createWithContent('parents.csv', $csv),
            ])
            ->assertRedirect()
            ->assertSessionHas('status', '1 akun wali murid berhasil diimpor.');

        $parent = ParentUser::where('email', 'jane@example.com')->firstOrFail();
        $this->assertSame(SchoolClass::where('class_name', '1A')->value('id'), $parent->class_id);
        $this->assertNotSame('secret123', $parent->password);

        $this->post(route('parent.login.attempt'), [
            'email' => 'jane@example.com',
            'password' => 'secret123',
        ])->assertRedirect(route('parent.dashboard'));
    }

    public function test_import_rejects_invalid_rows_without_creating_any_parents(): void
    {
        $admin = Admin::create([
            'name' => 'Test Administrator',
            'email' => 'admin.test@example.com',
            'password' => 'test-admin-secret',
        ]);
        $csv = "parent name,child name,class of their child,phone num,email,password\nJane Doe,Alex Doe,1A,081234567890,jane@example.com,secret123\nJohn Doe,Sam Doe,99Z,081234567891,john@example.com,secret123\n";

        $this->actingAs($admin, 'admin')
            ->post(route('admin.parents.import'), [
                'csv_file' => UploadedFile::fake()->createWithContent('parents.csv', $csv),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('csv_file');

        $this->assertDatabaseCount('parents', 0);
    }
}
