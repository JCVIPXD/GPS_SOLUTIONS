<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesGpsCompanyScope;
use App\Http\Requests\Gps\AcknowledgeGpsAlertRequest;
use App\Http\Resources\Gps\GpsAlertCollection;
use App\Http\Resources\Gps\GpsAlertResource;
use App\Models\GpsAlert;
use Illuminate\Http\Request;

/**
 * Consulta y reconocimiento de alertas GPS, FASE 2.3.
 */
class GpsAlertController extends Controller
{
    use AuthorizesGpsCompanyScope;

    public function index(Request $request): GpsAlertCollection
    {
        $filters = $request->validate([
            'vehicle_id' => ['nullable', 'string', 'max:50'],
            'severity' => ['nullable', 'in:low,medium,high,critical'],
            'is_acknowledged' => ['nullable', 'boolean'],
        ]);

        $alerts = GpsAlert::query()
            ->byEmpresa($request->user()->empresa_id)
            ->when($filters['vehicle_id'] ?? null, fn ($query, $vehicleId) => $query->where('vehicle_id', $vehicleId))
            ->when($filters['severity'] ?? null, fn ($query, $severity) => $query->bySeverity($severity))
            ->when($request->has('is_acknowledged'), fn ($query) => $query->where('is_acknowledged', $request->boolean('is_acknowledged')))
            ->latest()
            ->paginate(15);

        return new GpsAlertCollection($alerts);
    }

    public function acknowledge(AcknowledgeGpsAlertRequest $request, GpsAlert $alert): GpsAlertResource
    {
        $this->ensureSameEmpresa($alert->empresa_id);

        $metadata = $alert->metadata ?? [];

        if ($notes = $request->validated('notes')) {
            $metadata['acknowledgement_notes'] = $notes;
        }

        $alert->update([
            'is_acknowledged' => true,
            'acknowledged_at' => now(),
            'acknowledged_by' => (string) $request->user()->id,
            'metadata' => $metadata,
        ]);

        return new GpsAlertResource($alert);
    }
}
