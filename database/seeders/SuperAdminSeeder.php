<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
    
        $admin = User::firstOrCreate([
            'name' => 'Super Admin',
            'email' => 'majddarouich2005@gmail.com',
            'password' => Hash::Make('00000000'), 
        ]);

        $admin->assignRole($role);
    }
}
