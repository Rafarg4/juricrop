<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Rol del sistema "Carga de datos": agrega registros pero no edita ni elimina.
        if (! DB::table('roles')->where('slug', 'carga')->exists()) {
            DB::table('roles')->insert([
                'name' => 'Carga de datos',
                'slug' => 'carga',
                'description' => 'Solo carga clientes, ventas, pagos y seguimientos nuevos: no edita ni elimina.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('slug', 'carga')->whereNotExists(
            fn ($q) => $q->from('users')->whereColumn('users.role_id', 'roles.id')
        )->delete();
    }
};
