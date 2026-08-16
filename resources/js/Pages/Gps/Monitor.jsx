import { useEffect, useMemo, useRef, useState } from 'react';
import { Head } from '@inertiajs/react';
import { MapContainer, Marker, Popup, TileLayer } from 'react-leaflet';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { AlertTriangle, BatteryMedium, Download, FileText, MapPin, Radio, SatelliteDish } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

// Fix conocido: Leaflet resuelve las rutas de sus iconos por defecto de forma
// relativa al HTML servido, lo que rompe con bundlers como Vite. Se importan
// los assets explicitamente y se reconfigura el icono por defecto.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

const DEFAULT_CENTER = [-12.0464, -77.0428]; // Lima, Peru
const DEFAULT_ZOOM = 12;
const DEVICES_REFRESH_INTERVAL_MS = 15000;

const severityStyles = {
    critical: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
    high: 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-300',
    medium: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-500/15 dark:text-yellow-300',
    low: 'bg-gray-100 text-gray-700 dark:bg-gray-700/50 dark:text-gray-200',
};

const severityLabels = {
    critical: 'Critica',
    high: 'Alta',
    medium: 'Media',
    low: 'Baja',
};

const alertTypeLabels = {
    speeding: 'Exceso de velocidad',
    harsh_braking: 'Frenado brusco',
    harsh_acceleration: 'Aceleracion brusca',
    geofence_exit: 'Salida de geocerca',
    geofence_enter: 'Entrada a geocerca',
    device_offline: 'Dispositivo desconectado',
};

const reportStatusStyles = {
    completed: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    processing: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    queued: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
    failed: 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300',
};

const reportStatusLabels = {
    completed: 'Completado',
    processing: 'Procesando',
    queued: 'En cola',
    failed: 'Fallido',
};

const reportFormatLabels = {
    pdf: 'PDF',
    csv: 'CSV',
    excel: 'Excel',
};

function humanizeAlertType(alertType) {
    if (!alertType) {
        return 'Alerta';
    }

    return alertTypeLabels[alertType] ?? alertType.replaceAll('_', ' ').replace(/^\w/, (c) => c.toUpperCase());
}

function formatDateTime(value) {
    if (!value) {
        return 'Sin registro';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'Sin registro';
    }

    return date.toLocaleString('es-PE', { dateStyle: 'short', timeStyle: 'short' });
}

function formatRelativeTime(value) {
    if (!value) {
        return 'Sin registro';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return 'Sin registro';
    }

    const diffSeconds = Math.round((Date.now() - date.getTime()) / 1000);

    if (diffSeconds < 60) {
        return 'Hace instantes';
    }

    const diffMinutes = Math.round(diffSeconds / 60);

    if (diffMinutes < 60) {
        return `Hace ${diffMinutes} min`;
    }

    const diffHours = Math.round(diffMinutes / 60);

    if (diffHours < 24) {
        return `Hace ${diffHours} h`;
    }

    const diffDays = Math.round(diffHours / 24);

    return `Hace ${diffDays} d`;
}

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function deviceHasPosition(device) {
    const point = device?.active_session?.last_point;

    return Boolean(point) && typeof point.latitude === 'number' && typeof point.longitude === 'number';
}

function deviceLabel(device) {
    return device.active_installation?.vehicle?.placa ?? 'Sin vehículo asignado';
}

function deviceStatusBadge(device) {
    if (device.active_session?.status === 'active') {
        return { label: 'En linea', className: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' };
    }

    if (device.status === 'inactive') {
        return { label: 'Inactivo', className: 'bg-gray-100 text-gray-700 dark:bg-gray-700/50 dark:text-gray-200' };
    }

    return { label: 'Sin sesion', className: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' };
}

function Monitor({ devices: initialDevices }) {
    const [devices, setDevices] = useState(initialDevices ?? []);
    const [alerts, setAlerts] = useState([]);
    const [alertsLoading, setAlertsLoading] = useState(true);
    const [alertsError, setAlertsError] = useState(null);
    const [acknowledgingId, setAcknowledgingId] = useState(null);
    const [ackErrors, setAckErrors] = useState({});
    const [reports, setReports] = useState([]);
    const [reportsLoading, setReportsLoading] = useState(true);
    const [reportsError, setReportsError] = useState(null);
    const [reportsMeta, setReportsMeta] = useState(null);
    const mapRef = useRef(null);

    useEffect(() => {
        let active = true;

        async function refreshDevices() {
            try {
                const response = await fetch('/api/gps/devices', {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();

                if (active) {
                    setDevices(payload.data ?? []);
                }
            } catch {
                // Se mantiene el ultimo estado conocido si falla el refresco.
            }
        }

        const intervalId = setInterval(refreshDevices, DEVICES_REFRESH_INTERVAL_MS);

        return () => {
            active = false;
            clearInterval(intervalId);
        };
    }, []);

    useEffect(() => {
        let active = true;

        async function loadAlerts() {
            try {
                const response = await fetch('/api/gps/alerts?is_acknowledged=false', {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('No se pudieron cargar las alertas.');
                }

                const payload = await response.json();

                if (active) {
                    setAlerts(payload.data ?? []);
                }
            } catch {
                if (active) {
                    setAlertsError('No se pudieron cargar las alertas pendientes.');
                }
            } finally {
                if (active) {
                    setAlertsLoading(false);
                }
            }
        }

        loadAlerts();

        return () => {
            active = false;
        };
    }, []);

    useEffect(() => {
        let active = true;

        async function loadReports() {
            try {
                const response = await fetch('/api/gps/reports', {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    throw new Error('No se pudieron cargar los reportes.');
                }

                const payload = await response.json();

                if (active) {
                    setReports(payload.data ?? []);
                    setReportsMeta(payload.meta ?? null);
                }
            } catch {
                if (active) {
                    setReportsError('No se pudieron cargar los reportes GPS.');
                }
            } finally {
                if (active) {
                    setReportsLoading(false);
                }
            }
        }

        loadReports();

        return () => {
            active = false;
        };
    }, []);

    const devicesWithPosition = useMemo(() => devices.filter(deviceHasPosition), [devices]);

    function focusDevice(device) {
        const point = device?.active_session?.last_point;

        if (!point || !mapRef.current) {
            return;
        }

        mapRef.current.flyTo([point.latitude, point.longitude], 15, { duration: 1 });
    }

    async function handleAcknowledge(alertId) {
        setAcknowledgingId(alertId);
        setAckErrors((current) => ({ ...current, [alertId]: null }));

        try {
            const response = await fetch(`/api/gps/alerts/${alertId}/acknowledge`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({}),
            });

            if (!response.ok) {
                throw new Error('No se pudo reconocer la alerta.');
            }

            setAlerts((current) => current.filter((alert) => alert.id !== alertId));
        } catch {
            setAckErrors((current) => ({ ...current, [alertId]: 'No se pudo reconocer la alerta. Intenta nuevamente.' }));
        } finally {
            setAcknowledgingId(null);
        }
    }

    return (
        <>
            <Head title="Monitoreo GPS" />

            <div className="space-y-6">
                <section className="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Monitoreo GPS</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Seguimiento en tiempo real de la flota de la empresa. Los dispositivos se refrescan automaticamente cada 15 segundos.
                        </p>
                    </div>
                    <span className="inline-flex w-fit items-center gap-2 rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                        <Radio className="h-3.5 w-3.5" />
                        {devices.length} dispositivo(s)
                    </span>
                </section>

                <section className="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
                    <article className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                            <h2 className="font-semibold text-gray-900 dark:text-white">Mapa en tiempo real</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {devicesWithPosition.length > 0
                                    ? `${devicesWithPosition.length} unidad(es) con posicion activa.`
                                    : 'Ningun dispositivo reporta una posicion activa en este momento.'}
                            </p>
                        </div>

                        <div className="h-[500px] w-full">
                            <MapContainer
                                ref={mapRef}
                                center={DEFAULT_CENTER}
                                zoom={DEFAULT_ZOOM}
                                scrollWheelZoom
                                className="h-full w-full"
                            >
                                <TileLayer
                                    attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                                    url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                                />

                                {devicesWithPosition.map((device) => {
                                    const point = device.active_session.last_point;

                                    return (
                                        <Marker key={device.id} position={[point.latitude, point.longitude]}>
                                            <Popup>
                                                <div className="space-y-1 text-sm">
                                                    <p className="font-semibold">{deviceLabel(device)}</p>
                                                    <p>Velocidad: {point.speed != null ? `${point.speed} km/h` : 'Sin dato'}</p>
                                                    <p>Ultimo punto: {formatDateTime(point.timestamp)}</p>
                                                </div>
                                            </Popup>
                                        </Marker>
                                    );
                                })}
                            </MapContainer>
                        </div>

                        {devicesWithPosition.length === 0 && (
                            <div className="border-t border-gray-200 px-5 py-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                                El mapa se centra en Lima, Peru por defecto. En cuanto un dispositivo reporte posicion, aparecera aqui.
                            </div>
                        )}
                    </article>

                    <div className="space-y-6">
                        <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <h2 className="font-semibold text-gray-900 dark:text-white">Dispositivos</h2>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Click en una unidad para centrarla en el mapa.</p>
                                </div>
                                <div className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                    <SatelliteDish className="h-5 w-5" />
                                </div>
                            </div>

                            {devices.length === 0 ? (
                                <div className="mt-4 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-gray-700 dark:bg-gray-800/60">
                                    <SatelliteDish className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                                    <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">Sin dispositivos registrados</p>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Esta empresa aun no tiene equipos GPS dados de alta.
                                    </p>
                                </div>
                            ) : (
                                <ul className="mt-4 max-h-[420px] space-y-2 overflow-y-auto pr-1">
                                    {devices.map((device) => {
                                        const hasPosition = deviceHasPosition(device);
                                        const badge = deviceStatusBadge(device);

                                        return (
                                            <li key={device.id}>
                                                <button
                                                    type="button"
                                                    onClick={() => focusDevice(device)}
                                                    disabled={!hasPosition}
                                                    className="w-full rounded-xl border border-gray-200 p-3 text-left transition hover:border-blue-300 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-60 dark:border-gray-700 dark:hover:border-blue-700 dark:hover:bg-blue-950/20"
                                                >
                                                    <div className="flex items-center justify-between gap-2">
                                                        <p className="text-sm font-semibold text-gray-900 dark:text-white">
                                                            {deviceLabel(device)}
                                                        </p>
                                                        <span className={['rounded-full px-2 py-0.5 text-[11px] font-semibold', badge.className].join(' ')}>
                                                            {badge.label}
                                                        </span>
                                                    </div>
                                                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">IMEI {device.imei}</p>
                                                    <div className="mt-2 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                                        <span className="flex items-center gap-1">
                                                            <BatteryMedium className="h-3.5 w-3.5" />
                                                            {device.battery_level != null ? `${device.battery_level}%` : 'Sin dato'}
                                                        </span>
                                                        <span>{formatRelativeTime(device.last_ping_at)}</span>
                                                    </div>
                                                </button>
                                            </li>
                                        );
                                    })}
                                </ul>
                            )}
                        </article>

                        <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="flex items-center justify-between gap-4">
                                <div>
                                    <h2 className="font-semibold text-gray-900 dark:text-white">Alertas activas</h2>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Alertas sin reconocer de la empresa.</p>
                                </div>
                                <div className="rounded-xl bg-rose-100 p-3 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">
                                    <AlertTriangle className="h-5 w-5" />
                                </div>
                            </div>

                            {alertsLoading && (
                                <p className="mt-4 text-sm text-gray-500 dark:text-gray-400">Cargando alertas...</p>
                            )}

                            {!alertsLoading && alertsError && (
                                <p className="mt-4 text-sm text-rose-600 dark:text-rose-400">{alertsError}</p>
                            )}

                            {!alertsLoading && !alertsError && alerts.length === 0 && (
                                <div className="mt-4 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-gray-700 dark:bg-gray-800/60">
                                    <MapPin className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                                    <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">Sin alertas pendientes</p>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        No hay alertas sin reconocer en este momento.
                                    </p>
                                </div>
                            )}

                            {!alertsLoading && !alertsError && alerts.length > 0 && (
                                <ul className="mt-4 max-h-[420px] space-y-2 overflow-y-auto pr-1">
                                    {alerts.map((alert) => (
                                        <li
                                            key={alert.id}
                                            className="rounded-xl border border-gray-200 p-3 dark:border-gray-700"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span
                                                    className={[
                                                        'rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                                        severityStyles[alert.severity] ?? severityStyles.low,
                                                    ].join(' ')}
                                                >
                                                    {severityLabels[alert.severity] ?? alert.severity}
                                                </span>
                                                <span className="text-[11px] text-gray-400 dark:text-gray-500">
                                                    {formatDateTime(alert.created_at)}
                                                </span>
                                            </div>
                                            <p className="mt-2 text-sm font-medium text-gray-900 dark:text-white">
                                                {humanizeAlertType(alert.alert_type)}
                                            </p>
                                            <p className="text-xs text-gray-500 dark:text-gray-400">Unidad {alert.vehicle_id}</p>
                                            {alert.description && (
                                                <p className="mt-1 text-xs text-gray-600 dark:text-gray-300">{alert.description}</p>
                                            )}
                                            {ackErrors[alert.id] && (
                                                <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">{ackErrors[alert.id]}</p>
                                            )}
                                            <button
                                                type="button"
                                                onClick={() => handleAcknowledge(alert.id)}
                                                disabled={acknowledgingId === alert.id}
                                                className="mt-3 inline-flex items-center rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"
                                            >
                                                {acknowledgingId === alert.id ? 'Reconociendo...' : 'Reconocer'}
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </article>
                    </div>
                </section>

                <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex items-center justify-between gap-4">
                        <div>
                            <h2 className="font-semibold text-gray-900 dark:text-white">Reportes GPS</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Reportes exportables generados previamente para analisis de la empresa.
                            </p>
                        </div>
                        <div className="rounded-xl bg-indigo-100 p-3 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">
                            <FileText className="h-5 w-5" />
                        </div>
                    </div>

                    {reportsLoading && (
                        <p className="mt-4 text-sm text-gray-500 dark:text-gray-400">Cargando reportes...</p>
                    )}

                    {!reportsLoading && reportsError && (
                        <p className="mt-4 text-sm text-rose-600 dark:text-rose-400">{reportsError}</p>
                    )}

                    {!reportsLoading && !reportsError && reports.length === 0 && (
                        <div className="mt-4 rounded-xl border border-dashed border-gray-300 bg-gray-50 p-6 text-center dark:border-gray-700 dark:bg-gray-800/60">
                            <FileText className="mx-auto h-7 w-7 text-gray-300 dark:text-gray-600" />
                            <p className="mt-3 text-sm font-medium text-gray-900 dark:text-white">Aun no se han generado reportes GPS</p>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                Cuando se generen reportes exportables (PDF/CSV/Excel) apareceran listados aqui.
                            </p>
                        </div>
                    )}

                    {!reportsLoading && !reportsError && reports.length > 0 && (
                        <>
                            <div className="mt-4 overflow-x-auto">
                                <table className="min-w-full divide-y divide-gray-200 text-sm dark:divide-gray-700">
                                    <thead>
                                        <tr className="text-left text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400">
                                            <th className="py-2 pr-4">Formato</th>
                                            <th className="py-2 pr-4">Estado</th>
                                            <th className="py-2 pr-4">Creado</th>
                                            <th className="py-2 pr-4 text-right">Accion</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                        {reports.map((report) => {
                                            const isDownloadable = report.status === 'completed';

                                            return (
                                                <tr key={report.id}>
                                                    <td className="py-3 pr-4 font-medium text-gray-900 dark:text-white">
                                                        {reportFormatLabels[report.format] ?? report.format}
                                                    </td>
                                                    <td className="py-3 pr-4">
                                                        <span
                                                            className={[
                                                                'rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                                                reportStatusStyles[report.status] ?? reportStatusStyles.queued,
                                                            ].join(' ')}
                                                        >
                                                            {reportStatusLabels[report.status] ?? report.status}
                                                        </span>
                                                        {report.status === 'failed' && report.error_message && (
                                                            <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                                                {report.error_message}
                                                            </p>
                                                        )}
                                                    </td>
                                                    <td className="py-3 pr-4 text-gray-500 dark:text-gray-400">
                                                        {formatDateTime(report.created_at)}
                                                    </td>
                                                    <td className="py-3 pr-4 text-right">
                                                        {isDownloadable ? (
                                                            <a
                                                                href={`/api/gps/reports/${report.id}/download`}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                className="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-blue-700"
                                                            >
                                                                <Download className="h-3.5 w-3.5" />
                                                                Descargar
                                                            </a>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                disabled
                                                                className="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg bg-gray-200 px-3 py-1.5 text-xs font-medium text-gray-500 dark:bg-gray-700 dark:text-gray-400"
                                                            >
                                                                <Download className="h-3.5 w-3.5" />
                                                                Descargar
                                                            </button>
                                                        )}
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>

                            <p className="mt-3 text-xs text-gray-400 dark:text-gray-500">
                                {reportsMeta && reportsMeta.last_page > 1
                                    ? `Mostrando los ${reports.length} reportes mas recientes de ${reportsMeta.total} en total.`
                                    : `Mostrando ${reports.length} reporte(s).`}
                            </p>
                        </>
                    )}
                </section>
            </div>
        </>
    );
}

Monitor.layout = (page) => <AppLayout>{page}</AppLayout>;

export default Monitor;
