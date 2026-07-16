<?php

namespace App\Http\Resources\Gps;

use App\Models\GpsAnalysis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GpsAnalysis
 */
class GpsAnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'batch_id' => $this->batch_id,
            'session_id' => $this->session_id,
            'vehicle_id' => $this->vehicle_id,
            'distance_km' => (float) $this->distance_km,
            'duration_seconds' => $this->duration_seconds,
            'avg_speed_kmh' => (float) $this->avg_speed_kmh,
            'max_speed_kmh' => (float) $this->max_speed_kmh,
            'min_speed_kmh' => (float) $this->min_speed_kmh,
            'stops_count' => $this->stops_count,
            'stops_duration_seconds' => $this->stops_duration_seconds,
            'anomalies' => $this->anomalies,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'alerts' => GpsAlertResource::collection($this->whenLoaded('alerts')),
        ];
    }
}
