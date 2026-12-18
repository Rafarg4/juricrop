<?php

namespace App\Models;

use App\Support\Empresa;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['grupo', 'documento', 'nombre', 'apellido', 'telefono', 'direccion'])]
class Cliente extends Model
{
    protected $table = 'clientes';

    /** @var string[]|null caché de empresas del cliente */
    protected ?array $empresasCache = null;

    protected static function booted(): void
    {
        // Por defecto el cliente nace en la empresa seleccionada.
        static::creating(function (Cliente $c) {
            $c->grupo ??= Empresa::grupo();
        });
        static::created(function (Cliente $c) {
            $empresa = match (true) {
                Empresa::grupo() === $c->grupo => Empresa::actual(),
                $c->grupo === Empresa::GRUPO_TEMBIU => Empresa::TEMBIU,
                default => Empresa::LA_RESERVA,
            };
            DB::table('cliente_empresa')->insertOrIgnore(['cliente_id' => $c->id, 'empresa' => $empresa]);
        });
    }

    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    /** Clientes de una empresa (por defecto, la seleccionada). */
    public function scopeDeEmpresa(Builder $q, ?string $empresa = null): Builder
    {
        $empresa ??= Empresa::actual();

        return $q->whereExists(fn ($s) => $s->from('cliente_empresa')
            ->whereColumn('cliente_empresa.cliente_id', 'clientes.id')
            ->where('cliente_empresa.empresa', $empresa));
    }

    /** @return string[] slugs de las empresas del cliente */
    public function empresas(): array
    {
        $this->empresasCache ??= DB::table('cliente_empresa')->where('cliente_id', $this->id)->pluck('empresa')->all();

        // En el orden del selector.
        return array_values(array_intersect(array_keys(Empresa::LISTA), $this->empresasCache));
    }

    public function perteneceA(string $empresa): bool
    {
        return in_array($empresa, $this->empresas(), true);
    }

    /** @param string[] $empresas */
    public function sincronizarEmpresas(array $empresas): void
    {
        DB::table('cliente_empresa')->where('cliente_id', $this->id)->delete();
        DB::table('cliente_empresa')->insert(array_map(fn ($e) => ['cliente_id' => $this->id, 'empresa' => $e], array_values(array_unique($empresas))));
        $this->empresasCache = null;
    }

    public function agregarAEmpresa(string $empresa): void
    {
        DB::table('cliente_empresa')->insertOrIgnore(['cliente_id' => $this->id, 'empresa' => $empresa]);
        $this->empresasCache = null;
    }

    /** Precarga las empresas de varios clientes en una sola consulta. */
    public static function cargarEmpresas(iterable $clientes): void
    {
        $clientes = collect($clientes);
        $mapa = DB::table('cliente_empresa')->whereIn('cliente_id', $clientes->pluck('id'))->get()->groupBy('cliente_id');
        $clientes->each(fn (Cliente $c) => $c->empresasCache = $mapa->get($c->id, collect())->pluck('empresa')->all());
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} {$this->apellido}");
    }
}
