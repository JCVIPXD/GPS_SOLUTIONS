<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mantenimiento extends Model
{
    protected $fillable = ['empresa_id', 'vehiculo_id', 'tipo', 'descripcion', 'estado', 'tecnico', 'fecha_programada', 'fecha_realizada', 'resultado', 'user_id'];

    protected function casts(): array
    {
        return ['fecha_programada' => 'date', 'fecha_realizada' => 'date'];
    }
}
