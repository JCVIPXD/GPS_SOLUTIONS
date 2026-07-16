<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Retención de puntos GPS
    |--------------------------------------------------------------------------
    |
    | Días que un punto GPS permanece "activo" antes de que
    | `App\Jobs\CleanupOldGpsData` lo marque como archivado
    | (columna `gps_points.archived_at`).
    |
    */
    'retention_days' => (int) env('GPS_RETENTION_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Archivado a almacenamiento externo (opcional)
    |--------------------------------------------------------------------------
    |
    | Reservado para una futura integración con S3 (o disco equivalente).
    | Mientras `GPS_ARCHIVE_TO_S3` esté en false, `CleanupOldGpsData` solo
    | marca `archived_at` sin subir nada a almacenamiento externo.
    |
    */
    'archive_to_s3' => (bool) env('GPS_ARCHIVE_TO_S3', false),
    's3_bucket' => env('GPS_S3_BUCKET', 'gps-archive'),

    /*
    |--------------------------------------------------------------------------
    | Umbral de exceso de velocidad
    |--------------------------------------------------------------------------
    |
    | Usado como valor por defecto para detección de anomalías cuando no
    | exista todavía configuración de límites de velocidad por empresa/zona
    | (ver nota en GpsAnalysisService::detectAnomalies()).
    |
    */
    'speeding_threshold_kmh' => (float) env('GPS_SPEEDING_THRESHOLD', 80),

    /*
    |--------------------------------------------------------------------------
    | Tamaño máximo de lote de procesamiento
    |--------------------------------------------------------------------------
    |
    | Cantidad máxima de puntos GPS que `ProcessGpsPoints` agrupa en un solo
    | `GpsBatch` antes de crear uno nuevo.
    |
    */
    'batch_size_points' => (int) env('GPS_BATCH_SIZE', 1000),

    /*
    |--------------------------------------------------------------------------
    | Retención de lotes fallidos
    |--------------------------------------------------------------------------
    |
    | Días que un `GpsBatch` con status='failed' se conserva antes de que
    | `CleanupOldGpsData` lo elimine definitivamente.
    |
    */
    'failed_batch_retention_days' => (int) env('GPS_FAILED_BATCH_RETENTION_DAYS', 7),
];
