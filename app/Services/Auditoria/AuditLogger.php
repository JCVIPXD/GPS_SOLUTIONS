<?php

namespace App\Services\Auditoria;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Servicio central de auditoria (doc §8.7 / §13).
 *
 * Punto unico para registrar acciones criticas y de acceso de forma inmutable.
 * Reutilizable desde controladores, actions, observers y jobs.
 */
class AuditLogger
{
    /**
     * Registra una entrada de auditoria generica.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function log(string $accion, array $attributes = []): AuditLog
    {
        $user = $attributes['user'] ?? auth()->user();

        return AuditLog::create([
            'empresa_id' => $attributes['empresa_id'] ?? $user?->empresa_id,
            'user_id' => $attributes['user_id'] ?? $user?->id,
            'tabla' => $attributes['tabla'] ?? null,
            'accion' => $accion,
            'registro_id' => $attributes['registro_id'] ?? null,
            'campo' => $attributes['campo'] ?? null,
            'valor_anterior' => $attributes['valor_anterior'] ?? null,
            'valor_nuevo' => $attributes['valor_nuevo'] ?? null,
            'observacion' => $attributes['observacion'] ?? null,
            'ip' => $attributes['ip'] ?? request()->ip(),
        ]);
    }

    /**
     * Registra un acceso (login) con IP, fecha y hora (Fase 1).
     */
    public function logLogin(User $user, Request $request): AuditLog
    {
        return $this->log('login', [
            'user' => $user,
            'tabla' => 'users',
            'registro_id' => $user->id,
            'observacion' => 'Inicio de sesion',
            'ip' => $request->ip(),
        ]);
    }

    /**
     * Registra el cierre de sesion.
     */
    public function logLogout(User $user, Request $request): AuditLog
    {
        return $this->log('logout', [
            'user' => $user,
            'tabla' => 'users',
            'registro_id' => $user->id,
            'observacion' => 'Cierre de sesion',
            'ip' => $request->ip(),
        ]);
    }
}
