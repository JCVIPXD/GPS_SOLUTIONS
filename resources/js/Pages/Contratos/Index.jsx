import { Head, Link, usePage } from '@inertiajs/react';
import { FileText, Pencil, Plus, RefreshCw } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const estadoClasses = {
    borrador: 'bg-slate-100 text-slate-700 dark:bg-slate-700/50 dark:text-slate-200',
    vigente: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    por_firma: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    vencido: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    anulado: 'bg-gray-100 text-gray-700 dark:bg-gray-700/50 dark:text-gray-200',
};

function ContratosIndex({ contratos = [] }) {
    const { flash = {} } = usePage().props;

    return (
        <>
            <Head title="Contratos" />

            <div className="space-y-6">
                <section className="flex flex-col gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600 dark:text-blue-300">Modulo basico</p>
                        <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Contratos</h1>
                        <p className="mt-2 max-w-3xl text-sm text-gray-600 dark:text-gray-300">
                            Registro y administracion documental con alta y edicion ligera. Los datos de esta etapa se guardan en sesion para avanzar sin migraciones adicionales.
                        </p>
                    </div>

                    <div className="flex flex-wrap gap-2">
                        <Link href="/contratos" className="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            <RefreshCw className="h-4 w-4" />
                            Actualizar
                        </Link>
                        <Link href="/contratos/nuevo" className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-blue-700">
                            <Plus className="h-4 w-4" />
                            Nuevo contrato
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
                        <p className="text-sm text-gray-500 dark:text-gray-400">Total contratos</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{contratos.length}</p>
                    </article>
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Vigentes</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{contratos.filter((item) => item.estado === 'vigente').length}</p>
                    </article>
                    <article className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <p className="text-sm text-gray-500 dark:text-gray-400">Por firma</p>
                        <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{contratos.filter((item) => item.estado === 'por_firma').length}</p>
                    </article>
                </section>

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h2 className="font-semibold text-gray-900 dark:text-white">Listado de contratos</h2>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Administracion simple de documentos, vigencias y estado actual.</p>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full text-sm">
                            <thead className="bg-gray-50 dark:bg-gray-800/70">
                                <tr>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Codigo</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Cliente</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Servicio</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Vigencia</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Estado</th>
                                    <th className="px-5 py-3 text-left text-xs font-semibold uppercase tracking-[0.18em] text-gray-500 dark:text-gray-400">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {contratos.map((contrato) => (
                                    <tr key={contrato.id} className="transition hover:bg-gray-50 dark:hover:bg-gray-800/40">
                                        <td className="px-5 py-4">
                                            <p className="font-semibold text-gray-900 dark:text-white">{contrato.codigo}</p>
                                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">Actualizado: {String(contrato.updatedAt ?? '').slice(0, 10) || '-'}</p>
                                        </td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{contrato.cliente}</td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{contrato.servicio}</td>
                                        <td className="px-5 py-4 text-gray-700 dark:text-gray-200">{contrato.fechaInicio} al {contrato.fechaFin}</td>
                                        <td className="px-5 py-4">
                                            <span className={['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', estadoClasses[contrato.estado] ?? estadoClasses.borrador].join(' ')}>
                                                {contrato.estado.replace('_', ' ')}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            <Link href={`/contratos/${contrato.id}/editar`} className="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-gray-200 text-gray-500 transition hover:border-blue-300 hover:text-blue-700 dark:border-gray-700 dark:text-gray-300 dark:hover:border-blue-700 dark:hover:text-blue-300">
                                                <Pencil className="h-4 w-4" />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {contratos.length === 0 && (
                        <div className="border-t border-gray-100 px-6 py-10 text-center dark:border-gray-800">
                            <FileText className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                            <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">No hay contratos registrados</p>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Empieza creando el primer contrato desde este modulo basico.</p>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

ContratosIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default ContratosIndex;