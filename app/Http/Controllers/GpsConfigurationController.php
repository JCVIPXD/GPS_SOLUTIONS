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
        $vehicles = Vehiculo::query()
            ->byEmpresa($empresaId)
            ->orderBy('placa')
            ->get();
        $requestedVehicleId = $request->integer('vehiculo_id');

        return Inertia::render('Gps/Configuration', [
            'devices' => GpsDevice::query()
                ->byEmpresa($empresaId)
                ->with('activeInstallation.vehiculo')
                ->orderBy('imei')
                ->get()
                ->map(fn (GpsDevice $device): array => $this->deviceConfigurationData($device))
                ->all(),
            'vehicles' => $vehicles
                ->map(fn (Vehiculo $vehicle): array => $this->vehicleConfigurationData($vehicle))
                ->all(),
            'selected_vehicle_id' => $vehicles->contains('id', $requestedVehicleId)
                ? $requestedVehicleId
                : null,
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
        $device = $this->deviceForEmpresa($request, $device);
        $this->installationService->updateDevice($device, $request->validated());

        return $this->redirectWithSuccess('Dispositivo GPS actualizado.');
    }

    public function storeInstallation(StoreGpsInstallationRequest $request): RedirectResponse
    {
        $device = $this->deviceForEmpresa($request, (int) $request->validated('gps_device_id'));
        $vehicle = $this->vehicleForEmpresa($request, (int) $request->validated('vehiculo_id'));

        $installation = $this->installationService->install($device, $vehicle, $request->validated());

        return redirect()
            ->route('gps.configuration.installations.commission', ['installation' => $installation->id])
            ->with('success', 'Instalación GPS registrada.');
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

    /**
     * @return array<string, mixed>
     */
    private function deviceConfigurationData(GpsDevice $device): array
    {
        $installation = $device->activeInstallation;

        return [
            'id' => $device->id,
            'imei' => $device->imei,
            'device_type' => $device->device_type,
            'status' => $device->status,
            'active_installation' => $installation === null ? null : [
                'id' => $installation->id,
                'status' => $installation->status,
                'sim' => $installation->sim,
                'operador' => $installation->operador,
                'tecnologia' => $installation->tecnologia,
                'fecha_vencimiento' => $installation->fecha_vencimiento?->toDateString(),
                'vehicle' => $installation->vehiculo === null
                    ? null
                    : $this->vehicleConfigurationData($installation->vehiculo),
            ],
        ];
    }

    /**
     * @return array{id: int, placa: string, marca: string, modelo: string}
     */
    private function vehicleConfigurationData(Vehiculo $vehicle): array
    {
        return [
            'id' => $vehicle->id,
            'placa' => $vehicle->placa,
            'marca' => $vehicle->marca,
            'modelo' => $vehicle->modelo,
        ];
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
