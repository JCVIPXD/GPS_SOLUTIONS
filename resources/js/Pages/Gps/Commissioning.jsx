import { Head, Link, router } from '@inertiajs/react';
import { Activity, AlertTriangle, BatteryMedium, CheckCircle2, Clock3, Compass, MapPin, Radio, RefreshCw, SatelliteDish, ShieldCheck, WifiOff } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const communicationThresholdMinutes = 15;

function formatDateTime(value) {
    if (!value) {
        return 'Sin dato';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime())
        ? 'Sin dato'
        : date.toLocaleString('es-PE', { dateStyle: 'medium', timeStyle: 'short' });
}

function formatDate(value) {
    if (!value) {
        return 'Sin dato';
    }

    const date = new Date(`${value.slice(0, 10)}T12:00:00`);

    return Number.isNaN(date.getTime())
        ? 'Sin dato'
        : date.toLocaleDateString('es-PE', { dateStyle: 'medium' });
}

function formatCoordinates(point) {
    if (point?.latitude == null || point?.longitude == null) {
        return 'Sin posición';
    }

    return `${Number(point.latitude).toFixed(6)}, ${Number(point.longitude).toFixed(6)}`;
}

function communicationHealth(lastPoint) {
    if (!lastPoint?.timestamp) {
        return {
            title: 'Esperando primera comunicación',
            description: 'Aún no se recibió un punto GPS desde este equipo.',
            className: 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-500/25 dark:bg-blue-500/10 dark:text-blue-100',
            iconClassName: 'text-blue-700 dark:text-blue-300',
            Icon: Radio,
        };
    }

    const pointDate = new Date(lastPoint.timestamp);
    const ageInMinutes = (Date.now() - pointDate.getTime()) / 60000;

    if (!Number.isNaN(pointDate.getTime()) && ageInMinutes <= communicationThresholdMinutes) {
        return {
            title: 'Reportando',
            description: `Último punto recibido hace menos de ${communicationThresholdMinutes} minutos.`,
            className: 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-100',
            iconClassName: 'text-emerald-700 dark:text-emerald-300',
            Icon: CheckCircle2,
        };
    }

    return {
        title: 'Sin comunicación reciente',
        description: `El último punto supera el umbral de ${communicationThresholdMinutes} minutos.`,
        className: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-100',
        iconClassName: 'text-amber-700 dark:text-amber-300',
        Icon: WifiOff,
    };
}

function Commissioning({ installation, vehicle, device, active_session: activeSession, last_point: lastPoint, flash = {} }) {
    const health = communicationHealth(lastPoint);
    const HealthIcon = health.Icon;

    function refreshStatus() {
        router.reload({
            only: ['device', 'active_session', 'last_point'],
            preserveScroll: true,
        });
    }

    return <>
        <Head title={`Comisión GPS ${vehicle.placa}`} />

        <div className="space-y-6">
            {flash?.success && <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-200">{flash.success}</div>}

            <section className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <p className="text-sm font-semibold text-emerald-700 dark:text-emerald-300">Instalación registrada</p>
                    <h1 className="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Comisión GPS</h1>
                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{vehicle.placa} · {vehicle.marca} {vehicle.modelo}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Link href="/monitoreo" className="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"><MapPin className="h-4 w-4" /> Ver en monitoreo</Link>
                    <button type="button" onClick={refreshStatus} className="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"><RefreshCw className="h-4 w-4" /> Actualizar estado</button>
                </div>
            </section>

            <section className={`rounded-xl border p-5 shadow-sm ${health.className}`} aria-live="polite">
                <div className="flex items-start gap-3">
                    <HealthIcon className={`mt-0.5 h-6 w-6 shrink-0 ${health.iconClassName}`} />
                    <div>
                        <h2 className="font-semibold">{health.title}</h2>
                        <p className="mt-1 text-sm opacity-80">{health.description}</p>
                    </div>
                </div>
            </section>

            <section className="grid gap-4 lg:grid-cols-3">
                <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center gap-2 text-gray-900 dark:text-white"><ShieldCheck className="h-5 w-5 text-emerald-600 dark:text-emerald-300" /><h2 className="font-semibold">Instalación</h2></div>
                    <dl className="mt-4 space-y-3 text-sm">
                        <div><dt className="text-gray-500 dark:text-gray-400">Estado</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{installation.status === 'installed' ? 'Instalada' : installation.status}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Fecha de instalación</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDate(installation.fecha_instalacion)}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Vigencia hasta</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDate(installation.fecha_vencimiento)}</dd></div>
                    </dl>
                </article>

                <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center gap-2 text-gray-900 dark:text-white"><SatelliteDish className="h-5 w-5 text-blue-600 dark:text-blue-300" /><h2 className="font-semibold">Equipo</h2></div>
                    <dl className="mt-4 space-y-3 text-sm">
                        <div><dt className="text-gray-500 dark:text-gray-400">IMEI</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{device?.imei ?? 'Sin equipo asociado'}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Tipo / estado</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{device ? `${device.device_type} · ${device.status}` : 'Sin dato'}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Batería</dt><dd className="mt-1 flex items-center gap-1.5 font-medium text-gray-900 dark:text-white"><BatteryMedium className="h-4 w-4 text-gray-400" />{device?.battery_level == null ? 'Sin dato' : `${device.battery_level}%`}</dd></div>
                    </dl>
                </article>

                <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center gap-2 text-gray-900 dark:text-white"><Activity className="h-5 w-5 text-violet-600 dark:text-violet-300" /><h2 className="font-semibold">Comunicación</h2></div>
                    <dl className="mt-4 space-y-3 text-sm">
                        <div><dt className="text-gray-500 dark:text-gray-400">Último ping</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDateTime(device?.last_ping_at)}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Sesión activa</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{activeSession ? `Activa desde ${formatDateTime(activeSession.started_at)}` : 'Sin sesión activa'}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Último punto</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDateTime(lastPoint?.timestamp)}</dd></div>
                    </dl>
                </article>
            </section>

            <section className="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
                <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center gap-2 text-gray-900 dark:text-white"><Compass className="h-5 w-5 text-blue-600 dark:text-blue-300" /><h2 className="font-semibold">Última posición recibida</h2></div>
                    <dl className="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt className="text-gray-500 dark:text-gray-400">Coordenadas</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatCoordinates(lastPoint)}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Precisión</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{lastPoint?.accuracy == null ? 'Sin dato' : `${lastPoint.accuracy} m`}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Velocidad</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{lastPoint?.speed == null ? 'Sin dato' : `${lastPoint.speed} km/h`}</dd></div>
                        <div><dt className="text-gray-500 dark:text-gray-400">Hora de captura</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDateTime(lastPoint?.timestamp)}</dd></div>
                    </dl>
                </article>

                {!lastPoint && <aside className="rounded-xl border border-dashed border-amber-300 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100">
                    <div className="flex items-center gap-2 font-semibold"><AlertTriangle className="h-5 w-5" /> Qué revisar</div>
                    <ul className="mt-3 list-disc space-y-1 pl-5 opacity-90"><li>Alimentación y antenas del equipo.</li><li>SIM activa, cobertura y APN.</li><li>Que el simulador o equipo haya iniciado una sesión GPS.</li></ul>
                </aside>}
                {lastPoint && <aside className="rounded-xl border border-gray-200 bg-gray-50 p-5 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800/60 dark:text-gray-200"><div className="flex items-center gap-2 font-semibold"><Clock3 className="h-5 w-5 text-gray-500" /> Fuente de telemetría</div><p className="mt-3 text-gray-500 dark:text-gray-400">El estado de comunicación se calcula solo con el último punto GPS: reciente si tiene hasta {communicationThresholdMinutes} minutos.</p></aside>}
            </section>
        </div>
    </>;
}

Commissioning.layout = (page) => <AppLayout>{page}</AppLayout>;

export default Commissioning;
