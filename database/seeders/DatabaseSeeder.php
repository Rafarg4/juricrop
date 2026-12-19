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
            'description' => 'Acceso total, como el administrador, más la configuración del sistema (migraciones).',
        ]);

        Role::updateOrCreate(['slug' => Role::CARGA], [
            'name' => 'Carga de datos',
            'description' => 'Solo carga clientes, ventas, pagos y seguimientos nuevos: no edita ni elimina.',
        ]);

        User::firstOrCreate(['email' => 'admin@juricorp.com'], [
            'name' => 'Administrador',
            'password' => 'admin123',
            'role_id' => $admin->id,
            'active' => true,
        ]);
    }
}
