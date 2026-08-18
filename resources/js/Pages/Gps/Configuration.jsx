import { Head, useForm } from '@inertiajs/react';
import { Edit3, PackageCheck, PauseCircle, Plus, Radio, Save, Search, Trash2, Truck, Wrench, X } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

import AppLayout from '../../Layouts/AppLayout';

const deviceTypes = {
    hardware_gps: 'GPS físico',
    mobile: 'Móvil',
    mqtt: 'MQTT',
    simulator: 'Simulador',
};

const deviceStatuses = {
    active: { label: 'Activo', className: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' },
    inactive: { label: 'Inactivo', className: 'bg-gray-100 text-gray-700 dark:bg-gray-700/50 dark:text-gray-200' },
    offline: { label: 'Sin señal', className: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' },
};

const inputClassName = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500';

function formatDate(value) {
    if (!value) {
        return 'Sin vigencia';
    }

    const date = new Date(`${value.slice(0, 10)}T12:00:00`);

    if (Number.isNaN(date.getTime())) {
        return 'Sin vigencia';
    }

    return date.toLocaleDateString('es-PE', { day: '2-digit', month: 'short', year: 'numeric' });
}

function currentDate() {
    return new Date().toISOString().slice(0, 10);
}

function nextYearDate() {
    const date = new Date();
    date.setFullYear(date.getFullYear() + 1);

    return date.toISOString().slice(0, 10);
}

function activeInstallation(device) {
    return device.active_installation ?? device.activeInstallation ?? null;
}

function installationVehicle(installation) {
    return installation?.vehiculo ?? installation?.vehicle ?? null;
}

function FieldError({ error }) {
    if (!error) {
        return null;
    }

    return <p className="text-xs text-red-600 dark:text-red-300">{error}</p>;
}

function Configuration({ devices = [], vehicles = [], selected_vehicle_id: selectedVehicleId = null, flash = {}, auth = {} }) {
    const [search, setSearch] = useState('');
    const [editingDevice, setEditingDevice] = useState(null);
    const permissions = auth?.user?.permissions ?? [];
    const canCreate = permissions.includes('vehiculos.crear');
    const canEdit = permissions.includes('vehiculos.editar');

    const deviceForm = useForm({
        imei: '',
        device_type: 'hardware_gps',
        status: 'active',
    });
    const installationForm = useForm({
        gps_device_id: '',
        vehiculo_id: '',
        sim: '',
        operador: 'CLARO',
        tecnologia: '4G',
        fecha_instalacion: currentDate(),
        tipo_vigencia: 'anual',
        periodo_meses: 12,
        fecha_vencimiento: nextYearDate(),
    });
    const installationActionForm = useForm({});
    const setInstallationData = installationForm.setData;

    const availableDevices = useMemo(() => devices.filter((device) => !activeInstallation(device)), [devices]);
    const requestedVehicle = useMemo(
        () => vehicles.find((vehicle) => String(vehicle.id) === String(selectedVehicleId)) ?? null,
        [selectedVehicleId, vehicles],
    );
    const selectedVehicle = useMemo(
        () => vehicles.find((vehicle) => String(vehicle.id) === String(installationForm.data.vehiculo_id)) ?? null,
        [installationForm.data.vehiculo_id, vehicles],
    );
    const installedDevices = devices.length - availableDevices.length;
    const filteredDevices = useMemo(() => {
        const normalizedSearch = search.trim().toLocaleLowerCase('es-PE');

        if (!normalizedSearch) {
            return devices;
        }

        return devices.filter((device) => {
            const installation = activeInstallation(device);
            const vehicle = installationVehicle(installation);
            const searchableValues = [
                device.imei,
                device.status,
                device.device_type,
                vehicle?.placa,
                installation?.sim,
                installation?.operador,
            ];

            return searchableValues.some((value) => String(value ?? '').toLocaleLowerCase('es-PE').includes(normalizedSearch));
        });
    }, [devices, search]);

    useEffect(() => {
        if (requestedVehicle) {
            setInstallationData('vehiculo_id', String(requestedVehicle.id));
        }
    }, [requestedVehicle, setInstallationData]);

    function resetDeviceForm() {
        setEditingDevice(null);
        deviceForm.reset();
        deviceForm.clearErrors();
    }

    function submitDevice(event) {
        event.preventDefault();

        if (editingDevice) {
            deviceForm.patch(`/configuracion-gps/dispositivos/${editingDevice.id}`, {
                preserveScroll: true,
                onSuccess: resetDeviceForm,
            });

            return;
        }

        deviceForm.post('/configuracion-gps/dispositivos', {
            preserveScroll: true,
            onSuccess: resetDeviceForm,
        });
    }

    function editDevice(device) {
        setEditingDevice(device);
        deviceForm.setData({
            imei: device.imei ?? '',
            device_type: device.device_type ?? 'hardware_gps',
            status: device.status ?? 'active',
        });
        deviceForm.clearErrors();
    }

    function submitInstallation(event) {
        event.preventDefault();

        installationForm.post('/configuracion-gps/instalaciones', {
            preserveScroll: true,
            onSuccess: () => {
                installationForm.reset();
                installationForm.setData({
                    gps_device_id: '',
                    vehiculo_id: '',
                    sim: '',
                    operador: 'CLARO',
                    tecnologia: '4G',
                    fecha_instalacion: currentDate(),
                    tipo_vigencia: 'anual',
                    periodo_meses: 12,
                    fecha_vencimiento: nextYearDate(),
                });
            },
        });
    }

    function updateInstallationStatus(installation, action) {
        const actionLabel = action === 'remove' ? 'retirar' : 'suspender';

        if (!window.confirm(`¿Confirmas ${actionLabel} esta instalación GPS?`)) {
            return;
        }

        installationActionForm.patch(`/configuracion-gps/instalaciones/${installation.id}/${action}`, {
            preserveScroll: true,
        });
    }

    return (
        <>
            <Head title="Configuración GPS" />

            <div className="space-y-6">
                <section className="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Configuración GPS</h1>
                        <p className="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
                            Registra equipos, asigna dispositivos a vehículos y controla su estado técnico y vigencia.
                        </p>
                    </div>
                    <span className="inline-flex w-fit items-center gap-2 rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                        <Radio className="h-3.5 w-3.5" />
                        Inventario de dispositivos
                    </span>
                </section>

                {flash?.success && (
                    <div className="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <section className="grid gap-4 sm:grid-cols-2">
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-500 dark:text-gray-400">Equipos disponibles</p>
                                <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{availableDevices.length}</p>
                            </div>
                            <span className="rounded-xl bg-blue-100 p-3 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300"><PackageCheck className="h-5 w-5" /></span>
                        </div>
                        <p className="mt-3 text-xs text-gray-500 dark:text-gray-400">Listos para una nueva instalación.</p>
                    </article>
                    <article className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-sm font-medium text-gray-500 dark:text-gray-400">Equipos instalados</p>
                                <p className="mt-2 text-3xl font-bold text-gray-900 dark:text-white">{installedDevices}</p>
                            </div>
                            <span className="rounded-xl bg-emerald-100 p-3 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"><Truck className="h-5 w-5" /></span>
                        </div>
                        <p className="mt-3 text-xs text-gray-500 dark:text-gray-400">Con una instalación GPS activa.</p>
                    </article>
                </section>

                {(canCreate || (canEdit && editingDevice)) && (
                    <section className={`grid gap-6 ${canCreate ? 'xl:grid-cols-2' : ''}`}>
                        <form onSubmit={submitDevice} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="mb-5 flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <div>
                                    <h2 className="font-semibold text-gray-900 dark:text-white">{editingDevice ? 'Editar dispositivo' : 'Alta de dispositivo'}</h2>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">El equipo se registra sin asignarlo a un vehículo.</p>
                                </div>
                                {editingDevice ? (
                                    <button type="button" onClick={resetDeviceForm} className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                                        <X className="h-3.5 w-3.5" /> Cancelar
                                    </button>
                                ) : <Plus className="h-5 w-5 text-blue-600 dark:text-blue-400" />}
                            </div>
                            <div className="grid gap-4 md:grid-cols-3">
                                <label className="space-y-2 md:col-span-3"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">IMEI</span><input value={deviceForm.data.imei} onChange={(event) => deviceForm.setData('imei', event.target.value)} className={inputClassName} placeholder="Ej. 860123456789012" required /><FieldError error={deviceForm.errors.imei} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tipo</span><select value={deviceForm.data.device_type} onChange={(event) => deviceForm.setData('device_type', event.target.value)} className={inputClassName}>{Object.entries(deviceTypes).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select><FieldError error={deviceForm.errors.device_type} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Estado técnico</span><select value={deviceForm.data.status} onChange={(event) => deviceForm.setData('status', event.target.value)} className={inputClassName}>{Object.entries(deviceStatuses).map(([value, status]) => <option key={value} value={value}>{status.label}</option>)}</select><FieldError error={deviceForm.errors.status} /></label>
                                <div className="flex items-end"><button type="submit" disabled={deviceForm.processing} className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"><Save className="h-4 w-4" />{editingDevice ? 'Guardar cambios' : 'Registrar equipo'}</button></div>
                            </div>
                        </form>

                        {canCreate && <form onSubmit={submitInstallation} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                            <div className="mb-5 flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
                                <div>
                                    <h2 className="font-semibold text-gray-900 dark:text-white">Instalación en vehículo</h2>
                                    <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Asigna un equipo disponible y registra conectividad y vigencia.</p>
                                </div>
                                <Wrench className="h-5 w-5 text-emerald-600 dark:text-emerald-400" />
                            </div>
                            {selectedVehicle && <div className="mb-4 flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-500/25 dark:bg-emerald-500/10">
                                <div className="flex items-start gap-2.5">
                                    <Truck className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                                    <div>
                                        <p className="text-sm font-semibold text-emerald-900 dark:text-emerald-100">Unidad preparada para instalación</p>
                                        <p className="mt-0.5 text-sm text-emerald-800 dark:text-emerald-200">{selectedVehicle.placa} · {selectedVehicle.marca} {selectedVehicle.modelo}</p>
                                    </div>
                                </div>
                                <button type="button" onClick={() => { installationForm.setData('vehiculo_id', ''); installationForm.clearErrors('vehiculo_id'); }} className="inline-flex w-fit items-center gap-1 rounded-lg border border-emerald-300 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/35 dark:text-emerald-200 dark:hover:bg-emerald-500/15">
                                    <X className="h-3.5 w-3.5" /> Cambiar unidad
                                </button>
                            </div>}
                            <div className="grid gap-4 md:grid-cols-2">
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Dispositivo disponible</span><select value={installationForm.data.gps_device_id} onChange={(event) => installationForm.setData('gps_device_id', event.target.value)} className={inputClassName} required><option value="">Selecciona un IMEI</option>{availableDevices.map((device) => <option key={device.id} value={device.id}>{device.imei}</option>)}</select><FieldError error={installationForm.errors.gps_device_id} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Vehículo</span><select value={installationForm.data.vehiculo_id} onChange={(event) => installationForm.setData('vehiculo_id', event.target.value)} className={inputClassName} required><option value="">Selecciona una placa</option>{vehicles.map((vehicle) => <option key={vehicle.id} value={vehicle.id}>{vehicle.placa} · {vehicle.marca} {vehicle.modelo}</option>)}</select><FieldError error={installationForm.errors.vehiculo_id} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">SIM</span><input value={installationForm.data.sim} onChange={(event) => installationForm.setData('sim', event.target.value)} className={inputClassName} placeholder="ICCID" /><FieldError error={installationForm.errors.sim} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Operador</span><select value={installationForm.data.operador} onChange={(event) => installationForm.setData('operador', event.target.value)} className={inputClassName}>{['CLARO', 'MOVISTAR', 'ENTEL', 'BITEL'].map((operator) => <option key={operator}>{operator}</option>)}</select><FieldError error={installationForm.errors.operador} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Instalación</span><input type="date" value={installationForm.data.fecha_instalacion} onChange={(event) => installationForm.setData('fecha_instalacion', event.target.value)} className={inputClassName} required /><FieldError error={installationForm.errors.fecha_instalacion} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Vigencia hasta</span><input type="date" value={installationForm.data.fecha_vencimiento} onChange={(event) => installationForm.setData('fecha_vencimiento', event.target.value)} className={inputClassName} required /><FieldError error={installationForm.errors.fecha_vencimiento} /></label>
                                <div className="md:col-span-2"><FieldError error={installationForm.errors.tecnologia ?? installationForm.errors.tipo_vigencia ?? installationForm.errors.periodo_meses} /><button type="submit" disabled={installationForm.processing || availableDevices.length === 0} className="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"><Wrench className="h-4 w-4" />Registrar instalación</button></div>
                            </div>
                        </form>}
                    </section>
                )}

                <section className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="flex flex-col gap-4 border-b border-gray-200 px-5 py-4 md:flex-row md:items-center md:justify-between dark:border-gray-700">
                        <div>
                            <h2 className="font-semibold text-gray-900 dark:text-white">Equipos GPS</h2>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">{filteredDevices.length} de {devices.length} dispositivo(s) mostrados.</p>
                        </div>
                        <label className="relative w-full md:w-80"><Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" /><input value={search} onChange={(event) => setSearch(event.target.value)} className={`${inputClassName} pl-9`} placeholder="Buscar IMEI, placa, SIM u operador" /></label>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-gray-200 text-left text-sm dark:divide-gray-700">
                            <thead className="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800/70 dark:text-gray-400"><tr><th className="px-5 py-3 font-medium">IMEI</th><th className="px-5 py-3 font-medium">Estado técnico</th><th className="px-5 py-3 font-medium">Placa</th><th className="px-5 py-3 font-medium">SIM / Operador</th><th className="px-5 py-3 font-medium">Vigencia</th>{canEdit && <th className="px-5 py-3 text-right font-medium">Acciones</th>}</tr></thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-gray-800">
                                {filteredDevices.map((device) => {
                                    const installation = activeInstallation(device);
                                    const vehicle = installationVehicle(installation);
                                    const status = deviceStatuses[device.status] ?? deviceStatuses.inactive;

                                    return <tr key={device.id} className="align-top hover:bg-gray-50/80 dark:hover:bg-gray-800/40"><td className="whitespace-nowrap px-5 py-4"><p className="font-medium text-gray-900 dark:text-white">{device.imei}</p><p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{deviceTypes[device.device_type] ?? device.device_type}</p></td><td className="whitespace-nowrap px-5 py-4"><span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${status.className}`}>{status.label}</span></td><td className="whitespace-nowrap px-5 py-4"><p className="font-medium text-gray-800 dark:text-gray-100">{vehicle?.placa ?? 'Disponible'}</p>{vehicle && <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{vehicle.marca} {vehicle.modelo}</p>}</td><td className="whitespace-nowrap px-5 py-4"><p className="text-gray-700 dark:text-gray-200">{installation?.sim ?? 'Sin SIM'}</p><p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{installation?.operador ?? '—'}{installation?.tecnologia ? ` · ${installation.tecnologia}` : ''}</p></td><td className="whitespace-nowrap px-5 py-4"><p className="text-gray-700 dark:text-gray-200">{formatDate(installation?.fecha_vencimiento)}</p><p className="mt-1 text-xs text-gray-500 dark:text-gray-400">{installation ? 'Instalación activa' : 'Sin instalación'}</p></td>{canEdit && <td className="whitespace-nowrap px-5 py-4"><div className="flex justify-end gap-1"><button type="button" onClick={() => editDevice(device)} className="rounded-lg p-2 text-blue-600 transition hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-blue-500/10" title="Editar dispositivo"><Edit3 className="h-4 w-4" /></button>{installation && <><button type="button" disabled={installationActionForm.processing} onClick={() => updateInstallationStatus(installation, 'suspend')} className="rounded-lg p-2 text-amber-600 transition hover:bg-amber-50 disabled:opacity-50 dark:text-amber-300 dark:hover:bg-amber-500/10" title="Suspender instalación"><PauseCircle className="h-4 w-4" /></button><button type="button" disabled={installationActionForm.processing} onClick={() => updateInstallationStatus(installation, 'remove')} className="rounded-lg p-2 text-red-600 transition hover:bg-red-50 disabled:opacity-50 dark:text-red-300 dark:hover:bg-red-500/10" title="Retirar instalación"><Trash2 className="h-4 w-4" /></button></>}</div></td>}</tr>;
                                })}
                                {filteredDevices.length === 0 && <tr><td colSpan={canEdit ? 6 : 5} className="px-5 py-10 text-center text-sm text-gray-500 dark:text-gray-400">No hay dispositivos que coincidan con la búsqueda.</td></tr>}
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </>
    );
}

Configuration.layout = (page) => <AppLayout>{page}</AppLayout>;

export default Configuration;
