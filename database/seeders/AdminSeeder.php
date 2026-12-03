<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Admin::where('email', 'admin@phqrueue.local')->delete();

        Admin::updateOrCreate(
            ['email' => 'admin@local'],
            [
                'name' => 'Administrator PHQrueue',
                'password' => 'SudoesL337',
            ]
        );
    }
}
