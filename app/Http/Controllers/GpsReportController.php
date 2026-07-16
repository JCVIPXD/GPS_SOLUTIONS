<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesGpsCompanyScope;
use App\Http\Requests\Gps\GenerateGpsReportRequest;
use App\Http\Resources\Gps\GpsReportCollection;
use App\Jobs\GenerateGpsReport;
use App\Models\GpsAnalysis;
use App\Models\GpsReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generacion asincrona y descarga de reportes exportables (PDF/CSV/Excel)
 * de un {@see GpsAnalysis}, FASE 2.3.
 */
class GpsReportController extends Controller
{
    use AuthorizesGpsCompanyScope;

    public function store(GenerateGpsReportRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $analysis = GpsAnalysis::findOrFail($validated['analysis_id']);

        $this->ensureSameEmpresa($analysis->empresa_id);

        $report = GpsReport::create([
            'empresa_id' => $analysis->empresa_id,
            'gps_analysis_id' => $analysis->id,
            'requested_by' => $request->user()->id,
            'format' => $validated['format'],
            'status' => 'queued',
        ]);

        GenerateGpsReport::dispatch($analysis, $request->user(), $report->format, $report);

        return response()->json([
            'status' => 'generating',
            'job_id' => $report->id,
        ], 202);
    }

    public function index(Request $request): GpsReportCollection
    {
        $reports = GpsReport::query()
            ->byEmpresa($request->user()->empresa_id)
            ->with('analysis')
            ->latest()
            ->paginate(15);

        return new GpsReportCollection($reports);
    }

    /**
     * Descarga el archivo generado, o informa el estado si el job de
     * {@see GenerateGpsReport} todavia esta en curso.
     */
    public function download(GpsReport $report): StreamedResponse|JsonResponse
    {
        $this->ensureSameEmpresa($report->empresa_id);

        if ($report->status !== 'completed' || $report->file_path === null) {
            return response()->json(['status' => $report->status], 202);
        }

        abort_unless(
            Storage::disk('local')->exists($report->file_path),
            404,
            'El archivo del reporte ya no esta disponible.'
        );

        return Storage::disk('local')->download($report->file_path);
    }
}
