<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = Role::updateOrCreate(['slug' => Role::ADMIN], [
            'name' => 'Administrador',
            'description' => 'Acceso total al panel: gestiona usuarios y roles.',
        ]);

        Role::updateOrCreate(['slug' => Role::DEVELOPER], [
            'name' => 'Desarrollador',
            'description' => 'Acceso al panel para tareas técnicas, sin gestión de usuarios ni roles.',
        ]);

        User::firstOrCreate(['email' => 'admin@juricorp.com'], [
            'name' => 'Administrador',
            'password' => 'admin123',
            'role_id' => $admin->id,
            'active' => true,
        ]);
    }
}
