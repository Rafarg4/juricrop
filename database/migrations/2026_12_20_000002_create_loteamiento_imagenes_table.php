<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Galería de imágenes de cada lote (antes "inmuebles_detalles"). Archivos en public/documentos_inmuebles_detalles.
        Schema::create('loteamiento_imagenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loteamiento_id')->constrained('loteamientos')->cascadeOnDelete();
            $table->string('imagen_detalle');
            $table->timestamps();
        });

        // Importa los registros exportados de "inmuebles_detalles", con sus ids (solo los de lotes existentes).
        $filas = json_decode(file_get_contents(database_path('data/loteamiento_imagenes.json')), true);
        $lotes = DB::table('loteamientos')->pluck('id')->flip();

        $filas = array_values(array_filter($filas, fn (array $f) => isset($lotes[(int) $f['inmueble_id']])));

        foreach (array_chunk($filas, 200) as $lote) {
            DB::table('loteamiento_imagenes')->insert(array_map(fn (array $f) => [
                'id' => (int) $f['id'],
                'loteamiento_id' => (int) $f['inmueble_id'],
                'imagen_detalle' => $f['imagen_detalle'],
                'created_at' => $f['created_at'],
                'updated_at' => $f['updated_at'],
            ], $lote));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loteamiento_imagenes');
    }
};
