import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Calendar, CreditCard, Download, FileText, Pencil, Truck, Wifi } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';
import { formatDate, getDaysRemaining, getEstadoBadgeClass, getEstadoLabel } from '../../utils/formatters';
import { formatCurrency } from '../../utils/formatters';

function VehiculosExpediente({ vehiculo }) {
    const { flash, auth = {} } = usePage().props;
    const permissions = auth?.user?.permissions ?? [];
    const canCreateVehicles = permissions.includes('vehiculos.crear');
    const canEditVehicles = permissions.includes('vehiculos.editar');
    const installation = vehiculo.instalacion_gps;
    const remainingDays = installation?.fecha_vencimiento ? getDaysRemaining(installation.fecha_vencimiento) : null;
    const toggleFreeze = () => {
        if (vehiculo.estado_servicio === 'congelado') {
            router.post(`/vehiculos/${vehiculo.id}/reactivar`);
            return;
        }
        const motivo = window.prompt('Motivo del congelamiento');
        if (motivo) router.post(`/vehiculos/${vehiculo.id}/congelar`, { motivo });
    };
    const registerTechnicalEvent = (kind) => {
        const tipo = window.prompt(`Tipo de ${kind}`);
        const descripcion = tipo && window.prompt('Descripción detallada');
        const tecnico = descripcion && window.prompt('Técnico responsable (opcional)');
        if (!tipo || !descripcion) return;
        const url = kind === 'incidencia' ? `/vehiculos/${vehiculo.id}/incidencias` : `/vehiculos/${vehiculo.id}/mantenimientos`;
        const payload = kind === 'incidencia' ? { tipo, descripcion, tecnico, fecha_reporte: new Date().toISOString().slice(0, 10) } : { tipo, descripcion, tecnico, fecha_programada: new Date().toISOString().slice(0, 10) };
        router.post(url, payload);
    };
    const closeTechnicalEvent = (kind, id) => {
        const field = kind === 'incidencia' ? 'solucion' : 'resultado';
        const value = window.prompt(kind === 'incidencia' ? 'Solución aplicada' : 'Resultado del mantenimiento');
        if (value) router.patch(`/${kind === 'incidencia' ? 'incidencias' : 'mantenimientos'}/${id}/cerrar`, { [field]: value });
    };

    return (
        <>
            <Head title={`Expediente ${vehiculo.placa}`} />

            <div className="space-y-6">
                {flash?.success && <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">{flash.success}</div>}

                <section className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex items-start gap-4">
                        <Link href="/vehiculos" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"><ArrowLeft className="h-5 w-5" /></Link>
                        <div><h1 className="text-2xl font-bold text-gray-900 dark:text-white">{vehiculo.placa}</h1><p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.marca} {vehiculo.modelo}{vehiculo.anio ? ` · ${vehiculo.anio}` : ''}</p></div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canEditVehicles && <Link href={`/vehiculos/${vehiculo.id}/editar`} className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"><Pencil className="h-4 w-4" />Editar unidad</Link>}
                        {installation && <a href={`/vehiculos/${vehiculo.id}/constancia-servicio`} className="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-4 py-2 text-sm font-medium text-blue-700 dark:border-blue-500/30 dark:text-blue-200"><Download className="h-4 w-4" />Constancia GPS</a>}
                        <a href={`/vehiculos/${vehiculo.id}/constancia-historial`} className="inline-flex items-center gap-2 rounded-lg border border-blue-200 px-4 py-2 text-sm font-medium text-blue-700 dark:border-blue-500/30 dark:text-blue-200"><Download className="h-4 w-4" />Historial técnico</a>
                        {canEditVehicles && <button type="button" onClick={toggleFreeze} className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">{vehiculo.estado_servicio === 'congelado' ? 'Reactivar servicio' : 'Congelar servicio'}</button>}
                        {canCreateVehicles && <Link href={`/configuracion-gps?vehiculo_id=${vehiculo.id}`} className="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"><Wifi className="h-4 w-4" />{installation ? 'Gestionar GPS' : 'Preparar instalación GPS'}</Link>}
                    </div>
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Truck className="h-4 w-4" />Cliente</h2>
                        <p className="mt-3 font-medium text-gray-900 dark:text-white">{vehiculo.cliente?.razon_social}</p>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.cliente?.tipo_documento}: {vehiculo.cliente?.numero_documento}</p>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.cliente?.telefono || 'Sin teléfono registrado'}</p>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Wifi className="h-4 w-4" />GPS e instalación</h2>
                        {installation ? (
                            <div className="mt-3 space-y-1.5 text-sm text-gray-700 dark:text-gray-200"><p><span className="text-gray-500 dark:text-gray-400">IMEI:</span> {installation.imei}</p><p><span className="text-gray-500 dark:text-gray-400">SIM:</span> {installation.sim || 'No registrada'}</p><p><span className="text-gray-500 dark:text-gray-400">Operador:</span> {installation.operador || 'No registrado'}</p><p><span className="text-gray-500 dark:text-gray-400">Instalado:</span> {installation.fecha_instalacion ? formatDate(installation.fecha_instalacion) : 'No registrado'}</p></div>
                        ) : <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">Esta unidad aún no tiene un GPS activo. Usa “Preparar instalación GPS” para continuar.</p>}
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Calendar className="h-4 w-4" />Servicio</h2>
                        <p className="mt-3 text-sm text-gray-700 dark:text-gray-200">Estado: <span className={['inline-flex rounded-full px-2 py-0.5 text-xs font-semibold', getEstadoBadgeClass(vehiculo.estado_servicio)].join(' ')}>{getEstadoLabel(vehiculo.estado_servicio)}</span></p>
                        {installation?.fecha_vencimiento ? <><p className="mt-3 text-2xl font-bold text-blue-600 dark:text-blue-300">{remainingDays} días</p><p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Vence: {formatDate(installation.fecha_vencimiento)}</p></> : <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">La vigencia se definirá durante la instalación GPS.</p>}
                    </article>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><FileText className="h-4 w-4" />Expediente operativo</h2>
                    <p className="mt-2 text-sm text-gray-600 dark:text-gray-300">El expediente ya centraliza propietario, unidad y estado de instalación. Pagos, renovaciones, documentos e incidencias aparecerán aquí al completar sus módulos persistentes.</p>
                </section>
                <section className="grid gap-4 lg:grid-cols-2">
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"><h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><CreditCard className="h-4 w-4" />Pagos registrados</h2>{vehiculo.pagos?.length ? <div className="mt-3 space-y-2">{vehiculo.pagos.map((pago) => <p key={pago.id} className="text-sm text-gray-600 dark:text-gray-300">{formatDate(pago.fecha)} · {pago.tipo} · {formatCurrency(pago.monto)}</p>)}</div> : <p className="mt-3 text-sm text-gray-500">Aún no hay pagos registrados.</p>}</article>
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"><h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Calendar className="h-4 w-4" />Renovaciones</h2>{vehiculo.renovaciones?.length ? <div className="mt-3 space-y-2">{vehiculo.renovaciones.map((renovacion) => <p key={renovacion.id} className="text-sm text-gray-600 dark:text-gray-300">{formatDate(renovacion.fecha_anterior)} → {formatDate(renovacion.fecha_nueva)} · {formatCurrency(renovacion.monto)}</p>)}</div> : <p className="mt-3 text-sm text-gray-500">Aún no hay renovaciones registradas.</p>}</article>
                </section>
                <section className="grid gap-4 lg:grid-cols-2">
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"><div className="flex justify-between"><h2 className="font-semibold text-gray-900 dark:text-white">Incidencias técnicas</h2>{canEditVehicles && <button onClick={() => registerTechnicalEvent('incidencia')} className="text-sm text-blue-600">Registrar</button>}</div>{vehiculo.incidencias?.length ? vehiculo.incidencias.map((item) => <div key={item.id} className="mt-2 flex justify-between gap-2 text-sm text-gray-600 dark:text-gray-300"><span>{formatDate(item.fecha)} · {item.tipo}: {item.descripcion}</span>{canEditVehicles && item.estado !== 'resuelta' && <button onClick={() => closeTechnicalEvent('incidencia', item.id)} className="text-blue-600">Cerrar</button>}</div>) : <p className="mt-3 text-sm text-gray-500">Sin incidencias registradas.</p>}</article>
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900"><div className="flex justify-between"><h2 className="font-semibold text-gray-900 dark:text-white">Mantenimientos</h2>{canEditVehicles && <button onClick={() => registerTechnicalEvent('mantenimiento')} className="text-sm text-blue-600">Programar</button>}</div>{vehiculo.mantenimientos?.length ? vehiculo.mantenimientos.map((item) => <p key={item.id} className="mt-2 text-sm text-gray-600 dark:text-gray-300">{formatDate(item.fecha)} · {item.tipo}: {item.descripcion}</p>) : <p className="mt-3 text-sm text-gray-500">Sin mantenimientos programados.</p>}</article>
                </section>
            </div>
        </>
    );
}

VehiculosExpediente.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VehiculosExpediente;
