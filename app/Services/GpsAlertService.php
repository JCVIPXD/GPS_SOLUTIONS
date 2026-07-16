<?php

namespace App\Services;

use App\Events\GpsAlertCreated;
use App\Models\Empresa;
use App\Models\GpsAlert;
use App\Models\GpsAnalysis;
use App\Models\GpsPoint;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Creación de alertas GPS a partir de eventos detectados por
 * {@see GpsAnalysisService} u otras fuentes (geofences, dispositivo, etc).
 */
class GpsAlertService
{
    private const VALID_SEVERITIES = ['low', 'medium', 'high', 'critical'];

    private const VALID_TYPES = [
        'speeding',
        'harsh_braking',
        'hard_turn',
        'geofence_violation',
        'battery_low',
        'signal_lost',
    ];

    /**
     * Crea y persiste una alerta GPS.
     *
     * @throws InvalidArgumentException Si `$severity` o `$type` no son valores válidos.
     */
    public function createAlert(
        Empresa $empresa,
        string $type,
        string $severity,
        string $description,
        ?GpsPoint $point = null,
        ?GpsAnalysis $analysis = null,
        ?string $vehicleId = null,
    ): GpsAlert {
        if (! in_array($severity, self::VALID_SEVERITIES, true)) {
            throw new InvalidArgumentException(
                "Severidad de alerta inválida: [{$severity}]. Valores permitidos: ".implode(', ', self::VALID_SEVERITIES).'.'
            );
        }

        if (! in_array($type, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException(
                "Tipo de alerta inválido: [{$type}]. Valores permitidos: ".implode(', ', self::VALID_TYPES).'.'
            );
        }

        $alert = GpsAlert::create([
            'empresa_id' => $empresa->id,
            'vehicle_id' => $vehicleId ?? $analysis?->vehicle_id,
            'gps_point_id' => $point?->id,
            'gps_analysis_id' => $analysis?->id,
            'alert_type' => $type,
            'severity' => $severity,
            'description' => $description,
        ]);

        Log::info('GpsAlertService: alerta creada.', [
            'alert_id' => $alert->id,
            'type' => $type,
            'severity' => $severity,
            'empresa_id' => $empresa->id,
        ]);

        event(new GpsAlertCreated($alert));

        return $alert;
    }

    /**
     * A partir de las anomalías ya calculadas en un {@see GpsAnalysis},
     * crea una {@see GpsAlert} por cada una y las retorna.
     *
     * @return GpsAlert[]
     */
    public function checkAnomalies(GpsAnalysis $analysis): array
    {
        $analysis->loadMissing('empresa');

        $alerts = [];

        foreach ($analysis->anomalies ?? [] as $anomaly) {
            $type = $anomaly['type'] ?? 'speeding';
            $value = $anomaly['value'] ?? null;

            $alerts[] = $this->createAlert(
                empresa: $analysis->empresa,
                type: $type,
                severity: $this->severityFor($type, $value),
                description: $this->describeAnomaly($type, $value),
                analysis: $analysis,
                vehicleId: $analysis->vehicle_id,
            );
        }

        return $alerts;
    }

    private function severityFor(string $type, mixed $value): string
    {
        return match ($type) {
            'speeding' => is_numeric($value) && $value > 120 ? 'critical' : 'high',
            'harsh_braking', 'hard_turn' => 'medium',
            default => 'low',
        };
    }

    private function describeAnomaly(string $type, mixed $value): string
    {
        return match ($type) {
            'speeding' => "Exceso de velocidad detectado: {$value} km/h.",
            'harsh_braking' => "Frenado brusco detectado: variación de {$value} km/h.",
            'hard_turn' => "Giro brusco detectado: cambio de rumbo de {$value}°.",
            default => 'Anomalía detectada durante el trayecto.',
        };
    }
}
