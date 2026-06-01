import { Head, Link } from '@inertiajs/react';
import { Download, Eye, Filter, Pencil, RefreshCw, Search, TrendingUp, TriangleAlert, UserPlus, Users } from 'lucide-react';
import { useState } from 'react';

import AppLayout from '../../Layouts/AppLayout';
import { getEstadoBadgeClass, getEstadoLabel } from '../../utils/formatters';

const statStyles = {
    blue: 'bg-blue-100 text-blue-600 dark:bg-blue-900/20 dark:text-blue-300',
    green: 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-300',
    red: 'bg-rose-100 text-rose-600 dark:bg-rose-900/20 dark:text-rose-300',
    purple: 'bg-fuchsia-100 text-fuchsia-600 dark:bg-fuchsia-900/20 dark:text-fuchsia-300',
};

function ClientesIndex({ clientes = [] }) {
    const [searchTerm, setSearchTerm] = useState('');

    const filteredClientes = clientes.filter((cliente) => {
        const normalizedTerm = searchTerm.toLowerCase();

        return (
            cliente.razonSocial.toLowerCase().includes(normalizedTerm) ||
            (cliente.ruc ?? '').includes(searchTerm) ||
            (cliente.dni ?? '').includes(searchTerm) ||
            (cliente.telefono ?? '').includes(searchTerm)
        );
    });

    const stats = [
        { title: 'Total clientes', value: clientes.length, icon: Users, color: 'blue' },
        { title: 'Activos', value: clientes.filter((cliente) => cliente.estado === 'activo').length, icon: TrendingUp, color: 'green' },
        { title: 'Morosos', value: clientes.filter((cliente) => cliente.estado === 'moroso').length, icon: TriangleAlert, color: 'red' },
        {
            title: 'Nuevos 30d',
            value: clientes.filter((cliente) => new Date(cliente.createdAt) > new Date(Date.now() - 30 * 24 * 60 * 60 * 1000)).length,
            icon: UserPlus,
            color: 'purple',
        },
    ];

    return (
        <>
            <Head title="Clientes" />

            <div className="space-y-6">
                <section className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Listado de Clientes</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Gestión completa de clientes y su flota vehicular</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/clientes" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <RefreshCw className="h-4 w-4" />
                            Actualizar
                        </Link>
                        <Link href="/clientes/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm text-white transition hover:bg-blue-700">
                            <UserPlus className="h-4 w-4" />
                            Nuevo Cliente
                        </Link>
                    </div>
                </section>

                <section className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {stats.map((stat) => (
                        <article key={stat.title} className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">{stat.title}</p>
                                    <p className="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{stat.value}</p>
                                </div>
                                <div className={['rounded-lg p-2', statStyles[stat.color]].join(' ')}>
                                    <stat.icon className="h-4 w-4" />
                                </div>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex flex-wrap items-center justify-between gap-4">
                        <div className="relative w-full max-w-md flex-1">
                            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                            <input
                                type="text"
                                placeholder="Buscar por RUC, DNI, nombre o telefono..."
                                value={searchTerm}
                                onChange={(event) => setSearchTerm(event.target.value)}
                                className="w-full rounded-lg border border-gray-200 py-2 pl-10 pr-4 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                            />
                        </div>

                        <div className="flex flex-wrap gap-2">
                            <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-200">
                                <Filter className="h-4 w-4" />
                                Filtros
                            </button>
                            <button type="button" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-200">
                                <Download className="h-4 w-4" />
                                Exportar
                            </button>
                        </div>
                    </div>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="overflow-x-auto">
                        <table className="min-w-full">
                            <thead className="border-b bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Razon Social</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">RUC/DNI</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Telefono</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Estado</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {filteredClientes.map((cliente) => (
                                    <tr key={cliente.id} className="transition hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                        <td className="px-6 py-4">
                                            <p className="font-medium text-gray-900 dark:text-white">{cliente.razonSocial}</p>
                                            <p className="text-sm text-gray-500 dark:text-gray-400">{cliente.correo || 'Sin correo registrado'}</p>
                                        </td>
                                        <td className="px-6 py-4 text-gray-700 dark:text-gray-200">{cliente.ruc || cliente.dni || '-'}</td>
                                        <td className="px-6 py-4 text-gray-700 dark:text-gray-200">{cliente.telefono || '-'}</td>
                                        <td className="px-6 py-4">
                                            <span className={['px-2 py-1 text-xs font-semibold rounded-full', getEstadoBadgeClass(cliente.estado)].join(' ')}>
                                                {getEstadoLabel(cliente.estado)}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex items-center gap-2">
                                                <Link href={`/clientes/${cliente.id}`} className="p-1 text-gray-400 transition hover:text-blue-600 dark:hover:text-blue-300">
                                                    <Eye className="h-4 w-4" />
                                                </Link>
                                                <Link href={`/clientes/${cliente.id}/editar`} className="p-1 text-gray-400 transition hover:text-green-600 dark:hover:text-green-300">
                                                    <Pencil className="h-4 w-4" />
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {filteredClientes.length === 0 && (
                        <div className="border-t border-gray-100 px-6 py-10 text-center text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400">
                            No hay clientes que coincidan con la busqueda actual.
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ClientesIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default ClientesIndex;