<?php

namespace App\Http\Resources\Gps;

use Illuminate\Http\Resources\Json\ResourceCollection;

class GpsReportCollection extends ResourceCollection
{
    public $collects = GpsReportResource::class;
}
