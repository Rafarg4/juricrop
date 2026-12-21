<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Artículos / publicaciones jurídicas (misma estructura que la tabla "articulos_leyes" del sistema anterior).
        // El documento adjunto se guarda en public/documento_articulos (columna = solo el nombre del archivo).
        Schema::create('articulos_leyes', function (Blueprint $table) {
            $table->id();
            $table->text('nombre');
            $table->text('descripcion');
            $table->string('documento')->nullable();
            $table->string('estado', 20)->default('ACTIVO'); // ACTIVO | INACTIVO
            $table->string('abogado');
            $table->dateTime('fecha_creacion');
            $table->timestamps();

            $table->index('estado');
        });

        // Importa los registros exportados (database/data/articulos_leyes.json), con sus ids.
        $filas = json_decode(file_get_contents(database_path('data/articulos_leyes.json')), true);

        DB::table('articulos_leyes')->insert(array_map(function (array $f) {
            $fecha = Carbon::parse($f['fecha_creacion']);

            return [
                'id' => (int) $f['id'],
                'nombre' => trim($f['nombre']),
                'descripcion' => $f['descripcion'],
                'documento' => $f['documento'] ?: null,
                'estado' => strtoupper(trim($f['estado'])) === 'INACTIVO' ? 'INACTIVO' : 'ACTIVO',
                'abogado' => trim($f['abogado']),
                'fecha_creacion' => $fecha,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ];
        }, $filas));
    }

    public function down(): void
    {
        Schema::dropIfExists('articulos_leyes');
    }
};
