<?php

namespace App\Http\Resources\Gps;

use Illuminate\Http\Resources\Json\ResourceCollection;

class GpsDeviceCollection extends ResourceCollection
{
    public $collects = GpsDeviceResource::class;
}
