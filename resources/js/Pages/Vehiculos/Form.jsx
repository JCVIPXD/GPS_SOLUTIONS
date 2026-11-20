import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save, Wifi } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const estadosServicio = [
    { value: 'activo', label: 'Activo' },
    { value: 'por_vencer', label: 'Por vencer' },
    { value: 'vencido', label: 'Vencido' },
    { value: 'moroso', label: 'Moroso' },
    { value: 'suspendido', label: 'Suspendido' },
    { value: 'congelado', label: 'Congelado' },
    { value: 'baja_definitiva', label: 'Baja definitiva' },
];

function VehiculosForm({ mode, vehiculo, clientes = [] }) {
    const { data, setData, post, patch, processing, errors } = useForm({
        cliente_id: vehiculo?.cliente_id ?? '',
        placa: vehiculo?.placa ?? '',
        marca: vehiculo?.marca ?? '',
        modelo: vehiculo?.modelo ?? '',
        anio: vehiculo?.anio ?? '',
        color: vehiculo?.color ?? '',
        vin: vehiculo?.vin ?? '',
        motor: vehiculo?.motor ?? '',
        estado_servicio: vehiculo?.estado_servicio ?? 'activo',
        tiene_videovigilancia: Boolean(vehiculo?.tiene_videovigilancia),
    });

    const isEditing = mode === 'edit';
    const backUrl = isEditing ? `/vehiculos/expediente/${vehiculo.id}` : '/vehiculos';

    const submit = (event) => {
        event.preventDefault();

        if (isEditing) {
            patch(`/vehiculos/${vehiculo.id}`);
            return;
        }

        post('/vehiculos');
    };

    const fieldClass = (field) => [
        'w-full rounded-lg border px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:bg-gray-800 dark:text-gray-100',
        errors[field] ? 'border-rose-400 dark:border-rose-500' : 'border-gray-200 dark:border-gray-700',
    ].join(' ');

    return (
        <>
            <Head title={isEditing ? 'Editar vehículo' : 'Nuevo vehículo'} />

            <div className="mx-auto max-w-4xl space-y-6">
                <section className="flex items-start gap-4">
                    <Link href={backUrl} className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{isEditing ? 'Editar vehículo' : 'Registrar vehículo'}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Primero registra la unidad. El GPS se asigna después desde el expediente para preservar su historial técnico.</p>
                    </div>
                </section>

                {clientes.length === 0 ? (
                    <section className="rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100">
                        Antes de registrar una unidad debes contar con un cliente activo. Solicita su creación al área autorizada.
                    </section>
                ) : (
                    <form onSubmit={submit} className="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <section className="space-y-4">
                            <div className="border-b border-gray-200 pb-3 dark:border-gray-700">
                                <h2 className="font-semibold text-gray-900 dark:text-white">Propietario y unidad</h2>
                                <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">Datos necesarios para abrir el expediente vehicular.</p>
                            </div>
                            <div className="grid gap-4 md:grid-cols-2">
                                <label className="space-y-2 md:col-span-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Cliente</span>
                                    <select value={data.cliente_id} onChange={(event) => setData('cliente_id', event.target.value)} className={fieldClass('cliente_id')} required>
                                        <option value="">Selecciona un cliente</option>
                                        {clientes.map((cliente) => <option key={cliente.id} value={cliente.id}>{cliente.razon_social} · {cliente.numero_documento}</option>)}
                                    </select>
                                    {errors.cliente_id && <p className="text-xs text-rose-600">{errors.cliente_id}</p>}
                                </label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Placa</span><input value={data.placa} onChange={(event) => setData('placa', event.target.value.toUpperCase())} className={fieldClass('placa')} placeholder="ABC-123" required />{errors.placa && <p className="text-xs text-rose-600">{errors.placa}</p>}</label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Estado de servicio</span><select value={data.estado_servicio} onChange={(event) => setData('estado_servicio', event.target.value)} className={fieldClass('estado_servicio')}>{estadosServicio.map((estado) => <option key={estado.value} value={estado.value}>{estado.label}</option>)}</select>{errors.estado_servicio && <p className="text-xs text-rose-600">{errors.estado_servicio}</p>}</label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Marca</span><input value={data.marca} onChange={(event) => setData('marca', event.target.value)} className={fieldClass('marca')} required />{errors.marca && <p className="text-xs text-rose-600">{errors.marca}</p>}</label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Modelo</span><input value={data.modelo} onChange={(event) => setData('modelo', event.target.value)} className={fieldClass('modelo')} required />{errors.modelo && <p className="text-xs text-rose-600">{errors.modelo}</p>}</label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Año</span><input type="number" value={data.anio} onChange={(event) => setData('anio', event.target.value)} className={fieldClass('anio')} min="1900" /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Color</span><input value={data.color} onChange={(event) => setData('color', event.target.value)} className={fieldClass('color')} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">VIN</span><input value={data.vin} onChange={(event) => setData('vin', event.target.value)} className={fieldClass('vin')} /></label>
                                <label className="space-y-2"><span className="text-sm font-medium text-gray-700 dark:text-gray-200">Motor</span><input value={data.motor} onChange={(event) => setData('motor', event.target.value)} className={fieldClass('motor')} /></label>
                            </div>
                        </section>

                        <section className="rounded-lg border border-blue-100 bg-blue-50 p-4 dark:border-blue-500/20 dark:bg-blue-500/10">
                            <div className="flex gap-3">
                                <Wifi className="mt-0.5 h-5 w-5 shrink-0 text-blue-600 dark:text-blue-300" />
                                <div className="text-sm text-blue-900 dark:text-blue-100"><p className="font-semibold">La instalación GPS es el siguiente paso.</p><p className="mt-1">IMEI, SIM, operador, vigencia y comunicación se registran desde el expediente una vez creada la unidad.</p></div>
                            </div>
                        </section>

                        <div className="flex justify-end gap-3 pt-2">
                            <Link href={backUrl} className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">Cancelar</Link>
                            <button type="submit" disabled={processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-60"><Save className="h-4 w-4" />{processing ? 'Guardando…' : 'Guardar vehículo'}</button>
                        </div>
                    </form>
                )}
            </div>
        </>
    );
}

VehiculosForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default VehiculosForm;
