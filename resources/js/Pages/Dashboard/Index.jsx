import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Database, FileCheck, FileText, Package, RefreshCw, Shield, Truck, Users, Wallet } from 'lucide-react';
import AppLayout from '../../Layouts/AppLayout';

const sourceLabelClass = {
    ready: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    pending: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
};

function Dashboard({ summary = {}, sources = {} }) {
    const overviewCards = [
        { title: 'Clientes', value: summary.clientes ?? 0, sourceReady: sources.clientes, href: '/clientes', icon: Users },
        { title: 'Vehiculos', value: summary.vehiculos ?? 0, sourceReady: sources.vehiculos, href: '/vehiculos', icon: Truck },
        { title: 'Pagos', value: summary.pagos ?? 0, sourceReady: sources.pagos, href: '/pagos', icon: Wallet },
        { title: 'Renovaciones', value: summary.renovaciones ?? 0, sourceReady: sources.renovaciones, href: '/renovaciones', icon: RefreshCw },
    ];

    const basicModules = [
        { title: 'Contratos', href: '/contratos', icon: FileText, description: 'Registro, versionado y control documental.' },
        { title: 'Certificados', href: '/certificados', icon: FileCheck, description: 'Emision, archivo y consulta administrativa.' },
        { title: 'Inventario', href: '/inventario', icon: Package, description: 'Altas, bajas y catalogo de equipos.' },
        { title: 'Auditoria', href: '/auditoria', icon: Shield, description: 'Consulta de trazabilidad y eventos del sistema.' },
    ];

    const nextSteps = [
        'Conectar catalogos basicos con tablas reales antes de ampliar modulos operativos.',
        'Usar estados vacios cuando una fuente aun no existe.',
        'Completar primero CRUD simples: contratos, certificados, inventario y auditoria.',
    ];

    return (
        <>
            <Head title="Dashboard" />

            <div className="space-y-6">
                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <p className="text-xs font-semibold uppercase tracking-[0.24em] text-blue-600 dark:text-blue-300">Panel base</p>
                    <h1 className="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Estado real del sistema</h1>
                    <p className="mt-2 max-w-3xl text-base text-gray-600 dark:text-gray-300">
                        Este panel resume solo fuentes disponibles y accesos directos para los modulos que pueden avanzar con menos logica.
                    </p>
                </section>

                <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    {overviewCards.map((card) => (
                        <article key={card.title} className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-start justify-between gap-4">
                                <div>
                                    <p className="text-sm text-gray-500 dark:text-gray-400">{card.title}</p>
                                    <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{card.sourceReady ? card.value : 'Sin fuente'}</p>
                                </div>
                                <div className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                    <card.icon className="h-5 w-5" />
                                </div>
                            </div>
                            <div className="mt-4 flex items-center justify-between gap-3">
                                <span className={[
                                    'rounded-full px-3 py-1 text-xs font-semibold',
                                    card.sourceReady ? sourceLabelClass.ready : sourceLabelClass.pending,
                                ].join(' ')}>
                                    {card.sourceReady ? 'Fuente disponible' : 'Pendiente de tabla'}
                                </span>
                                <Link href={card.href} className="text-sm font-medium text-blue-600 transition hover:text-blue-700 dark:text-blue-300 dark:hover:text-blue-200">
                                    Abrir
                                </Link>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Modulos basicos para continuar</h2>
                                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Pantallas enfocadas en registrar y administrar informacion sin depender de logica operativa pesada.</p>
                            </div>
                            <div className="rounded-xl bg-gray-100 p-3 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                <Database className="h-5 w-5" />
                            </div>
                        </div>

                        <div className="mt-5 grid gap-4 md:grid-cols-2">
                            {basicModules.map((module) => (
                                <Link
                                    key={module.title}
                                    href={module.href}
                                    className="rounded-xl border border-gray-200 p-4 transition hover:border-blue-300 hover:bg-blue-50/60 dark:border-gray-700 dark:hover:border-blue-700 dark:hover:bg-blue-950/20"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                            <module.icon className="h-5 w-5" />
                                        </div>
                                        <ArrowRight className="h-4 w-4 text-gray-400" />
                                    </div>
                                    <h3 className="mt-4 text-base font-semibold text-gray-900 dark:text-white">{module.title}</h3>
                                    <p className="mt-2 text-sm text-gray-600 dark:text-gray-300">{module.description}</p>
                                </Link>
                            ))}
                        </div>
                    </article>

                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <h2 className="text-lg font-semibold text-gray-900 dark:text-white">Criterio de limpieza actual</h2>
                        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">Se prioriza dejar estados vacios, accesos claros y CRUD simples antes de volver a introducir visualizaciones complejas.</p>

                        <ul className="mt-5 space-y-3 text-sm text-gray-700 dark:text-gray-200">
                            {nextSteps.map((item) => (
                                <li key={item} className="flex items-start gap-3 rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/60">
                                    <span className="mt-1 h-2 w-2 rounded-full bg-blue-500" />
                                    <span>{item}</span>
                                </li>
                            ))}
                        </ul>
                    </article>
                </section>
            </div>
        </>
    );
}

Dashboard.layout = (page) => <AppLayout>{page}</AppLayout>;

export default Dashboard;