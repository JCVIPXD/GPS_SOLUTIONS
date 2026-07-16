<?php

namespace App\Http\Resources\Gps;

use App\Models\GpsAlert;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GpsAlert
 */
class GpsAlertResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vehicle_id' => $this->vehicle_id,
            'gps_point_id' => $this->gps_point_id,
            'gps_analysis_id' => $this->gps_analysis_id,
            'alert_type' => $this->alert_type,
            'severity' => $this->severity,
            'description' => $this->description,
            'is_acknowledged' => $this->is_acknowledged,
            'acknowledged_at' => $this->acknowledged_at?->toIso8601String(),
            'acknowledged_by' => $this->acknowledged_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
