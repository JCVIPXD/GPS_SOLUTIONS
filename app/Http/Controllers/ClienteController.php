<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Models\Cliente;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Clientes/Index', [
            'clientes' => Cliente::query()
                ->byEmpresa($this->empresaId($request))
                ->orderBy('razon_social')
                ->get()
                ->map(fn (Cliente $cliente): array => $this->clienteData($cliente))
                ->all(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Clientes/Form', [
            'mode' => 'create',
            'cliente' => null,
        ]);
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::create([
            ...$request->validated(),
            'empresa_id' => $this->empresaId($request),
        ]);

        return redirect()
            ->route('clientes.show', ['cliente' => $cliente->id])
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function show(Request $request, int $cliente): Response
    {
        $cliente = $this->clienteForEmpresa($request, $cliente);

        return Inertia::render('Clientes/Show', [
            'cliente' => $this->clienteData($cliente),
            'vehiculos' => Vehiculo::query()
                ->byEmpresa($this->empresaId($request))
                ->where('cliente_id', $cliente->id)
                ->orderBy('placa')
                ->get()
                ->map(fn (Vehiculo $vehiculo): array => [
                    'id' => $vehiculo->id,
                    'placa' => $vehiculo->placa,
                    'marca' => $vehiculo->marca,
                    'modelo' => $vehiculo->modelo,
                    'anio' => $vehiculo->anio,
                    'estado_servicio' => $vehiculo->estado_servicio,
                ])
                ->all(),
        ]);
    }

    public function edit(Request $request, int $cliente): Response
    {
        return Inertia::render('Clientes/Form', [
            'mode' => 'edit',
            'cliente' => $this->clienteData($this->clienteForEmpresa($request, $cliente)),
        ]);
    }

    public function update(UpdateClienteRequest $request, int $cliente): RedirectResponse
    {
        $cliente = $this->clienteForEmpresa($request, $cliente);
        $cliente->update($request->validated());

        return redirect()
            ->route('clientes.show', ['cliente' => $cliente->id])
            ->with('success', 'Cliente actualizado correctamente.');
    }

    private function clienteForEmpresa(Request $request, int $clienteId): Cliente
    {
        return Cliente::query()
            ->byEmpresa($this->empresaId($request))
            ->findOrFail($clienteId);
    }

    /**
     * @return array<string, mixed>
     */
    private function clienteData(Cliente $cliente): array
    {
        return [
            'id' => $cliente->id,
            'tipo_documento' => $cliente->tipo_documento,
            'numero_documento' => $cliente->numero_documento,
            'razon_social' => $cliente->razon_social,
            'nombre_comercial' => $cliente->nombre_comercial,
            'direccion' => $cliente->direccion,
            'telefono' => $cliente->telefono,
            'correo' => $cliente->correo,
            'contacto_pagos' => $cliente->contacto_pagos,
            'estado' => $cliente->estado,
            'created_at' => $cliente->created_at?->toIso8601String(),
        ];
    }

    private function empresaId(Request $request): int
    {
        return (int) $request->user()->empresa_id;
    }
}
