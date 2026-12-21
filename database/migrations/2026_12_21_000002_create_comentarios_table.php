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
        // Comentarios y calificaciones (1 a 5) de los artículos jurídicos. Mismos nombres de columna que el sistema anterior.
        Schema::create('comentarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_articulos_ley')->constrained('articulos_leyes')->cascadeOnDelete();
            $table->string('autor');
            $table->text('comentario');
            $table->unsignedTinyInteger('calificacion'); // 1 a 5
            $table->dateTime('fecha_creacion');
            $table->timestamps();

            $table->index(['id_articulos_ley', 'fecha_creacion']);
        });

        // Importa los registros exportados (database/data/comentarios.json), con sus ids; solo los de artículos existentes.
        $articulos = DB::table('articulos_leyes')->pluck('id')->flip();
        $filas = array_filter(
            json_decode(file_get_contents(database_path('data/comentarios.json')), true),
            fn (array $f) => isset($articulos[(int) $f['id_articulos_ley']]),
        );

        DB::table('comentarios')->insert(array_values(array_map(function (array $f) {
            $fecha = Carbon::parse($f['fecha_creacion']);

            return [
                'id' => (int) $f['id'],
                'id_articulos_ley' => (int) $f['id_articulos_ley'],
                'autor' => trim($f['autor']),
                'comentario' => $f['comentario'],
                'calificacion' => max(1, min(5, (int) $f['calificacion'])),
                'fecha_creacion' => $fecha,
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ];
        }, $filas)));
    }

    public function down(): void
    {
        Schema::dropIfExists('comentarios');
    }
};
