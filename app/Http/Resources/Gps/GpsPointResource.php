<?php

namespace App\Http\Resources\Gps;

use App\Models\GpsPoint;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GpsPoint
 */
class GpsPointResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_id' => $this->session_id,
            'device_id' => $this->device_id,
            'batch_id' => $this->batch_id,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'speed' => $this->speed !== null ? (float) $this->speed : null,
            'accuracy' => $this->accuracy !== null ? (float) $this->accuracy : null,
            'heading' => $this->heading !== null ? (float) $this->heading : null,
            'altitude' => $this->altitude !== null ? (float) $this->altitude : null,
            'timestamp' => $this->timestamp?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
