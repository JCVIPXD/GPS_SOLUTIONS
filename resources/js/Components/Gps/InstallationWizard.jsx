import { AlertTriangle, ArrowLeft, ArrowRight, Check, CheckCircle2, Truck, Wrench, X } from 'lucide-react';
import { useMemo, useState } from 'react';

const inputClassName = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500';

const steps = [
    { number: 1, label: 'Unidad y equipo' },
    { number: 2, label: 'Conectividad' },
    { number: 3, label: 'Revisar' },
];

function formatDate(value) {
    if (!value) {
        return 'Sin fecha';
    }

    const date = new Date(`${value.slice(0, 10)}T12:00:00`);

    return Number.isNaN(date.getTime())
        ? 'Sin fecha'
        : date.toLocaleDateString('es-PE', { day: '2-digit', month: 'short', year: 'numeric' });
}

function activeInstallation(device) {
    return device.active_installation ?? device.activeInstallation ?? null;
}

function installationVehicle(installation) {
    return installation?.vehiculo ?? installation?.vehicle ?? null;
}

function FieldError({ error }) {
    return error ? <p className="text-xs text-red-600 dark:text-red-300">{error}</p> : null;
}

function InstallationWizard({ availableDevices, devices, vehicles, form, onClearVehicle, onSuccess }) {
    const [step, setStep] = useState(1);
    const selectedVehicle = useMemo(
        () => vehicles.find((vehicle) => String(vehicle.id) === String(form.data.vehiculo_id)) ?? null,
        [form.data.vehiculo_id, vehicles],
    );
    const selectedDevice = useMemo(
        () => availableDevices.find((device) => String(device.id) === String(form.data.gps_device_id)) ?? null,
        [availableDevices, form.data.gps_device_id],
    );
    const existingInstallation = useMemo(
        () => devices
            .map(activeInstallation)
            .find((installation) => String(installationVehicle(installation)?.id) === String(form.data.vehiculo_id)) ?? null,
        [devices, form.data.vehiculo_id],
    );

    function validateStepOne() {
        form.clearErrors('vehiculo_id', 'gps_device_id');

        if (!form.data.vehiculo_id || !form.data.gps_device_id) {
            if (!form.data.vehiculo_id) {
                form.setError('vehiculo_id', 'Selecciona un vehículo para continuar.');
            }

            if (!form.data.gps_device_id) {
                form.setError('gps_device_id', 'Selecciona un dispositivo disponible para continuar.');
            }

            return false;
        }

        return true;
    }

    function validateStepTwo() {
        form.clearErrors('fecha_instalacion', 'fecha_vencimiento');
        let isValid = true;

        if (!form.data.fecha_instalacion) {
            form.setError('fecha_instalacion', 'Ingresa la fecha de instalación.');
            isValid = false;
        }

        if (!form.data.fecha_vencimiento) {
            form.setError('fecha_vencimiento', 'Ingresa la fecha de vencimiento.');
            isValid = false;
        } else if (form.data.fecha_instalacion && form.data.fecha_vencimiento < form.data.fecha_instalacion) {
            form.setError('fecha_vencimiento', 'La vigencia no puede ser anterior a la instalación.');
            isValid = false;
        }

        return isValid;
    }

    function advance() {
        if (step === 1 && !validateStepOne()) {
            return;
        }

        if (step === 2 && !validateStepTwo()) {
            return;
        }

        setStep((currentStep) => Math.min(currentStep + 1, 3));
    }

    function submit(event) {
        event.preventDefault();

        if (step < 3) {
            advance();

            return;
        }

        form.post('/configuracion-gps/instalaciones', {
            preserveScroll: true,
            onSuccess: () => {
                setStep(1);
                onSuccess();
            },
        });
    }

    return <form onSubmit={submit} className="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        <div className="flex items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-gray-700">
            <div>
                <h2 className="font-semibold text-gray-900 dark:text-white">Instalación en vehículo</h2>
                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Completa los pasos para asignar un equipo y registrar su conectividad.</p>
            </div>
            <Wrench className="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
        </div>

        <nav className="my-5" aria-label="Progreso de la instalación">
            <ol className="grid grid-cols-3 gap-2">
                {steps.map((item) => {
                    const isCurrent = item.number === step;
                    const isComplete = item.number < step;

                    return <li key={item.number} className="min-w-0">
                        <div aria-current={isCurrent ? 'step' : undefined} className={`flex items-center gap-2 rounded-lg px-2 py-2 text-xs font-semibold ${isCurrent ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200' : isComplete ? 'text-emerald-700 dark:text-emerald-300' : 'text-gray-500 dark:text-gray-400'}`}>
                            <span className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] ${isCurrent || isComplete ? 'bg-emerald-600 text-white' : 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-300'}`}>
                                {isComplete ? <Check className="h-3.5 w-3.5" /> : item.number}
                            </span>
                            <span className="truncate">{item.label}</span>
                        </div>
                    </li>;
                })}
            </ol>
        </nav>

        {Object.keys(form.errors).length > 0 && <div role="alert" className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-500/25 dark:bg-red-500/10 dark:text-red-200">
            Revisa los campos indicados antes de continuar.
        </div>}

        {step === 1 && <div className="space-y-4">
            {selectedVehicle && <div className="flex flex-col gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-emerald-500/25 dark:bg-emerald-500/10">
                <div className="flex items-start gap-2.5">
                    <Truck className="mt-0.5 h-4 w-4 shrink-0 text-emerald-700 dark:text-emerald-300" />
                    <div>
                        <p className="text-sm font-semibold text-emerald-900 dark:text-emerald-100">Unidad preparada para instalación</p>
                        <p className="mt-0.5 text-sm text-emerald-800 dark:text-emerald-200">{selectedVehicle.placa} · {selectedVehicle.marca} {selectedVehicle.modelo}</p>
                    </div>
                </div>
                <button type="button" onClick={onClearVehicle} className="inline-flex w-fit items-center gap-1 rounded-lg border border-emerald-300 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 dark:border-emerald-500/35 dark:text-emerald-200 dark:hover:bg-emerald-500/15">
                    <X className="h-3.5 w-3.5" /> Cambiar unidad
                </button>
            </div>}

            {existingInstallation && selectedVehicle && <div role="alert" className="flex gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-100">
                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700 dark:text-amber-300" />
                <p>Esta unidad ya tiene un GPS activo. Al confirmar, esa instalación se retirará y se conservará en el historial antes de registrar la nueva.</p>
            </div>}

            <div className="grid gap-4 md:grid-cols-2">
                <label className="space-y-2">
                    <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Vehículo</span>
                    <select value={form.data.vehiculo_id} onChange={(event) => form.setData('vehiculo_id', event.target.value)} className={inputClassName} required>
                        <option value="">Selecciona una placa</option>
                        {vehicles.map((vehicle) => <option key={vehicle.id} value={vehicle.id}>{vehicle.placa} · {vehicle.marca} {vehicle.modelo}</option>)}
                    </select>
                    <FieldError error={form.errors.vehiculo_id} />
                </label>
                <label className="space-y-2">
                    <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Dispositivo disponible</span>
                    <select value={form.data.gps_device_id} onChange={(event) => form.setData('gps_device_id', event.target.value)} className={inputClassName} required>
                        <option value="">Selecciona un IMEI</option>
                        {availableDevices.map((device) => <option key={device.id} value={device.id}>{device.imei}</option>)}
                    </select>
                    <FieldError error={form.errors.gps_device_id} />
                    {availableDevices.length === 0 && <p className="text-xs text-amber-700 dark:text-amber-300">No hay dispositivos disponibles para instalar.</p>}
                </label>
            </div>
        </div>}

        {step === 2 && <div className="grid gap-4 md:grid-cols-2">
            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">SIM / ICCID</span><input value={form.data.sim} onChange={(event) => form.setData('sim', event.target.value)} className={inputClassName} placeholder="Ej. 894302100000000001" /><FieldError error={form.errors.sim} /></label>
            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Operador</span><select value={form.data.operador} onChange={(event) => form.setData('operador', event.target.value)} className={inputClassName}>{['CLARO', 'MOVISTAR', 'ENTEL', 'BITEL'].map((operator) => <option key={operator} value={operator}>{operator}</option>)}</select><FieldError error={form.errors.operador} /></label>
            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tecnología</span><select value={form.data.tecnologia} onChange={(event) => form.setData('tecnologia', event.target.value)} className={inputClassName}>{['2G', '3G', '4G', '5G', 'LTE-M'].map((technology) => <option key={technology} value={technology}>{technology}</option>)}</select><FieldError error={form.errors.tecnologia} /></label>
            <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha de instalación</span><input type="date" value={form.data.fecha_instalacion} onChange={(event) => form.setData('fecha_instalacion', event.target.value)} className={inputClassName} required /><FieldError error={form.errors.fecha_instalacion} /></label>
            <label className="space-y-2 md:col-span-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Vigencia hasta</span><input type="date" value={form.data.fecha_vencimiento} onChange={(event) => form.setData('fecha_vencimiento', event.target.value)} className={inputClassName} required /><FieldError error={form.errors.fecha_vencimiento} /></label>
        </div>}

        {step === 3 && <div className="space-y-4">
            <div className="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                <div className="flex items-center gap-2 text-gray-900 dark:text-white"><CheckCircle2 className="h-4 w-4 text-emerald-600 dark:text-emerald-300" /><h3 className="font-semibold">Revisa la instalación antes de confirmarla</h3></div>
                <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt className="text-gray-500 dark:text-gray-400">Unidad</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{selectedVehicle ? `${selectedVehicle.placa} · ${selectedVehicle.marca} ${selectedVehicle.modelo}` : 'Sin seleccionar'}</dd></div>
                    <div><dt className="text-gray-500 dark:text-gray-400">Equipo</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{selectedDevice?.imei ?? 'Sin seleccionar'}</dd></div>
                    <div><dt className="text-gray-500 dark:text-gray-400">SIM</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{form.data.sim || 'Sin SIM'}</dd></div>
                    <div><dt className="text-gray-500 dark:text-gray-400">Operador / tecnología</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{form.data.operador} · {form.data.tecnologia}</dd></div>
                    <div><dt className="text-gray-500 dark:text-gray-400">Instalación</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDate(form.data.fecha_instalacion)}</dd></div>
                    <div><dt className="text-gray-500 dark:text-gray-400">Vigencia</dt><dd className="mt-1 font-medium text-gray-900 dark:text-white">{formatDate(form.data.fecha_vencimiento)}</dd></div>
                </dl>
            </div>
            {existingInstallation && <div role="alert" className="flex gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-100"><AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-amber-700 dark:text-amber-300" />La instalación GPS activa de esta unidad se retirará y quedará conservada en el historial.</div>}
        </div>}

        <div className="mt-6 flex flex-col-reverse gap-3 border-t border-gray-200 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-gray-700">
            <button type="button" onClick={() => setStep((currentStep) => Math.max(currentStep - 1, 1))} disabled={step === 1 || form.processing} className="inline-flex items-center justify-center gap-2 rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800"><ArrowLeft className="h-4 w-4" /> Volver</button>
            {step < 3 ? <button type="button" onClick={advance} disabled={form.processing || (step === 1 && availableDevices.length === 0)} className="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60">Continuar <ArrowRight className="h-4 w-4" /></button> : <button type="submit" disabled={form.processing} className="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-60"><Wrench className="h-4 w-4" /> Confirmar instalación</button>}
        </div>
    </form>;
}

export default InstallationWizard;
