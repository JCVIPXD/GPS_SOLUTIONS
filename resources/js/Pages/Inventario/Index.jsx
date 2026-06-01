import { Head, Link, usePage } from '@inertiajs/react';
import { Package, Pencil, Plus, RefreshCw } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const estadoClasses = {
    disponible: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    asignado: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    reservado: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    reparacion: 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-300',
    baja: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
};

function InventarioIndex({ items = [] }) {
    const { flash = {} } = usePage().props;

    return (
        <>
            <Head title="Inventario" />

            <div className="space-y-6">
                <section className="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600 dark:text-blue-300">Modulo basico</p>
                        <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Inventario</h1>
                        <p className="mt-2 max-w-3xl text-sm text-gray-600 dark:text-gray-300">
                            Catalogo tecnico para registrar y administrar equipos, repuestos y accesorios sin depender todavia de tablas permanentes.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/inventario" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <RefreshCw className="h-4 w-4" />
                            Actualizar
                        </Link>
                        <Link href="/inventario/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                            <Plus className="h-4 w-4" />
                            Nuevo item
                        </Link>
                    </div>
                </section>

                {flash.success && (
                    <section className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:text-emerald-300">
                        {flash.success}
                    </section>
                )}

                <section className="grid gap-4 md:grid-cols-3">
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Total items</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{items.length}</p>
                    </article>
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Disponibles</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{items.filter((item) => item.estado === 'disponible').length}</p>
                    </article>
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Asignados o reservados</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{items.filter((item) => ['asignado', 'reservado'].includes(item.estado)).length}</p>
                    </article>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h2 className="font-semibold text-gray-900 dark:text-white">Catalogo de items</h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Vista base para stock tecnico, ubicacion y estado de cada item.</p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full text-sm">
                            <thead className="bg-gray-50 dark:bg-gray-800/70">
                                <tr>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Codigo</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Categoria</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Descripcion</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Ubicacion</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Estado</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {items.map((item) => (
                                    <tr key={item.id} className="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                        <td className="px-5 py-4">
                                            <p className="font-semibold text-gray-900 dark:text-white">{item.codigo}</p>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">Serie: {item.numeroSerie || '-'}</p>
                                        </td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{item.categoria}</td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{item.descripcion}</td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{item.ubicacion}</td>
                                        <td className="px-5 py-4">
                                            <span className={['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', estadoClasses[item.estado] ?? estadoClasses.disponible].join(' ')}>
                                                {item.estado}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            <Link href={`/inventario/${item.id}/editar`} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:border-blue-300 hover:text-blue-700 dark:border-gray-700 dark:text-gray-300 dark:hover:border-blue-700 dark:hover:text-blue-300">
                                                <Pencil className="h-4 w-4" />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {items.length === 0 && (
                        <div className="border-t border-gray-100 px-6 py-10 text-center dark:border-gray-800">
                            <Package className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                            <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">No hay items registrados</p>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Empieza cargando equipos, repuestos o accesorios desde este modulo.</p>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

InventarioIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default InventarioIndex;