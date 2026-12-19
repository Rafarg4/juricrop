<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // El desarrollador pasa a tener todo lo del administrador más la configuración del sistema.
        DB::table('roles')->where('slug', 'desarrollador')->update([
            'description' => 'Acceso total, como el administrador, más la configuración del sistema (migraciones).',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('roles')->where('slug', 'desarrollador')->update([
            'description' => 'Acceso al panel para tareas técnicas, sin gestión de usuarios ni roles.',
            'updated_at' => now(),
        ]);
    }
};
