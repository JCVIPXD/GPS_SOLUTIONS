<?php

namespace App\Http\Resources\Gps;

use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GpsDevice
 */
class GpsDeviceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'imei' => $this->imei,
            'device_type' => $this->device_type,
            'status' => $this->status,
            'battery_level' => $this->battery_level,
            'last_ping_at' => $this->last_ping_at?->toIso8601String(),
            'active_session' => $this->whenLoaded(
                'activeSession',
                fn () => $this->activeSession === null ? null : [
                    'id' => $this->activeSession->id,
                    'vehicle_id' => $this->activeSession->vehicle_id,
                    'started_at' => $this->activeSession->started_at?->toIso8601String(),
                    'status' => $this->activeSession->status,
                    'last_point' => $this->activeSession->relationLoaded('latestPoint') && $this->activeSession->latestPoint !== null
                        ? new GpsPointResource($this->activeSession->latestPoint)
                        : null,
                ]
            ),
        ];
    }
}
