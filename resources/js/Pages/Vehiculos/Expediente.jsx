import { Head, Link, usePage } from '@inertiajs/react';
import { AlertTriangle, ArrowLeft, Calendar, CreditCard, Download, FileText, Snowflake, Truck, Video, Wifi } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';
import { formatCurrency, formatDate, getDaysRemaining, getEstadoBadgeClass, getEstadoLabel } from '../../utils/formatters';

function VehiculosExpediente({ vehiculo }) {
    const { flash, auth = {} } = usePage().props;
    const diasRestantes = getDaysRemaining(vehiculo.fechaVencimiento);
    const permissions = auth?.user?.permissions ?? [];
    const canViewVehicles = permissions.includes('vehiculos.ver');
    const canCreateVehicles = permissions.includes('vehiculos.crear');

    return (
        <>
            <Head title={`Expediente ${vehiculo.placa}`} />

            <div className="space-y-6">
                {flash?.success && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <section className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex items-start gap-4">
                        <Link href="/vehiculos" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <ArrowLeft className="h-5 w-5" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{vehiculo.placa}</h1>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.marca} {vehiculo.modelo} {vehiculo.ano} - {vehiculo.color}</p>
                        </div>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        {canViewVehicles && <Link href={`/configuracion-gps?vehiculo_id=${vehiculo.id}`} className="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm font-medium text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-200 dark:hover:bg-emerald-500/15">
                            <Wifi className="h-4 w-4" />
                            <span>Gestionar GPS{canCreateVehicles ? ' · Preparar instalación' : ''}</span>
                        </Link>}
                        <Link href={`/vehiculos/${vehiculo.id}/editar`} className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <FileText className="h-4 w-4" />
                            Editar
                        </Link>
                        <Link href={`/pagos/nuevo/${vehiculo.id}`} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                            <CreditCard className="h-4 w-4" />
                            Registrar pago
                        </Link>
                        <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                            <Snowflake className="h-4 w-4" />
                            Congelar servicio
                        </button>
                        <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                            <FileText className="h-4 w-4" />
                            Contrato
                        </button>
                        <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 dark:border-gray-700 dark:text-gray-200">
                            <Download className="h-4 w-4" />
                            Certificado
                        </button>
                    </div>
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Truck className="h-4 w-4" />Cliente</h2>
                        <p className="mt-3 font-medium text-gray-900 dark:text-white">{vehiculo.cliente?.razonSocial}</p>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.cliente?.ruc || vehiculo.cliente?.dni}</p>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.cliente?.telefono}</p>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Wifi className="h-4 w-4" />GPS / IMEI</h2>
                        <div className="mt-3 space-y-1.5 text-sm text-gray-700 dark:text-gray-200">
                            <p><span className="text-gray-500 dark:text-gray-400">IMEI:</span> {vehiculo.imei}</p>
                            <p><span className="text-gray-500 dark:text-gray-400">SIM:</span> {vehiculo.simCard}</p>
                            <p><span className="text-gray-500 dark:text-gray-400">Operador:</span> {vehiculo.operador}</p>
                            <p><span className="text-gray-500 dark:text-gray-400">Instalado:</span> {formatDate(vehiculo.fechaInstalacion)}</p>
                        </div>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Calendar className="h-4 w-4" />Vigencia</h2>
                        <p className="mt-3 text-2xl font-bold text-blue-600 dark:text-blue-300">{diasRestantes} dias</p>
                        <p className="mt-1 text-sm text-gray-700 dark:text-gray-200">Vence: {formatDate(vehiculo.fechaVencimiento)}</p>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
                            Estado:{' '}
                            <span className={['inline-flex rounded-full px-2 py-0.5 text-xs font-semibold', getEstadoBadgeClass(vehiculo.estado)].join(' ')}>
                                {getEstadoLabel(vehiculo.estado)}
                            </span>
                        </p>
                        <Link href={`/pagos/nuevo/${vehiculo.id}`} className="mt-3 inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                            Renovar ahora
                        </Link>
                    </article>
                </section>

                {vehiculo.tieneVideovigilancia && (
                    <section className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><Video className="h-4 w-4" />Videovigilancia vehicular</h2>
                        <div className="mt-3 grid gap-4 md:grid-cols-2 xl:grid-cols-4 text-sm">
                            <div><p className="text-gray-500 dark:text-gray-400">Modelo MDVR</p><p className="mt-1 text-gray-900 dark:text-white">{vehiculo.modeloMdvr}</p></div>
                            <div><p className="text-gray-500 dark:text-gray-400">Camaras</p><p className="mt-1 text-gray-900 dark:text-white">{vehiculo.cantidadCamaras}</p></div>
                            <div><p className="text-gray-500 dark:text-gray-400">Almacenamiento</p><p className="mt-1 text-gray-900 dark:text-white">{vehiculo.capacidadDisco}GB {vehiculo.tipoAlmacenamiento}</p></div>
                            <div><p className="text-gray-500 dark:text-gray-400">SIM video</p><p className="mt-1 text-gray-900 dark:text-white">{vehiculo.simCardVideo || '-'}</p></div>
                        </div>
                        <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">Costo adicional: {formatCurrency(vehiculo.costoVideoMensual)}/mes</p>
                    </section>
                )}

                <section className="grid gap-4 lg:grid-cols-2">
                    <article className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="border-b border-gray-200 px-4 py-4 dark:border-gray-700"><h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><CreditCard className="h-4 w-4" />Historial de pagos</h2></div>
                        <div className="divide-y divide-gray-100 dark:divide-gray-800">
                            {vehiculo.pagos?.length === 0 ? (
                                <div className="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No hay pagos registrados.</div>
                            ) : (
                                vehiculo.pagos.map((pago) => (
                                    <div key={pago.id} className="flex items-center justify-between gap-4 px-4 py-4">
                                        <div>
                                            <p className="font-medium text-gray-900 dark:text-white">{formatDate(pago.fechaPago)}</p>
                                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{pago.tipo} - {pago.metodo}</p>
                                        </div>
                                        <p className="font-semibold text-gray-900 dark:text-white">{formatCurrency(pago.monto)}</p>
                                    </div>
                                ))
                            )}
                        </div>
                    </article>

                    <article className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="border-b border-gray-200 px-4 py-4 dark:border-gray-700"><h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white"><AlertTriangle className="h-4 w-4" />Incidencias</h2></div>
                        <div className="divide-y divide-gray-100 dark:divide-gray-800">
                            {vehiculo.incidencias?.length === 0 ? (
                                <div className="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">No hay incidencias registradas.</div>
                            ) : (
                                vehiculo.incidencias.map((incidencia) => (
                                    <div key={incidencia.id} className="px-4 py-4">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="font-medium text-gray-900 dark:text-white">{incidencia.descripcion}</p>
                                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Tecnico: {incidencia.tecnico} | Reporte: {formatDate(incidencia.fechaReporte)}</p>
                                            </div>
                                            <span className={['rounded-full px-2 py-1 text-xs font-semibold', incidencia.estado === 'solucionado' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'].join(' ')}>
                                                {incidencia.estado}
                                            </span>
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </article>
                </section>
            </div>
        </>
    );
}


VehiculosExpediente.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VehiculosExpediente;
