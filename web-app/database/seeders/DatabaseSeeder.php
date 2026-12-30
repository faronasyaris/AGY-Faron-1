<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\ProvisionNewUserAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        AppSetting::setVal('require_admin_approval', 'true');

        $provisioner = new ProvisionNewUserAccount();

        $admin = User::updateOrCreate(
            ['username' => 'admin-'],
            [
                'name' => 'Administrator',
                'email' => null,
                'password' => Hash::make('hayamwuruk12'),
                'role' => 'admin',
                'status' => 'active',
                'must_change_password' => false,
            ]
        );
        $provisioner->handle($admin);
    }
}
