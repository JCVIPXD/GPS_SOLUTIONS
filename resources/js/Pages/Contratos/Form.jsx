import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';

import AppLayout from '../../Layouts/AppLayout';

const emptyContrato = {
    codigo: '',
    cliente: '',
    servicio: '',
    fechaInicio: '',
    fechaFin: '',
    estado: 'borrador',
    observacion: '',
};

function ContratosForm({ contrato, mode }) {
    const form = useForm(contrato ?? emptyContrato);
    const title = mode === 'edit' ? 'Editar contrato' : 'Nuevo contrato';

    const handleSubmit = (event) => {
        event.preventDefault();

        if (mode === 'edit') {
            form.put(`/contratos/${contrato.id}`);
            return;
        }

        form.post('/contratos');
    };

    return (
        <>
            <Head title={title} />

            <div className="mx-auto max-w-3xl space-y-6">
                <section className="flex items-center gap-4">
                    <Link href="/contratos" className="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-gray-200 text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                        <ArrowLeft className="h-5 w-5" />
                    </Link>
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{title}</h1>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Alta y edicion basica para el flujo documental.</p>
                    </div>
                </section>

                <form onSubmit={handleSubmit} className="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div className="grid gap-4 md:grid-cols-2">
                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Codigo</span>
                            <input value={form.data.codigo} onChange={(event) => form.setData('codigo', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.codigo && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.codigo}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Estado</span>
                            <select value={form.data.estado} onChange={(event) => form.setData('estado', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
                                <option value="borrador">Borrador</option>
                                <option value="vigente">Vigente</option>
                                <option value="por_firma">Por firma</option>
                                <option value="vencido">Vencido</option>
                                <option value="anulado">Anulado</option>
                            </select>
                            {form.errors.estado && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.estado}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Cliente</span>
                            <input value={form.data.cliente} onChange={(event) => form.setData('cliente', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.cliente && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.cliente}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Servicio</span>
                            <input value={form.data.servicio} onChange={(event) => form.setData('servicio', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.servicio && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.servicio}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha inicio</span>
                            <input type="date" value={form.data.fechaInicio} onChange={(event) => form.setData('fechaInicio', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.fechaInicio && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.fechaInicio}</p>}
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Fecha fin</span>
                            <input type="date" value={form.data.fechaFin} onChange={(event) => form.setData('fechaFin', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" required />
                            {form.errors.fechaFin && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.fechaFin}</p>}
                        </label>

                        <label className="space-y-2 md:col-span-2">
                            <span className="text-sm font-medium text-gray-700 dark:text-gray-200">Observacion</span>
                            <textarea rows="4" value={form.data.observacion || ''} onChange={(event) => form.setData('observacion', event.target.value)} className="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 outline-none transition focus:border-blue-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100" />
                            {form.errors.observacion && <p className="text-sm text-rose-600 dark:text-rose-300">{form.errors.observacion}</p>}
                        </label>
                    </div>

                    <div className="flex flex-wrap justify-end gap-3 pt-2">
                        <Link href="/contratos" className="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-800">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={form.processing} className="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70">
                            <Save className="h-4 w-4" />
                            {form.processing ? 'Guardando...' : mode === 'edit' ? 'Guardar cambios' : 'Guardar contrato'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}

ContratosForm.layout = (page) => <AppLayout>{page}</AppLayout>;

export default ContratosForm;