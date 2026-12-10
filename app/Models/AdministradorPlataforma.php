<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $usuario_id
 * @property string $rol
 */
final class AdministradorPlataforma extends Model
{
    public const SUPERADMINISTRADOR = 'superadministrador';

    public $timestamps = false;

    protected $table = 'administradores_plataforma';

    protected $fillable = ['usuario_id', 'rol', 'otorgado_por', 'otorgado_en', 'revocado_en'];

    protected function casts(): array
    {
        return ['otorgado_en' => 'datetime', 'revocado_en' => 'datetime'];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function scopeVigentes(Builder $query): void
    {
        $query->whereNull('revocado_en')->where('rol', self::SUPERADMINISTRADOR);
    }
}
