<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Empresa;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Fillable(['name', 'email', 'password', 'role_id', 'active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->role !== null && in_array($this->role->slug, $slugs, true);
    }

    /** Administrador o desarrollador: el desarrollador puede todo lo del administrador (y más). */
    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN, Role::DEVELOPER);
    }

    /** Solo el desarrollador: configuración del sistema (migraciones, etc.). */
    public function isDeveloper(): bool
    {
        return $this->hasRole(Role::DEVELOPER);
    }

    /** El rol "Carga de datos" solo agrega registros: no edita ni elimina. */
    public function puedeEditar(): bool
    {
        return ! $this->hasRole(Role::CARGA);
    }

    /** @var string[]|null caché de empresas asignadas */
    protected ?array $empresasCache = null;

    /**
     * Empresas asignadas al usuario (en el orden del selector). Ojo: no considera el rol;
     * para saber qué puede ver usar Empresa::permitidas($user), que da todas al administrador.
     *
     * @return string[]
     */
    public function empresas(): array
    {
        $this->empresasCache ??= $this->exists
            ? DB::table('user_empresa')->where('user_id', $this->id)->pluck('empresa')->all()
            : [];

        return array_values(array_intersect(array_keys(Empresa::LISTA), $this->empresasCache));
    }

    /** @param string[] $empresas */
    public function sincronizarEmpresas(array $empresas): void
    {
        $empresas = array_values(array_intersect(array_keys(Empresa::LISTA), $empresas));

        DB::transaction(function () use ($empresas) {
            DB::table('user_empresa')->where('user_id', $this->id)->delete();
            DB::table('user_empresa')->insert(array_map(fn ($e) => ['user_id' => $this->id, 'empresa' => $e], $empresas));
        });

        $this->empresasCache = $empresas;
    }

    public function puedeVerEmpresa(string $empresa): bool
    {
        return in_array($empresa, Empresa::permitidas($this), true);
    }
}
