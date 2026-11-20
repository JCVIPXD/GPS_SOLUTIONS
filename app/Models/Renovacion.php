<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Renovacion extends Model
{
    protected $table = 'renovaciones';

    protected $fillable = ['empresa_id', 'vehiculo_id', 'pago_id', 'fecha_anterior', 'fecha_nueva', 'periodo_meses', 'monto_base', 'monto_videovigilancia', 'descuento', 'cortesia', 'monto_final', 'observacion', 'user_id', 'ip_registro'];

    protected function casts(): array
    {
        return ['fecha_anterior' => 'date', 'fecha_nueva' => 'date', 'monto_base' => 'decimal:2', 'monto_final' => 'decimal:2'];
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }
}
