<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lotes / viviendas del loteamiento Los Olivos (misma estructura que la tabla "inmuebles" de la web).
        Schema::create('loteamientos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->text('descripcion');
            $table->string('tipo_moneda', 10)->nullable();
            $table->string('precio', 50);
            $table->string('ubicacion');
            $table->string('latitud', 30);
            $table->string('longitud', 30);
            $table->string('disponibilidad', 20)->default('disponible');
            $table->string('imagen_principal')->nullable();
            $table->string('video')->nullable();
            $table->text('amenities')->nullable(); // JSON: ["Piscina","Quincho",...]
            $table->timestamps();

            $table->index('disponibilidad');
        });

        // Importa los registros exportados de "inmuebles" (database/data/loteamientos.json), con sus ids.
        $filas = json_decode(file_get_contents(database_path('data/loteamientos.json')), true);

        foreach (array_chunk($filas, 20) as $lote) {
            DB::table('loteamientos')->insert(array_map(fn (array $f) => [
                'id' => (int) $f['id'],
                'titulo' => $f['titulo'],
                'descripcion' => $f['descripcion'],
                // "GS" y "PYG" son la misma moneda: se unifica en PYG, como el resto del sistema.
                'tipo_moneda' => strtoupper((string) $f['tipo_moneda']) === 'GS' ? 'PYG' : $f['tipo_moneda'],
                'precio' => $f['precio'],
                'ubicacion' => $f['ubicacion'],
                'latitud' => $f['latitud'],
                'longitud' => $f['longitud'],
                'disponibilidad' => $f['disponibilidad'],
                'imagen_principal' => $f['imagen_principal'] ?: null,
                'video' => $f['video'] ?: null,
                'amenities' => $f['amenities'] ?: null,
                'created_at' => $f['created_at'],
                'updated_at' => str_starts_with((string) $f['updated_at'], '0000') ? $f['created_at'] : $f['updated_at'],
            ], $lote));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loteamientos');
    }
};
