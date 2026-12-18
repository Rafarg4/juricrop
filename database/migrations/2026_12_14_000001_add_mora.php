<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Parámetros generales del sistema (clave/valor).
        Schema::create('ajustes', function (Blueprint $table) {
            $table->string('clave', 60)->primary();
            $table->string('valor')->nullable();
            $table->timestamps();
        });

        DB::table('ajustes')->insert([
            ['clave' => 'mora_activa', 'valor' => '0', 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'mora_tasa_mensual', 'valor' => '3', 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'mora_dias_gracia', 'valor' => '5', 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'mora_tope', 'valor' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        // Condiciones de mora de cada venta (se copian de los parámetros al crearla).
        Schema::table('ventas', function (Blueprint $table) {
            $table->decimal('mora_tasa', 6, 3)->default(0)->after('tasa_interes');      // % mensual
            $table->unsignedSmallInteger('mora_dias_gracia')->default(0)->after('mora_tasa');
            $table->decimal('mora_tope', 6, 2)->nullable()->after('mora_dias_gracia'); // % máx. sobre la cuota
        });

        // Mora cobrada / condonada en cada pago.
        Schema::table('pagos', function (Blueprint $table) {
            $table->decimal('mora', 15, 2)->default(0)->after('monto');
            $table->decimal('mora_condonada', 15, 2)->default(0)->after('mora');
            $table->string('motivo_condonacion')->nullable()->after('mora_condonada');
        });

        Schema::table('pago_cuota', function (Blueprint $table) {
            $table->decimal('mora', 15, 2)->default(0)->after('monto');
            $table->decimal('mora_condonada', 15, 2)->default(0)->after('mora');
        });
    }

    public function down(): void
    {
        Schema::table('pago_cuota', fn (Blueprint $t) => $t->dropColumn(['mora', 'mora_condonada']));
        Schema::table('pagos', fn (Blueprint $t) => $t->dropColumn(['mora', 'mora_condonada', 'motivo_condonacion']));
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn(['mora_tasa', 'mora_dias_gracia', 'mora_tope']));
        Schema::dropIfExists('ajustes');
    }
};
