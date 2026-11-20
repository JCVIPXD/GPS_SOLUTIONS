<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Congelamiento extends Model
{
    protected $fillable = ['empresa_id', 'vehiculo_id', 'fecha_inicio', 'fecha_fin', 'dias_congelados', 'motivo', 'observacion', 'user_id'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date'];
    }
}
