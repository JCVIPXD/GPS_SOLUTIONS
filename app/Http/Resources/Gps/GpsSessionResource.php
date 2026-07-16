<?php

namespace App\Http\Resources\Gps;

use App\Models\GpsSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GpsSession
 */
class GpsSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'empresa_id' => $this->empresa_id,
            'device_id' => $this->device_id,
            'vehicle_id' => $this->vehicle_id,
            'status' => $this->status,
            'total_points' => $this->total_points,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
        ];
    }
}
