import { Head, Link } from '@inertiajs/react';
import { Plus, RefreshCw, Search } from 'lucide-react';
import { useState } from 'react';

import AppLayout from '../../Layouts/AppLayout';
import { formatCurrency, formatDate } from '../../utils/formatters';

function PagosIndex({ pagos = [] }) {
    const [searchTerm, setSearchTerm] = useState('');

    const filteredPagos = pagos.filter((pago) => pago.vehiculoPlaca?.toLowerCase().includes(searchTerm.toLowerCase()));

    return (
        <>
            <Head title="Pagos" />

            <div className="space-y-6">
                <section className="flex items-center justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Pagos y Renovaciones</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Historial de pagos y renovaciones</p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/pagos" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <RefreshCw className="h-4 w-4" />
                            Actualizar
                        </Link>
                        <Link href="/pagos/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm text-white transition hover:bg-blue-700">
                            <Plus className="h-4 w-4" />
                            Registrar Pago
                        </Link>
                    </div>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <label className="relative block">
                        <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            value={searchTerm}
                            onChange={(event) => setSearchTerm(event.target.value)}
                            placeholder="Buscar por placa..."
                            className="w-full rounded-lg border border-gray-200 py-2 pl-10 pr-4 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                        />
                    </label>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead className="border-b bg-gray-50 dark:border-gray-700 dark:bg-gray-800">
                                <tr>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Fecha</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Vehiculo</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Tipo</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Monto</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Metodo</th>
                                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500">Mes Cobertura</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {filteredPagos.map((pago) => (
                                    <tr key={pago.id} className="transition hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                        <td className="px-6 py-4 text-sm text-gray-700 dark:text-gray-200">{formatDate(pago.fechaPago)}</td>
                                        <td className="px-6 py-4">
                                            <p className="font-medium text-gray-900 dark:text-white">{pago.vehiculoPlaca}</p>
                                            <p className="text-sm text-gray-500 dark:text-gray-400">{pago.cliente}</p>
                                        </td>
                                        <td className="px-6 py-4 text-sm capitalize text-gray-700 dark:text-gray-200">{pago.tipo}</td>
                                        <td className="px-6 py-4 font-bold text-gray-900 dark:text-white">{formatCurrency(pago.monto)}</td>
                                        <td className="px-6 py-4 text-sm text-gray-700 dark:text-gray-200">{pago.metodo} - {pago.banco}</td>
                                        <td className="px-6 py-4 text-sm text-gray-700 dark:text-gray-200">{pago.mesCobertura}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {filteredPagos.length === 0 && (
                        <div className="border-t border-slate-200 px-6 py-10 text-center text-sm text-slate-500 dark:border-slate-800 dark:text-slate-400">
                            No hay pagos que coincidan con la busqueda actual.
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

PagosIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default PagosIndex;