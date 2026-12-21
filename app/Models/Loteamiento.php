<?php

namespace App\Models;

use App\Support\Moneda;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Lote / vivienda del loteamiento Los Olivos. */
#[Fillable(['titulo', 'descripcion', 'tipo_moneda', 'precio', 'ubicacion', 'latitud', 'longitud', 'disponibilidad', 'imagen_principal', 'video', 'amenities'])]
class Loteamiento extends Model
{
    protected $table = 'loteamientos';

    /** Carpetas (dentro de public/) donde se guardan los archivos, igual que en la web. */
    public const CARPETA_IMAGENES = 'documentos_inmuebles';

    public const CARPETA_VIDEOS = 'videos';

    public const CARPETA_GALERIA = 'documentos_inmuebles_detalles';

    /** Ubicación por defecto del mapa (Los Olivos, Cambyretá). */
    public const MAPA_CENTRO = [-27.331744, -55.841188];

    /** Comodidades que se marcan en el formulario. */
    public const COMODIDADES = [
        'Comedor', 'Cocina', 'Star', 'Quincho', 'Lavadero', 'Estacionamiento para 2 autos',
        'Patio trasero', 'Piscina', 'Parque de Niños', 'Gimnasio al aire libre', 'Cancha multiuso', 'Vigilancia 24 horas',
    ];

    public const DISPONIBILIDADES = [
        'disponible' => ['nombre' => 'Disponible', 'badge' => 'badge-green'],
        'reservada' => ['nombre' => 'Reservada', 'badge' => 'badge-amber'],
        'vendida' => ['nombre' => 'Vendida', 'badge' => 'badge-red'],
        'no_disponible' => ['nombre' => 'No disponible', 'badge' => 'badge-gray'],
    ];

    public function imagenes(): HasMany
    {
        return $this->hasMany(LoteamientoImagen::class)->orderBy('id');
    }

    protected function casts(): array
    {
        return ['amenities' => 'array'];
    }

    public function getPrecioFormateadoAttribute(): string
    {
        $moneda = $this->tipo_moneda ?: 'PYG';
        $precio = trim((string) $this->precio);

        // "88.950" se cargó con punto de miles: es 88950, no 88,95.
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $precio)) {
            $precio = str_replace('.', '', $precio);
        }

        return is_numeric($precio)
            ? Moneda::format((float) $precio, $moneda)
            : trim(Moneda::simbolo($moneda).' '.$precio);
    }

    public function getDisponibilidadNombreAttribute(): string
    {
        return self::DISPONIBILIDADES[$this->disponibilidad]['nombre'] ?? ucfirst((string) $this->disponibilidad);
    }

    public function getDisponibilidadBadgeAttribute(): string
    {
        return self::DISPONIBILIDADES[$this->disponibilidad]['badge'] ?? 'badge-gray';
    }

    public function urlArchivo(?string $ruta): ?string
    {
        return $ruta ? asset(implode('/', array_map('rawurlencode', explode('/', $ruta)))) : null;
    }
}
