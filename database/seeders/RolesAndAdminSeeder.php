<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use App\Models\User;

class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Limpia caches de permisos
        app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        // Crea el único rol
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        // Crea (o asegura) el único usuario admin
        $adminEmail = env('ADMIN_EMAIL', 'admin@empresa.com');
        $adminPass  = env('ADMIN_PASSWORD', 'Secret123!'); // cámbialo en .env

        $admin = User::firstOrCreate(
            ['email' => $adminEmail],
            ['name' => 'Administrador', 'password' => Hash::make($adminPass)]
        );

        // Asigna rol admin (y remueve otros si los hubiera)
        $admin->syncRoles([$adminRole]);
    }
}