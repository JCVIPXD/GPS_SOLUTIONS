<?php

namespace App\Http\Controllers;

use App\Http\Requests\Gps\StoreGpsDeviceRequest;
use App\Http\Requests\Gps\StoreGpsInstallationRequest;
use App\Http\Requests\Gps\UpdateGpsDeviceRequest;
use App\Http\Requests\Gps\UpdateGpsInstallationStatusRequest;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\Vehiculo;
use App\Services\GpsInstallationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GpsConfigurationController extends Controller
{
    public function __construct(private readonly GpsInstallationService $installationService) {}

    public function index(Request $request): Response
    {
        $empresaId = $this->empresaId($request);

        return Inertia::render('Gps/Configuration', [
            'devices' => GpsDevice::query()
                ->byEmpresa($empresaId)
                ->with('activeInstallation.vehiculo')
                ->orderBy('imei')
                ->get(),
            'vehicles' => Vehiculo::query()
                ->byEmpresa($empresaId)
                ->orderBy('placa')
                ->get(),
        ]);
    }

    public function storeDevice(StoreGpsDeviceRequest $request): RedirectResponse
    {
        GpsDevice::create([
            ...$request->validated(),
            'empresa_id' => $this->empresaId($request),
        ]);

        return $this->redirectWithSuccess('Dispositivo GPS registrado.');
    }

    public function updateDevice(UpdateGpsDeviceRequest $request, int $device): RedirectResponse
    {
        $this->deviceForEmpresa($request, $device)->update($request->validated());

        return $this->redirectWithSuccess('Dispositivo GPS actualizado.');
    }

    public function storeInstallation(StoreGpsInstallationRequest $request): RedirectResponse
    {
        $device = $this->deviceForEmpresa($request, (int) $request->validated('gps_device_id'));
        $vehicle = $this->vehicleForEmpresa($request, (int) $request->validated('vehiculo_id'));

        $this->installationService->install($device, $vehicle, $request->validated());

        return $this->redirectWithSuccess('Instalación GPS registrada.');
    }

    public function suspendInstallation(UpdateGpsInstallationStatusRequest $request, int $installation): RedirectResponse
    {
        $request->validated();

        $this->installationService->suspend($this->installationForEmpresa($request, $installation));

        return $this->redirectWithSuccess('Instalación GPS suspendida.');
    }

    public function removeInstallation(UpdateGpsInstallationStatusRequest $request, int $installation): RedirectResponse
    {
        $request->validated();

        $this->installationService->remove($this->installationForEmpresa($request, $installation));

        return $this->redirectWithSuccess('Instalación GPS retirada.');
    }

    private function deviceForEmpresa(Request $request, int $deviceId): GpsDevice
    {
        return GpsDevice::query()
            ->byEmpresa($this->empresaId($request))
            ->findOrFail($deviceId);
    }

    private function vehicleForEmpresa(Request $request, int $vehicleId): Vehiculo
    {
        return Vehiculo::query()
            ->byEmpresa($this->empresaId($request))
            ->findOrFail($vehicleId);
    }

    private function installationForEmpresa(Request $request, int $installationId): GpsInstallation
    {
        return GpsInstallation::query()
            ->byEmpresa($this->empresaId($request))
            ->findOrFail($installationId);
    }

    private function empresaId(Request $request): int
    {
        return (int) $request->user()->empresa_id;
    }

    private function redirectWithSuccess(string $message): RedirectResponse
    {
        return redirect()
            ->route('gps.configuration.index')
            ->with('success', $message);
    }
}
