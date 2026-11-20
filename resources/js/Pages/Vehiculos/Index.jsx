import { Head, Link } from '@inertiajs/react';
import { Eye, Filter, Plus, RefreshCw, Search, Truck, Wifi } from 'lucide-react';
import { useState } from 'react';

import AppLayout from '../../Layouts/AppLayout';
import { formatDate, getDaysRemaining, getEstadoBadgeClass, getEstadoLabel } from '../../utils/formatters';

function VehiculosIndex({ vehiculos = [] }) {
    const [searchTerm, setSearchTerm] = useState('');

    const filteredVehiculos = vehiculos.filter((vehiculo) =>
        vehiculo.placa.toLowerCase().includes(searchTerm.toLowerCase()) ||
        vehiculo.cliente?.razon_social?.toLowerCase().includes(searchTerm.toLowerCase()) ||
        vehiculo.instalacion_gps?.imei?.includes(searchTerm),
    );

    return (
        <>
            <Head title="Vehiculos" />

            <div className="space-y-6">
                <section className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Vehiculos GPS</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Gestion de flota vehicular y dispositivos GPS</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/vehiculos" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <RefreshCw className="h-4 w-4" />
                            Actualizar
                        </Link>
                        <Link href="/vehiculos/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm text-white transition hover:bg-blue-700">
                            <Plus className="h-4 w-4" />
                            Nuevo Vehiculo
                        </Link>
                    </div>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex gap-4">
                        <label className="relative block flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                type="text"
                                value={searchTerm}
                                onChange={(event) => setSearchTerm(event.target.value)}
                                placeholder="Buscar por placa, cliente o IMEI..."
                                className="w-full rounded-lg border border-gray-200 py-2 pl-10 pr-4 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                            />
                        </label>

                        <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-200">
                            <Filter className="h-4 w-4" />
                            Filtros
                        </button>
                    </div>
                </section>

                <section className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    {filteredVehiculos.map((vehiculo) => (
                        <article key={vehiculo.id} className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm transition hover:shadow-md dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <h2 className="text-lg font-bold text-gray-900 dark:text-white">{vehiculo.placa}</h2>
                                        <span className={['rounded-full px-2 py-0.5 text-xs font-semibold', getEstadoBadgeClass(vehiculo.estado_servicio)].join(' ')}>
                                            {getEstadoLabel(vehiculo.estado_servicio)}
                                        </span>
                                    </div>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">{vehiculo.marca} {vehiculo.modelo} {vehiculo.anio} - {vehiculo.color || 'Color no registrado'}</p>
                                    <p className="mt-1 text-sm text-gray-600 dark:text-gray-300">Cliente: {vehiculo.cliente?.razon_social}</p>
                                    <div className="mt-2 flex flex-wrap items-center gap-4 text-sm text-gray-500 dark:text-gray-400">
                                        <span className="inline-flex items-center gap-1"><Wifi className="h-3 w-3 text-green-500" />{vehiculo.instalacion_gps ? `IMEI: ${vehiculo.instalacion_gps.imei}` : 'GPS pendiente de instalar'}</span>
                                        {vehiculo.instalacion_gps?.sim && <span>SIM: {vehiculo.instalacion_gps.sim.slice(-6)}</span>}
                                    </div>
                                    {vehiculo.instalacion_gps?.fecha_vencimiento && <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">Vence: {formatDate(vehiculo.instalacion_gps.fecha_vencimiento)} ({getDaysRemaining(vehiculo.instalacion_gps.fecha_vencimiento)} días)</p>}
                                </div>

                                <Link href={`/vehiculos/expediente/${vehiculo.id}`} className="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50 dark:hover:bg-blue-950/30">
                                    <Eye className="h-5 w-5" />
                                </Link>
                            </div>
                        </article>
                    ))}
                </section>

                {filteredVehiculos.length === 0 && (
                    <section className="rounded-xl border border-gray-200 bg-white px-6 py-10 text-center text-sm text-gray-500 shadow-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400">
                        No hay vehiculos que coincidan con la busqueda actual.
                    </section>
                )}
            </div>
        </>
    );
}

VehiculosIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VehiculosIndex;
