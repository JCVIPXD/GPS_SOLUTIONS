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

class ProcessBatchStatus implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $batchId) {}

    public function handle(): void
    {
        $batch = AiAnalysisBatch::findOrFail($this->batchId);
        $apiKey = config('services.anthropic.key');

        // 1. Verificar estado en API
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->get("https://api.anthropic.com/v1/messages/batches/{$batch->anthropic_batch_id}");

        $status = $response->json()['processing_status'];

        if ($status === 'ended') {
            // 2. Descargar resultados
            $resultsUrl = $response->json()['results_url'];
            $resultsResponse = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])->get($resultsUrl);

            $results = $resultsResponse->json(); // Es un array de objetos

            $processedCount = 0;
            foreach ($results as $result) {
                $customId = $result['custom_id'];
                $analysis = AiAnalysisResult::where('custom_id', $customId)->first();

                if ($analysis) {
                    if ($result['result']['type'] === 'succeeded') {
                        $content = $result['result']['message']['content']['text'];
                        $analysis->update([
                            'analysis_result' => $content,
                            'status' => 'succeeded',
                        ]);
                    } else {
                        $error = $result['result']['error']['message'] ?? 'Unknown error';
                        $analysis->update([
                            'status' => 'errored',
                            'error_message' => $error,
                        ]);
                    }
                    $processedCount++;
                }
            }

            // 3. Actualizar estado del lote
            $batch->update([
                'status' => 'completed',
                'processed_count' => $processedCount,
                'results_summary' => [
                    'succeeded' => $processedCount,
                    'errored' => $batch->total_requests - $processedCount,
                ],
            ]);

            Log::info("Lote {$batch->anthropic_batch_id} completado.");

        } elseif ($status === 'in_progress') {
            // Si aún no termina, reprogramar para revisar en 10 minutos
            $this->delay(now()->addMinutes(10));
            ProcessBatchStatus::dispatch($this->batchId);
        } else {
            $batch->update(['status' => 'failed']);
            Log::warning("Lote {$batch->anthropic_batch_id} falló o fue cancelado.");
        }
    }
}
