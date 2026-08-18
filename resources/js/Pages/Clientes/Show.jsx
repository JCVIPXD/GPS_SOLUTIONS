import { Head, Link } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, MapPin, Pencil, Phone, Truck } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';
import { formatDate, getEstadoBadgeClass, getEstadoLabel } from '../../utils/formatters';

function ClientesShow({ cliente, vehiculos = [] }) {
    return (
        <>
            <Head title={cliente.razon_social} />

            <div className="space-y-6">
                <section className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-start gap-4">
                        <Link href="/clientes" className="inline-flex h-11 w-11 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <ArrowLeft className="h-5 w-5" />
                        </Link>
                        <div>
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{cliente.razon_social}</h1>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{cliente.tipo_documento} {cliente.numero_documento}</p>
                        </div>
                    </div>

                    <Link href={`/clientes/${cliente.id}/editar`} className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <Pencil className="h-4 w-4" />
                        Editar
                    </Link>
                </section>

                <section className="grid gap-4 lg:grid-cols-3">
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center gap-3">
                            <Phone className="h-5 w-5 text-gray-400" />
                            <p className="font-medium text-gray-900 dark:text-white">Contacto</p>
                        </div>
                        <p className="mt-3 text-gray-700 dark:text-gray-200">{cliente.telefono || 'Sin telefono registrado'}</p>
                        <p className="text-sm text-gray-500 dark:text-gray-400">{cliente.correo || 'Sin correo registrado'}</p>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">Contacto pagos: {cliente.contacto_pagos || '-'}</p>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center gap-3">
                            <MapPin className="h-5 w-5 text-gray-400" />
                            <p className="font-medium text-gray-900 dark:text-white">Direccion</p>
                        </div>
                        <p className="mt-3 text-gray-700 dark:text-gray-200">{cliente.direccion || 'No registrada'}</p>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center gap-3">
                            <AlertCircle className="h-5 w-5 text-gray-400" />
                            <p className="font-medium text-gray-900 dark:text-white">Estado</p>
                        </div>
                        <div className="mt-3">
                            <span className={['inline-flex rounded-full px-2 py-1 text-xs font-semibold', getEstadoBadgeClass(cliente.estado)].join(' ')}>
                                {getEstadoLabel(cliente.estado)}
                            </span>
                        </div>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">Cliente desde: {formatDate(cliente.created_at)}</p>
                    </article>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center justify-between border-b border-gray-200 px-4 py-4 dark:border-gray-700">
                        <h2 className="flex items-center gap-2 font-semibold text-gray-900 dark:text-white">
                            <Truck className="h-5 w-5" />
                            Vehiculos ({vehiculos.length})
                        </h2>
                        <Link href="/vehiculos/nuevo" className="text-sm font-medium text-blue-600 transition hover:text-blue-700 dark:text-blue-300 dark:hover:text-blue-200">
                            + Agregar vehiculo
                        </Link>
                    </div>

                    <div className="divide-y divide-gray-100 dark:divide-gray-800">
                        {vehiculos.length === 0 ? (
                            <div className="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">No hay vehiculos registrados.</div>
                        ) : (
                            vehiculos.map((vehiculo) => (
                                <div key={vehiculo.id} className="flex flex-col gap-3 px-4 py-4 transition hover:bg-gray-50 dark:hover:bg-gray-800/50 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <p className="font-medium text-gray-900 dark:text-white">{vehiculo.placa}</p>
                                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehiculo.marca} {vehiculo.modelo} {vehiculo.anio}</p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className={['inline-flex rounded-full px-2 py-1 text-xs font-semibold', getEstadoBadgeClass(vehiculo.estado_servicio)].join(' ')}>
                                            {getEstadoLabel(vehiculo.estado_servicio)}
                                        </span>
                                        <Link href={`/vehiculos/expediente/${vehiculo.id}`} className="text-sm font-medium text-blue-600 transition hover:text-blue-700 dark:text-blue-300 dark:hover:text-blue-200">
                                            Ver expediente
                                        </Link>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}

ClientesShow.layout = (page) => <AppLayout>{page}</AppLayout>;

export default ClientesShow;
