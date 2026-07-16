<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAnalysisResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id', 'custom_id', 'original_data',
        'analysis_result', 'status', 'error_message',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(AiAnalysisBatch::class, 'batch_id');
    }
}
