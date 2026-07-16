<?php

namespace App\Http\Controllers\Concerns;

/**
 * Verificacion de aislamiento multi-tenant compartida por los controllers
 * del modulo GPS (FASE 2.3).
 *
 * Ninguno de los modelos GPS (GpsSession, GpsBatch, GpsAlert, GpsReport)
 * tiene todavia una Policy dedicada, asi que la validacion de que el
 * recurso solicitado pertenece a la empresa del usuario autenticado se
 * hace manualmente aqui, en vez de con `$this->authorize()`.
 */
trait AuthorizesGpsCompanyScope
{
    /**
     * Aborta con 403 si el recurso (identificado por su `empresa_id`) no
     * pertenece a la empresa del usuario autenticado.
     */
    protected function ensureSameEmpresa(?int $empresaId): void
    {
        abort_unless(
            $empresaId !== null && auth()->user() !== null && $empresaId === auth()->user()->empresa_id,
            403,
            'No tiene acceso a los recursos de esta empresa.'
        );
    }
}
