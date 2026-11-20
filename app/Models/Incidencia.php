<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incidencia extends Model
{
    protected $fillable = ['empresa_id', 'vehiculo_id', 'tipo', 'descripcion', 'estado', 'tecnico', 'fecha_reporte', 'fecha_solucion', 'solucion', 'user_id'];

    protected function casts(): array
    {
        return ['fecha_reporte' => 'date', 'fecha_solucion' => 'date'];
    }
}
