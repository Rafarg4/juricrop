<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Marca las ventas y pagos traídos de planillas anteriores (se muestran como "Migrado"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', fn (Blueprint $t) => $t->boolean('migrado')->default(false)->after('estado'));
        Schema::table('pagos', fn (Blueprint $t) => $t->boolean('migrado')->default(false)->after('observacion'));
    }

    public function down(): void
    {
        Schema::table('pagos', fn (Blueprint $t) => $t->dropColumn('migrado'));
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn('migrado'));
    }
};
