<?php

namespace App\Jobs;

use App\Models\AiAnalysisBatch;
use App\Models\AiAnalysisResult;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ProcessGPSBatch implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public array $gpsDataPoints) {}

    public function handle(): void
    {
        $apiKey = config('services.anthropic.key');
        $requests = [];

        // 1. Preparar las solicitudes para el lote
        foreach ($this->gpsDataPoints as $index => $point) {
            $customId = "gps_{$point['id']}_".now()->timestamp;

            // Guardar datos originales temporalmente o asocia a un ID existente
            // Aquí asumimos que $point['id'] es tu ID local en DB

            $requests[] = [
                'custom_id' => $customId,
                'params' => [
                    'model' => config('services.anthropic.model'),
                    'max_tokens' => 1024,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => "Analiza esta ruta GPS y sugiere optimizaciones de seguridad y tiempo. Lat: {$point['lat']}, Lon: {$point['lon']}, Velocidad: {$point['speed']} km/h.",
                        ],
                    ],
                ],
            ];
        }

        // 2. Enviar a la API de Lotes
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages/batches', [
            'requests' => $requests,
        ]);

        if ($response->successful()) {
            $batchData = $response->json();
            $batchId = $batchData['id'];

            // 3. Registrar en BD
            $batch = AiAnalysisBatch::create([
                'anthropic_batch_id' => $batchId,
                'status' => 'processing',
                'total_requests' => count($requests),
            ]);

            // 4. Crear registros vacíos para los análisis
            foreach ($requests as $req) {
                AiAnalysisResult::create([
                    'batch_id' => $batch->id,
                    'custom_id' => $req['custom_id'],
                    'status' => 'pending',
                ]);
            }

            // 5. Programar el job de monitoreo
            ProcessBatchStatus::dispatch($batch->id)->delay(now()->addMinutes(5));

            Log::info("Lote enviado: {$batchId} con ".count($requests).' items.');
        } else {
            Log::error('Error al enviar lote a Anthropic: '.$response->body());
            // Aquí podrías reintentar o marcar el batch como fallido
        }
    }
}
