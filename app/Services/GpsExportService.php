<?php

namespace App\Services;

use App\Models\GpsAnalysis;
use App\Models\GpsPoint;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Exportación de resultados de análisis GPS a PDF, CSV y Excel.
 *
 * Nota: los exports a PDF/Excel dependen de paquetes que todavía NO están
 * instalados en este proyecto (`barryvdh/laravel-dompdf` y
 * `phpoffice/phpspreadsheet`, ver composer.json). Se dejan implementados
 * detrás de un `class_exists()` que lanza un `RuntimeException` explicativo
 * mientras no se instalen, para no romper el resto de la app. El CSV no
 * depende de ninguna librería externa (usa `fputcsv` nativo de PHP).
 */
class GpsExportService
{
    private const EXPORT_DIRECTORY = 'gps-exports';

    /**
     * Exporta el análisis a PDF (resumen + tabla de anomalías + mapa ASCII).
     *
     * @return string Ruta del archivo generado (relativa al disco `local`).
     *
     * @throws RuntimeException Si `barryvdh/laravel-dompdf` no está instalado.
     */
    public function toPDF(GpsAnalysis $analysis): string
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            throw new RuntimeException(
                'La exportación a PDF requiere el paquete "barryvdh/laravel-dompdf". '
                .'Instálalo con `composer require barryvdh/laravel-dompdf` antes de usar este método.'
            );
        }

        $analysis->loadMissing(['empresa', 'batch', 'alerts']);

        $points = $this->pointsForAnalysis($analysis);
        $path = $this->exportPath($analysis, 'pdf');

        /** @var PDF $pdf */
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('exports.gps-analysis-pdf', [
            'analysis' => $analysis,
            'mapAscii' => $this->generateMapAscii($points),
        ]);

        Storage::makeDirectory(self::EXPORT_DIRECTORY);
        Storage::put($path, $pdf->output());

        return $path;
    }

    /**
     * Exporta los puntos GPS de la sesión analizada a CSV.
     *
     * @return string Ruta del archivo generado (relativa al disco `local`).
     */
    public function toCSV(GpsAnalysis $analysis): string
    {
        $points = $this->pointsForAnalysis($analysis);
        $path = $this->exportPath($analysis, 'csv');

        Storage::makeDirectory(self::EXPORT_DIRECTORY);

        $handle = fopen(Storage::path($path), 'w');

        fputcsv($handle, ['timestamp', 'latitude', 'longitude', 'speed', 'accuracy', 'heading']);

        foreach ($points as $point) {
            fputcsv($handle, [
                $point->timestamp?->toIso8601String(),
                $point->latitude,
                $point->longitude,
                $point->speed,
                $point->accuracy,
                $point->heading,
            ]);
        }

        fclose($handle);

        return $path;
    }

    /**
     * Exporta el análisis a Excel: resumen, puntos GPS y alertas en hojas
     * separadas.
     *
     * @return string Ruta del archivo generado (relativa al disco `local`).
     *
     * @throws RuntimeException Si `phpoffice/phpspreadsheet` no está instalado.
     */
    public function toExcel(GpsAnalysis $analysis): string
    {
        if (! class_exists(Spreadsheet::class)) {
            throw new RuntimeException(
                'La exportación a Excel requiere el paquete "phpoffice/phpspreadsheet". '
                .'Instálalo con `composer require phpoffice/phpspreadsheet` antes de usar este método.'
            );
        }

        $analysis->loadMissing(['batch', 'alerts']);
        $points = $this->pointsForAnalysis($analysis);

        $spreadsheet = new Spreadsheet;

        $this->fillSummarySheet($spreadsheet->getActiveSheet(), $analysis);
        $this->fillPointsSheet($spreadsheet->createSheet(), $points);
        $this->fillAlertsSheet($spreadsheet->createSheet(), $analysis->alerts);

        $path = $this->exportPath($analysis, 'xlsx');
        Storage::makeDirectory(self::EXPORT_DIRECTORY);

        $writer = new Xlsx($spreadsheet);
        $writer->save(Storage::path($path));

        return $path;
    }

    private function fillSummarySheet(Worksheet $sheet, GpsAnalysis $analysis): void
    {
        $sheet->setTitle('Resumen');
        $sheet->fromArray([
            ['Distancia (km)', (float) $analysis->distance_km],
            ['Duración (s)', $analysis->duration_seconds],
            ['Velocidad promedio (km/h)', (float) $analysis->avg_speed_kmh],
            ['Velocidad máxima (km/h)', (float) $analysis->max_speed_kmh],
            ['Velocidad mínima (km/h)', (float) $analysis->min_speed_kmh],
            ['Paradas', $analysis->stops_count],
            ['Duración de paradas (s)', $analysis->stops_duration_seconds],
        ], null, 'A1');
    }

    /**
     * @param  Collection<int, GpsPoint>  $points
     */
    private function fillPointsSheet(Worksheet $sheet, Collection $points): void
    {
        $sheet->setTitle('Puntos GPS');
        $sheet->fromArray(['timestamp', 'latitude', 'longitude', 'speed', 'accuracy', 'heading'], null, 'A1');

        $sheet->fromArray(
            $points->map(fn (GpsPoint $point) => [
                $point->timestamp?->toIso8601String(),
                (float) $point->latitude,
                (float) $point->longitude,
                $point->speed !== null ? (float) $point->speed : null,
                $point->accuracy !== null ? (float) $point->accuracy : null,
                $point->heading !== null ? (float) $point->heading : null,
            ])->all(),
            null,
            'A2'
        );
    }

    private function fillAlertsSheet(Worksheet $sheet, mixed $alerts): void
    {
        $sheet->setTitle('Alertas');
        $sheet->fromArray(['tipo', 'severidad', 'descripción', 'creado_en'], null, 'A1');

        $sheet->fromArray(
            collect($alerts)->map(fn ($alert) => [
                $alert->alert_type,
                $alert->severity,
                $alert->description,
                $alert->created_at?->toIso8601String(),
            ])->all(),
            null,
            'A2'
        );
    }

    /**
     * @return Collection<int, GpsPoint>
     */
    private function pointsForAnalysis(GpsAnalysis $analysis): Collection
    {
        return GpsPoint::query()
            ->where('session_id', $analysis->session_id)
            ->orderBy('timestamp')
            ->get();
    }

    private function exportPath(GpsAnalysis $analysis, string $extension): string
    {
        return self::EXPORT_DIRECTORY."/analysis-{$analysis->id}-".Str::random(8).'.'.$extension;
    }

    /**
     * Dibujo ASCII simple de la ruta en una grilla, útil para debugging en
     * PDF/CLI sin depender de un motor de mapas real.
     *
     * @param  Collection<int, GpsPoint>  $points
     */
    private function generateMapAscii(Collection $points, int $width = 80, int $height = 30): string
    {
        if ($points->isEmpty()) {
            return '';
        }

        $lats = $points->map(fn (GpsPoint $point) => (float) $point->latitude);
        $lngs = $points->map(fn (GpsPoint $point) => (float) $point->longitude);

        $minLat = $lats->min();
        $maxLat = $lats->max();
        $minLng = $lngs->min();
        $maxLng = $lngs->max();

        $grid = array_fill(0, $height, array_fill(0, $width, ' '));

        foreach ($points as $point) {
            $x = $maxLng > $minLng
                ? (int) round((((float) $point->longitude - $minLng) / ($maxLng - $minLng)) * ($width - 1))
                : intdiv($width, 2);

            $y = $maxLat > $minLat
                ? (int) round((1 - (((float) $point->latitude - $minLat) / ($maxLat - $minLat))) * ($height - 1))
                : intdiv($height, 2);

            $grid[$y][$x] = '*';
        }

        return implode("\n", array_map(fn (array $row) => implode('', $row), $grid));
    }
}
