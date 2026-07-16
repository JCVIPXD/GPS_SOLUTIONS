<?php

namespace App\Exceptions;

use App\Models\GpsDevice;
use App\Services\GpsDataService;
use RuntimeException;

/**
 * Se lanza cuando {@see GpsDataService::ingestPoint()} recibe
 * un `device_id` que no corresponde a ningún {@see GpsDevice}
 * registrado.
 */
class DeviceNotFoundException extends RuntimeException {}
