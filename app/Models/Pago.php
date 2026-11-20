<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $fillable = ['empresa_id', 'vehiculo_id', 'cliente_id', 'tipo_pago', 'monto', 'banco', 'metodo_pago', 'numero_operacion', 'mes_cobertura', 'observacion', 'fecha_pago', 'estado_registro', 'user_id'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'fecha_pago' => 'date', 'mes_cobertura' => 'date'];
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }
}
