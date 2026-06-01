import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import { useEffect, useMemo } from 'react';

import AppLayout from '../../Layouts/AppLayout';
import { formatCurrency } from '../../utils/formatters';

function PagosForm({ vehiculos = [], selectedVehiculoId = null }) {
    const initialVehiculoId = String(selectedVehiculoId ?? vehiculos[0]?.id ?? '');
    const today = new Date().toISOString().slice(0, 10);
    const currentMonth = today.slice(0, 7);
    const { data, setData, post, processing, errors } = useForm({
        vehiculoId: initialVehiculoId,
        tipo: 'renovacion',
        fechaPago: today,
        monto: '',
        mesCobertura: currentMonth,
        banco: 'BCP',
        metodo: 'Transferencia',
        numeroOperacion: '',
        observacion: '',
    });

    const selectedVehiculo = useMemo(
        () => vehiculos.find((vehiculo) => String(vehiculo.id) === String(data.vehiculoId)) ?? vehiculos[0],
        [data.vehiculoId, vehiculos],
    );

    const montoRenovacion = (selectedVehiculo?.precioRenovacion ?? 0) + (selectedVehiculo?.costoVideoMensual ?? 0) - (selectedVehiculo?.descuento ?? 0);

    useEffect(() => {
        if (!selectedVehiculo) {
            return;
        }

        setData((current) => ({
            ...current,
            vehiculoId: String(selectedVehiculo.id),
            monto: String(montoRenovacion),
        }));
    }, [montoRenovacion, selectedVehiculo, setData]);

    const handleSubmit = (event) => {
        event.preventDefault();
        post('/pagos');
    };

    return (
        <>
            <Head title="Registrar pago" />

            <div className="mx-auto max-w-4xl space-y-6">
                <section className="flex items-start gap-4">
                    <Link href="/pagos" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">Registrar pago</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Formulario preparado para renovacion, extension de vigencia y soporte documental.</p>
                    </div>
                </section>

                <div className="grid gap-6 lg:grid-cols-[1.15fr_0.85fr]">
                    <form onSubmit={handleSubmit} className="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div>
                            <label className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Vehiculo</label>
                            <select value={data.vehiculoId} onChange={(event) => setData('vehiculoId', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                {vehiculos.map((vehiculo) => (
                                    <option key={vehiculo.id} value={vehiculo.id}>{vehiculo.placa} - {vehiculo.marca} {vehiculo.modelo}</option>
                                ))}
                            </select>
                            {errors.vehiculoId && <p className="mt-2 text-sm text-rose-600 dark:text-rose-300">{errors.vehiculoId}</p>}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Tipo de pago</span>
                                <select value={data.tipo} onChange={(event) => setData('tipo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                    <option value="renovacion">Renovacion</option>
                                    <option value="instalacion">Instalacion</option>
                                </select>
                                {errors.tipo && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.tipo}</p>}
                            </label>
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha de pago</span>
                                <input type="date" value={data.fechaPago} onChange={(event) => setData('fechaPago', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                                {errors.fechaPago && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.fechaPago}</p>}
                            </label>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Monto pagado</span>
                                <input type="number" step="0.01" value={data.monto} onChange={(event) => setData('monto', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                                {errors.monto && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.monto}</p>}
                            </label>
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Mes cobertura</span>
                                <input type="month" value={data.mesCobertura} onChange={(event) => setData('mesCobertura', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                                {errors.mesCobertura && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.mesCobertura}</p>}
                            </label>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Banco</span>
                                <select value={data.banco} onChange={(event) => setData('banco', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>BCP</option><option>Interbank</option><option>BBVA</option><option>Yape</option></select>
                                {errors.banco && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.banco}</p>}
                            </label>
                            <label className="space-y-2">
                                <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Metodo de pago</span>
                                <select value={data.metodo} onChange={(event) => setData('metodo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"><option>Transferencia</option><option>Deposito</option><option>Yape</option><option>Efectivo</option></select>
                                {errors.metodo && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.metodo}</p>}
                            </label>
                        </div>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Numero de operacion</span>
                            <input value={data.numeroOperacion} onChange={(event) => setData('numeroOperacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="BCP-123456789" />
                            {errors.numeroOperacion && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.numeroOperacion}</p>}
                        </label>
                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Observacion</span>
                            <textarea value={data.observacion} onChange={(event) => setData('observacion', event.target.value)} rows="3" className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" placeholder="Detalle de pago, confirmacion, promocion o sustento." />
                            {errors.observacion && <p className="text-sm text-rose-600 dark:text-rose-300">{errors.observacion}</p>}
                        </label>

                        <div className="flex flex-wrap justify-end gap-3 pt-2">
                            <Link href="/pagos" className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">Cancelar</Link>
                            <button type="submit" disabled={processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70">
                                <Save className="h-4 w-4" />
                                {processing ? 'Guardando...' : 'Registrar pago'}
                            </button>
                        </div>
                    </form>

                    <aside className="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                        <div>
                            <p className="text-sm text-gray-500 dark:text-gray-400">Unidad seleccionada</p>
                            <h2 className="mt-1 text-xl font-bold text-gray-900 dark:text-white">{selectedVehiculo?.placa}</h2>
                            <p className="text-sm text-gray-500 dark:text-gray-400">{selectedVehiculo?.cliente?.razonSocial}</p>
                        </div>

                        <div className="rounded-xl bg-gray-50 p-4 dark:bg-gray-800">
                            <p className="text-sm text-gray-500 dark:text-gray-400">Renovacion base</p>
                            <p className="mt-1 font-semibold text-gray-900 dark:text-white">{formatCurrency(selectedVehiculo?.precioRenovacion || 0)}</p>
                            <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">Videovigilancia</p>
                            <p className="mt-1 font-semibold text-gray-900 dark:text-white">{formatCurrency(selectedVehiculo?.costoVideoMensual || 0)}</p>
                            <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">Descuento</p>
                            <p className="mt-1 font-semibold text-rose-600 dark:text-rose-300">-{formatCurrency(selectedVehiculo?.descuento || 0)}</p>
                            <div className="mt-4 border-t border-gray-200 pt-4 dark:border-gray-700">
                                <p className="text-sm text-gray-500 dark:text-gray-400">Total sugerido</p>
                                <p className="mt-1 text-2xl font-bold text-blue-600 dark:text-blue-300">{formatCurrency(montoRenovacion)}</p>
                            </div>
                        </div>

                        <div className="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-200">
                            Registrar pago, extender vigencia, emitir contrato y generar nuevo certificado historico.
                        </div>
                    </aside>
                </div>
            </div>
        </>
    );
}

PagosForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default PagosForm;