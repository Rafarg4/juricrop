<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Empresas a las que tiene acceso cada usuario. Los administradores ven todas sin importar esta tabla.
        Schema::create('user_empresa', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('empresa', 20);
            $table->primary(['user_id', 'empresa']);
        });

        // Los usuarios que ya existen conservan el acceso que tenían (todas las empresas);
        // después el administrador ajusta cada uno.
        $empresas = ['la-reserva', 'los-olivos', 'juridico', 'tembiu'];
        $adminRoleId = DB::table('roles')->where('slug', Role::ADMIN)->value('id');

        DB::table('users')
            ->when($adminRoleId, fn ($q) => $q->where(fn ($q) => $q->whereNull('role_id')->orWhere('role_id', '!=', $adminRoleId)))
            ->orderBy('id')
            ->pluck('id')
            ->each(function ($userId) use ($empresas) {
                foreach ($empresas as $empresa) {
                    DB::table('user_empresa')->insert(['user_id' => $userId, 'empresa' => $empresa]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_empresa');
    }
};
