<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use App\Models\Utility;
use DB;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Super admin
        $superAdminRole = Role::create(
            [
                'name' => 'super admin',
                'created_by' => 0,
            ]
        );

        $superAdmin = User::create(
            [
                'username' => 'Super Admin',
                'name' => 'Super Admin',
                'email' => (string) env('SEED_SUPER_ADMIN_EMAIL', 'admin@example.com'),
                'email_verified_at' => date("H:i:s"),
                'is_certified' => true,
                'password' => Hash::make((string) env('SEED_SUPER_ADMIN_PASSWORD', \Illuminate\Support\Str::random(32))),
                'type' => 'super admin',
                'lang' => 'pt',
                'avatar' => 'avatar.png',
                'created_by' => 0,
            ]
        );
        $superAdmin->assignRole($superAdminRole);

        // usuario padrao

        $ownerRole = Role::create(
            [
                'name' => 'Usuario',
                'created_by' => $superAdmin->id,
            ]
        );

        $owner = User::create(
            [
                'username' => 'owner',
                'name' => 'owner',
                'email' => 'company@example.com',
                'email_verified_at' => date('H:i:s'),
                'is_certified' => true,
                'password' => Hash::make('1234'),
                'type' => 'padrao',
                'lang' => 'pt',
                'title' => '-',
                'avatar' => 'avatar.png',
                'plan' => 1,
                'created_by' => $superAdmin->id,
            ]
        );
        $owner->assignRole($ownerRole);
    }

}
