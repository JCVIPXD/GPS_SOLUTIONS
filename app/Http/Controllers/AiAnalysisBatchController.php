<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessGPSBatch;
use App\Models\AiAnalysisBatch;
use Illuminate\Http\Request;

class AiAnalysisBatchController extends Controller
{
    public function index()
    {
        $batches = AiAnalysisBatch::latest()->paginate(10);

        return view('gps.batches.index', compact('batches'));
    }

    public function store(Request $request)
    {
        // Simulación de datos GPS (en producción, venían de un form o API)
        $gpsDataPoints = [
            ['id' => 1, 'lat' => 19.4326, 'lon' => -99.1332, 'speed' => 45],
            ['id' => 2, 'lat' => 19.4327, 'lon' => -99.1335, 'speed' => 50],
            ['id' => 3, 'lat' => 19.4330, 'lon' => -99.1340, 'speed' => 30],
            // ... puedes agregar miles aquí
        ];

        // Dispatch del Job
        ProcessGPSBatch::dispatch($gpsDataPoints);

        return back()->with('success', 'Lote de análisis GPS enviado. Se procesará en segundo plano.');
    }

    public function show(AiAnalysisBatch $batch)
    {
        $batch->load('results');

        return view('gps.batches.show', compact('batch'));
    }
}
