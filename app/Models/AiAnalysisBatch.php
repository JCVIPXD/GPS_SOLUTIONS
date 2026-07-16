<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lote de solicitudes enviadas a la API de Batches de Anthropic para
 * analizar rutas GPS con IA (no confundir con App\Models\GpsBatch, que
 * agrupa puntos GPS crudos para el pipeline de telemetria).
 */
class AiAnalysisBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'anthropic_batch_id', 'status', 'total_requests',
        'processed_count', 'results_summary',
    ];

    protected function casts(): array
    {
        return [
            'results_summary' => 'array',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(AiAnalysisResult::class, 'batch_id');
    }
}
