<?php

namespace App\Http\Resources\Gps;

use Illuminate\Http\Resources\Json\ResourceCollection;

class GpsAlertCollection extends ResourceCollection
{
    public $collects = GpsAlertResource::class;
}
