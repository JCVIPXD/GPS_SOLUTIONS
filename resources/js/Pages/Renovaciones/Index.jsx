import { Head } from '@inertiajs/react';
import { AlertTriangle, FileCheck, FileText, RefreshCw } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';
import { formatCurrency, formatDate } from '../../utils/formatters';

const toneClasses = {
    rose: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
    orange: 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300',
    amber: 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
    emerald: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
};

function RenovacionesIndex({ renovaciones = [] }) {
    const metricas = [
        { title: 'Renovaciones proximas', value: renovaciones.filter((item) => item.dias <= 30).length, icon: RefreshCw, tone: 'emerald' },
        { title: 'Contratos a emitir', value: renovaciones.filter((item) => item.dias <= 15).length, icon: FileText, tone: 'amber' },
        { title: 'Certificados pendientes', value: renovaciones.filter((item) => item.dias <= 15).length, icon: FileCheck, tone: 'orange' },
        { title: 'Alertas criticas', value: renovaciones.filter((item) => item.dias <= 7).length, icon: AlertTriangle, tone: 'rose' },
    ];

    return (
        <>
            <Head title="Renovaciones" />

            <div className="space-y-6">
                <section className="flex flex-col gap-4 rounded-[28px] border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                    <div>
                        <p className="font-mono-data text-xs uppercase tracking-[0.28em] text-blue-600 dark:text-blue-300">Pipeline renovaciones</p>
                        <h1 className="font-display mt-3 text-3xl font-bold text-slate-900 dark:text-white">Control de vencimientos y alertas</h1>
                        <p className="mt-3 text-base leading-7 text-slate-600 dark:text-slate-300">
                            Esta vista ya refleja el flujo pago → ampliacion de vigencia → contrato → certificado sobre el nuevo stack Laravel + Inertia.
                        </p>
                    </div>
                </section>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {metricas.map((item) => (
                        <article key={item.title} className="rounded-[24px] border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <p className="text-sm text-slate-500 dark:text-slate-400">{item.title}</p>
                                    <p className="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{item.value}</p>
                                </div>
                                <div className={`rounded-2xl p-3 ${toneClasses[item.tone]}`}>
                                    <item.icon className="h-5 w-5" />
                                </div>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="overflow-hidden rounded-[24px] border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div className="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800 md:flex-row md:items-center md:justify-between">
                        <div>
                            <h2 className="font-semibold text-slate-900 dark:text-slate-100">Pipeline de renovacion y cobertura</h2>
                            <p className="text-sm text-slate-500 dark:text-slate-400">Cada fila resume el siguiente paso comercial real por unidad.</p>
                        </div>
                        <span className="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">Flujo operativo</span>
                    </div>

                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
                            <thead className="bg-slate-50 dark:bg-slate-950/70">
                                <tr>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Cliente / Unidad</th>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Plan</th>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Vencimiento</th>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Cobertura</th>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Renovacion</th>
                                    <th className="px-5 py-4 text-left text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Siguiente paso</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                                {renovaciones.map((item) => (
                                    <tr key={item.id} className="transition hover:bg-slate-50 dark:hover:bg-slate-950/60">
                                        <td className="px-5 py-4">
                                            <p className="font-semibold text-slate-900 dark:text-slate-100">{item.placa}</p>
                                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{item.cliente}</p>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{item.plan}</td>
                                        <td className="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">{formatDate(item.fechaVencimiento)}</td>
                                        <td className="px-5 py-4">
                                            <span className={`rounded-full px-2.5 py-1 text-xs font-semibold ${toneClasses[item.semaforo.tone]}`}>
                                                {item.semaforo.label}
                                            </span>
                                        </td>
                                        <td className="px-5 py-4">
                                            <p className="font-semibold text-slate-900 dark:text-slate-100">{formatCurrency(item.monto)}</p>
                                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">{item.videovigilancia ? 'Incluye video' : 'Solo GPS'}</p>
                                        </td>
                                        <td className="px-5 py-4 text-sm text-slate-600 dark:text-slate-300">
                                            {item.dias <= 0 ? 'Cobranza + suspension' : item.dias <= 7 ? 'Emitir contrato y certificado' : 'Seguimiento preventivo'}
                                        </td>
                                    </tr>
                                ))}
                                {renovaciones.length === 0 && (
                                    <tr>
                                        <td colSpan="6" className="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                            No hay renovaciones disponibles con la informacion real actual.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}

RenovacionesIndex.layout = (page) => <AppLayout>{page}</AppLayout>;

export default RenovacionesIndex;