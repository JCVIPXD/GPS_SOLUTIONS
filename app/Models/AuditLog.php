<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'empresa_id',
    'user_id',
    'tabla',
    'accion',
    'registro_id',
    'campo',
    'valor_anterior',
    'valor_nuevo',
    'observacion',
    'ip',
])]
class AuditLog extends Model
{
    /**
     * Logs inmutables: solo se registra created_at, nunca updated_at (doc §13).
     */
    const UPDATED_AT = null;

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
