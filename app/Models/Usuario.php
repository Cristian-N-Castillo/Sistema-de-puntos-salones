<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Cuenta de la tabla usuarios de bdsalon. Una misma cuenta puede participar en varios negocios
 * y, de forma independiente, administrar la plataforma.
 *
 * @property int $id
 * @property string $nombre
 * @property string $run
 * @property string $correo
 */
final class Usuario extends Authenticatable
{
    public const CREATED_AT = 'creado_en';
    public const UPDATED_AT = 'actualizado_en';

    protected $table = 'usuarios';

    protected $fillable = ['nombre', 'run', 'correo', 'contrasena'];

    protected $hidden = ['contrasena', 'token_recordar'];

    protected function casts(): array
    {
        return [
            'correo_verificado_en' => 'datetime',
            'contrasena' => 'hashed',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    public function getRememberTokenName(): string
    {
        return 'token_recordar';
    }

    public function administracionesPlataforma(): HasMany
    {
        return $this->hasMany(AdministradorPlataforma::class, 'usuario_id');
    }

    /** Solo una fila vigente en administradores_plataforma otorga acceso global. */
    public function esSuperadministrador(): bool
    {
        return $this->administracionesPlataforma()->vigentes()->exists();
    }
}
