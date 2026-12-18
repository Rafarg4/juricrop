<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // general = cartera compartida (La Reserva, Los Olivos, Jurídico) · tembiu = aparte.
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('grupo', 20)->default('general')->after('id');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropUnique('clientes_documento_unique');
            $table->unique(['grupo', 'documento']);
        });

        // A qué empresas pertenece cada cliente (puede ser más de una).
        Schema::create('cliente_empresa', function (Blueprint $table) {
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->string('empresa', 20);
            $table->primary(['cliente_id', 'empresa']);
            $table->index('empresa');
        });

        // Todo lo cargado hasta ahora es de La Reserva.
        DB::table('clientes')->orderBy('id')->pluck('id')->each(fn ($id) => DB::table('cliente_empresa')
            ->insert(['cliente_id' => $id, 'empresa' => 'la-reserva']));
    }

    public function down(): void
    {
        Schema::dropIfExists('cliente_empresa');

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropUnique(['grupo', 'documento']);
            $table->unique('documento');
            $table->dropColumn('grupo');
        });
    }
};
