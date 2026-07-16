<?php

namespace App\Policies;

use App\Models\Empresa;
use App\Models\User;

/**
 * Autorizacion dual para el modelo Empresa (doc §9).
 *
 * Toda accion requiere el permiso Spatie correspondiente (`empresas.<accion>`)
 * y, salvo para el Administrador global, que el usuario pertenezca a la
 * misma empresa (`empresa_id`) que el registro sobre el que se opera.
 *
 * Adicionalmente, un usuario con `estado = inactivo` no tiene autorizacion
 * para ninguna accion, independientemente de sus permisos o rol.
 */
class EmpresaPolicy
{
    /**
     * Determina si el usuario puede listar empresas.
     */
    public function viewAny(User $user): bool
    {
        return $this->usuarioActivo($user)
            && $user->hasPermissionTo('empresas.ver');
    }

    /**
     * Determina si el usuario puede ver la empresa indicada.
     */
    public function view(User $user, Empresa $empresa): bool
    {
        return $this->usuarioActivo($user)
            && $user->hasPermissionTo('empresas.ver')
            && $this->perteneceOEsAdministradorGlobal($user, $empresa);
    }

    /**
     * Determina si el usuario puede actualizar la empresa indicada.
     */
    public function update(User $user, Empresa $empresa): bool
    {
        return $this->usuarioActivo($user)
            && $user->hasPermissionTo('empresas.editar')
            && $this->perteneceOEsAdministradorGlobal($user, $empresa);
    }

    /**
     * Determina si el usuario puede eliminar la empresa indicada.
     */
    public function delete(User $user, Empresa $empresa): bool
    {
        return $this->usuarioActivo($user)
            && $user->hasPermissionTo('empresas.eliminar')
            && $this->perteneceOEsAdministradorGlobal($user, $empresa);
    }

    /**
     * Determina si el usuario puede crear una nueva empresa.
     *
     * No hay una empresa concreta contra la que validar el aislamiento
     * multiempresa; basta con el permiso correspondiente.
     */
    public function create(User $user): bool
    {
        return $this->usuarioActivo($user)
            && $user->hasPermissionTo('empresas.crear');
    }

    /**
     * Determina si el usuario puede restaurar una empresa eliminada
     * (soft-delete).
     */
    public function restore(User $user, Empresa $empresa): bool
    {
        return $this->update($user, $empresa);
    }

    /**
     * Determina si el usuario puede eliminar permanentemente la empresa.
     */
    public function forceDelete(User $user, Empresa $empresa): bool
    {
        return $this->delete($user, $empresa);
    }

    /**
     * El Administrador global (rol `Administrador`) omite la validacion de
     * `empresa_id`. Cualquier otro usuario solo puede operar sobre su propia
     * empresa. Un usuario sin `empresa_id` asignado nunca pertenece a
     * ninguna empresa.
     */
    private function perteneceOEsAdministradorGlobal(User $user, Empresa $empresa): bool
    {
        return $this->esAdministradorGlobal($user)
            || ($user->empresa_id !== null && (int) $user->empresa_id === (int) $empresa->id);
    }

    /**
     * Determina si el usuario tiene el rol de Administrador global.
     *
     * Un administrador inactivo no debe considerarse administrador global.
     */
    private function esAdministradorGlobal(User $user): bool
    {
        return $this->usuarioActivo($user) && $user->hasRole('Administrador');
    }

    /**
     * Determina si el usuario se encuentra en estado `activo`. Un usuario
     * inactivo no tiene autorizacion sobre ninguna accion del modulo.
     */
    private function usuarioActivo(User $user): bool
    {
        return $user->estado === 'activo';
    }
}
